<?php

namespace Tests\Feature\ThanhToan;

use App\Contracts\MailEventSender;
use App\Contracts\MailSendResult;
use App\Events\ThongBaoThanhToanDaGhi;
use App\Jobs\SendMailEvent;
use App\Models\MailEvent;
use App\Models\ThanhToan;
use App\Models\ThongBaoThanhToan;
use App\Models\YeuCauHoanTien;
use App\Services\MailEventDispatcher;
use Database\Seeders\ProductDemoSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;

class DashboardMailReplayTest extends ThanhToanTestCase
{
    public function test_payment_totals_do_not_change_when_mail_fails_retries_and_is_replayed(): void
    {
        Queue::fake();
        $buyer = $this->taoNguoiDung();
        $admin = $this->taoNguoiDung('admin');
        $receipts = [];
        foreach ([6400000, 2000000] as $amount) {
            $order = $this->taoDon($buyer, $amount);
            $payment = $this->thanhToanMoi($buyer, $order);
            $this->guiWebhook($this->suKien('checkout.session.completed', $this->stripe->traTien($payment->ma_phien_stripe)))
                ->assertOk();
            $payment->refresh();
            $this->assertSame(ThanhToan::DA_THANH_TOAN, $payment->trang_thai_thanh_toan);
            $receipts[] = $payment;
        }
        [$paid, $refunded] = $receipts;
        $this->addLineItems($paid);

        $refund = $this->actingAs($admin, 'sanctum')->postJson("/api/v1/admin/payments/{$refunded->ma_thanh_toan}/refund", [
            'khoa_yeu_cau' => 'a02-hoan-va-phat-lai', 'ly_do' => 'Đối chiếu số liệu A02',
        ])->assertSuccessful();
        $providerId = $refund->json('data.ma_hoan_stripe');
        $this->stripe->datTrangThaiHoan($providerId, 'succeeded');
        $this->guiWebhook($this->suKien('refund.updated', $this->stripe->hoan[$providerId]))->assertOk();

        $paymentNotice = ThongBaoThanhToan::query()->where('loai_thong_bao', ThongBaoThanhToan::DA_THU)
            ->where('ma_thanh_toan', $paid->getKey())->sole();
        $refundNotice = ThongBaoThanhToan::query()->where('loai_thong_bao', ThongBaoThanhToan::HOAN_THANH_CONG)
            ->where('ma_thanh_toan', $refunded->getKey())->sole();
        $notices = [$paymentNotice, $refundNotice];

        $firstOrder = DB::table('don_hang')->whereIn('ma_don_hang', [$paid->ma_don_hang, $refunded->ma_don_hang])
            ->min('ngay_dat');
        $placedOn = Carbon::parse($firstOrder, 'UTC')->startOfDay();
        $paidOn = now('UTC')->startOfDay();
        $before = $this->snapshot($placedOn, $paidOn);
        $this->assertSame([
            'orders' => 2, 'receipts' => 2, 'refunds' => 1,
            'gross' => 8400000, 'refunded' => 2000000, 'net' => 6400000,
        ], $before);
        $this->actingAs($admin, 'sanctum');
        $this->assertPaymentSummary($placedOn, $paidOn, $before);

        $dispatcher = app(MailEventDispatcher::class);
        $keys = array_map(fn (ThongBaoThanhToan $notice) => 'a02:'.$notice->getKey(), $notices);

        // Test-only bridge until the payment-to-mail listener and sender are integrated.
        Event::forget(ThongBaoThanhToanDaGhi::class);
        Event::listen(ThongBaoThanhToanDaGhi::class, function (ThongBaoThanhToanDaGhi $event) use ($dispatcher, $buyer): void {
            $notice = $event->thongBao;
            $dispatcher->register('a02:'.$notice->getKey(), $notice->loai_thong_bao, (int) $buyer->getKey(), [
                'ma_thong_bao' => (int) $notice->getKey(), 'ma_don_hang' => (int) $notice->ma_don_hang,
            ]);
        });
        $sender = $this->mock(MailEventSender::class);
        $sender->shouldReceive('guiMotLan')->times(4)->andReturnUsing(function (MailEvent $mail) use ($buyer): MailSendResult {
            $success = $mail->so_lan_thu === 2;
            DB::table('lich_su_gui_mail')->insert([
                'ma_su_kien' => $mail->ma_su_kien, 'lan_thu' => $mail->so_lan_thu,
                'email_nguoi_nhan' => $buyer->email, 'loai_mau_mail' => $mail->loai_su_kien,
                'tieu_de' => 'Đối chiếu A02', 'trang_thai_gui' => $success ? 'thanh_cong' : 'that_bai',
                'thong_bao_loi' => $success ? null : 'Lỗi tạm thời mô phỏng.',
            ]);

            return $success ? MailSendResult::Success : MailSendResult::TemporaryFailure;
        });

        foreach ($notices as $index => $notice) {
            ThongBaoThanhToan::phat($notice->loai_thong_bao, (int) $notice->ma_tham_chieu);
            $firstJob = new SendMailEvent($keys[$index], 1);
            $firstJob->handle($dispatcher, $sender);
            $this->assertSame(MailEvent::CHO_THU_LAI, MailEvent::findOrFail($keys[$index])->trang_thai);
            $this->assertSame($before, $this->snapshot($placedOn, $paidOn));
            $retryJob = new SendMailEvent($keys[$index], 2);
            $retryJob->handle($dispatcher, $sender);
            ThongBaoThanhToan::phat($notice->loai_thong_bao, (int) $notice->ma_tham_chieu);
            $firstJob->handle($dispatcher, $sender);
            $retryJob->handle($dispatcher, $sender);

            $mail = MailEvent::findOrFail($keys[$index]);
            $this->assertSame(MailEvent::THANH_CONG, $mail->trang_thai);
            $this->assertSame(2, $mail->so_lan_thu);
            $this->assertSame(['that_bai', 'thanh_cong'], DB::table('lich_su_gui_mail')
                ->where('ma_su_kien', $mail->getKey())->orderBy('lan_thu')->pluck('trang_thai_gui')->all());
            $this->assertSame($notice->so_lan_phat + 2, $notice->fresh()->so_lan_phat);
        }

        $this->assertSame(2, MailEvent::query()->whereKey($keys)->count());
        $this->assertSame($before, $this->snapshot($placedOn, $paidOn));
        $this->assertPaymentSummary($placedOn, $paidOn, $before);
    }

