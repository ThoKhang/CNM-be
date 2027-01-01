<?php

namespace Tests\Feature\ThanhToan;

use App\Contracts\MailEventSender;
use App\Contracts\MailSendResult;
use App\Jobs\SendMailEvent;
use App\Listeners\DangKyThuThanhToan;
use App\Models\DonHang;
use App\Models\MailEvent;
use App\Models\ThanhToan;
use App\Models\ThongBaoThanhToan;
use App\Models\YeuCauHoanTien;
use App\Services\MailEventDispatcher;
use Database\Seeders\ProductDemoSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;

class DashboardMailReplayTest extends ThanhToanTestCase
{
    public function test_payment_totals_do_not_change_when_mail_fails_retries_and_is_replayed(): void
    {
        Queue::fake();
        $buyer = $this->taoNguoiDung();
        $admin = $this->taoNguoiDung('admin');
        $paidOrder = $this->taoDon($buyer, 6400000);
        $expired = $this->thanhToanMoi($buyer, $paidOrder);
        $this->guiWebhook($this->suKien('checkout.session.expired', $this->stripe->hetHan($expired->ma_phien_stripe)))
            ->assertOk();
        $this->assertSame(ThanhToan::HET_HAN, $expired->refresh()->trang_thai_thanh_toan);

        $failed = $this->thanhToanMoi($buyer, $paidOrder);
        $unpaidSession = $this->stripe->hoanTatChuaThu($failed->ma_phien_stripe);
        $this->guiWebhook($this->suKien('checkout.session.completed', $unpaidSession))->assertOk();
        $this->guiWebhook($this->suKien('checkout.session.async_payment_failed', $unpaidSession))->assertOk();
        $this->assertSame(ThanhToan::THAT_BAI, $failed->refresh()->trang_thai_thanh_toan);

        $paid = $this->thanhToanMoi($buyer, $paidOrder);
        $refunded = $this->thanhToanMoi($buyer, $this->taoDon($buyer, 2000000));
        foreach ([$paid, $refunded] as $payment) {
            $this->guiWebhook($this->suKien('checkout.session.completed', $this->stripe->traTien($payment->ma_phien_stripe)))
                ->assertOk();
            $payment->refresh();
            $this->assertSame(ThanhToan::DA_THANH_TOAN, $payment->trang_thai_thanh_toan);
        }
        $this->assertSame(3, $paidOrder->thanhToan()->count());
        $this->assertSame(1, $paidOrder->thanhToan()->where('la_giao_dich_chot', true)->count());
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
        $placedOn = Carbon::parse($firstOrder, 'UTC')->setTimezone('Asia/Ho_Chi_Minh')->startOfDay();
        $paidOn = now('Asia/Ho_Chi_Minh')->startOfDay();
        $before = $this->snapshot($placedOn, $paidOn);
        $this->assertSame([
            'orders' => 2, 'receipts' => 2, 'refunds' => 1,
            'gross' => 8400000, 'refunded' => 2000000, 'net' => 6400000,
        ], $before);
        $this->actingAs($admin, 'sanctum');
        $this->assertPaymentSummary($placedOn, $paidOn, $before);
        $startVn = Carbon::parse($firstOrder, 'UTC')->tz('Asia/Ho_Chi_Minh')->toDateString();
        $endVn = now('Asia/Ho_Chi_Minh')->toDateString();
        $dashboard = $this->dashboard($startVn, $endVn)->assertOk()
            ->assertJsonPath('data.tong.don_hang', 2)
            ->assertJsonPath('data.tong.don_can_xu_ly', 1)
            ->assertJsonPath('data.tong.tong_thu', 8400000)
            ->assertJsonPath('data.tong.tong_hoan', 2000000)
            ->assertJsonPath('data.tong.thuc_thu', 6400000)
            ->assertJsonPath('data.tong.da_ban', 0)
            ->assertJsonCount(1, 'data.don_can_xu_ly')->json('data');

        $dispatcher = app(MailEventDispatcher::class);
        $keys = array_map(fn (ThongBaoThanhToan $notice) => DangKyThuThanhToan::maSuKien(
            $notice->loai_thong_bao, (int) $notice->getKey()
        ), $notices);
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
            $mail = MailEvent::findOrFail($keys[$index]);
            $this->assertSame(MailEvent::CHO_XU_LY, $mail->trang_thai);
            $this->assertSame($buyer->getKey(), $mail->ma_nguoi_nhan);
            ThongBaoThanhToan::phat($notice->loai_thong_bao, (int) $notice->ma_tham_chieu);
            $firstJob = new SendMailEvent($keys[$index], 1);
            $firstJob->handle($dispatcher, $sender);
            $waiting = MailEvent::findOrFail($keys[$index]);
            $this->assertSame(MailEvent::CHO_THU_LAI, $waiting->trang_thai);
            $this->assertSame($before, $this->snapshot($placedOn, $paidOn));
            $retryJob = new SendMailEvent($keys[$index], 2);
            $retryJob->handle($dispatcher, $sender);
            $this->assertSame(1, $waiting->fresh()->so_lan_thu);
            $this->travelTo($waiting->thu_lai_luc, fn () => $retryJob->handle($dispatcher, $sender));
            ThongBaoThanhToan::phat($notice->loai_thong_bao, (int) $notice->ma_tham_chieu);
            $firstJob->handle($dispatcher, $sender);
            $retryJob->handle($dispatcher, $sender);

            $mail = MailEvent::findOrFail($keys[$index]);
            $this->assertSame(MailEvent::THANH_CONG, $mail->trang_thai);
            $this->assertSame(2, $mail->so_lan_thu);
            $this->assertSame(['that_bai', 'thanh_cong'], DB::table('lich_su_gui_mail')
                ->where('ma_su_kien', $mail->getKey())->orderBy('lan_thu')->pluck('trang_thai_gui')->all());
            $this->assertSame($notice->so_lan_phat + 2, $notice->fresh()->so_lan_phat);
            $this->assertCount(1, Queue::pushed(SendMailEvent::class, fn (SendMailEvent $job) => $job->maSuKien === $keys[$index] && $job->lanThu === 1));
        }

