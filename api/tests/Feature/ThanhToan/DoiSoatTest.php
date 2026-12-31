<?php

namespace Tests\Feature\ThanhToan;

use App\Models\DonHang;
use App\Models\ThanhToan;
use App\Services\ThanhToan\DoiSoatService;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

/** BE-DQ-T2 · BE-DQ-3 · A11-06, A11-09, H02-04. */
class DoiSoatTest extends ThanhToanTestCase
{
    public function test_thu_den_sau_khi_don_huy_vao_doi_soat_khong_tu_giao(): void
    {
        $tt = $this->thanhToanMoi();
        // CH hủy đơn trong lúc khách vẫn đang ở trang Stripe.
        DB::table('don_hang')->where('ma_don_hang', $tt->ma_don_hang)->update([
            'trang_thai_don_hang' => DonHang::DA_HUY, 'ngay_huy' => now(), 'ly_do_huy' => 'Quá hạn',
        ]);

        $this->guiWebhook($this->suKien('checkout.session.completed', $this->stripe->traTien($tt->ma_phien_stripe), 'evt_muon'))->assertOk();

        $tt->refresh();
        $this->assertSame('da_thanh_toan', $tt->trang_thai_thanh_toan, 'Tiền thật đã về vẫn được ghi nhận');
        $this->assertFalse($tt->la_giao_dich_chot);
        $this->assertSame('lech', $tt->trang_thai_doi_soat);
        $this->assertSame('da_huy', DonHang::query()->find($tt->ma_don_hang)->trang_thai_don_hang, 'Không mở lại đơn đã hủy');
        $this->assertDatabaseHas('canh_bao_doi_soat', ['ma_thanh_toan' => $tt->ma_thanh_toan, 'loai_canh_bao' => 'tien_den_muon']);
        $this->assertSame(0, $this->soThongBao($tt->ma_don_hang), 'Không báo NC đã thu cho đơn hủy');
        $this->assertSame('tien_den_muon', $this->suKienTheoMa('evt_muon')->ket_qua_xu_ly);
    }

    public function test_lech_so_tien_bi_chan(): void
    {
        $tt = $this->thanhToanMoi();

        $this->guiWebhook($this->suKien('checkout.session.completed', $this->stripe->traTien($tt->ma_phien_stripe, soTien: 1000)))->assertOk();

        $tt->refresh();
        $this->assertFalse($tt->la_giao_dich_chot);
        $this->assertSame('lech', $tt->trang_thai_doi_soat);
        $this->assertSame('cho_thanh_toan', DonHang::query()->find($tt->ma_don_hang)->trang_thai_don_hang);
        $this->assertDatabaseHas('canh_bao_doi_soat', ['ma_thanh_toan' => $tt->ma_thanh_toan, 'loai_canh_bao' => 'lech_so_tien']);
    }

    public function test_phien_gan_don_khac_bi_chan(): void
    {
        $tt = $this->thanhToanMoi();
        $donKhac = $this->taoDon($this->taoNguoiDung());

        $phien = $this->stripe->traTien($tt->ma_phien_stripe, metadata: ['ma_don_hang' => (string) $donKhac->ma_don_hang]);
        $this->guiWebhook($this->suKien('checkout.session.completed', $phien))->assertOk();

        $this->assertFalse($tt->refresh()->la_giao_dich_chot);
        $this->assertDatabaseHas('canh_bao_doi_soat', ['ma_thanh_toan' => $tt->ma_thanh_toan, 'loai_canh_bao' => 'lech_don_hang']);
        $this->assertSame('cho_thanh_toan', $donKhac->refresh()->trang_thai_don_hang);
        $this->assertSame('cho_thanh_toan', DonHang::query()->find($tt->ma_don_hang)->trang_thai_don_hang);
    }

    public function test_tien_tra_sau_khi_lan_thu_khac_da_chot_ghi_thu_trung(): void
    {
        $chu = $this->taoNguoiDung();
        $don = $this->taoDon($chu, han: '+5 hours');
        $a = $this->thanhToanMoi($chu, $don);
        $phienA = $this->stripe->doiTuongWebhook($a->ma_phien_stripe);

        // Lần A bị coi là hết hạn ở BE (dù khách vẫn đang trả), khách mở lần B và trả xong.
        $this->guiWebhook($this->suKien('checkout.session.expired', ['status' => 'expired'] + $phienA))->assertOk();
        $b = $this->thanhToanMoi($chu, $don);
        $this->guiWebhook($this->suKien('checkout.session.completed', $this->stripe->traTien($b->ma_phien_stripe)))->assertOk();
        // Tiền của A đến muộn.
        $this->guiWebhook($this->suKien('checkout.session.completed', $this->stripe->traTien($a->ma_phien_stripe)))->assertOk();

        $this->assertTrue($b->refresh()->la_giao_dich_chot);
        $a->refresh();
        $this->assertSame('da_thanh_toan', $a->trang_thai_thanh_toan);
        $this->assertFalse($a->la_giao_dich_chot);
        $this->assertDatabaseHas('canh_bao_doi_soat', ['ma_thanh_toan' => $a->ma_thanh_toan, 'loai_canh_bao' => 'thu_trung']);
        $this->assertSame(1, $this->soThongBao($don->ma_don_hang, 'da_thu'));
    }

