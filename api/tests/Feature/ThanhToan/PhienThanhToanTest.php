<?php

namespace Tests\Feature\ThanhToan;

use App\Models\Brand;
use App\Models\Category;
use App\Models\DonHang;
use App\Models\Product;
use App\Models\ThanhToan;
use App\Services\ThanhToan\Stripe\CongStripe;
use App\Services\ThanhToan\Stripe\LoiYeuCauStripe;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\StripeGiaLap;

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

    public function test_trang_stripe_hien_ten_xe_bien_the_so_luong_va_tieng_viet(): void
    {
        $chu = $this->taoNguoiDung();
        $don = $this->taoDon($chu, 15020000);
        DB::table('don_hang')->where('ma_don_hang', $don->ma_don_hang)->update(['tam_tinh' => 14990000, 'phi_van_chuyen' => 30000]);
        $slug = 'pt-'.Str::lower(Str::random(10));
        $sp = Product::create([
            'ma_danh_muc' => Category::create(['ten_danh_muc' => $slug, 'duong_dan_tinh' => $slug])->getKey(),
            'ma_thuong_hieu' => Brand::create(['ten_thuong_hieu' => $slug, 'duong_dan_tinh' => $slug])->getKey(),
            'ten_san_pham' => 'Giant Contend 3', 'duong_dan_tinh' => $slug, 'gia_co_ban' => 14990000,
        ]);
        $den = $sp->variants()->create(['ma_sku' => strtoupper($slug).'-D', 'mau_sac' => 'Đen', 'kich_thuoc_khung' => 'S', 'kich_thuoc_banh' => '700C', 'gia_ban' => 7000000]);
        $xanh = $sp->variants()->create(['ma_sku' => strtoupper($slug).'-X', 'mau_sac' => 'Xanh', 'kich_thuoc_khung' => 'M', 'kich_thuoc_banh' => '700C', 'gia_ban' => 990000]);
        DB::table('hinh_anh_san_pham')->insert([
            ['ma_san_pham' => $sp->getKey(), 'ma_bien_the' => $den->getKey(), 'duong_dan_anh' => 'https://cdn.velo7.test/den.jpg', 'la_anh_chinh' => 1, 'thu_tu_hien_thi' => 0],
            ['ma_san_pham' => $sp->getKey(), 'ma_bien_the' => $xanh->getKey(), 'duong_dan_anh' => 'http://localhost:8080/xanh.jpg', 'la_anh_chinh' => 1, 'thu_tu_hien_thi' => 0],
        ]);
        foreach ([[$den, 'Đen / S / 700C', 2, 7000000], [$xanh, 'Xanh / M / 700C', 1, 990000]] as [$bt, $thongTin, $sl, $gia]) {
            DB::table('chi_tiet_don_hang')->insert([
                'ma_don_hang' => $don->ma_don_hang, 'ma_bien_the' => $bt->getKey(), 'ma_sku_luc_mua' => $bt->ma_sku,
                'ten_san_pham_luc_mua' => 'Giant Contend 3', 'thong_tin_bien_the_luc_mua' => $thongTin,
                'so_luong' => $sl, 'don_gia_luc_mua' => $gia, 'thanh_tien' => $gia * $sl,
            ]);
        }

        $this->moPhien($chu, $don->refresh(), 'tra-hien-thi-0001')->assertCreated();

        $thamSo = array_values($this->stripe->theoKhoa)[0]['tham_so'];
        $sanPham = $thamSo['line_items'][0]['price_data']['product_data'];
        $this->assertCount(1, $thamSo['line_items'], 'Một dòng để tổng trên Stripe luôn bằng so_tien');
        $this->assertSame(15020000, $thamSo['line_items'][0]['price_data']['unit_amount']);
        $this->assertSame('Giant Contend 3 và 1 sản phẩm khác', $sanPham['name']);
        $this->assertSame('Giant Contend 3 (Đen / S / 700C) × 2 · Giant Contend 3 (Xanh / M / 700C) × 1 · Gồm phí vận chuyển 30.000 ₫ · Mã đơn '.$don->ma_hien_thi_don_hang, $sanPham['description']);
        $this->assertSame(['https://cdn.velo7.test/den.jpg'], $sanPham['images'], 'Bỏ ảnh localhost Stripe không tải được');
        $this->assertSame('vi', $thamSo['locale']);
        $this->assertSame('pay', $thamSo['submit_type']);
        $this->assertSame($chu->email, $thamSo['customer_email']);
        $this->assertStringContainsString('VELO7 giữ đơn đến '.$don->han_thanh_toan->copy()->setTimezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y'), $thamSo['custom_text']['submit']['message']);
    }

    public function test_trang_stripe_khong_lo_ma_khong_ap_dung_cua_phu_kien(): void
    {
        $chu = $this->taoNguoiDung();
        $don = $this->taoDon($chu, 500000);
        $slug = 'pk-'.Str::lower(Str::random(10));
        $sp = Product::create([
            'ma_danh_muc' => Category::create(['ten_danh_muc' => $slug, 'duong_dan_tinh' => $slug])->getKey(),
            'ma_thuong_hieu' => Brand::create(['ten_thuong_hieu' => $slug, 'duong_dan_tinh' => $slug])->getKey(),
            'ten_san_pham' => 'Bình nước', 'duong_dan_tinh' => $slug, 'gia_co_ban' => 250000,
        ]);
        foreach (['Trắng', 'khong_ap_dung'] as $i => $mau) {
            $bt = $sp->variants()->create(['ma_sku' => strtoupper($slug).'-'.$i, 'mau_sac' => $mau, 'kich_thuoc_khung' => 'khong_ap_dung', 'kich_thuoc_banh' => 'khong_ap_dung', 'gia_ban' => 250000]);
            DB::table('chi_tiet_don_hang')->insert([
                'ma_don_hang' => $don->ma_don_hang, 'ma_bien_the' => $bt->getKey(), 'ma_sku_luc_mua' => $bt->ma_sku,
                'ten_san_pham_luc_mua' => 'Bình nước', 'thong_tin_bien_the_luc_mua' => $mau.' / khong_ap_dung / khong_ap_dung',
                'so_luong' => 1, 'don_gia_luc_mua' => 250000, 'thanh_tien' => 250000,
            ]);
        }

        $this->moPhien($chu, $don)->assertCreated();

        $moTa = array_values($this->stripe->theoKhoa)[0]['tham_so']['line_items'][0]['price_data']['product_data']['description'];
        $this->assertStringStartsWith('Bình nước (Trắng) × 1 · Bình nước × 1 · ', $moTa);
    }

    public function test_don_khong_co_dong_san_pham_van_ghi_ma_don(): void
    {
        $chu = $this->taoNguoiDung();
        $don = $this->taoDon($chu);

        $this->moPhien($chu, $don, 'tra-khong-dong-01')->assertCreated();

        $sanPham = array_values($this->stripe->theoKhoa)[0]['tham_so']['line_items'][0]['price_data']['product_data'];
        $this->assertSame(['name' => 'Đơn hàng '.$don->ma_hien_thi_don_hang], $sanPham);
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

    public function test_bi_tu_choi_sau_khi_tab_kia_da_luu_phien_thi_dung_phien_do(): void
    {
        $chu = $this->taoNguoiDung();
        $don = $this->taoDon($chu);
        $this->app->instance(CongStripe::class, new class extends StripeGiaLap
        {
            public function taoPhien(array $thamSo, string $khoaChongLap): array
            {
                // Tab kia nhận phiên và lưu xong đúng lúc yêu cầu này bị Stripe từ chối.
                $phien = parent::taoPhien($thamSo, $khoaChongLap);
                ThanhToan::query()->whereKey((int) $thamSo['metadata']['ma_thanh_toan'])
                    ->update(['ma_phien_stripe' => $phien['id'], 'duong_dan_thanh_toan' => $phien['url']]);
                throw new LoiYeuCauStripe('Khác tham số cùng khóa', 'idempotency_error');
            }
        });

        $this->moPhien($chu, $don)->assertOk()->assertJsonPath('data.trang_thai_thanh_toan', 'chua_thanh_toan');

        $tt = ThanhToan::query()->where('ma_don_hang', $don->ma_don_hang)->sole();
        $this->assertNotNull($tt->ma_phien_stripe);
        $this->assertNull($tt->thong_bao_loi);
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

    /** @return array<string, array{string}> */
    public static function cacLoiKhongNoiVeLanTruoc(): array
    {
        return ['khóa Stripe sai hoặc thiếu quyền' => [LoiYeuCauStripe::XAC_THUC], 'cùng khóa khác tham số' => [LoiYeuCauStripe::TRUNG_KHOA]];
    }

    #[DataProvider('cacLoiKhongNoiVeLanTruoc')]
    public function test_mat_phan_hoi_roi_bi_tu_choi_khong_mo_phien_thu_hai(string $loai): void
    {
        $chu = $this->taoNguoiDung();
        $don = $this->taoDon($chu);
        $this->stripe->matPhanHoiLanToi = true;
        $this->moPhien($chu, $don, 'tra-chua-ro-0001')->assertStatus(202);

        // Phiên cũ vẫn trả tiền được trên Stripe: cả khóa cũ lẫn khóa mới đều không được mở phiên khác.
        foreach (['tra-chua-ro-0001', 'tra-chua-ro-0002'] as $khoa) {
            $this->stripe->loiLanToi = $loai;
            $this->moPhien($chu, $don, $khoa)->assertStatus(202)
                ->assertJsonPath('data.trang_thai_phien', 'dang_tao')->assertJsonPath('data.url', null);
        }
        $this->stripe->loiLanToi = $loai;
        Sanctum::actingAs($chu, ['orders']);
        $this->postJson('/api/v1/orders/'.$don->ma_hien_thi_don_hang.'/cancel', ['ly_do_huy' => 'Đổi ý'])
            ->assertConflict()->assertJsonPath('code', 'THANH_TOAN_CHUA_RO');

        $tt = ThanhToan::query()->where('ma_don_hang', $don->ma_don_hang)->sole();
        $this->assertSame(ThanhToan::CHUA_THANH_TOAN, $tt->trang_thai_thanh_toan);

        $this->moPhien($chu, $don, 'tra-chua-ro-0003')->assertOk()
            ->assertJsonPath('data.ma_thanh_toan', (string) $tt->ma_thanh_toan)
            ->assertJsonPath('data.url', array_values($this->stripe->phien)[0]['url']);
        $this->assertSame(1, $this->stripe->soLanTaoPhienThat);
    }

    public function test_khoa_stripe_sai_ngay_lan_dau_la_that_bai_ro_rang(): void
    {
        $chu = $this->taoNguoiDung();
        $don = $this->taoDon($chu);
        $this->stripe->loiLanToi = LoiYeuCauStripe::XAC_THUC;

        $this->moPhien($chu, $don, 'tra-khoa-sai-001')->assertStatus(502)->assertJsonPath('code', 'STRIPE_TU_CHOI');

        $this->assertSame('that_bai', ThanhToan::query()->where('khoa_yeu_cau', 'tra-khoa-sai-001')->value('trang_thai_thanh_toan'));
        $this->moPhien($chu, $don, 'tra-khoa-sai-002')->assertCreated();
    }

    public function test_phien_qua_han_ma_stripe_tu_choi_tra_cuu_thi_cho_doi_soat(): void
    {
        $chu = $this->taoNguoiDung();
        $don = $this->taoDon($chu, han: '+5 hours');
        $cu = $this->thanhToanMoi($chu, $don);
        ThanhToan::query()->whereKey($cu->getKey())->update(['het_han_phien' => now()->subMinutes(2)]);

        $this->stripe->loiLanToi = LoiYeuCauStripe::XAC_THUC;
        $this->moPhien($chu, $don)->assertStatus(202)->assertJsonPath('data.ma_thanh_toan', (string) $cu->getKey());

        $this->assertSame(1, $this->stripe->soLanTaoPhienThat);
        $this->assertSame(1, ThanhToan::query()->where('ma_don_hang', $don->ma_don_hang)->count());
    }

    public function test_phien_va_don_cung_het_han_thi_khong_mo_lan_moi(): void
    {
        $chu = $this->taoNguoiDung();
        $don = $this->taoDon($chu);
        $cu = $this->thanhToanMoi($chu, $don);
        $this->stripe->hetHan($cu->ma_phien_stripe);

        $this->travel(65)->minutes();
        $this->moPhien($chu, $don)->assertConflict()->assertJsonPath('code', 'DON_HET_HAN');

        $this->assertSame(ThanhToan::HET_HAN, $cu->refresh()->trang_thai_thanh_toan);
        $this->assertSame(1, $this->stripe->soLanTaoPhienThat);
    }
}
