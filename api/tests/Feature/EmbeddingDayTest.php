<?php

namespace Tests\Feature;

use App\Services\Rag\EmbeddingBudget;
use App\Services\Rag\EmbeddingException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class EmbeddingDayTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['rag.embedding_rpd' => 2, 'rag.embedding_rpm' => 10]);
    }

    public static function days(): array
    {
        return [
            'winter' => ['2026-12-30 08:00:00', 24, '2026-12-31T15:00:00+07:00'],
            'summer' => ['2026-06-20 07:00:00', 24, '2026-06-21T14:00:00+07:00'],
            'short day' => ['2026-03-08 08:00:00', 23, '2026-03-09T14:00:00+07:00'],
            'long day' => ['2026-11-01 07:00:00', 25, '2026-11-02T15:00:00+07:00'],
        ];
    }

    #[DataProvider('days')]
    public function test_midnight_is_pacific_and_works_for_variable_day_lengths(string $start, int $hours, string $reset): void
    {
        $this->travelTo(Carbon::parse($start, 'UTC'));
        $budget = app(EmbeddingBudget::class);
        $budget->request(fn () => [1]);
        $this->assertSame($hours * 3600, $budget->status()['reset_in_seconds']);
        $this->assertSame($reset, $budget->status()['reset_at_vn']);
        $this->assertSame($budget->status()['reset_at_utc'], $budget->earliestStart(2));
        $this->travel($hours * 3600 - 1)->seconds();
        $budget->request(fn () => [1]);
        $this->assertSame('daily', $budget->status()['blocked_by']);
        $this->assertSame(1, $budget->status()['wait_seconds']);
        $this->travel(1)->second();
        $this->assertSame(0, $budget->status()['used_day']);
        $this->assertSame(1, $budget->status()['used_minute']);
        $budget->request(fn () => [1]);
        $this->assertSame(1, $budget->status()['used_day']);
        $this->assertSame(2, $budget->status()['used_minute']);
        Http::assertNothingSent();
    }

    public function test_midnight_does_not_reset_the_minute_or_erase_existing_usage(): void
    {
        $this->travelTo(Carbon::parse('2026-12-30 07:59:50 UTC'));
        config(['rag.embedding_rpm' => 1]);
        $budget = app(EmbeddingBudget::class);
        $t = now()->timestamp;
        DB::table('han_muc_embedding')->insert(['nha_cung_cap' => 'gemini',
            'luot_goi' => json_encode([$t, $t - 100, $t - 86400])]);
        $this->assertSame(2, $budget->status()['used_day']);
        $this->assertSame(60, $budget->status()['wait_seconds']);
        $this->assertSame('2026-12-30T08:00:50+00:00', $budget->earliestStart(2));
        $this->travel(10)->seconds();
        $this->assertSame(2, $budget->status()['remaining_day']);
        $this->assertSame('rpm', $budget->status()['blocked_by']);
        $this->assertSame(50, $budget->status()['wait_seconds']);
        $this->travel(50)->seconds();
        $budget->request(fn () => [1]);
        $this->assertSame([now()->timestamp], json_decode(DB::table('han_muc_embedding')->sole()->luot_goi, true));
    }

    public function test_cooldown_survives_midnight_and_manual_pause(): void
    {
        $this->travelTo(Carbon::parse('2026-12-30 07:59:30 UTC'));
        $budget = app(EmbeddingBudget::class);
        try {
            $budget->request(fn () => throw new EmbeddingException('busy', 429, retryAfterSeconds: 120));
        } catch (EmbeddingException $e) {
            $this->assertSame(429, $e->getCode());
        }
        $this->assertSame('2026-12-30T08:01:30+00:00', $budget->earliestStart(2));
        $budget->pause(true);
        $this->travel(30)->seconds();
        $budget->pause(false);
        $this->assertSame(0, $budget->status()['used_day']);
        $this->assertSame(90, $budget->status()['wait_seconds']);
        $this->assertNull($budget->earliestStart(1));
        $this->travel(90)->seconds();
        $this->assertSame('paused', $budget->status()['blocked_by']);
        $budget->pause(false);
        $this->assertNull($budget->status()['blocked_by']);
    }

    public function test_expired_reservation_neither_calls_http_nor_pauses_healthy_requests(): void
    {
        $budget = app(EmbeddingBudget::class);
        try {
            $budget->request(fn () => $this->fail('Không được gửi.'), hrtime(true) + 100_000_000);
            $this->fail('Cần chặn yêu cầu muộn.');
        } catch (EmbeddingException $e) {
            $this->assertSame('deadline', $e->blockedBy);
        }
        $this->assertSame(0, $budget->status()['used_day']);
        $this->assertNull($budget->status()['blocked_by']);
        $this->assertNull($budget->status()['last_error']);
    }
}
