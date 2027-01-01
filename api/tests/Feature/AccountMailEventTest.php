<?php

namespace Tests\Feature;

use App\Jobs\SendMailEvent;
use App\Mail\ResetPasswordMail;
use App\Mail\VerifyEmail;
use App\Models\MailEvent;
use App\Models\User;
use App\Services\VerificationTokenService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Tests\TestCase;

class AccountMailEventTest extends TestCase
{
    use DatabaseTransactions;

    private string $queue;

    private array $logs = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
        $this->assertStringStartsWith('shop_test@', DB::scalar('SELECT CURRENT_USER()'));
        $this->freezeSecond();
        $this->queue = 'account-mail-'.Str::uuid();
        config(['queue.default' => 'database', 'queue.connections.database.queue' => $this->queue]);
        Event::listen(MessageLogged::class, function (MessageLogged $entry): void {
            $this->logs[] = [$entry->message, $entry->context];
        });
    }

    private function pendingJob(string $key, int $attempt = 1): string
    {
        $payload = DB::table('jobs')->where('queue', $this->queue)->sole()->payload;
        $data = json_decode($payload, true, flags: JSON_THROW_ON_ERROR)['data'];
        $this->assertSame(SendMailEvent::class, $data['commandName']);
        $this->assertTrue(str_contains($data['command'], serialize('maSuKien').serialize($key)));
        $this->assertTrue(str_contains($data['command'], serialize('lanThu').serialize($attempt)));

        return $payload;
    }

    private function workOnce(): void
    {
        $this->artisan('queue:work', [
            'connection' => 'database', '--queue' => $this->queue, '--once' => true, '--sleep' => 0,
        ])->assertSuccessful();
    }

    private function assertQueueEmpty(): void
    {
        $this->assertDatabaseMissing('jobs', ['queue' => $this->queue]);
        $this->assertDatabaseMissing('failed_jobs', ['queue' => $this->queue]);
    }

    public function test_rollback_discards_token_event_and_job_together(): void
    {
        Mail::fake();
        $user = User::factory()->unverified()->create();
        DB::beginTransaction();
        app(VerificationTokenService::class)->sendEmailVerification($user->email);
        $id = $user->verificationTokens()->sole()->getKey();
        $this->assertDatabaseHas('su_kien_gui_mail', ['ma_su_kien' => 'xac_thuc_email:'.$id]);
        $this->assertQueueEmpty();
        DB::rollBack();

        $this->assertDatabaseMissing('ma_xac_thuc', ['ma_ban_ghi' => $id]);
        $this->assertDatabaseMissing('su_kien_gui_mail', ['ma_su_kien' => 'xac_thuc_email:'.$id]);
        $this->assertQueueEmpty();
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

    private function issueViaApi(string $path): User
    {
        Mail::fake();
        $email = 'account.mail@example.test';
        $body = ['email' => $email];
        if ($path === 'register') {
            $body += ['ho_ten' => 'Minh Huy', 'ten_dang_nhap' => 'account.mail', 'mat_khau' => 'Example!123'];
        } else {
            User::factory()->unverified()->create($body);
        }
        $this->postJson('/api/v1/auth/'.$path, $body)->assertStatus($path === 'register' ? 201 : 200);
        Mail::assertNothingSent();

        return User::where('email', $email)->sole();
    }

    #[DataProvider('accountFlows')]
    public function test_one_job_per_issue_and_no_secrets_in_event_job_or_history(string $path, string $type, string $class): void
    {
        $user = $this->issueViaApi($path);
        $record = $user->verificationTokens()->sole();
        $event = MailEvent::where('ma_nguoi_nhan', $user->getKey())->sole();
        $this->assertSame($type.':'.$record->getKey(), $event->getKey());
        $this->assertSame($type, $event->loai_su_kien);
        $this->assertSame(['ma_ban_ghi' => $record->getKey()], $event->du_lieu_an_toan);
        $this->assertSame(MailEvent::CHO_XU_LY, $event->trang_thai);
        $this->assertSame(0, $event->so_lan_thu);
        $payload = $this->pendingJob($event->getKey());
        $this->assertDatabaseMissing('lich_su_gui_mail', ['ma_su_kien' => $event->getKey()]);
        $pending = $event->getRawOriginal();

        $this->workOnce();
        $this->assertQueueEmpty();
        $this->assertSame(MailEvent::THANH_CONG, $event->refresh()->trang_thai);

        // Phát lại đúng lượt đã thành công để kiểm tra chặn gửi trùng.
        SendMailEvent::dispatch($event->getKey(), 1);
        $this->pendingJob($event->getKey());
        $this->workOnce();
        $this->assertQueueEmpty();
        Mail::assertSentCount(1);
        $mail = Mail::sent($class)->sole();
        $this->assertTrue($mail->hasTo($user->email));
        $this->assertSame(hash('sha256', $mail->token), $record->ma_token_bam);
        $this->assertSame(MailEvent::THANH_CONG, $event->refresh()->trang_thai);
        $this->assertSame(1, $event->so_lan_thu);
        $history = DB::table('lich_su_gui_mail')->where('ma_su_kien', $event->getKey())->sole();
        $this->assertSame(1, $history->lan_thu);
        $this->assertSame($type, $history->loai_mau_mail);
        $this->assertSame('thanh_cong', $history->trang_thai_gui);
        $stored = $payload.json_encode([$pending, $event->getRawOriginal(), $history], JSON_THROW_ON_ERROR);
        foreach ([$mail->token, '?token=', 'Example!123', $user->mat_khau] as $secret) {
            $this->assertFalse(str_contains($stored, $secret));
        }
    }

    #[DataProvider('accountFlows')]
    public function test_failed_job_does_not_expose_the_link_or_token(string $path, string $type, string $class): void
    {
        $user = $this->issueViaApi($path);
        $id = $user->verificationTokens()->sole()->getKey();
        $raw = app(VerificationTokenService::class)->tokenForDelivery($user, $type, $id);
        $this->assertNotNull($raw);
        $payload = $this->pendingJob($type.':'.$id);

        // Lỗi worker trước claim để kiểm tra cả payload và exception được Laravel lưu.
        Queue::before(function (JobProcessing $event): void {
            $event->job->fail(new RuntimeException('Worker dừng trước khi nhận lượt.'));
        });
        $this->workOnce();
        Mail::assertNothingSent();
        $failed = DB::table('failed_jobs')->where('queue', $this->queue)->sole();
        $this->assertSame(json_decode($payload, flags: JSON_THROW_ON_ERROR)->uuid, $failed->uuid);
        $command = json_decode($failed->payload, true, flags: JSON_THROW_ON_ERROR)['data']['command'];
        $this->assertFalse(str_contains($command, $class));
        $stored = $payload.$failed->payload.$failed->exception;
        foreach ([$raw, '?token=', 'Example!123', $user->mat_khau] as $secret) {
            $this->assertFalse(str_contains($stored, $secret));
        }
    }

    public static function invalidDeliveries(): array
    {
        return [
            ['deleted'], ['used'], ['expired'], ['replaced'], ['wrong-owner'], ['wrong-purpose'],
            ['wrong-hash'], ['locked'], ['changed-email'], ['log'], ['failover'], ['log-url'],
            ['verified', true], ['expired', true], ['replaced', true],
        ];
    }

    #[DataProvider('invalidDeliveries')]
    public function test_invalid_delivery_stops_permanently_without_sending(string $case, bool $verification = false): void
    {
        Mail::fake();
        $user = User::factory()->unverified()->create();
        $tokens = app(VerificationTokenService::class);
        $path = $verification ? '/api/v1/auth/resend' : '/api/v1/auth/forgot-password';
        $this->postJson($path, ['email' => $user->email])->assertOk();
        $record = $user->verificationTokens()->sole();
        $key = $record->loai_xac_thuc.':'.$record->getKey();
        $this->pendingJob($key);
        match ($case) {
            'deleted' => $record->delete(),
            'used' => $this->postJson('/api/v1/auth/reset-password', [
                'token' => $tokens->tokenForDelivery($user->refresh(), 'dat_lai_mat_khau', $record->getKey()),
                'mat_khau' => 'Updated!123',
            ])->assertOk(),
            'verified' => $this->postJson('/api/v1/auth/verify', [
                'token' => $tokens->tokenForDelivery($user->refresh(), 'xac_thuc_email', $record->getKey()),
            ])->assertOk(),
            'expired' => $this->travel($verification ? 60 : 15)->minutes(),
            'replaced' => $this->travel(60)->seconds(),
            'wrong-owner' => $record->user()->associate(User::factory()->create())->save(),
            'wrong-purpose' => $record->update(['loai_xac_thuc' => 'xac_thuc_email']),
            'wrong-hash' => $record->update(['ma_token_bam' => hash('sha256', random_bytes(32))]),
            'locked' => $user->forceFill(['trang_thai_hoat_dong' => false])->save(),
            'changed-email' => $user->update(['email' => 'changed@example.test']),
            'log', 'failover' => config(['mail.default' => $case]),
            'log-url' => config(['mail.default' => 'smtp', 'mail.mailers.smtp.url' => 'log://localhost']),
        };
        if ($case === 'replaced') {
            $this->postJson($path, ['email' => $user->email])->assertOk();
            $this->assertModelMissing($record);
        }
        $this->workOnce();
        Mail::assertNothingSent();
        $event = MailEvent::findOrFail($key);
        $this->assertSame(MailEvent::THAT_BAI_VINH_VIEN, $event->trang_thai);
        $this->assertSame(1, $event->so_lan_thu);
        $this->assertNull($event->thu_lai_luc);
        $history = DB::table('lich_su_gui_mail')->where('ma_su_kien', $key)->sole();
        $this->assertSame(1, $history->lan_thu);
        $this->assertSame('that_bai', $history->trang_thai_gui);
        if ($case === 'replaced') {
            $new = $user->verificationTokens()->sole();
            $this->pendingJob($new->loai_xac_thuc.':'.$new->getKey());
            $this->workOnce();
            Mail::assertSentCount(1);
            $mail = Mail::sent($verification ? VerifyEmail::class : ResetPasswordMail::class)->sole();
            $this->assertSame($new->ma_token_bam, hash('sha256', $mail->token));
        }
        $this->assertQueueEmpty();
    }

    public static function smtpUrls(): array
    {
        return [
            'empty' => ['', 'smtp.example.test', 2525, false],
            'spaces' => ['   ', 'smtp.example.test', 2525, false],
            'smtp' => ['smtp://relay.example.test:587', 'relay.example.test', 587, false],
            'smtps' => ['smtps://relay.example.test:465', 'relay.example.test', 465, true],
        ];
    }

    #[DataProvider('smtpUrls')]
    public function test_laravel_resolves_smtp_before_sending_account_mail(string $url, string $host, int $port, bool $tls): void
    {
        $previous = $_SERVER['MAIL_URL'] ?? null;
        try {
            $_SERVER['MAIL_URL'] = $url;
            $smtp = (require config_path('mail.php'))['mailers']['smtp'];
        } finally {
            if ($previous === null) {
                unset($_SERVER['MAIL_URL']);
            } else {
                $_SERVER['MAIL_URL'] = $previous;
            }
        }
        config(['mail.default' => 'smtp', 'mail.mailers.smtp' => array_replace($smtp, [
            'host' => 'smtp.example.test', 'port' => 2525, 'username' => 'test', 'password' => Str::random(24),
        ])]);
        $transport = Mail::mailer()->getSymfonyTransport();
        $this->assertInstanceOf(EsmtpTransport::class, $transport);
        $this->assertSame($host, $transport->getStream()->getHost());
        $this->assertSame($port, $transport->getStream()->getPort());
        $this->assertSame($tls, $transport->getStream()->isTLS());

        $user = $this->issueViaApi('resend');
        $this->workOnce();
        Mail::assertSentCount(1);
        $this->assertTrue(Mail::sent(VerifyEmail::class)->sole()->hasTo($user->email));
        $this->assertQueueEmpty();
    }

    public static function invalidSmtpConfigurations(): array
    {
        return [
            'missing mailer' => [['mail.default' => 'missing']],
            'missing host' => [['mail.mailers.smtp.host' => '']],
            'missing username' => [['mail.mailers.smtp.username' => null]],
            'missing password' => [['mail.mailers.smtp.password' => null]],
            'anonymous sandbox' => [['mail.mailers.smtp.username' => null, 'mail.mailers.smtp.password' => null]],
            'invalid port' => [['mail.mailers.smtp.port' => 0]],
            'invalid sender' => [['mail.from.address' => 'invalid']],
            'invalid scheme' => [['mail.mailers.smtp.scheme' => 'invalid']],
            'missing URL host' => [['mail.mailers.smtp.url' => 'smtp:']],
            'transport override' => [['mail.mailers.smtp.url' => 'smtp://relay.example.test?driver=log']],
            'recipient override' => [['mail.mailers.smtp.url' => 'smtp://relay.example.test?to[address]=other@example.test']],
        ];
    }

    #[DataProvider('invalidSmtpConfigurations')]
    public function test_configuration_errors_stop_before_delivery_and_do_not_leak_secrets(array $overrides): void
    {
        $secret = Str::random(32);
        $user = $this->issueViaApi('forgot-password');
        $event = MailEvent::where('ma_nguoi_nhan', $user->getKey())->sole();
        config($overrides + [
            'mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'sandbox.smtp.mailtrap.io',
            'mail.mailers.smtp.port' => 2525, 'mail.mailers.smtp.username' => 'test',
            'mail.mailers.smtp.password' => $secret, 'mail.mailers.smtp.url' => null,
        ]);
        $this->workOnce();
        Mail::assertNothingSent();
        $this->assertQueueEmpty();
        $this->assertSame(MailEvent::THAT_BAI_VINH_VIEN, $event->refresh()->trang_thai);
        $this->assertSame(1, $event->so_lan_thu);
        $history = DB::table('lich_su_gui_mail')->where('ma_su_kien', $event->getKey())->sole();
        $this->assertSame('Cấu hình gửi thư tài khoản không phù hợp.', $history->thong_bao_loi);
        $stored = json_encode([$event, $history, $this->logs], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        foreach ([$secret, 'smtp://', '?token='] as $sensitive) {
            $this->assertFalse(str_contains($stored, $sensitive));
        }
    }

    public function test_temporary_failure_retries_the_same_link_without_extending_expiry(): void
    {
        $user = User::factory()->unverified()->create();
        app(VerificationTokenService::class)->sendEmailVerification($user->email);
        $record = $user->verificationTokens()->sole();
        $transport = $this->createMock(TransportInterface::class);
        $secret = Str::random(32);
        $error = new TransportException("SMTP 451 smtp://test:$secret@relay.example.test", 451);
        $transport->expects($this->once())->method('send')->willThrowException($error);
        Mail::mailer()->setSymfonyTransport($transport);
        $this->workOnce();
        $key = 'xac_thuc_email:'.$record->getKey();
        $retry = $this->pendingJob($key, 2);

        Mail::fake();
        $this->travel(60)->seconds();
        // Scheduler quét đúng lúc job thử lại đến hạn, trước khi worker nhận lượt.
        $this->artisan('mail:recover-stuck')->assertSuccessful();
        $this->assertSame($retry, $this->pendingJob($key, 2));
        $this->workOnce();
        SendMailEvent::dispatch($key, 2);
        $this->workOnce();
        $this->artisan('mail:recover-stuck')->assertSuccessful();
        $this->assertQueueEmpty();
        Mail::assertSentCount(1);
        $event = MailEvent::findOrFail($key);
        $this->assertSame(MailEvent::THANH_CONG, $event->trang_thai);
        $this->assertSame(2, $event->so_lan_thu);
        $history = DB::table('lich_su_gui_mail')->where('ma_su_kien', $key)->orderBy('lan_thu')->get();
        $this->assertSame([1 => 'that_bai', 2 => 'thanh_cong'], $history->pluck('trang_thai_gui', 'lan_thu')->all());
        $stored = $retry.json_encode([$event, $history, $this->logs], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $this->assertFalse(str_contains($stored, $secret));
        $this->assertFalse(str_contains($stored, 'smtp://'));
        $mail = Mail::sent(VerifyEmail::class)->sole();
        $this->assertSame($record->ma_token_bam, hash('sha256', $mail->token));
        $this->assertTrue($record->thoi_gian_het_han->equalTo($record->fresh()->thoi_gian_het_han));
        $this->postJson('/api/v1/auth/verify', ['token' => $mail->token])->assertOk();
    }

    public function test_smtp_451_stops_after_three_attempts_including_the_first(): void
    {
        $user = User::factory()->create();
        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertOk();
        $event = MailEvent::where('ma_nguoi_nhan', $user->getKey())->sole();
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->exactly(3))->method('send')->willThrowException(new TransportException('SMTP 451', 451));
        Mail::mailer()->setSymfonyTransport($transport);

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $this->pendingJob($event->getKey(), $attempt);
            $this->workOnce();
            $this->assertSame($attempt, $event->refresh()->so_lan_thu);
            if ($attempt < 3) {
                $this->assertSame(MailEvent::CHO_THU_LAI, $event->trang_thai);
                $this->assertTrue($event->thu_lai_luc->equalTo(now()->addMinute()));
                $this->travel(59)->seconds();
                $this->workOnce();
                $this->assertSame($attempt, $event->refresh()->so_lan_thu);
                $this->travel(1)->second();
            }
        }

        $this->assertSame(MailEvent::THAT_BAI_VINH_VIEN, $event->trang_thai);
        $this->assertNull($event->thu_lai_luc);
        $history = DB::table('lich_su_gui_mail')->where('ma_su_kien', $event->getKey());
        $this->assertSame([1 => 'that_bai', 2 => 'that_bai', 3 => 'that_bai'],
            $history->orderBy('lan_thu')->pluck('trang_thai_gui', 'lan_thu')->all());
        $this->assertQueueEmpty();
    }

    public function test_missing_smtp_reply_after_data_requires_review_without_retry(): void
    {
        $user = User::factory()->unverified()->create();
        $this->postJson('/api/v1/auth/resend', ['email' => $user->email])->assertOk();
        $event = MailEvent::where('ma_nguoi_nhan', $user->getKey())->sole();
        $error = new TransportException('Connection timed out');
        $error->appendDebug("> DATA\n< 354 Go ahead\n> .\n");
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())->method('send')->willThrowException($error);
        Mail::mailer()->setSymfonyTransport($transport);

        $this->workOnce();
        $this->assertSame(MailEvent::CAN_KIEM_TRA, $event->refresh()->trang_thai);
        $this->assertSame(1, $event->so_lan_thu);
        $this->assertNull($event->thu_lai_luc);
        $history = DB::table('lich_su_gui_mail')->where('ma_su_kien', $event->getKey())->sole();
        $this->assertSame('that_bai', $history->trang_thai_gui);
        $this->assertStringContainsString('đối soát', $history->thong_bao_loi);
        $this->assertQueueEmpty();
    }
}