    public function test_doi_soat_lay_trang_thai_that_khi_webhook_bi_mat(): void
    {
        $tt = $this->thanhToanMoi();
        $this->stripe->traTien($tt->ma_phien_stripe); // Stripe đã thu, webhook chưa tới.

        $kq = app(DoiSoatService::class)->doiSoat($tt);

        $this->assertSame('chua_thanh_toan', $kq['truoc']['trang_thai_thanh_toan']);
        $this->assertSame('da_thanh_toan', $kq['sau']['trang_thai_thanh_toan']);
        $this->assertSame('khop', $kq['sau']['trang_thai_doi_soat']);
        $this->assertNotNull($kq['sau']['ma_charge_stripe']);
        $this->assertTrue($kq['sau']['la_giao_dich_chot']);
    }

    public function test_doi_soat_khi_stripe_khong_tra_loi_danh_dau_chua_ro(): void
    {
        $tt = $this->thanhToanMoi();
        $this->stripe->loiLanToi = 'ket_noi';

        $kq = app(DoiSoatService::class)->doiSoat($tt);

        $this->assertSame('chua_ro', $kq['ket_qua']);
        $this->assertSame('chua_ro', $tt->refresh()->trang_thai_doi_soat);
        $this->assertSame('chua_thanh_toan', $tt->trang_thai_thanh_toan);
    }

    public function test_doi_soat_truoc_huy_dong_phien_mo_va_bao_co_the_tra_kho(): void
    {
        $tt = $this->thanhToanMoi();

        $kq = app(DoiSoatService::class)->doiSoatTruocHuy($tt->ma_don_hang);

        $this->assertTrue($kq['co_the_huy']);
        $this->assertSame('expired', $this->stripe->phien[$tt->ma_phien_stripe]['status']);
        $this->assertSame('het_han', $tt->refresh()->trang_thai_thanh_toan);
    }

    public function test_doi_soat_truoc_huy_phat_hien_tien_da_ve_thi_khong_cho_huy(): void
    {
        $tt = $this->thanhToanMoi();
        $this->stripe->traTien($tt->ma_phien_stripe);

        $kq = app(DoiSoatService::class)->doiSoatTruocHuy($tt->ma_don_hang);

        $this->assertFalse($kq['co_the_huy']);
        $this->assertSame([(string) $tt->ma_thanh_toan], $kq['da_thu']);
        $this->assertSame('cho_xac_nhan', DonHang::query()->find($tt->ma_don_hang)->trang_thai_don_hang);
    }

    public function test_doi_soat_lan_thu_mat_phan_hoi_lay_lai_phien_bang_cung_khoa(): void
    {
        $chu = $this->taoNguoiDung();
        $don = $this->taoDon($chu);
        $this->stripe->matPhanHoiLanToi = true;
        $this->moPhien($chu, $don, 'tra-doi-soat-01')->assertStatus(202);
        $tt = ThanhToan::query()->where('khoa_yeu_cau', 'tra-doi-soat-01')->firstOrFail();

        $kq = app(DoiSoatService::class)->doiSoat($tt);

        $this->assertSame('da_lay_lai_phien', $kq['ket_qua']);
        $this->assertNotNull($tt->refresh()->ma_phien_stripe);
        $this->assertSame(1, $this->stripe->soLanTaoPhienThat);
    }

    public function test_chua_ro_roi_stripe_tu_choi_han_thi_het_chan_huy_don(): void
    {
        $chu = $this->taoNguoiDung();
        $don = $this->taoDon($chu);
        // Yêu cầu chưa từng tới Stripe, lệnh quét gọi lại vẫn mất mạng.
        $this->stripe->loiLanToi = 'ket_noi';
        $this->moPhien($chu, $don)->assertStatus(202);
        $tt = ThanhToan::query()->where('ma_don_hang', $don->ma_don_hang)->sole();
        $this->stripe->loiLanToi = 'ket_noi';
        app(DoiSoatService::class)->doiSoat($tt);
        $this->assertSame('chua_ro', $tt->refresh()->trang_thai_doi_soat);

        // Có mạng lại: Stripe không giữ kết quả nào cho khóa này và từ chối tham số, nên chắc chắn chưa có phiên.
        $this->stripe->loiLanToi = 'tu_choi';
        app(DoiSoatService::class)->doiSoat($tt);

        $this->assertSame('that_bai', $tt->refresh()->trang_thai_thanh_toan);
        $this->assertSame('khop', $tt->trang_thai_doi_soat);
        Sanctum::actingAs($chu, ['orders']);
        $this->postJson('/api/v1/orders/'.$don->ma_hien_thi_don_hang.'/cancel', ['ly_do_huy' => 'Đổi ý'])
            ->assertOk()->assertJsonPath('data.trang_thai_don_hang', DonHang::DA_HUY);
        $this->assertSame(0, $this->stripe->soLanTaoPhienThat);
    }

    public function test_bi_tu_choi_khi_khoa_chong_lap_da_qua_han_thi_van_chua_ro(): void
    {
        $chu = $this->taoNguoiDung();
        $don = $this->taoDon($chu);
        $this->stripe->matPhanHoiLanToi = true;
        $this->moPhien($chu, $don)->assertStatus(202);
        $tt = ThanhToan::query()->where('ma_don_hang', $don->ma_don_hang)->sole();
        $this->stripe->loiLanToi = 'ket_noi';
        app(DoiSoatService::class)->doiSoat($tt);

        // Stripe xóa khóa chống lặp sau 24 giờ nên lời từ chối không còn chứng minh lần đầu chưa tạo phiên.
        $this->travel(25)->hours();
        $this->stripe->loiLanToi = 'tu_choi';
        app(DoiSoatService::class)->doiSoat($tt);

        $this->assertSame('chua_ro', $tt->refresh()->trang_thai_doi_soat);
    }
}