        $this->assertSame(2, MailEvent::query()->whereKey($keys)->count());
        $this->assertSame($before, $this->snapshot($placedOn, $paidOn));
        $this->assertPaymentSummary($placedOn, $paidOn, $before);
        $this->assertSame($dashboard, $this->dashboard($startVn, $endVn)->assertOk()->json('data'));
        $this->assertVietnameseDayBoundaries($paid, $refunded);
    }

    public function test_dashboard_requires_admin_and_a_valid_paired_period(): void
    {
        $this->getJson('/api/v1/admin/dashboard')->assertUnauthorized();
        $this->actingAs($this->taoNguoiDung(), 'sanctum')
            ->getJson('/api/v1/admin/dashboard')->assertForbidden();
        $this->actingAs($this->taoNguoiDung('admin'), 'sanctum');
        $this->getJson('/api/v1/admin/dashboard?tu_ngay=2026-12-26')->assertUnprocessable();
        $this->dashboard('2026-12-27', '2026-12-26')->assertUnprocessable();
        $this->dashboard('2026-12-27', '2026-12-32')->assertUnprocessable();
        $this->dashboard('2026-12-27', '2028-12-26')->assertUnprocessable();
        $this->getJson('/api/v1/admin/dashboard')->assertOk()
            ->assertJsonCount(7, 'data.doanh_thu_theo_ngay')
            ->assertJsonPath('data.tong.thuc_thu', 0)
            ->assertJsonPath('data.tong.don_hang', 0);
    }

    private function assertVietnameseDayBoundaries(ThanhToan $paid, ThanhToan $refunded): void
    {
        $next = now('Asia/Ho_Chi_Minh')->addDays(2)->startOfDay();
        $day = $next->copy()->subDay()->toDateString();
        $midnight = $next->copy()->utc();
        $beforeMidnight = $midnight->copy()->subSecond();

        DB::table('thanh_toan')->whereIn('ma_thanh_toan', [$paid->getKey(), $refunded->getKey()])
            ->update(['thoi_gian_thanh_toan' => $beforeMidnight, 'ngay_cap_nhat' => $beforeMidnight]);
        DB::table('yeu_cau_hoan_tien')->where('ma_thanh_toan', $refunded->getKey())
            ->update(['ngay_hoan_tat' => $midnight, 'ngay_cap_nhat' => $midnight]);
        DB::table('don_hang')->where('ma_don_hang', $paid->ma_don_hang)->update([
            'trang_thai_don_hang' => DonHang::DA_GIAO, 'ngay_xac_nhan' => $beforeMidnight,
            'ngay_giao_hang' => $beforeMidnight, 'ngay_cap_nhat' => $midnight,
        ]);
        DB::table('lich_su_trang_thai_don_hang')->insert([
            'ma_don_hang' => $paid->ma_don_hang, 'trang_thai_cu' => DonHang::DANG_GIAO,
            'trang_thai_moi' => DonHang::DA_GIAO, 'ngay_tao' => $midnight,
        ]);
        DB::table('bien_the_san_pham')->whereNotIn('ma_bien_the', [101, 102])
            ->where('so_luong_ton', '<=', 3)->update(['so_luong_ton' => 4]);
        DB::table('bien_the_san_pham')->where('ma_bien_the', 101)->update(['so_luong_ton' => 0]);
        DB::table('bien_the_san_pham')->where('ma_bien_the', 102)->update(['so_luong_ton' => 3]);

        $this->dashboard($day, $day)->assertOk()
            ->assertJsonPath('data.doanh_thu_theo_ngay.0.thuc_thu', 8400000)
            ->assertJsonPath('data.tong.tong_hoan', 0)
            ->assertJsonPath('data.tong.da_ban', 0)
            ->assertJsonPath('data.tong.don_hang', 0)
            ->assertJsonPath('data.tong.sap_het', 1)
            ->assertJsonPath('data.tong.het_hang', 1);
        $this->dashboard($next->toDateString(), $next->toDateString())->assertOk()
            ->assertJsonPath('data.doanh_thu_theo_ngay.0.thuc_thu', -2000000)
            ->assertJsonPath('data.tong.tong_thu', 0)
            ->assertJsonPath('data.tong.don_hang', 0)
            ->assertJsonPath('data.tong.da_ban', 2)
            ->assertJsonPath('data.ban_chay.0.so_luong', 2)
            ->assertJsonPath('data.tong.sap_het', 1)
            ->assertJsonPath('data.tong.het_hang', 1);

        $this->dashboard($day, $next->toDateString())->assertOk()
            ->assertJsonPath('data.tong.tong_thu', 8400000)
            ->assertJsonPath('data.tong.tong_hoan', 2000000)
            ->assertJsonPath('data.tong.thuc_thu', 6400000)
            ->assertJsonPath('data.tong.da_ban', 2)
            ->assertJsonCount(2, 'data.doanh_thu_theo_ngay')
            ->assertJsonPath('data.doanh_thu_theo_ngay.0.thuc_thu', 8400000)
            ->assertJsonPath('data.doanh_thu_theo_ngay.1.thuc_thu', -2000000);
    }

    private function dashboard(string $start, string $end): TestResponse
    {
        return $this->getJson('/api/v1/admin/dashboard?'.http_build_query(['tu_ngay' => $start, 'den_ngay' => $end]));
    }

    private function snapshot(Carbon $start, Carbon $lastDay): array
    {
        $end = $lastDay->copy()->addDay()->utc();
        $start = $start->copy()->utc();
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
