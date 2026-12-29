<?php

namespace Tests\Feature;

use App\Jobs\SendMailEvent;
use App\Mail\ResetPasswordMail;
use App\Mail\VerifyEmail;
use App\Models\MailEvent;
use App\Models\User;
use App\Services\VerificationTokenService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Tests\TestCase;

class AccountMailEventTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
        $this->assertStringStartsWith('shop_test@', DB::scalar('SELECT CURRENT_USER()'));
        $this->freezeSecond();
        Queue::fake();
    }

    public function test_rollback_discards_token_event_and_job_together(): void
    {
        Mail::fake();
        $user = User::factory()->unverified()->create();
        DB::beginTransaction();
        app(VerificationTokenService::class)->sendEmailVerification($user->email);
        $id = $user->verificationTokens()->sole()->getKey();
        $this->assertDatabaseHas('su_kien_gui_mail', ['ma_su_kien' => 'xac_thuc_email:'.$id]);
        Queue::assertNothingPushed();
        DB::rollBack();

        $this->assertDatabaseMissing('ma_xac_thuc', ['ma_ban_ghi' => $id]);
        $this->assertDatabaseMissing('su_kien_gui_mail', ['ma_su_kien' => 'xac_thuc_email:'.$id]);
        Queue::assertNothingPushed();
        Mail::assertNothingSent();
    }

    public static function accountFlows(): array
    {
        return [
            ['register', 'xac_thuc_email', VerifyEmail::class],
            ['resend', 'xac_thuc_email', VerifyEmail::class],
            ['forgot-password', 'dat_lai_mat_khau', ResetPasswordMail::class],
        ];
    }

    #[DataProvider('accountFlows')]
    public function test_one_job_per_issue_and_no_secrets_in_event_job_or_history(string $path, string $type, string $class): void
    {
        Mail::fake();
        $email = 'account.mail@example.test';
        $body = ['email' => $email];
        if ($path === 'register') {
            $body += ['ho_ten' => 'Minh Huy', 'ten_dang_nhap' => 'account.mail', 'mat_khau' => 'Example!123'];
        } else {
            User::factory()->unverified()->create($body);
        }
        $this->postJson('/api/v1/auth/'.$path, $body)->assertSuccessful();
        $user = User::where('email', $email)->sole();
        $record = $user->verificationTokens()->sole();
        $event = MailEvent::where('ma_nguoi_nhan', $user->getKey())->sole();
        $this->assertSame($type.':'.$record->getKey(), $event->getKey());
        $this->assertSame($type, $event->loai_su_kien);
        $this->assertSame(['ma_ban_ghi' => $record->getKey()], $event->du_lieu_an_toan);
        $job = Queue::pushed(SendMailEvent::class)->sole();
        $this->assertSame($event->getKey(), $job->maSuKien);
        $this->assertSame(1, $job->lanThu);
        Mail::assertNothingSent();

        $this->app->call([$job, 'handle']);
        $this->app->call([$job, 'handle']);
        Mail::assertSentCount(1);
        $mail = Mail::sent($class)->sole();
        $this->assertTrue($mail->hasTo($email));
        $this->assertSame(hash('sha256', $mail->token), $record->ma_token_bam);
        $this->assertSame(MailEvent::THANH_CONG, $event->refresh()->trang_thai);
        $history = DB::table('lich_su_gui_mail')->where('ma_su_kien', $job->maSuKien)->sole();
        $this->assertSame('thanh_cong', $history->trang_thai_gui);
        $stored = serialize($job).json_encode([$event->getRawOriginal(), $history], JSON_THROW_ON_ERROR);
        foreach ([$mail->token, '?token=', 'Example!123', $user->mat_khau] as $secret) {
            $this->assertFalse(str_contains($stored, $secret));
        }
    }

    public static function invalidDeliveries(): array
    {
        return [
            ['deleted'], ['used'], ['expired'], ['replaced'], ['wrong-owner'], ['wrong-purpose'],
            ['wrong-hash'], ['locked'], ['changed-email'], ['log'], ['failover'], ['log-url'],
        ];
    }

    #[DataProvider('invalidDeliveries')]
    public function test_invalid_delivery_stops_permanently_without_sending(string $case): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $tokens = app(VerificationTokenService::class);
        $tokens->sendPasswordReset($user->email);
        $record = $user->verificationTokens()->sole();
        $job = Queue::pushed(SendMailEvent::class)->sole();
        match ($case) {
            'deleted' => $record->delete(),
            'used' => $record->forceFill(['thoi_gian_su_dung' => now()])->save(),
            'expired' => $this->travel(15)->minutes(),
            'replaced' => $this->travel(60)->seconds(fn () => $tokens->sendPasswordReset($user->email)),
            'wrong-owner' => $record->user()->associate(User::factory()->create())->save(),
            'wrong-purpose' => $record->update(['loai_xac_thuc' => 'xac_thuc_email']),
            'wrong-hash' => $record->update(['ma_token_bam' => hash('sha256', random_bytes(32))]),
            'locked' => $user->forceFill(['trang_thai_hoat_dong' => false])->save(),
            'changed-email' => $user->update(['email' => 'changed@example.test']),
            'log', 'failover' => config(['mail.default' => $case]),
            'log-url' => config(['mail.default' => 'smtp', 'mail.mailers.smtp.url' => 'log://localhost']),
        };
        $this->app->call([$job, 'handle']);
        Mail::assertNothingSent();
        $event = MailEvent::findOrFail($job->maSuKien);
        $this->assertSame(MailEvent::THAT_BAI_VINH_VIEN, $event->trang_thai);
        $this->assertNull($event->thu_lai_luc);
        $this->assertDatabaseHas('lich_su_gui_mail', [
            'ma_su_kien' => $job->maSuKien, 'lan_thu' => 1, 'trang_thai_gui' => 'that_bai',
        ]);
        Queue::assertPushed(SendMailEvent::class, $case === 'replaced' ? 2 : 1);
    }

    public function test_temporary_failure_retries_the_same_link_without_extending_expiry(): void
    {
        $user = User::factory()->unverified()->create();
        app(VerificationTokenService::class)->sendEmailVerification($user->email);
        $record = $user->verificationTokens()->sole();
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())->method('send')->willThrowException(new TransportException('SMTP 451', 451));
        Mail::mailer()->setSymfonyTransport($transport);
        $this->app->call([Queue::pushed(SendMailEvent::class)->sole(), 'handle']);
        Queue::assertPushed(SendMailEvent::class, 2);
        $job = Queue::pushed(SendMailEvent::class)->last();
        $this->assertSame(2, $job->lanThu);

        Mail::fake();
        $this->travel(60)->seconds();
        $this->app->call([$job, 'handle']);
        $mail = Mail::sent(VerifyEmail::class)->sole();
        $this->assertSame($record->ma_token_bam, hash('sha256', $mail->token));
        $this->assertTrue($record->thoi_gian_het_han->equalTo($record->fresh()->thoi_gian_het_han));
        $this->postJson('/api/v1/auth/verify', ['token' => $mail->token])->assertOk();
    }
}
