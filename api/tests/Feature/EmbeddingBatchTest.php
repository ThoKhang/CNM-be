<?php

namespace Tests\Feature;

use App\Contracts\EmbeddingProvider;
use App\Models\EmbeddingTriThuc;
use App\Models\NguonTriThuc;
use App\Models\User;
use App\Services\Rag\EmbeddingBatch;
use App\Services\Rag\EmbeddingBudget;
use App\Services\Rag\EmbeddingException;
use App\Services\Rag\EmbeddingStore;
use App\Services\Rag\KnowledgeReview;
use App\Services\Rag\SourceImporter;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

final class EmbeddingBatchTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Sleep::fake();
        $this->travelTo(Carbon::parse('2026-12-30 10:00:00 UTC'));
        $this->admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        config(['rag.enabled' => true, 'rag.gemini_key' => 'batch-test-secret']);
    }

    protected function tearDown(): void
    {
        Sleep::fake(false);
        parent::tearDown();
    }

    private function publish(string $code = 'hd-phanh-yeu'): NguonTriThuc
    {
        $source = app(SourceImporter::class)->stage($code);

        return app(KnowledgeReview::class)->decide($this->admin, (string) $source->id, $source->dau_noi_dung, true);
    }

    private function batch(int $exit = 0, array $options = []): array
    {
        $rc = Artisan::call('rag:embedding-batch', ['--json' => true] + $options);
        $output = Artisan::output();
        foreach (['batch-test-secret', 'body-not-public', '"values"', 'dau_noi_dung', 'title: '] as $private) {
            $this->assertStringNotContainsString($private, $output);
        }
        $this->assertSame($exit, $rc, substr($output, 0, 480));

        return json_decode($output, true, flags: JSON_THROW_ON_ERROR);
    }

    private function vector(): array
    {
        return ['embedding' => ['values' => [1, ...array_fill(0, 1535, 0)]]];
    }

    public function test_preview_is_read_only_and_filters_out_drafts_revoked_and_expired_sources(): void
    {
        Http::fake();
        $this->publish();
        $this->publish('faq-dang-xuat');
        app(SourceImporter::class)->stage('hd-ap-suat');
        $old = $this->publish('hd-lop-rong');
        app(KnowledgeReview::class)->decide($this->admin, (string) $old->id, $old->dau_noi_dung, false);
        config(['rag.enabled' => false, 'rag.gemini_key' => null]);
        $preview = $this->batch();
        $this->assertSame('preview', $preview['status']);
        $this->assertSame(2, $preview['pending_before']);
        $this->assertSame(['hd-phanh-yeu', 'faq-dang-xuat'], array_column($preview['plan'], 'code'));
        $this->assertSame(1, $this->batch(0, ['--scope' => 'faq'])['max_requests']);
        $this->travel(2)->years();
        $this->assertSame(0, $this->batch(0, ['--scope' => 'huong_dan'])['max_requests']);
        $this->batch(2, ['--live' => true]);
        $this->assertDatabaseCount('han_muc_embedding', 0);
        $this->assertDatabaseCount('embedding_tri_thuc', 0);
        Http::assertNothingSent();
    }

    public function test_malformed_limits_scopes_modes_and_configuration_fail_closed(): void
    {
        Http::fake();
        $this->publish();
        foreach ([['--limit' => '11'], ['--limit' => '0'], ['--limit' => '1.5'], ['--limit' => '2e0'],
            ['--scope' => 'drafts'], ['--resume' => true], ['--pause' => true]] as $options) {
            $this->batch(2, ['--live' => true] + $options);
        }
        config(['rag.embedding_rpm' => '-1']);
        $this->batch(2, ['--live' => true]);
        config(['rag.embedding_rpm' => 10, 'rag.embedding_rpd' => '10abc']);
        $this->batch(2, ['--live' => true]);
        $this->assertDatabaseCount('han_muc_embedding', 0);
        Http::assertNothingSent();
    }

    public function test_next_batch_skips_ready_entries_and_replaces_only_invalid_vectors(): void
    {
        $this->publish();
        $this->publish('faq-dang-xuat');
        $this->publish('hd-sang-so');
        Http::fake(['*' => Http::response($this->vector())]);
        $first = $this->batch(0, ['--live' => true, '--limit' => '2']);
        $this->assertSame(2, $first['created']);
        $this->assertSame(2, $first['budget']['used_day']);
        $last = $this->batch(0, ['--live' => true]);
        $this->assertSame('faq-dang-xuat', $last['results'][0]['code']);
        $this->assertSame(1, $last['created']);
        $this->assertSame('up_to_date', $this->batch(0, ['--live' => true])['status']);
        $this->assertDatabaseCount('embedding_tri_thuc', 3);
        Http::assertSentCount(3);
        EmbeddingTriThuc::first()->forceFill(['dau_noi_dung' => str_repeat('0', 64)])->save();
        $repair = $this->batch(0, ['--live' => true]);
        $this->assertSame('can_tao_lai', $repair['plan'][0]['state']);
        $this->assertSame(1, $repair['created']);
        $this->assertDatabaseCount('embedding_tri_thuc', 3);
        Http::assertSentCount(4);
    }

    public function test_concurrent_runner_cannot_claim_another_batch_and_pause_blocks_the_next_call(): void
    {
        $this->publish();
        $this->publish('hd-sang-so');
        $level = DB::transactionLevel();
        Http::fake(function () use ($level) {
            $this->assertSame($level, DB::transactionLevel());
            $this->assertSame('busy', app(EmbeddingBatch::class)->run('articles', '1', true)['status']);
            $this->assertFalse(Cache::lock('rag:embedding-batch:gemini', 2)->get());
            app(EmbeddingBudget::class)->pause(true);

            return Http::response($this->vector());
        });
        $run = $this->batch(1, ['--live' => true]);
        $this->assertSame('blocked', $run['status']);
        $this->assertSame(1, $run['created']);
        $this->assertTrue($run['budget']['paused']);
        $this->assertSame(0, $this->batch()['max_requests']);
        $this->assertSame('resumed', $this->batch(0, ['--resume' => true])['status']);
        $this->assertSame(1, $this->batch()['max_requests']);
        Http::assertSentCount(1);
    }

    public function test_pacific_day_and_rolling_minute_cover_queries_and_documents_through_pause_and_cache_clear(): void
    {
        config(['rag.embedding_rpm' => 1, 'rag.embedding_rpd' => 2]);
        $this->publish();
        $this->publish('hd-sang-so');
        Http::fake(['*' => Http::response($this->vector())]);
        $this->assertSame(0, Artisan::call('rag:embed'));
        $this->assertSame('rpm', $this->batch(1, ['--live' => true])['budget']['blocked_by']);
        $this->assertDatabaseCount('embedding_tri_thuc', 0);
        $this->travel(59)->seconds();
        $this->assertSame(1, $this->batch()['budget']['wait_seconds']);
        $this->travel(1)->second();
        $run = $this->batch(1, ['--live' => true]);
        $this->assertSame('daily', $run['budget']['blocked_by']);
        $this->assertSame(1, $run['created']);
        $this->batch(0, ['--pause' => true]);
        Cache::clear();
        $this->assertSame(79140, $this->batch(1, ['--resume' => true])['budget']['wait_seconds']);
        $this->assertSame(1, Artisan::call('rag:embed'));
        Http::assertSentCount(2);
        $this->travel(79140)->seconds();
        $this->assertSame(1, $this->batch(0, ['--live' => true])['created']);
        Http::assertSentCount(3);
    }

    public function test_429_persists_retry_after_and_resume_uses_the_failed_chunk_first(): void
    {
        $this->publish();
        $this->publish('hd-sang-so');
        $this->publish('faq-dang-xuat');
        Http::fakeSequence()->push($this->vector())->push('body-not-public', 429, ['Retry-After' => '180'])
            ->push($this->vector())->push($this->vector());
        $run = $this->batch(1, ['--live' => true]);
        $this->assertSame('interrupted', $run['status']);
        $this->assertSame(1, $run['created']);
        $this->assertSame(429, $run['error']['http_status']);
        $this->assertSame(180, $run['budget']['wait_seconds']);
        $this->assertSame(2, $run['budget']['used_day']);
        $this->travel(179)->seconds();
        $this->assertSame('blocked', $this->batch(1, ['--resume' => true])['status']);
        $this->assertSame(1, $this->batch(1, ['--live' => true])['budget']['wait_seconds']);
        Http::assertSentCount(2);
        $this->travel(1)->second();
        $resumed = $this->batch(0, ['--live' => true]);
        $this->assertSame($run['error']['code'], $resumed['results'][0]['code']);
        $this->assertSame(2, $resumed['created']);
        $this->assertSame(0, $resumed['budget']['consecutive_failures']);
        Http::assertSentCount(4);
    }

    public function test_three_retryable_failures_halt_until_manual_resume_after_the_cooldown(): void
    {
        $this->publish();
        Http::fakeSequence()->pushStatus(503)->pushStatus(503)->pushStatus(503)->push($this->vector());
        foreach ([30, 60, 120] as $wait) {
            $run = $this->batch(1, ['--live' => true]);
            $this->assertSame($wait, $run['budget']['wait_seconds']);
            $this->assertSame($wait === 120, $run['budget']['paused']);
            if ($wait === 120) {
                $this->assertTrue($this->batch(1, ['--resume' => true])['budget']['paused']);
            }
            $this->travel($wait)->seconds();
        }
        $this->assertTrue($this->batch(1, ['--live' => true])['budget']['paused']);
        $this->batch(0, ['--resume' => true]);
        $this->assertSame(1, $this->batch(0, ['--live' => true])['created']);
        Http::assertSentCount(4);
    }

    public function test_nonretryable_http_error_pauses_queries_too_and_never_persists_raw_body(): void
    {
        $this->publish();
        Http::fakeSequence()->push('body-not-public', 403);
        $run = $this->batch(1, ['--live' => true]);
        $this->assertTrue($run['budget']['paused']);
        $this->assertSame('http_403', $run['budget']['last_error']);
        $this->assertStringNotContainsString('body-not-public', json_encode(DB::table('han_muc_embedding')->first()));
        try {
            app(EmbeddingProvider::class)->embedQuery('Lên dốc nặng chân');
            $this->fail('Phải chặn cả truy vấn khác khi đang tạm dừng.');
        } catch (EmbeddingException $e) {
            $this->assertSame('paused', $e->blockedBy);
        }
        Http::assertSentCount(1);
    }

    public function test_revocation_while_waiting_drops_the_response_and_does_not_continue(): void
    {
        $source = $this->publish();
        $this->publish('hd-sang-so');
        Http::fake(function () use ($source) {
            app(KnowledgeReview::class)->decide($this->admin, (string) $source->id, $source->dau_noi_dung, false);

            return Http::response($this->vector());
        });
        $this->assertSame('changed', $this->batch(1, ['--live' => true])['status']);
        $this->assertDatabaseCount('embedding_tri_thuc', 0);
        $this->assertSame(1, $this->batch()['budget']['used_day']);
        Http::assertSentCount(1);
    }

    public function test_retry_after_http_date_and_lowering_limits_cannot_shorten_the_wait(): void
    {
        $this->publish();
        Http::fakeSequence()->push($this->vector())->push($this->vector())
            ->push('body-not-public', 503, ['Retry-After' => now('UTC')->addMinutes(8)->format(DATE_RFC7231)]);
        $provider = app(EmbeddingProvider::class);
        $provider->embedQuery('Nên chọn cỡ xe nào?');
        $this->travel(10)->seconds();
        $provider->embedQuery('Chọn lốp xe đi học');
        $this->travel(10)->seconds();
        $run = $this->batch(1, ['--live' => true]);
        $this->assertSame(460, $run['budget']['wait_seconds']);
        config(['rag.embedding_rpd' => 1]);
        $this->assertSame(79180, $this->batch()['budget']['wait_seconds']);
        $this->travel(79161)->seconds();
        $this->assertSame(19, $this->batch(1, ['--live' => true])['budget']['wait_seconds']);
        Http::assertSentCount(3);
    }

    public function test_invalid_vector_pauses_and_input_rejected_before_http_is_free(): void
    {
        Http::fakeSequence()->push(['embedding' => ['values' => [2, 3]]]);
        try {
            app(EmbeddingProvider::class)->embedQuery('Đơn hàng của tôi ở đâu?');
            $this->fail('Phải chặn câu hỏi riêng tư.');
        } catch (\InvalidArgumentException) {
            $this->assertSame(0, $this->batch()['budget']['used_day']);
        }
        $this->publish();
        $run = $this->batch(1, ['--live' => true]);
        $this->assertSame('invalid_response', $run['budget']['last_error']);
        $this->assertTrue($run['budget']['paused']);
        $this->assertNull(EmbeddingTriThuc::sole()->vec);
        $this->assertSame(1, $run['budget']['used_day']);
        Http::assertSentCount(1);
    }

    public function test_budget_lost_after_selection_releases_claim_without_marking_a_provider_failure(): void
    {
        $source = $this->publish();
        $chunk = $source->chunks()->sole();
        Http::fake();
        app(EmbeddingBudget::class)->pause(true);
        try {
            app(EmbeddingStore::class)->index($chunk->id, $source->dau_noi_dung);
            $this->fail('Phải từ chối khi tiến trình khác đã yêu cầu dừng.');
        } catch (EmbeddingException $error) {
            $this->assertSame('paused', $error->blockedBy);
        }
        $this->assertSame(['chua_tao' => 1], $this->batch()['inventory_before']);
        $this->assertSame(0, $this->batch()['budget']['used_day']);
        Http::assertNothingSent();
    }

    public function test_killed_batch_retries_only_the_abandoned_chunk_after_lease_expiry(): void
    {
        $this->publish();
        $this->publish('hd-sang-so');
        Http::fake(['*' => Http::response($this->vector())]);
        $this->assertSame(2, $this->batch(0, ['--live' => true])['created']);
        $abandoned = EmbeddingTriThuc::orderBy('id')->first();
        $abandoned->forceFill([
            'vec' => null, 'ma_luot' => fake()->uuid(), 'trang_thai' => 'dang_xu_ly',
        ])->save();
        $this->travel(119)->seconds();
        $this->assertSame('waiting', $this->batch(1, ['--live' => true])['status']);
        Http::assertSentCount(2);
        $this->travel(1)->second();
        $report = $this->batch(0, ['--live' => true]);
        $this->assertSame(1, $report['created']);
        $this->assertSame('can_tao_lai', $report['plan'][0]['state']);
        $this->assertSame('san_sang', $abandoned->refresh()->trang_thai);
        $this->assertSame('up_to_date', $this->batch(0, ['--live' => true])['status']);
        Http::assertSentCount(3);
    }

    public function test_hybrid_preview_estimates_the_whole_run_without_spending_or_moving_limits(): void
    {
        config(['rag.embedding_rpm' => 2, 'rag.embedding_rpd' => 4]);
        $budget = app(EmbeddingBudget::class);
        $now = now('UTC');
        $budget->request(fn () => [1]);
        $this->travel(15)->seconds();
        $budget->request(fn () => [1]);
        $before = $budget->status();
        $this->assertSame($now->copy()->addMinute()->toIso8601String(), $budget->earliestStart(1));
        $this->assertSame($now->copy()->addHours(22)->toIso8601String(), $budget->earliestStart(3));
        $this->assertSame($now->copy()->addHours(22)->toIso8601String(), $budget->earliestStart(4));
        $this->assertNull($budget->earliestStart(5));
        $this->assertSame($before, $budget->status());
        $budget->pause(true);
        $this->assertNull($budget->earliestStart(1));
        $this->assertSame(now('UTC')->toIso8601String(), $budget->earliestStart(0));
        Http::assertNothingSent();
    }
}
