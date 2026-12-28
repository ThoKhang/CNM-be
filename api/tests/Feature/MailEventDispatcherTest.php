<?php

namespace Tests\Feature;

use App\Contracts\MailEventSender;
use App\Contracts\MailSendResult;
use App\Jobs\SendMailEvent;
use App\Mail\EventNotification;
use App\Models\MailEvent;
use App\Models\User;
use App\Services\MailEventDispatcher;
use App\Services\SmtpMailEventSender;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class MailEventDispatcherTest extends TestCase
{
    private MailEventDispatcher $dispatcher;

    private User $user;

    private string $key;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
        $this->assertStringStartsWith('shop_test@', DB::scalar('SELECT CURRENT_USER()'));
        Queue::fake();
        $this->dispatcher = app(MailEventDispatcher::class);
        $this->user = User::factory()->create();
        $this->key = 'da_thu:'.Str::uuid();
    }

    protected function tearDown(): void
    {
        if (isset($this->key)) {
            DB::rollBack(0);
            DB::table('lich_su_gui_mail')->where('ma_su_kien', $this->key)->delete();
            MailEvent::whereKey($this->key)->delete();
            $this->user->delete();
        }
        parent::tearDown();
    }

    private function register(array $data = []): bool
    {
        return $this->dispatcher->register($this->key, 'da_thu', $this->user->getKey(), $data);
    }

    private function eventRow(): MailEvent
    {
        return MailEvent::whereKey($this->key)->sole();
    }

    public function test_rollback_cancels_registration_and_duplicates_never_enqueue_a_second_job(): void
    {
        DB::beginTransaction();
        $this->assertTrue($this->register());
        Queue::assertNothingPushed();
        DB::rollBack();
        $this->assertFalse(MailEvent::whereKey($this->key)->exists());
        Queue::assertNothingPushed();

        DB::transaction(function (): void {
            $this->assertTrue($this->register(['ma_don_hang' => 42]));
            $this->assertFalse($this->register(['ma_don_hang' => 99]));
            Queue::assertNothingPushed();
        });
        $row = $this->eventRow();
        $this->assertSame(['ma_don_hang' => 42], $row->du_lieu_an_toan);
        $this->assertSame(MailEvent::CHO_XU_LY, $row->trang_thai);
        $this->assertSame(0, $row->so_lan_thu);
        $this->assertNull($row->lan_gui_cuoi_luc);
        $this->assertNotNull($this->dispatcher->claim($this->key));
        $this->assertFalse($this->register());
        $this->assertNull($this->dispatcher->claim($this->key));
        $this->assertSame(1, $this->eventRow()->so_lan_thu);
        Queue::assertPushed(SendMailEvent::class, 1);
    }

    public function test_success_survives_re_registration_job_replay_and_a_late_failure(): void
    {
        $this->register();
        $sender = $this->mock(MailEventSender::class);
        $sender->shouldReceive('guiMotLan')->once()->withArgs(function (MailEvent $row): bool {
            $this->assertSame(0, DB::transactionLevel());
            $this->assertSame(MailEvent::DANG_GUI, $row->trang_thai);
            $this->assertNotNull($row->lan_gui_cuoi_luc);

            return $row->ma_su_kien === $this->key && $row->so_lan_thu === 1;
        })->andReturn(MailSendResult::Success);
        $job = Queue::pushed(SendMailEvent::class)->sole();
        $job->handle($this->dispatcher, $sender);
        $this->assertFalse($this->register());
        $job->handle($this->dispatcher, $sender);
        $this->dispatcher->finish($this->key, 1, MailSendResult::TemporaryFailure);
        Queue::assertPushed(SendMailEvent::class, 1);
        $this->assertSame(MailEvent::THANH_CONG, $this->eventRow()->trang_thai);
        $this->assertSame(1, $this->eventRow()->so_lan_thu);
    }

    public function test_job_and_database_exclude_secrets_and_unknown_delivery_stops_retries(): void
    {
        $secret = 'SECRET-'.Str::random(40);
        $this->register([
            'ma_don_hang' => 42, 'so_tien' => 450000, 'don_vi_tien_te' => 'VND',
            'token' => $secret, 'mat_khau' => $secret, 'password' => $secret,
            'smtp_password' => $secret, 'ma_thanh_toan' => ['token' => $secret],
            'ma_yeu_cau' => 'https://shop.test/?token='.$secret,
        ]);
        $job = Queue::pushed(SendMailEvent::class)->sole();
        $this->assertStringNotContainsString($secret, serialize($job));
        $sender = $this->mock(MailEventSender::class);
        $sender->shouldReceive('guiMotLan')->once()->andThrow(new RuntimeException("smtp://user:$secret@host"));
        $job->handle($this->dispatcher, $sender);
        $job->handle($this->dispatcher, $sender);

        $row = $this->eventRow();
        $this->assertEquals(['ma_don_hang' => 42, 'so_tien' => 450000, 'don_vi_tien_te' => 'VND'], $row->du_lieu_an_toan);
        $this->assertStringNotContainsString($secret, json_encode($row->getRawOriginal(), JSON_THROW_ON_ERROR));
        $this->assertSame(MailEvent::CAN_KIEM_TRA, $row->trang_thai);
        $this->assertNotEmpty($row->loi_cuoi);
        $this->assertFalse($this->register());
        Queue::assertPushed(SendMailEvent::class, 1);
    }

    public function test_only_temporary_failure_allows_a_new_attempt_and_three_is_the_limit(): void
    {
        $this->register();
        $sender = $this->mock(MailEventSender::class);
        $sender->shouldReceive('guiMotLan')->times(3)->andReturn(MailSendResult::TemporaryFailure);
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $job = Queue::pushed(SendMailEvent::class)->last();
            $this->assertSame($attempt, $job->lanThu);
            $job->handle($this->dispatcher, $sender);
            $job->handle($this->dispatcher, $sender);
            $this->assertSame($attempt, $this->eventRow()->so_lan_thu);
            $this->assertSame($attempt < 3 ? MailEvent::CHO_THU_LAI : MailEvent::THAT_BAI_VINH_VIEN, $this->eventRow()->trang_thai);
            $this->travel(1)->minute();
        }
        $this->assertFalse($this->register());
        Queue::assertPushed(SendMailEvent::class, 3);
    }

    public function test_queue_resolves_sender_and_stops_on_permanent_failure(): void
    {
        config(['queue.default' => 'sync']);
        Queue::except(SendMailEvent::class);
        $this->mock(MailEventSender::class)->shouldReceive('guiMotLan')->once()
            ->andReturn(MailSendResult::PermanentFailure);

        $this->assertTrue($this->register());
        $this->assertFalse($this->register());
        $this->assertSame(MailEvent::THAT_BAI_VINH_VIEN, $this->eventRow()->trang_thai);
        $this->assertSame(1, $this->eventRow()->so_lan_thu);
    }

    public function test_history_keeps_multiple_attempts_but_only_one_result_per_attempt(): void
    {
        $this->register();
        $history = DB::table('lich_su_gui_mail');
        $base = [
            'ma_su_kien' => $this->key, 'email_nguoi_nhan' => $this->user->email,
            'loai_mau_mail' => 'da_thu', 'tieu_de' => 'Xác nhận thanh toán',
        ];
        $history->insert($base + ['lan_thu' => 1, 'trang_thai_gui' => 'that_bai', 'thong_bao_loi' => 'Lỗi tạm thời.']);
        $success = $base + ['lan_thu' => 2, 'trang_thai_gui' => 'thanh_cong'];
        $history->insert($success);
        $this->assertThrows(fn () => $history->insert($success), UniqueConstraintViolationException::class);
        $this->assertSame(2, $history->where('ma_su_kien', $this->key)->count());
    }

    private function simulateLostJob(array $attributes): void
    {
        $this->register();
        MailEvent::whereKey($this->key)->update($attributes);
        Queue::fake();
    }

    private function useDatabaseQueue(): void
    {
        config(['queue.default' => 'database', 'queue.connections.database.queue' => $this->key]);
        $this->setQueueTable('jobs');
        $this->beforeApplicationDestroyed(function (): void {
            DB::table('jobs')->where('queue', $this->key)->delete();
            DB::table('failed_jobs')->where('queue', $this->key)->delete();
        });
    }

    private function setQueueTable(string $table): void
    {
        config(['queue.connections.database.table' => $table]);
        // Bỏ QueueFake của setUp và kết nối đã nhớ tên bảng trước khi đổi cấu hình.
        Queue::clearResolvedInstance('queue');
        $this->app->forgetInstance('queue');
    }

    private function assertQueueWriteFailsAfterCommit(callable $operation): void
    {
        $table = config('queue.connections.database.table');
        $missing = 'missing_jobs_'.Str::lower(Str::random(16));
        try {
            $this->setQueueTable($missing);
            $operation();
            $this->fail('MySQL phải từ chối ghi job vào bảng không tồn tại.');
        } catch (QueryException $exception) {
            $this->assertSame(1146, $exception->errorInfo[1]);
            $this->assertStringStartsWith("insert into `{$missing}`", $exception->getSql());
            $this->assertSame(0, DB::transactionLevel());
        } finally {
            $this->setQueueTable($table);
        }
    }

    private function recoverAndRunOnce(int $attempt): void
    {
        $jobs = DB::table('jobs')->where('queue', $this->key);
        $this->assertFalse($jobs->exists());
        $this->assertSame(1, $this->dispatcher->recoverStuckEvents());
        $this->assertSame(0, $this->dispatcher->recoverStuckEvents());
        $this->assertSame(1, $jobs->count());
        $this->assertSame($attempt - 1, $this->eventRow()->so_lan_thu);
        $this->runOnceAndAssertSuccess($attempt);
    }

    private function runOnceAndAssertSuccess(int $attempt): void
    {
        $this->artisan('queue:work', [
            'connection' => 'database', '--queue' => $this->key, '--once' => true, '--sleep' => 0,
        ])->assertSuccessful();

        $row = $this->eventRow();
        $this->assertSame(MailEvent::THANH_CONG, $row->trang_thai);
        $this->assertSame($attempt, $row->so_lan_thu);
        $this->assertSame(0, $this->dispatcher->recoverStuckEvents());
        $this->assertDatabaseMissing('jobs', ['queue' => $this->key]);
        $this->assertDatabaseMissing('failed_jobs', ['queue' => $this->key]);
    }

    public function test_database_worker_uses_bound_sender_once_after_three_recovery_cycles(): void
    {
        $this->useDatabaseQueue();
        Mail::fake();
        $this->assertInstanceOf(SmtpMailEventSender::class, app(MailEventSender::class));
        $this->assertTrue($this->register(['so_tien' => 450000, 'don_vi_tien_te' => 'VND']));
        $jobs = DB::table('jobs')->where('queue', $this->key);
        $id = $jobs->sole()->id;
        $created = $this->eventRow()->ngay_tao;
        foreach ([61, 122, 183] as $seconds) {
            $this->travelTo($created->copy()->addSeconds($seconds));
            $this->assertSame(0, $this->dispatcher->recoverStuckEvents());
            $this->assertSame($id, $jobs->sole()->id);
            $this->assertSame(0, $this->eventRow()->so_lan_thu);
        }

        $this->runOnceAndAssertSuccess(1);
        Mail::assertSentCount(1);
        Mail::assertSent(EventNotification::class, function (EventNotification $mail): bool {
            $mail->assertHasSubject('[VELO7] Thanh toán thành công');
            $mail->assertSeeInText('450.000 VND');

            return $mail->hasTo($this->user->email);
        });
        $history = DB::table('lich_su_gui_mail')->where('ma_su_kien', $this->key)->sole();
        $this->assertSame(1, $history->lan_thu);
        $this->assertSame($this->user->getKey(), $history->ma_nguoi_dung);
        $this->assertSame($this->user->email, $history->email_nguoi_nhan);
        $this->assertSame('da_thu', $history->loai_mau_mail);
        $this->assertSame('[VELO7] Thanh toán thành công', $history->tieu_de);
        $this->assertSame('thanh_cong', $history->trang_thai_gui);
        $this->assertNull($history->thong_bao_loi);
    }

    private function failTransport(TransportException $error): void
    {
        // MailFake không gọi transport. Chỉ thay transport của Laravel ở lượt cần gây lỗi.
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())->method('send')->willThrowException($error);
        Mail::mailer()->setSymfonyTransport($transport);
    }

    public function test_bound_sender_redacts_connection_error_and_retries_once_after_sixty_seconds(): void
    {
        $this->freezeSecond();
        $secret = Str::random(36);
        $this->failTransport(new TransportException("Connection refused smtp://user:$secret@host"));
        $this->assertTrue($this->register(['token' => $secret]));
        $this->app->call([Queue::pushed(SendMailEvent::class)->sole(), 'handle']);

        $event = $this->eventRow();
        $this->assertSame(MailEvent::CHO_THU_LAI, $event->trang_thai);
        $this->assertSame(1, $event->so_lan_thu);
        $this->assertTrue($event->thu_lai_luc->equalTo(now()->addSeconds(60)));
        $history = DB::table('lich_su_gui_mail')->where('ma_su_kien', $this->key);
        $first = $history->sole();
        $this->assertSame(1, $first->lan_thu);
        $this->assertSame('that_bai', $first->trang_thai_gui);
        $this->assertSame('Lỗi gửi thư tạm thời.', $first->thong_bao_loi);
        $this->assertStringNotContainsString($secret, json_encode([$first, $event], JSON_THROW_ON_ERROR));
        Queue::assertPushed(SendMailEvent::class, 2);
        $retry = Queue::pushed(SendMailEvent::class)->last();
        $this->assertSame(2, $retry->lanThu);
        $this->assertTrue($retry->delay->equalTo($event->thu_lai_luc));

        Mail::fake();
        $this->travelTo($event->thu_lai_luc);
        $this->app->call([$retry, 'handle']);
        Mail::assertSentCount(1);
        $this->assertSame(MailEvent::THANH_CONG, $this->eventRow()->trang_thai);
        $this->assertSame([1 => 'that_bai', 2 => 'thanh_cong'], $history->orderBy('lan_thu')->pluck('trang_thai_gui', 'lan_thu')->all());
    }

    public function test_bound_sender_records_deleted_recipient_as_permanent_failure_on_first_attempt(): void
    {
        Mail::fake();
        $this->assertTrue($this->register());
        $this->user->delete(); // ON DELETE SET NULL trên ma_nguoi_nhan.
        $this->app->call([Queue::pushed(SendMailEvent::class)->sole(), 'handle']);

        $event = $this->eventRow();
        $this->assertSame(MailEvent::THAT_BAI_VINH_VIEN, $event->trang_thai);
        $this->assertSame(1, $event->so_lan_thu);
        $this->assertNull($event->thu_lai_luc);
        $history = DB::table('lich_su_gui_mail')->where('ma_su_kien', $this->key)->sole();
        $this->assertSame(1, $history->lan_thu);
        $this->assertNull($history->ma_nguoi_dung);
        $this->assertSame('khong-xac-dinh@example.invalid', $history->email_nguoi_nhan);
        $this->assertSame('that_bai', $history->trang_thai_gui);
        $this->assertSame('Người nhận không còn tồn tại.', $history->thong_bao_loi);
        Queue::assertPushed(SendMailEvent::class, 1);
        Mail::assertNothingSent();
    }

    public function test_invalid_recipient_is_not_sent_or_copied_to_history(): void
    {
        Mail::fake();
        $this->user->update(['email' => 'invalid..address@example.test']);
        $this->register();
        $this->app->call([Queue::pushed(SendMailEvent::class)->sole(), 'handle']);

        $history = DB::table('lich_su_gui_mail')->where('ma_su_kien', $this->key)->sole();
        $this->assertSame('khong-xac-dinh@example.invalid', $history->email_nguoi_nhan);
        $this->assertSame('Địa chỉ email không hợp lệ.', $history->thong_bao_loi);
        $this->assertSame(MailEvent::THAT_BAI_VINH_VIEN, $this->eventRow()->trang_thai);
        Queue::assertPushed(SendMailEvent::class, 1);
        Mail::assertNothingSent();
    }

    public function test_bound_sender_does_not_resend_the_same_claim(): void
    {
        Mail::fake();
        $this->register();
        $event = $this->dispatcher->claim($this->key);
        $sender = app(MailEventSender::class);
        $this->assertSame(MailSendResult::Success, $sender->guiMotLan($event, 1));
        $this->assertSame(MailSendResult::Success, $sender->guiMotLan($event));
        $this->assertSame(1, DB::table('lich_su_gui_mail')->where('ma_su_kien', $this->key)->count());
        Mail::assertSentCount(1);
    }

    public static function smtpResponses(): array
    {
        return [
            'busy' => [451, 'Try again later', '', MailEvent::CHO_THU_LAI],
            'rejected' => [550, 'Mailbox unavailable', '', MailEvent::THAT_BAI_VINH_VIEN],
            'bad address' => [0, '553 Invalid address', '', MailEvent::THAT_BAI_VINH_VIEN],
            'lost reply' => [0, 'Connection timed out', "> DATA\n< 354 Go ahead\n> .\n", MailEvent::CAN_KIEM_TRA],
        ];
    }

    #[DataProvider('smtpResponses')]
    public function test_bound_sender_classifies_smtp_reply_without_leaking_debug_data(int $code, string $message, string $debug, string $status): void
    {
        $secret = Str::random(36);
        $error = new TransportException($message.' '.$secret, $code);
        $error->appendDebug($debug.'AUTH '.$secret);
        $this->failTransport($error);
        $this->register();
        $this->app->call([Queue::pushed(SendMailEvent::class)->sole(), 'handle']);

        $event = $this->eventRow();
        $this->assertSame($status, $event->trang_thai);
        $history = DB::table('lich_su_gui_mail')->where('ma_su_kien', $this->key)->sole();
        $this->assertSame('that_bai', $history->trang_thai_gui);
        $this->assertNotEmpty($history->thong_bao_loi);
        $this->assertStringNotContainsString($secret, json_encode([$event, $history], JSON_THROW_ON_ERROR));
        Queue::assertPushed(SendMailEvent::class, $status === MailEvent::CHO_THU_LAI ? 2 : 1);
    }

    public function test_database_queue_recovers_first_job_when_register_cannot_enqueue_after_commit(): void
    {
        $this->useDatabaseQueue();
        $this->mock(MailEventSender::class)->shouldReceive('guiMotLan')->once()
            ->withArgs(fn (MailEvent $event) => $event->ma_su_kien === $this->key && $event->so_lan_thu === 1)
            ->andReturn(MailSendResult::Success);

        $this->assertQueueWriteFailsAfterCommit(fn () => $this->register());
        $row = $this->eventRow();
        $this->assertSame(MailEvent::CHO_XU_LY, $row->trang_thai);
        $this->assertSame(0, $row->so_lan_thu);
        $this->assertNull($row->lan_gui_cuoi_luc);
        $this->assertFalse($this->register());
        $this->travelTo($row->ngay_tao->addSeconds(61));
        $this->recoverAndRunOnce(1);
    }

    public function test_database_queue_recovers_retry_when_finish_cannot_enqueue_after_commit(): void
    {
        $this->useDatabaseQueue();
        $this->freezeSecond();
        $sender = $this->mock(MailEventSender::class);
        $sender->shouldReceive('guiMotLan')->once()->ordered()
            ->withArgs(fn (MailEvent $event) => $event->ma_su_kien === $this->key && $event->so_lan_thu === 1)
            ->andReturn(MailSendResult::TemporaryFailure);
        $sender->shouldReceive('guiMotLan')->once()->ordered()
            ->withArgs(fn (MailEvent $event) => $event->ma_su_kien === $this->key && $event->so_lan_thu === 2)
            ->andReturn(MailSendResult::Success);

        $this->assertTrue($this->register());
        // Lấy job thật để bắt trực tiếp lỗi đẩy lượt 2 từ finish().
        $first = Queue::connection('database')->pop($this->key);
        $this->assertNotNull($first);
        $this->assertQueueWriteFailsAfterCommit(fn () => $first->fire());
        $first->delete();

        $row = $this->eventRow();
        $this->assertSame(MailEvent::CHO_THU_LAI, $row->trang_thai);
        $this->assertSame(1, $row->so_lan_thu);
        $this->assertTrue($row->thu_lai_luc->equalTo(now()->addMinute()));
        $this->travel(59)->seconds();
        $this->assertSame(0, $this->dispatcher->recoverStuckEvents());
        $this->travelTo($row->thu_lai_luc->addSecond());
        $this->recoverAndRunOnce(2);
    }

    public function test_stopped_database_worker_keeps_one_pending_job_across_three_recovery_cycles(): void
    {
        $this->useDatabaseQueue();
        $this->mock(MailEventSender::class)->shouldReceive('guiMotLan')->once()
            ->withArgs(fn (MailEvent $event) => $event->ma_su_kien === $this->key && $event->so_lan_thu === 1)
            ->andReturn(MailSendResult::Success);
        $this->assertTrue($this->register());
        $jobs = DB::table('jobs')->where('queue', $this->key);
        $original = $jobs->sole();
        $created = $this->eventRow()->ngay_tao;
        $counts = [];
        for ($cycle = 1; $cycle <= 3; $cycle++) {
            $this->travelTo($created->copy()->addSeconds(61 * $cycle));
            $this->artisan('mail:recover-stuck')->assertSuccessful();
            $counts[] = $jobs->count();
            $this->assertSame(0, $this->eventRow()->so_lan_thu);
        }
        $this->assertSame([1, 1, 1], $counts);
        $this->assertSame($original->id, $jobs->sole()->id);
        $this->assertNull($jobs->sole()->reserved_at);
        $this->runOnceAndAssertSuccess(1);
    }

    public function test_database_recovery_keeps_a_reserved_job_and_the_scheduled_retry(): void
    {
        $this->useDatabaseQueue();
        $this->mock(MailEventSender::class)->shouldReceive('guiMotLan')->twice()
            ->andReturn(MailSendResult::TemporaryFailure, MailSendResult::Success);
        $this->assertTrue($this->register());
        $first = Queue::connection('database')->pop($this->key);
        $this->assertNotNull($first);
        $this->travelTo($this->eventRow()->ngay_tao->addSeconds(61));
        $this->assertSame(0, $this->dispatcher->recoverStuckEvents());
        $first->fire();

        $jobs = DB::table('jobs')->where('queue', $this->key);
        $retry = $jobs->sole();
        $this->travelTo($this->eventRow()->thu_lai_luc->addMinute());
        $this->assertSame(0, $this->dispatcher->recoverStuckEvents());
        $this->assertSame($retry->id, $jobs->sole()->id);
        $this->assertSame(1, $this->eventRow()->so_lan_thu);
        $this->runOnceAndAssertSuccess(2);
    }

    public function test_database_recovery_replaces_a_lost_job_despite_other_events_and_attempts(): void
    {
        $this->useDatabaseQueue();
        $this->assertTrue($this->register());
        $jobs = DB::table('jobs')->where('queue', $this->key);
        $this->assertSame(1, $jobs->delete());
        SendMailEvent::dispatch($this->key, 2);
        SendMailEvent::dispatch(strtoupper($this->key), 1);

        $this->travelTo($this->eventRow()->ngay_tao->addSeconds(61));
        $this->assertSame(1, $this->dispatcher->recoverStuckEvents());
        $this->assertSame(3, $jobs->count());
        $this->travel(61)->seconds();
        $this->assertSame(0, $this->dispatcher->recoverStuckEvents());
        $this->assertSame(3, $jobs->count());
        $this->assertSame(0, $this->eventRow()->so_lan_thu);
    }

    public function test_pending_first_attempt_is_requeued_only_after_commit_and_respects_the_dispatch_window(): void
    {
        $this->freezeSecond();
        $this->simulateLostJob(['ngay_tao' => now()->subSeconds(59)]);
        $this->assertNull($this->eventRow()->lan_gui_cuoi_luc);
        $this->assertSame(0, $this->dispatcher->recoverStuckEvents());
        $this->travel(1)->second();

        DB::beginTransaction();
        $this->assertSame(1, $this->dispatcher->recoverStuckEvents());
        Queue::assertNothingPushed();
        DB::rollBack();
        $this->assertNull($this->eventRow()->dispatch_lai_sau);
        Queue::assertNothingPushed();

        $this->artisan('mail:recover-stuck')->expectsOutput('Đã khôi phục 1 sự kiện gửi thư.')->assertSuccessful();
        $job = Queue::pushed(SendMailEvent::class)->sole();
        $this->assertSame($this->key, $job->maSuKien);
        $this->assertSame(1, $job->lanThu);
        $this->assertSame(0, $this->eventRow()->so_lan_thu);
        $this->assertTrue($this->eventRow()->dispatch_lai_sau->equalTo(now()->addMinute()));
        $this->travel(59)->seconds();
        $this->assertSame(0, $this->dispatcher->recoverStuckEvents());
        Queue::assertPushed(SendMailEvent::class, 1);
        $this->travel(1)->second();
        $this->assertSame(1, $this->dispatcher->recoverStuckEvents());
        Queue::assertPushed(SendMailEvent::class, 2);
        $this->assertNotNull($this->dispatcher->claim($this->key));
        $this->assertNull($this->eventRow()->dispatch_lai_sau);
        $this->assertNull($this->dispatcher->claim($this->key));
    }

    public static function interruptedAttempts(): array
    {
        return [[1, false], [2, true], [3, false]];
    }

    #[DataProvider('interruptedAttempts')]
    public function test_interrupted_send_requires_review_even_on_last_attempt_and_ignores_late_finish(int $attempt, bool $missingTime): void
    {
        $this->freezeSecond();
        $this->simulateLostJob([
            'trang_thai' => MailEvent::DANG_GUI,
            'so_lan_thu' => $attempt,
            'lan_gui_cuoi_luc' => $missingTime ? null : now()->subSeconds(180),
            'ngay_tao' => now()->subHour(),
        ]);

        $this->assertSame(1, $this->dispatcher->recoverStuckEvents());
        $this->dispatcher->finish($this->key, $attempt, MailSendResult::Success);
        $this->dispatcher->finish($this->key, $attempt, MailSendResult::TemporaryFailure);
        $row = $this->eventRow();
        $this->assertSame(MailEvent::CAN_KIEM_TRA, $row->trang_thai);
        $this->assertSame('Tiến trình gửi dừng đột ngột khi đang xử lý, cần đối soát trước khi gửi lại.', $row->loi_cuoi);
        $this->assertSame($attempt, $row->so_lan_thu);
        Queue::assertNothingPushed();
    }

    public function test_recent_claim_is_protected_even_if_the_event_was_created_long_ago(): void
    {
        $this->freezeSecond();
        $this->simulateLostJob(['ngay_tao' => now()->subDay()]);
        $this->dispatcher->claim($this->key);
        $this->travel(179)->seconds();
        $this->assertSame(0, $this->dispatcher->recoverStuckEvents());
        $this->assertSame(MailEvent::DANG_GUI, $this->eventRow()->trang_thai);
        Queue::assertNothingPushed();
    }

    public function test_retry_deadline_starts_at_finish_and_recovery_dispatches_only_the_next_attempt(): void
    {
        $this->freezeSecond();
        $this->register();
        $this->dispatcher->claim($this->key);
        $this->travel(30)->seconds();
        $this->dispatcher->finish($this->key, 1, MailSendResult::TemporaryFailure);
        $this->assertTrue($this->eventRow()->thu_lai_luc->equalTo(now()->addMinute()));
        $this->assertTrue(Queue::pushed(SendMailEvent::class)->last()->delay->equalTo(now()->addMinute()));
        Queue::fake();
        $this->travel(59)->seconds();
        $this->assertNull($this->dispatcher->claim($this->key, 2));
        $this->assertSame(0, $this->dispatcher->recoverStuckEvents());
        Queue::assertNothingPushed();
        $this->travel(1)->second();
        $this->assertSame(1, $this->dispatcher->recoverStuckEvents());
        $this->assertSame(0, $this->dispatcher->recoverStuckEvents());
        $job = Queue::pushed(SendMailEvent::class)->sole();
        $this->assertSame($this->key, $job->maSuKien);
        $this->assertSame(2, $job->lanThu);
        $this->assertSame(1, $this->eventRow()->so_lan_thu);
        $this->assertNotNull($this->dispatcher->claim($this->key, 2));
        $this->assertNull($this->eventRow()->thu_lai_luc);
        $this->assertNull($this->eventRow()->dispatch_lai_sau);
    }

    public function test_legacy_retry_without_deadline_waits_one_minute_from_last_attempt(): void
    {
        $this->freezeSecond();
        $this->simulateLostJob([
            'trang_thai' => MailEvent::CHO_THU_LAI,
            'so_lan_thu' => 2,
            'lan_gui_cuoi_luc' => now()->subSeconds(59),
        ]);
        $this->assertSame(0, $this->dispatcher->recoverStuckEvents());
        $this->travel(1)->second();
        $this->assertSame(1, $this->dispatcher->recoverStuckEvents());
        $this->assertSame(3, Queue::pushed(SendMailEvent::class)->sole()->lanThu);
        $this->assertSame(2, $this->eventRow()->so_lan_thu);
    }

    public function test_exhausted_retry_becomes_permanent_failure_without_a_fourth_job(): void
    {
        $this->simulateLostJob([
            'trang_thai' => MailEvent::CHO_THU_LAI,
            'so_lan_thu' => 3,
            'thu_lai_luc' => now()->subMinute(),
        ]);
        $this->assertSame(1, $this->dispatcher->recoverStuckEvents());
        $row = $this->eventRow();
        $this->assertSame(MailEvent::THAT_BAI_VINH_VIEN, $row->trang_thai);
        $this->assertSame('Đã hết lượt gửi thư.', $row->loi_cuoi);
        $this->assertNull($row->thu_lai_luc);
        $this->assertSame(3, $row->so_lan_thu);
        Queue::assertNothingPushed();
    }

    public function test_recovery_never_changes_terminal_events(): void
    {
        $this->simulateLostJob(['ngay_tao' => now()->subDay(), 'lan_gui_cuoi_luc' => now()->subHour(), 'thu_lai_luc' => now()->subMinute()]);
        foreach ([MailEvent::THANH_CONG, MailEvent::CAN_KIEM_TRA, MailEvent::THAT_BAI_VINH_VIEN] as $status) {
            MailEvent::whereKey($this->key)->update(['trang_thai' => $status]);
            $before = $this->eventRow()->getRawOriginal();
            $this->assertSame(0, $this->dispatcher->recoverStuckEvents());
            $this->assertSame($before, $this->eventRow()->getRawOriginal());
        }
        Queue::assertNothingPushed();
    }

    public function test_two_mysql_workers_only_claim_one_attempt(): void
    {
        $this->register();
        DB::beginTransaction();
        $this->assertNotNull($this->dispatcher->claim($this->key));
        $this->assertStringEndsWith('skipped', $this->commitWhileWorkerWaits('claim'));
        $this->assertSame(MailEvent::DANG_GUI, $this->eventRow()->trang_thai);
        $this->assertSame(1, $this->eventRow()->so_lan_thu);
    }

    public function test_two_mysql_recovery_processes_dispatch_only_one_job(): void
    {
        $this->simulateLostJob(['ngay_tao' => now()->subHour()]);
        DB::beginTransaction();
        $this->assertSame(1, $this->dispatcher->recoverStuckEvents());
        Queue::assertNothingPushed();
        $this->assertStringEndsWith('recovered=0 jobs=0', $this->commitWhileWorkerWaits('recover'));
        $this->assertSame(1, Queue::pushed(SendMailEvent::class)->sole()->lanThu);
        $this->assertSame(0, $this->eventRow()->so_lan_thu);
    }

    private function commitWhileWorkerWaits(string $operation): string
    {
        $worker = new Process([PHP_BINARY, base_path('tests/Support/mail-claim.php'), $this->key, $operation], env: [
            'APP_ENV' => 'testing', 'DB_DATABASE' => 'shop_xe_dap_test', 'DB_USERNAME' => 'shop_test',
            'DB_CONNECTION' => 'mysql', 'DB_URL' => '',
        ], timeout: 20);

        try {
            $worker->start();
            // Xác nhận worker thứ hai thực sự chờ khóa trước khi cho worker đầu commit.
            $deadline = microtime(true) + 10;
            do {
                usleep(10000);
                $waiting = collect(DB::select('SHOW FULL PROCESSLIST'))->contains(
                    fn ($p) => (string) $p->Id === trim($worker->getOutput())
                        && str_contains((string) $p->Info, 'su_kien_gui_mail') && str_contains($p->Info, 'for update')
                );
            } while (! $waiting && $worker->isRunning() && microtime(true) < $deadline);
            $this->assertTrue($waiting, $worker->getErrorOutput());
            DB::commit();
            $this->assertSame(0, $worker->wait(), $worker->getErrorOutput());

            return $worker->getOutput();
        } finally {
            $worker->stop(1);
        }
    }
}
