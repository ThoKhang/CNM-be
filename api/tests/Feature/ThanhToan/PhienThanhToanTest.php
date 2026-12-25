<?php

namespace Tests\Feature\ThanhToan;

use App\Models\DonHang;
use App\Models\ThanhToan;

/** BE-DQ-2 · H02-01, K09-05, H03-07 và BE-DQ-T3 (thử lại cùng khóa sau mất mạng). */
class PhienThanhToanTest extends ThanhToanTestCase
{
    public function test_tao_phien_checkout_vnd_dung_so_tien_va_han(): void
    {
        $chu = $this->taoNguoiDung();
        $don = $this->taoDon($chu, 6430000);

        $res = $this->moPhien($chu, $don, 'tra-lan-dau-0001');

        $res->assertCreated()
            ->assertJsonPath('data.trang_thai_thanh_toan', 'chua_thanh_toan')
            ->assertJsonPath('data.so_tien', 6430000)
            ->assertJsonPath('data.don_vi_tien_te', 'VND');
        $this->assertStringStartsWith('https://checkout.stripe.test/', $res->json('data.url'));

        $thamSo = array_values($this->stripe->theoKhoa)[0]['tham_so'];
        $this->assertSame('vnd', $thamSo['line_items'][0]['price_data']['currency']);
        $this->assertSame(6430000, $thamSo['line_items'][0]['price_data']['unit_amount'], 'VND không nhân 100');
        $this->assertSame((string) $don->ma_don_hang, $thamSo['metadata']['ma_don_hang']);
        $this->assertLessThan($don->han_thanh_toan->getTimestamp(), $thamSo['expires_at']);
        $this->assertGreaterThanOrEqual(now()->addMinutes(30)->getTimestamp(), $thamSo['expires_at']);
        $this->assertStringContainsString('{CHECKOUT_SESSION_ID}', $thamSo['success_url']);
    }

    public function test_thu_lai_cung_khoa_sau_mat_mang_khong_sinh_phien_moi(): void
    {
        $chu = $this->taoNguoiDung();
        $don = $this->taoDon($chu);

        // Stripe đã tạo phiên nhưng phản hồi bị mất.
        $this->stripe->matPhanHoiLanToi = true;
        $lan1 = $this->moPhien($chu, $don, 'tra-mat-mang-01');
        $lan1->assertStatus(202)->assertJsonPath('data.trang_thai_phien', 'dang_tao');
        $this->assertNull(ThanhToan::query()->where('ma_don_hang', $don->ma_don_hang)->value('ma_phien_stripe'));

        $lan2 = $this->moPhien($chu, $don, 'tra-mat-mang-01');
        $lan2->assertOk();

        $this->assertSame(1, $this->stripe->soLanTaoPhienThat, 'Stripe chỉ tạo một phiên');
        $this->assertSame(1, ThanhToan::query()->where('ma_don_hang', $don->ma_don_hang)->count());
        $this->assertSame($lan1->json('data.ma_thanh_toan'), $lan2->json('data.ma_thanh_toan'));
        $this->assertNotNull($lan2->json('data.url'));
    }

    public function test_khoa_moi_van_dung_lai_phien_dang_mo_cua_don(): void
    {
        $chu = $this->taoNguoiDung();
        $don = $this->taoDon($chu);

        $a = $this->moPhien($chu, $don, 'tra-khoa-a-0001')->assertCreated();
        $b = $this->moPhien($chu, $don, 'tra-khoa-b-0001')->assertOk();

        $this->assertSame($a->json('data.ma_thanh_toan'), $b->json('data.ma_thanh_toan'));
        $this->assertSame(1, $this->stripe->soLanTaoPhienThat);
    }

