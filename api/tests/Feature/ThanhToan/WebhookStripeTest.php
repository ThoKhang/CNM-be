<?php

namespace Tests\Feature\ThanhToan;

use App\Models\DonHang;
use App\Models\SuKienWebhookStripe;
use App\Models\ThanhToan;
use Illuminate\Support\Facades\DB;

/** BE-DQ-T1 · H02-02, H02-03, H02-04, H02-05, H02-06, H02-07. */
class WebhookStripeTest extends ThanhToanTestCase
{
    public function test_chu_ky_sai_bi_tu_choi_va_khong_luu(): void
    {
        $tt = $this->thanhToanMoi();
        $suKien = $this->suKien('checkout.session.completed', $this->stripe->traTien($tt->ma_phien_stripe), 'evt_chu_ky_sai');

        $this->guiWebhook($suKien, 'whsec_sai')->assertStatus(400)->assertJsonPath('code', 'CHU_KY_KHONG_HOP_LE');
        $this->call('POST', '/api/v1/stripe/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($suKien))
            ->assertStatus(400);

        $this->assertDatabaseMissing('su_kien_webhook_stripe', ['ma_su_kien_stripe' => 'evt_chu_ky_sai']);
        $this->assertSame('chua_thanh_toan', $tt->refresh()->trang_thai_thanh_toan);
    }

    public function test_noi_dung_bi_sua_sau_khi_ky_bi_tu_choi(): void
    {
        $tt = $this->thanhToanMoi();
        $suKien = $this->suKien('checkout.session.completed', $this->stripe->traTien($tt->ma_phien_stripe));
        $payload = json_encode($suKien);
        $t = time();
        $chuKy = hash_hmac('sha256', $t.'.'.$payload, $this->webhookSecret);
        $suaDoi = str_replace('"paid"', '"PAID"', $payload);

        $this->call('POST', '/api/v1/stripe/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => "t={$t},v1={$chuKy}",
        ], $suaDoi)->assertStatus(400);
    }

    public function test_thanh_toan_thanh_cong_chot_don_va_ghi_mot_thong_bao(): void
    {
        $tt = $this->thanhToanMoi();

        $this->guiWebhook($this->suKien('checkout.session.completed', $this->stripe->traTien($tt->ma_phien_stripe), 'evt_ok_1'))
            ->assertOk()->assertJson(['received' => true]);

        $tt->refresh();
        $this->assertSame('da_thanh_toan', $tt->trang_thai_thanh_toan);
        $this->assertTrue($tt->la_giao_dich_chot);
        $this->assertSame('khop', $tt->trang_thai_doi_soat);
        $this->assertNotNull($tt->ma_payment_intent_stripe);
        $this->assertSame('cho_xac_nhan', DonHang::query()->find($tt->ma_don_hang)->trang_thai_don_hang);
        $this->assertSame(1, DB::table('lich_su_trang_thai_don_hang')->where('ma_don_hang', $tt->ma_don_hang)->count());
        $this->assertSame(1, $this->soThongBao($tt->ma_don_hang, 'da_thu'));

        $sk = $this->suKienTheoMa('evt_ok_1');
        $this->assertSame('da_xu_ly', $sk->trang_thai_xu_ly);
        $this->assertSame('da_chot', $sk->ket_qua_xu_ly);
        $this->assertSame((int) $tt->ma_thanh_toan, (int) $sk->ma_thanh_toan);
    }

    public function test_cung_su_kien_gui_hai_lan_chi_chot_mot_lan(): void
    {
        $tt = $this->thanhToanMoi();
        $suKien = $this->suKien('checkout.session.completed', $this->stripe->traTien($tt->ma_phien_stripe), 'evt_lap_1');

        $this->guiWebhook($suKien)->assertOk();
        $this->guiWebhook($suKien)->assertOk();

        $this->assertSame(1, SuKienWebhookStripe::query()->where('ma_su_kien_stripe', 'evt_lap_1')->count());
        $this->assertSame(1, $this->suKienTheoMa('evt_lap_1')->so_lan_xu_ly);
        $this->assertSame(1, $this->soThongBao($tt->ma_don_hang));
        $this->assertSame(1, DB::table('lich_su_trang_thai_don_hang')->where('ma_don_hang', $tt->ma_don_hang)->count());
    }