    private function snapshot(Carbon $start, Carbon $lastDay): array
    {
        $end = $lastDay->copy()->addDay();
        $receipts = DB::table('thanh_toan')->where('la_giao_dich_chot', true)
            ->whereIn('trang_thai_thanh_toan', [ThanhToan::DA_THANH_TOAN, ThanhToan::HOAN_TIEN])
            ->where('thoi_gian_thanh_toan', '>=', $start)->where('thoi_gian_thanh_toan', '<', $end);
        $refunds = DB::table('yeu_cau_hoan_tien')->where('trang_thai_hoan', YeuCauHoanTien::THANH_CONG)
            ->where('ngay_hoan_tat', '>=', $start)->where('ngay_hoan_tat', '<', $end);
        $gross = (int) $receipts->sum('so_tien');
        $refunded = (int) $refunds->sum('so_tien');

        return [
            'orders' => DB::table('don_hang')->where('ngay_dat', '>=', $start)->where('ngay_dat', '<', $end)->count(),
            'receipts' => $receipts->count(), 'refunds' => $refunds->count(),
            'gross' => $gross, 'refunded' => $refunded, 'net' => $gross - $refunded,
        ];
    }

    private function assertPaymentSummary(Carbon $start, Carbon $end, array $expected): void
    {
        $query = http_build_query(['tu_ngay' => $start->toDateString(), 'den_ngay' => $end->toDateString()]);
        $this->getJson('/api/v1/admin/payments/summary?'.$query)->assertOk()
            ->assertJsonPath('data.tong.tong_thu', $expected['gross'])
            ->assertJsonPath('data.tong.tong_hoan', $expected['refunded'])
            ->assertJsonPath('data.tong.thuc_thu', $expected['net'])
            ->assertJsonPath('data.tong.so_lan_thu', $expected['receipts'])
            ->assertJsonPath('data.tong.so_lan_hoan', $expected['refunds']);
    }

    private function addLineItems(ThanhToan $payment): void
    {
        $this->seed(ProductDemoSeeder::class);
        foreach ([101 => 4000000, 102 => 2400000] as $id => $price) {
            DB::table('chi_tiet_don_hang')->insert([
                'ma_don_hang' => $payment->ma_don_hang, 'ma_bien_the' => $id,
                'ma_sku_luc_mua' => 'A02-'.$id, 'ten_san_pham_luc_mua' => 'Xe thử',
                'thong_tin_bien_the_luc_mua' => 'Cấu hình thử', 'so_luong' => 1,
                'don_gia_luc_mua' => $price, 'thanh_tien' => $price,
            ]);
        }
    }
}