    public function test_phien_cu_het_han_thi_doi_soat_roi_mo_lan_moi(): void
    {
        $chu = $this->taoNguoiDung();
        $don = $this->taoDon($chu, han: '+5 hours');
        $cu = $this->thanhToanMoi($chu, $don);

        $this->stripe->hetHan($cu->ma_phien_stripe);
        ThanhToan::query()->whereKey($cu->getKey())->update(['het_han_phien' => now()->subMinutes(2)]);

        $res = $this->moPhien($chu, $don, 'tra-lan-hai-0001')->assertCreated();

        $this->assertSame('het_han', $cu->refresh()->trang_thai_thanh_toan);
        $this->assertNotSame((string) $cu->getKey(), $res->json('data.ma_thanh_toan'));
        $this->assertSame(2, $this->stripe->soLanTaoPhienThat);
    }

    public function test_don_cua_nguoi_khac_tra_404_va_khach_chua_dang_nhap_tra_401(): void
    {
        $chu = $this->taoNguoiDung();
        $don = $this->taoDon($chu);

        $this->moPhien($this->taoNguoiDung(), $don)->assertNotFound();
        $this->actingAs($this->taoNguoiDung(), 'sanctum')
            ->getJson('/api/v1/orders/'.$don->ma_hien_thi_don_hang.'/payments')->assertNotFound();

        $this->app['auth']->forgetGuards();
        $this->postJson('/api/v1/orders/'.$don->ma_hien_thi_don_hang.'/checkout-session', ['khoa_yeu_cau' => 'tra-khach-0001'])
            ->assertUnauthorized();
        $this->assertSame(0, $this->stripe->soLanTaoPhienThat);
    }

    public function test_chan_don_khong_con_cho_thanh_toan_va_han_qua_gan(): void
    {
        $chu = $this->taoNguoiDung();

        $this->moPhien($chu, $this->taoDon($chu, trangThai: DonHang::DA_HUY))
            ->assertStatus(409)->assertJsonPath('code', 'SAI_TRANG_THAI');
        $this->moPhien($chu, $this->taoDon($chu, han: '+20 minutes'))
            ->assertStatus(409)->assertJsonPath('code', 'HAN_QUA_GAN');
        $this->assertSame(0, $this->stripe->soLanTaoPhienThat);
    }

    public function test_khoa_da_dung_cho_don_khac_bi_tu_choi(): void
    {
        $chu = $this->taoNguoiDung();
        $this->moPhien($chu, $this->taoDon($chu), 'tra-khoa-chung-01')->assertCreated();

        $this->moPhien($chu, $this->taoDon($chu), 'tra-khoa-chung-01')
            ->assertStatus(409)->assertJsonPath('code', 'KHOA_TRUNG_NOI_DUNG_KHAC');
    }

    public function test_stripe_tu_choi_thi_giai_phong_cho_cho_lan_sau(): void
    {
        $chu = $this->taoNguoiDung();
        $don = $this->taoDon($chu);

        $this->stripe->loiLanToi = 'tu_choi';
        $this->moPhien($chu, $don, 'tra-bi-tu-choi-1')->assertStatus(502)->assertJsonPath('code', 'STRIPE_TU_CHOI');
        $this->assertSame('that_bai', ThanhToan::query()->where('khoa_yeu_cau', 'tra-bi-tu-choi-1')->value('trang_thai_thanh_toan'));

        $this->moPhien($chu, $don, 'tra-bi-tu-choi-2')->assertCreated();
    }

    public function test_khach_xem_cac_lan_thu_khong_lo_ma_noi_bo(): void
    {
        $chu = $this->taoNguoiDung();
        $don = $this->taoDon($chu);
        $this->thanhToanMoi($chu, $don);

        $res = $this->actingAs($chu, 'sanctum')->getJson('/api/v1/orders/'.$don->ma_hien_thi_don_hang.'/payments')->assertOk();

        $res->assertJsonCount(1, 'data')->assertJsonPath('don_hang.trang_thai_don_hang', 'cho_thanh_toan');
        $this->assertArrayNotHasKey('khoa_yeu_cau', $res->json('data.0'));
        $this->assertArrayNotHasKey('ma_payment_intent_stripe', $res->json('data.0'));
    }
}