    public function test_hai_su_kien_khac_id_cung_lan_thu_khong_chot_hai_lan(): void
    {
        $tt = $this->thanhToanMoi();
        $phien = $this->stripe->traTien($tt->ma_phien_stripe);

        $this->guiWebhook($this->suKien('checkout.session.completed', $phien, 'evt_a'))->assertOk();
        $this->guiWebhook($this->suKien('checkout.session.async_payment_succeeded', $phien, 'evt_b'))->assertOk();

        $this->assertSame('khong_doi', $this->suKienTheoMa('evt_b')->ket_qua_xu_ly);
        $this->assertSame(1, ThanhToan::query()->where('ma_don_hang', $tt->ma_don_hang)->where('la_giao_dich_chot', true)->count());
        $this->assertSame(1, $this->soThongBao($tt->ma_don_hang));
    }

    public function test_het_han_den_sau_da_thu_khong_lui_trang_thai(): void
    {
        $tt = $this->thanhToanMoi();
        $phien = $this->stripe->traTien($tt->ma_phien_stripe);
        $hetHan = ['status' => 'expired', 'payment_status' => 'unpaid'] + $phien;

        $this->guiWebhook($this->suKien('checkout.session.completed', $phien))->assertOk();
        $this->guiWebhook($this->suKien('checkout.session.expired', $hetHan, 'evt_tre'))->assertOk();

        $this->assertSame('da_thanh_toan', $tt->refresh()->trang_thai_thanh_toan);
        $this->assertSame('bo_qua_khong_lui', $this->suKienTheoMa('evt_tre')->ket_qua_xu_ly);
    }

    public function test_het_han_va_that_bai_bat_dong_bo(): void
    {
        $a = $this->thanhToanMoi();
        $this->guiWebhook($this->suKien('checkout.session.expired', $this->stripe->hetHan($a->ma_phien_stripe)))->assertOk();
        $this->assertSame('het_han', $a->refresh()->trang_thai_thanh_toan);
        $this->assertSame('cho_thanh_toan', DonHang::query()->find($a->ma_don_hang)->trang_thai_don_hang);

        $b = $this->thanhToanMoi();
        $cho = $this->stripe->hoanTatChuaThu($b->ma_phien_stripe);
        $this->guiWebhook($this->suKien('checkout.session.completed', $cho))->assertOk();
        $this->assertSame('dang_xu_ly', $b->refresh()->trang_thai_thanh_toan);

        $this->guiWebhook($this->suKien('checkout.session.async_payment_failed', $cho))->assertOk();
        $this->assertSame('that_bai', $b->refresh()->trang_thai_thanh_toan);
        $this->assertSame(0, $this->soThongBao($b->ma_don_hang));
    }

    public function test_webhook_den_truoc_khi_luu_ma_phien_van_tim_theo_metadata(): void
    {
        $tt = $this->thanhToanMoi();
        $phien = $this->stripe->traTien($tt->ma_phien_stripe);
        ThanhToan::query()->whereKey($tt->getKey())->update(['ma_phien_stripe' => null]);

        $this->guiWebhook($this->suKien('checkout.session.completed', $phien))->assertOk();

        $tt->refresh();
        $this->assertSame($phien['id'], $tt->ma_phien_stripe);
        $this->assertTrue($tt->la_giao_dich_chot);
    }

    public function test_webhook_khong_phu_thuoc_cookie_hay_csrf_ke_ca_khi_co_origin_fe(): void
    {
        $suKien = $this->suKien('customer.created', ['id' => 'cus_2', 'object' => 'customer'], 'evt_origin');

        $this->withHeader('Origin', config('cors.allowed_origins.0'))->guiWebhook($suKien)->assertOk();
        $this->assertSame('da_xu_ly', $this->suKienTheoMa('evt_origin')->trang_thai_xu_ly);
        // Laravel tắt CSRF khi chạy unit test; việc các route khác vẫn trả 419 được kiểm bằng curl trên server (xem phiếu báo cáo).
    }

    public function test_loai_su_kien_khong_dung_duoc_luu_va_danh_dau_bo_qua(): void
    {
        $this->guiWebhook($this->suKien('customer.created', ['id' => 'cus_1', 'object' => 'customer'], 'evt_khac'))->assertOk();

        $sk = $this->suKienTheoMa('evt_khac');
        $this->assertSame('da_xu_ly', $sk->trang_thai_xu_ly);
        $this->assertSame('bo_qua_loai_khong_dung', $sk->ket_qua_xu_ly);
    }
}
