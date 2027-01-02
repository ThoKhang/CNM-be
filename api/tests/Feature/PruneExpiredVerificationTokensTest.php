<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VerificationToken;
use App\Services\VerificationTokenService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class PruneExpiredVerificationTokensTest extends TestCase
{
    use DatabaseTransactions;

    private const COMMAND = 'auth:prune-expired-verification-tokens';

    private function seedTokens(): void
    {
        $this->freezeSecond();

        foreach ([VerificationTokenService::EMAIL, VerificationTokenService::PASSWORD] as $purpose) {
            $user = User::factory()->create();
            foreach ([-1, 0, 1, 60] as $seconds) {
                $token = new VerificationToken([
                    'loai_xac_thuc' => $purpose,
                    'ma_token_bam' => hash('sha256', random_bytes(32)),
                    'thoi_gian_het_han' => now()->addSeconds($seconds),
                ]);
                $token->ngay_tao = now()->subMinutes(2);
                if (in_array($seconds, [-1, 60], true)) {
                    $token->thoi_gian_su_dung = now()->subMinute();
                }
                $user->verificationTokens()->save($token);
            }
        }
    }

    private function runCommand(int $expectedCount, bool $dryRun = false): void
    {
        $this->assertSame(0, Artisan::call(self::COMMAND, ['--dry-run' => $dryRun]));
        $this->assertSame((string) $expectedCount, trim(Artisan::output()));
    }

    public function test_prunes_both_purposes_at_or_after_expiry_and_preserves_all_unexpired_rows(): void
    {
        $this->seedTokens();
        $unexpired = VerificationToken::where('thoi_gian_het_han', '>', now())->get();
        $this->assertCount(4, $unexpired);

        $this->runCommand(4);
        $this->assertDatabaseCount('ma_xac_thuc', 4);
        foreach ($unexpired as $token) {
            $this->assertDatabaseHas('ma_xac_thuc', $token->getAttributes());
        }

        $this->runCommand(0);
    }

    public function test_dry_run_only_counts_expired_tokens(): void
    {
        $this->seedTokens();
        $before = VerificationToken::all();

        $this->runCommand(4, dryRun: true);
        $this->assertDatabaseCount('ma_xac_thuc', $before->count());
        foreach ($before as $token) {
            $this->assertDatabaseHas('ma_xac_thuc', $token->getAttributes());
        }
    }

    public function test_pruning_is_scheduled_hourly_without_overlapping(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->sole(fn ($event) => str_contains($event->command, self::COMMAND));

        $this->assertSame('0 * * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);
        $this->assertStringNotContainsString('--dry-run', $event->command);
    }
}
