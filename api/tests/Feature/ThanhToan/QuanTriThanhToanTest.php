<?php

namespace Tests\Feature\ThanhToan;

use App\Models\SuKienWebhookStripe;
use App\Models\ThanhToan;
use App\Models\User;
use App\Models\YeuCauHoanTien;

/** BE-DQ-4, BE-DQ-5 · A11-01…A11-11 và dữ liệu thu trừ hoàn cho NH. */
class QuanTriThanhToanTest extends ThanhToanTestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->taoNguoiDung('admin');
    }

    private function daThu(): ThanhToan
    {
        $tt = $this->thanhToanMoi();
        $this->guiWebhook($this->suKien('checkout.session.completed', $this->stripe->traTien($tt->ma_phien_stripe)))->assertOk();

        return $tt->refresh();
    }

    public function test_chi_admin_duoc_vao_api_quan_tri(): void
    {
        $this->actingAs($this->taoNguoiDung(), 'sanctum')->getJson('/api/v1/admin/payments')
            ->assertForbidden()->assertJsonPath('code', 'KHONG_CO_QUYEN');
        $this->actingAs($this->taoNguoiDung(), 'sanctum')->postJson('/api/v1/admin/webhooks/1/retry')->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/admin/webhooks')->assertUnauthorized();
    }

    public function test_danh_sach_loc_va_tim_theo_ma_stripe(): void
    {
        $da = $this->daThu();
        $chua = $this->thanhToanMoi();
        $api = $this->actingAs($this->admin, 'sanctum');

        $api->getJson('/api/v1/admin/payments?q='.$da->ma_payment_intent_stripe)
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.ma_thanh_toan', (string) $da->ma_thanh_toan)
            ->assertJsonPath('meta.total', 1);
        $api->getJson('/api/v1/admin/payments?q='.$chua->ma_phien_stripe)
            ->assertJsonPath('data.0.ma_thanh_toan', (string) $chua->ma_thanh_toan);

        $loc = $api->getJson('/api/v1/admin/payments?trang_thai_thanh_toan=da_thanh_toan&per_page=50')->assertOk();
        $this->assertContains((string) $da->ma_thanh_toan, array_column($loc->json('data'), 'ma_thanh_toan'));
        $this->assertNotContains((string) $chua->ma_thanh_toan, array_column($loc->json('data'), 'ma_thanh_toan'));

        $api->getJson('/api/v1/admin/payments?trang_thai_thanh_toan=sai')->assertUnprocessable();
    }

    public function test_loc_giao_dich_bat_thuong(): void
    {
        $tt = $this->thanhToanMoi();
        $this->guiWebhook($this->suKien('checkout.session.completed', $this->stripe->traTien($tt->ma_phien_stripe, soTien: 5)))->assertOk();
        $binhThuong = $this->daThu();

        $ds = $this->actingAs($this->admin, 'sanctum')->getJson('/api/v1/admin/payments?bat_thuong=1&per_page=50')->assertOk();
        $ma = array_column($ds->json('data'), 'ma_thanh_toan');

        $this->assertContains((string) $tt->ma_thanh_toan, $ma);
        $this->assertNotContains((string) $binhThuong->ma_thanh_toan, $ma);
    }

    public function test_chi_tiet_kem_lan_thu_su_kien_canh_bao_va_hoan(): void
    {
        $tt = $this->daThu();

        $this->actingAs($this->admin, 'sanctum')->getJson("/api/v1/admin/payments/{$tt->ma_thanh_toan}")
            ->assertOk()
            ->assertJsonPath('data.trang_thai_doi_soat', 'khop')
            ->assertJsonCount(1, 'data.su_kien')
            ->assertJsonCount(1, 'data.cac_lan_thu_cua_don')
            ->assertJsonPath('data.hoan_tien', []);
    }

    public function test_doi_soat_qua_api_tra_truoc_sau_va_stripe(): void
    {
        $tt = $this->thanhToanMoi();
        $this->stripe->traTien($tt->ma_phien_stripe);

        $this->actingAs($this->admin, 'sanctum')->postJson("/api/v1/admin/payments/{$tt->ma_thanh_toan}/reconcile")
            ->assertOk()
            ->assertJsonPath('data.truoc.trang_thai_thanh_toan', 'chua_thanh_toan')
            ->assertJsonPath('data.stripe.payment_status', 'paid')
            ->assertJsonPath('data.sau.trang_thai_thanh_toan', 'da_thanh_toan')
            ->assertJsonPath('data.sau.trang_thai_doi_soat', 'khop');
    }

    public function test_lich_su_webhook_va_xu_ly_lai_ghi_nguoi_yeu_cau(): void
    {
        $tt = $this->thanhToanMoi();
        $this->guiWebhook($this->suKien('checkout.session.completed', $this->stripe->traTien($tt->ma_phien_stripe), 'evt_xu_ly_lai'))->assertOk();
        $sk = $this->suKienTheoMa('evt_xu_ly_lai');
        // Giả lập lần xử lý trước lỗi.
        SuKienWebhookStripe::query()->whereKey($sk->ma_su_kien)->update(['trang_thai_xu_ly' => 'that_bai', 'thong_bao_loi' => 'Lỗi giả lập', 'ngay_xu_ly' => now()]);
        $api = $this->actingAs($this->admin, 'sanctum');

        $api->getJson('/api/v1/admin/webhooks?trang_thai_xu_ly=that_bai&q=evt_xu_ly_lai')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.thong_bao_loi', 'Lỗi giả lập');

        $api->postJson("/api/v1/admin/webhooks/{$sk->ma_su_kien}/retry")
            ->assertOk()
            ->assertJsonPath('data.trang_thai_xu_ly', 'da_xu_ly')
            ->assertJsonPath('data.so_lan_yeu_cau_xu_ly_lai', 1)
            ->assertJsonPath('data.ma_nguoi_yeu_cau_xu_ly_lai', (string) $this->admin->getKey());

        $api->postJson("/api/v1/admin/webhooks/{$sk->ma_su_kien}/retry")->assertStatus(409)->assertJsonPath('code', 'DA_XU_LY');
        $this->assertSame(1, $this->soThongBao($tt->ma_don_hang), 'Xử lý lại không gửi thông báo lần hai');

        $chiTiet = $api->getJson("/api/v1/admin/webhooks/{$sk->ma_su_kien}")->assertOk();
        $this->assertSame('paid', $chiTiet->json('data.tom_tat_doi_tuong.payment_status'));
    }

    public function test_bao_cao_thu_tru_hoan_theo_ky_cho_nh(): void
    {
        $a = $this->daThu();
        $b = $this->daThu();
        $res = $this->actingAs($this->admin, 'sanctum')->postJson("/api/v1/admin/payments/{$b->ma_thanh_toan}/refund", [
            'khoa_yeu_cau' => 'bao-cao-hoan-01', 'ly_do' => 'Thử báo cáo',
        ]);
        $this->stripe->datTrangThaiHoan($res->json('data.ma_hoan_stripe'), 'succeeded');
        $this->guiWebhook($this->suKien('refund.updated', $this->stripe->hoan[$res->json('data.ma_hoan_stripe')]))->assertOk();
        $this->assertSame('thanh_cong', YeuCauHoanTien::query()->where('khoa_yeu_cau', 'bao-cao-hoan-01')->value('trang_thai_hoan'));

        $truoc = YeuCauHoanTien::query()->where('trang_thai_hoan', 'thanh_cong')->whereDate('ngay_hoan_tat', today())
            ->where('khoa_yeu_cau', '<>', 'bao-cao-hoan-01')->sum('so_tien');
        $thuTruoc = ThanhToan::query()->where('la_giao_dich_chot', true)->whereDate('thoi_gian_thanh_toan', today())
            ->whereNotIn('ma_thanh_toan', [$a->ma_thanh_toan, $b->ma_thanh_toan])->sum('so_tien');

        $ngay = today()->toDateString();
        $kq = $this->actingAs($this->admin, 'sanctum')->getJson("/api/v1/admin/payments/summary?tu_ngay={$ngay}&den_ngay={$ngay}")
            ->assertOk()->json('data');

        $this->assertSame((int) $thuTruoc + $a->so_tien + $b->so_tien, $kq['tong']['tong_thu']);
        $this->assertSame((int) $truoc + $b->so_tien, $kq['tong']['tong_hoan']);
        $this->assertSame($kq['tong']['tong_thu'] - $kq['tong']['tong_hoan'], $kq['tong']['thuc_thu']);
        $this->assertCount(1, $kq['theo_ngay']);
    }
}
