<?php

namespace Tests\Feature;

use App\Contracts\MailEventSender;
use App\Contracts\MailSendResult;
use App\Jobs\SendMailEvent;
use App\Models\MailEvent;
use App\Models\User;
use App\Services\MailEventDispatcher;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use RuntimeException;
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

    public function test_two_mysql_workers_only_claim_one_attempt(): void
    {
        $this->register();
        $worker = new Process([PHP_BINARY, base_path('tests/Support/mail-claim.php'), $this->key], env: [
            'APP_ENV' => 'testing', 'DB_DATABASE' => 'shop_xe_dap_test', 'DB_USERNAME' => 'shop_test',
            'DB_CONNECTION' => 'mysql', 'DB_URL' => '',
        ], timeout: 20);

        DB::beginTransaction();
        try {
            $this->assertNotNull($this->dispatcher->claim($this->key));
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
            $this->assertStringEndsWith('skipped', $worker->getOutput());
            $this->assertSame(MailEvent::DANG_GUI, $this->eventRow()->trang_thai);
            $this->assertSame(1, $this->eventRow()->so_lan_thu);
        } finally {
            $worker->stop(1);
        }
    }
}
