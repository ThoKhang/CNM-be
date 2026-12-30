<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Chat\Evaluation\EmbeddingPilot;
use App\Services\Chat\Evaluation\EmbeddingScores;
use App\Services\Rag\EmbeddingException;
use App\Services\Rag\EmbeddingStore;
use App\Services\Rag\EmbeddingVector;
use App\Services\Rag\KnowledgeReview;
use App\Services\Rag\SourceImporter;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

final class EmbeddingPilotTest extends TestCase
{
    use DatabaseTransactions;

    private array $set;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Sleep::fake();
        $this->travelTo(Carbon::parse('2026-12-30 01:00:00 UTC'));
        config(['rag.enabled' => true, 'rag.gemini_key' => 'credential-for-test-only', 'rag.embedding_rpm' => 40]);
        $this->set = json_decode(file_get_contents(resource_path('evaluation/4c2.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    protected function tearDown(): void
    {
        Sleep::fake(false);
        parent::tearDown();
    }

    private function publish(): array
    {
        $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        foreach ($this->set['documents'] as $code => $digest) {
            $source = app(SourceImporter::class)->stage($code);
            $this->assertSame($digest, $source->dau_noi_dung);
            app(KnowledgeReview::class)->decide($admin, (string) $source->id, $digest, true);
        }

        return [$admin, $source];
    }

    private function pilot(int $exit, array $options = []): array
    {
        $actual = Artisan::call('rag:embedding-pilot', ['--json' => true] + $options);
        $output = Artisan::output();
        $this->assertStringNotContainsString('credential-for-test-only', $output);
        $this->assertStringNotContainsString('secret-error-body', $output);
        $this->assertStringNotContainsString('"values"', $output);
        $this->assertSame($exit, $actual, substr($output, 0, 400));

        return json_decode($output, true, flags: JSON_THROW_ON_ERROR);
    }

    private function vector(int $i = 0, int $value = 1): array
    {
        return array_replace(array_fill(0, 1536, 0), [$i => $value]);
    }

    public function test_cosine_normalizes_magnitudes_and_ties_do_not_favour_the_target(): void
    {
        $x = $this->vector(0, 7);
        $this->assertSame(1.0, EmbeddingVector::cosine($x, $this->vector(0, 2)));
        $this->assertSame(-1.0, EmbeddingVector::cosine($x, $this->vector(0, -2)));
        $this->assertSame(0.0, EmbeddingVector::cosine($x, $this->vector(1)));
        $rank = EmbeddingScores::rank($x, ['b' => $x, 'a' => $x, 'c' => $this->vector(1)], 'b');
        $this->assertSame(['a', 'b', 'c'], array_keys($rank['top3']));
        $this->assertSame(2, $rank['rank']);
        $this->assertSame(0.0, $rank['gap']);
        $this->expectException(EmbeddingException::class);
        EmbeddingVector::cosine($x, $this->vector(1, 0));
    }

    public function test_preview_verifies_public_sample_without_credentials_or_writes(): void
    {
        Http::fake();
        $this->publish();
        config(['rag.enabled' => false, 'rag.gemini_key' => null]);
        $preview = $this->pilot(0);
        $this->assertSame('preview', $preview['status']);
        $this->assertSame(EmbeddingPilot::FINGERPRINT, $preview['sha256']);
        $this->assertSame(36, $preview['max_requests']);
        $this->assertSame(8, $preview['missing_vectors']);
        $this->assertSame(0, $preview['attempts']);
        $this->assertSame(28, count(array_unique(array_column($this->set['questions'], 'question'))));
        $older = json_decode(file_get_contents(resource_path('evaluation/32c.json')), true);
        $digests = array_column($older['retrieval'], 'dau_bai', 'code');
        $counts = array_count_values(array_column(array_filter($this->set['questions'], fn ($q) => $q['code'] !== null), 'code'));
        foreach ($this->set['documents'] as $code => $digest) {
            $this->assertSame($digests[$code], $digest);
            $this->assertSame(3, $counts[$code]);
        }
        $this->pilot(2, ['--live' => true]);
        $this->assertDatabaseCount('embedding_tri_thuc', 0);
        Http::assertNothingSent();
    }

    public function test_guardrails_block_partial_corpus_changed_digest_invalid_case_and_concurrent_job(): void
    {
        Http::fake();
        $this->pilot(2, ['--live' => true]);
        $this->pilot(2, ['--live' => true, '--from' => 'P99']);
        [, $source] = $this->publish();
        $this->assertFalse(app(EmbeddingStore::class)->index($source->chunks()->sole()->id, str_repeat('0', 64)));
        $lock = Cache::lock('rag:embedding-pilot:4c2', 60);
        $this->assertTrue($lock->get());
        try {
            $this->assertStringContainsString('đang chạy', $this->pilot(2, ['--live' => true])['reason']);
            $this->assertFalse(Cache::lock('rag:embedding-pilot:4c2', 60)->get());
        } finally {
            $lock->release();
        }
        $this->travel(2)->years();
        $this->pilot(2, ['--live' => true]);
        Http::assertNothingSent();
        $this->assertDatabaseCount('embedding_tri_thuc', 0);
    }

    public function test_full_run_measures_both_rankings_excludes_negatives_and_reuses_documents(): void
    {
        $this->publish();
        $counter = 0;
        $questions = array_column($this->set['questions'], 'code', 'question');
        $ids = array_flip(array_keys($this->set['documents']));
        Http::fake(function (Request $req) use (&$counter, $questions, $ids) {
            $input = $req['content']['parts'][0]['text'];
            if (str_starts_with($input, 'title: ')) {
                $index = $counter++;
            } else {
                $text = str_replace('task: question answering | query: ', '', $input);
                $this->assertArrayHasKey($text, $questions);
                $index = $ids[$questions[$text]] ?? 9;
            }

            return Http::response(['embedding' => ['values' => $this->vector($index)]]);
        });
        $report = $this->pilot(0, ['--live' => true]);
        Http::assertSentCount(36);
        $this->assertSame(8, $counter);
        $this->assertSame('complete', $report['status']);
        $this->assertSame(28, $report['summary']['query_embedding_ms']['n']);
        $this->assertSame(24, $report['summary']['gemini']['hit1']);
        $this->assertSame(4, $report['summary']['outside_sample']);
        $this->assertNull($report['results'][27]['gemini']['rank']);
        $this->assertCount(3, $report['results'][0]['local_cosine']['top3']);
        $this->assertSame(28, $this->pilot(0)['max_requests']);
        $partial = $this->pilot(1, ['--live' => true, '--from' => 'P28']);
        $this->assertSame('partial', $partial['status']);
        $this->assertSame(1, $partial['attempts']);
        $this->assertNull($partial['summary']['gemini']['mrr']);
        $this->assertSame(0, $partial['summary']['document_index_ms']['n']);
        Http::assertSentCount(37);
        $this->assertDatabaseCount('embedding_tri_thuc', 8);
    }

    public function test_quota_error_stops_immediately_and_resume_skips_ready_documents(): void
    {
        $this->publish();
        $response = ['embedding' => ['values' => $this->vector()]];
        Http::fakeSequence()->push($response)->push('secret-error-body', 429, ['Retry-After' => '55'])->whenEmpty(Http::response($response));
        $report = $this->pilot(1, ['--live' => true]);
        $this->assertSame('interrupted', $report['status']);
        $this->assertSame(['step' => 'hd-sang-so', 'http_status' => 429, 'retryable' => true, 'retry_after_seconds' => 55], $report['error']);
        $this->assertSame(0, $report['summary']['questions']);
        Http::assertSentCount(2);
        $this->assertSame(7, $this->pilot(0)['missing_vectors']);
        $this->travel(60)->seconds();
        $this->assertSame(8, $this->pilot(1, ['--live' => true, '--from' => 'P28'])['attempts']);
        Http::assertSentCount(10);
    }

    public function test_revocation_during_query_invalidates_the_report(): void
    {
        [$admin, $source] = $this->publish();
        Http::fake(function (Request $req) use ($admin, $source) {
            if (str_starts_with($req['content']['parts'][0]['text'], 'task:')) {
                app(KnowledgeReview::class)->decide($admin, (string) $source->id, $source->dau_noi_dung, false);
            }

            return Http::response(['embedding' => ['values' => $this->vector()]]);
        });
        $report = $this->pilot(2, ['--live' => true, '--from' => 'P28']);
        $this->assertSame('invalid', $report['status']);
        $this->assertStringContainsString($source->ma_nguon, $report['reason']);
        $this->assertArrayNotHasKey('results', $report);
        Http::assertSentCount(9);
    }

    public function test_a_locally_blocked_question_is_not_counted_as_an_http_attempt(): void
    {
        $this->publish();
        config(['rag.embedding_rpd' => 9]);
        Http::fake(['*' => Http::response(['embedding' => ['values' => $this->vector()]])]);
        $report = $this->pilot(1, ['--live' => true]);
        $this->assertSame('P02', $report['error']['step']);
        $this->assertSame('daily', $report['error']['blocked_by']);
        $this->assertSame(9, $report['attempts']);
        $this->assertSame(9, $report['budget_after']['used_day']);
        $this->assertSame(1, $report['summary']['questions']);
        Http::assertSentCount(9);
    }

    public function test_interruption_does_not_treat_one_answer_as_a_complete_run(): void
    {
        $this->publish();
        $sequence = Http::fakeSequence();
        for ($i = 0; $i < 9; $i++) {
            $sequence->push(['embedding' => ['values' => $this->vector()]]);
        }
        $sequence->push('secret-error-body', 503);
        $report = $this->pilot(1, ['--live' => true]);
        $this->assertSame('interrupted', $report['status']);
        $this->assertSame('P02', $report['error']['step']);
        $this->assertSame(1, $report['summary']['positive']);
        $this->assertSame(1, $report['summary']['query_embedding_ms']['n']);
        $this->assertSame(27, $this->pilot(0, ['--from' => 'P02'])['max_requests']);
        Http::assertSentCount(10);
    }
}
