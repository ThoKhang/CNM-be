<?php

namespace Tests\Feature\ThanhToan;

use App\Models\CanhBaoDoiSoat;
use App\Models\DonHang;
use App\Models\ThanhToan;
use App\Models\User;
use App\Services\Orders\OrderLifecycle;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

/** BE-DQ-3, BE-DQ-4 · A11-06, A11-07, A11-09 · Khoản thu lệch được khép lại sau khi hoàn đủ. */
class DoiSoatSauHoanTest extends ThanhToanTestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->taoNguoiDung('admin');
    }

    /** Tiền về sau khi đơn đã hủy. */
    private function tienDenMuon(): ThanhToan
    {
        $tt = $this->thanhToanMoi();
        DB::table('don_hang')->where('ma_don_hang', $tt->ma_don_hang)->update([
            'trang_thai_don_hang' => DonHang::DA_HUY, 'ngay_huy' => now(), 'ly_do_huy' => 'Quá hạn',
        ]);
        $this->guiWebhook($this->suKien('checkout.session.completed', $this->stripe->traTien($tt->ma_phien_stripe)))->assertOk();

        return $tt->refresh();
    }

    /**
     * Lần A bị coi là hết hạn, khách trả lần B rồi tiền của A mới tới.
     *
     * @return array{0: ThanhToan, 1: ThanhToan, 2: User}
     */
    private function thuTrung(): array
    {
        $chu = $this->taoNguoiDung();
        $don = $this->taoDon($chu, han: '+5 hours');
        $a = $this->thanhToanMoi($chu, $don);
        $this->guiWebhook($this->suKien('checkout.session.expired', ['status' => 'expired'] + $this->stripe->doiTuongWebhook($a->ma_phien_stripe)))->assertOk();
        $b = $this->thanhToanMoi($chu, $don);
        foreach ([$b, $a] as $tt) {
            $this->guiWebhook($this->suKien('checkout.session.completed', $this->stripe->traTien($tt->ma_phien_stripe)))->assertOk();
        }

        return [$a->refresh(), $b->refresh(), $chu];
    }

    private function hoan(ThanhToan $tt, string $khoa): TestResponse
    {
        return $this->actingAs($this->admin, 'sanctum')->postJson("/api/v1/admin/payments/{$tt->ma_thanh_toan}/refund", [
            'khoa_yeu_cau' => $khoa, 'ly_do' => 'Hoàn khoản thu lệch',
        ]);
    }

    private function doiSoat(ThanhToan $tt): TestResponse
    {
        return $this->actingAs($this->admin, 'sanctum')->postJson("/api/v1/admin/payments/{$tt->ma_thanh_toan}/reconcile");
    }

    private function canhBao(ThanhToan $tt, string $loai): CanhBaoDoiSoat
    {
        return CanhBaoDoiSoat::query()->where('ma_thanh_toan', $tt->ma_thanh_toan)->where('loai_canh_bao', $loai)->sole();
    }

    private function coTrongBatThuong(ThanhToan $tt): bool
    {
        $ds = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/payments?bat_thuong=1&q='.$tt->ma_phien_stripe)->assertOk();

        return $ds->json('meta.total') === 1;
    }

    public function test_hoan_du_khoan_den_muon_dong_canh_bao_va_ghi_nguoi_xu_ly(): void
    {
        $this->stripe->trangThaiHoanMacDinh = 'succeeded';
        $tt = $this->tienDenMuon();
        $this->assertTrue($this->coTrongBatThuong($tt));

        $this->hoan($tt, 'hoan-den-muon-01')->assertCreated();

        $canhBao = $this->canhBao($tt, 'tien_den_muon');
        $this->assertTrue($canhBao->da_xu_ly);
        $this->assertNotNull($canhBao->ngay_xu_ly);
        $this->assertSame($this->admin->getKey(), (int) $canhBao->ma_nguoi_xu_ly);
        $this->assertSame('khop', $tt->refresh()->trang_thai_doi_soat);
        $this->assertFalse($this->coTrongBatThuong($tt));
    }

    public function test_hoan_dang_cho_van_giu_canh_bao(): void
    {
        $tt = $this->tienDenMuon();

        $this->hoan($tt, 'hoan-den-muon-02')->assertStatus(202);

        $this->assertFalse($this->canhBao($tt, 'tien_den_muon')->da_xu_ly);
        $this->assertSame('lech', $tt->refresh()->trang_thai_doi_soat);
    }

    public function test_hoan_that_bai_sau_thanh_cong_mo_lai_canh_bao(): void
    {
        $this->stripe->trangThaiHoanMacDinh = 'succeeded';
        $tt = $this->tienDenMuon();
        $maHoan = $this->hoan($tt, 'hoan-den-muon-03')->json('data.ma_hoan_stripe');

        $this->guiWebhook($this->suKien('refund.failed', $this->stripe->datTrangThaiHoan($maHoan, 'failed', 'lost_or_stolen_card')))->assertOk();

        $canhBao = $this->canhBao($tt, 'tien_den_muon');
        $this->assertFalse($canhBao->da_xu_ly);
        $this->assertNull($canhBao->ngay_xu_ly);
        $this->assertSame('lech', $tt->refresh()->trang_thai_doi_soat);
        $this->assertTrue($this->coTrongBatThuong($tt));
    }

    public function test_hoan_khoan_thu_trung_xong_thi_don_huy_duoc(): void
    {
        $this->stripe->trangThaiHoanMacDinh = 'succeeded';
        [$a, $b, $chu] = $this->thuTrung();
        $this->hoan($a, 'hoan-thu-trung-01')->assertCreated();

        $don = app(OrderLifecycle::class)->cancel(DonHang::query()->findOrFail($a->ma_don_hang), $chu, 'Khách đổi ý');

        $this->assertSame(DonHang::DA_HUY, $don->trang_thai_don_hang);
        $this->assertDatabaseHas('yeu_cau_hoan_tien', ['ma_thanh_toan' => $b->ma_thanh_toan, 'nguon_yeu_cau' => 'huy_don']);
    }

    public function test_mat_mang_khi_doi_soat_khong_xoa_dau_lech(): void
    {
        [$a] = $this->thuTrung();
        $this->stripe->loiLanToi = 'ket_noi';

        $this->doiSoat($a)->assertOk()->assertJsonPath('data.ket_qua', 'chua_ro')->assertJsonPath('data.sau.trang_thai_doi_soat', 'lech');
        $this->artisan('thanh-toan:quet')->assertSuccessful();

        $this->assertSame('lech', $a->refresh()->trang_thai_doi_soat, 'Khoản thu trùng chưa hoàn không được coi là khớp');
    }

    public function test_khoan_thu_chua_chot_khong_bao_gio_duoc_ghi_khop(): void
    {
        [$a] = $this->thuTrung();
        // Dữ liệu cũ đã bị ghi đè thành chua_ro trước bản sửa.
        ThanhToan::query()->whereKey($a->ma_thanh_toan)->update(['trang_thai_doi_soat' => 'chua_ro']);

        $this->doiSoat($a)->assertOk()->assertJsonPath('data.sau.trang_thai_doi_soat', 'lech');
    }

    public function test_stripe_tu_choi_khi_doi_soat_tra_502_co_ma_loi(): void
    {
        $tt = $this->thanhToanMoi();
        $this->stripe->loiLanToi = 'tu_choi';

        $this->doiSoat($tt)->assertStatus(502)->assertJsonPath('code', 'STRIPE_TU_CHOI');

        $this->assertSame(ThanhToan::CHUA_THANH_TOAN, $tt->refresh()->trang_thai_thanh_toan);
        $this->assertNotNull($tt->ngay_doi_soat);
    }

    public function test_giao_dich_bi_tu_choi_khong_chan_luot_quet_cua_giao_dich_sau(): void
    {
        $hong = $this->thanhToanMoi();
        $cho = $this->thanhToanMoi();
        ThanhToan::query()->whereKey([$hong->ma_thanh_toan, $cho->ma_thanh_toan])->update(['het_han_phien' => now()->subMinutes(5)]);
        unset($this->stripe->phien[$hong->ma_phien_stripe]); // Stripe trả resource_missing ở mọi lượt.
        $this->stripe->hetHan($cho->ma_phien_stripe);

        $this->artisan('thanh-toan:quet', ['--gioi-han' => 1])->assertSuccessful();
        $this->artisan('thanh-toan:quet', ['--gioi-han' => 1])->assertSuccessful();

        $this->assertSame(ThanhToan::HET_HAN, $cho->refresh()->trang_thai_thanh_toan);
    }
}
