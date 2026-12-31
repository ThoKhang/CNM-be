<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\DonHang;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use DatabaseTransactions;

    private function seedOrderItem(User $user, string $orderStatus = DonHang::DA_GIAO, ?Product $product = null, ?int $orderId = null): array
    {
        if (! $product) {
            $category = Category::create([
                'ten_danh_muc' => 'Xe đạp '.Str::random(6),
                'duong_dan_tinh' => 'xe-dap-'.Str::lower(Str::random(8)),
                'trang_thai_hien_thi' => true,
            ]);
            $brand = Brand::create([
                'ten_thuong_hieu' => 'Hãng '.Str::random(6),
                'duong_dan_tinh' => 'hang-'.Str::lower(Str::random(8)),
                'trang_thai_hien_thi' => true,
            ]);
            $product = Product::create([
                'ma_danh_muc' => $category->getKey(),
                'ma_thuong_hieu' => $brand->getKey(),
                'ten_san_pham' => 'Xe Đạp Test '.Str::random(5),
                'duong_dan_tinh' => 'xe-dap-test-'.Str::lower(Str::random(8)),
                'gia_co_ban' => 5000000,
                'trang_thai_ban' => true,
                'noi_bat' => false,
            ]);
        }

        $variant = $product->variants()->create([
            'ma_sku' => 'SKU-'.Str::upper(Str::random(8)),
            'mau_sac' => 'Đen '.Str::random(4),
            'kich_thuoc_khung' => 'M',
            'kich_thuoc_banh' => '700c',
            'gia_ban' => 5000000,
            'trang_thai_ban' => true,
        ]);

        $orderId ??= DB::table('don_hang')->insertGetId([
            'ma_hien_thi_don_hang' => 'DH-'.Str::upper(Str::random(8)),
            'ma_nguoi_dung' => $user->getKey(),
            'khoa_yeu_cau_dat_hang' => 'req-'.Str::uuid(),
            'ten_nguoi_nhan' => $user->ho_ten,
            'so_dien_thoai_nhan' => '0912345678',
            'dia_chi_giao_hang' => '123 Đường Test, TP.HCM',
            'tam_tinh' => 5000000,
            'phi_van_chuyen' => 0,
            'tong_tien' => 5000000,
            'trang_thai_don_hang' => $orderStatus,
            'ngay_dat' => now(),
            'han_thanh_toan' => now()->addHour(),
            'ngay_xac_nhan' => now(),
            'ngay_giao_hang' => $orderStatus === DonHang::DA_GIAO ? now() : null,
            'ngay_cap_nhat' => now(),
        ]);

        $itemId = DB::table('chi_tiet_don_hang')->insertGetId([
            'ma_don_hang' => $orderId,
            'ma_bien_the' => $variant->getKey(),
            'ma_sku_luc_mua' => $variant->ma_sku,
            'ten_san_pham_luc_mua' => $product->ten_san_pham,
            'thong_tin_bien_the_luc_mua' => 'Đen / M / 700c',
            'so_luong' => 1,
            'don_gia_luc_mua' => 5000000,
            'thanh_tien' => 5000000,
        ]);

        return [$product, $orderId, $itemId];
    }

    public function test_guest_and_star_bounds_are_validated(): void
    {
        $this->postJson('/api/v1/reviews', [])->assertUnauthorized();
        $this->getJson('/api/v1/me/reviews')->assertUnauthorized();

        $user = User::factory()->create()->refresh();
        [$product, , $itemId] = $this->seedOrderItem($user, DonHang::DA_GIAO);

        // Sản phẩm chưa có nhận xét trả về tổng 0 và trung bình 0
        $this->getJson('/api/v1/products/'.$product->duong_dan_tinh.'/reviews')
            ->assertOk()
            ->assertJsonPath('summary.tong_danh_gia', 0)
            ->assertJsonPath('summary.so_sao_trung_binh', 0)
            ->assertJsonCount(0, 'data');

        Sanctum::actingAs($user);
        foreach ([0, 6] as $invalidStar) {
            $this->postJson('/api/v1/reviews', [
                'ma_chi_tiet_don_hang' => $itemId,
                'so_sao' => $invalidStar,
            ])->assertUnprocessable()
                ->assertJsonValidationErrors(['so_sao']);
        }
    }

    public function test_be_nc_t2_enforces_ownership_delivered_status_uniqueness_and_average(): void
    {
        $owner = User::factory()->create(['ho_ten' => 'Chủ Đơn'])->refresh();
        $other = User::factory()->create(['ho_ten' => 'Người Khác'])->refresh();

        [$product, , $deliveredItemId] = $this->seedOrderItem($owner, DonHang::DA_GIAO);
        [, , $secondDeliveredItemId] = $this->seedOrderItem($owner, DonHang::DA_GIAO, $product);
        [, , $pendingItemId] = $this->seedOrderItem($owner, DonHang::DANG_GIAO, $product);

        // Người khác không thể đánh giá dòng của chủ đơn
        Sanctum::actingAs($other);
        $this->postJson('/api/v1/reviews', [
            'ma_chi_tiet_don_hang' => $deliveredItemId,
            'so_sao' => 5,
            'noi_dung_danh_gia' => 'Đánh giá hộ',
        ])->assertForbidden();

        // Chủ đơn không thể đánh giá đơn chưa giao
        Sanctum::actingAs($owner);
        $this->postJson('/api/v1/reviews', [
            'ma_chi_tiet_don_hang' => $pendingItemId,
            'so_sao' => 4,
            'noi_dung_danh_gia' => 'Chưa giao',
        ])->assertUnprocessable()
            ->assertJsonPath('code', 'CHUA_GIAO_HANG');

        // Chủ đơn đánh giá 2 dòng đã giao của cùng sản phẩm: 1 sao và 5 sao -> trung bình 3
        $this->postJson('/api/v1/reviews', [
            'ma_chi_tiet_don_hang' => $deliveredItemId,
            'so_sao' => 1,
            'noi_dung_danh_gia' => 'Cần cải thiện',
        ])->assertCreated()
            ->assertJsonPath('data.so_sao', 1);

        // Không thể đánh giá lại cùng 1 dòng
        $this->postJson('/api/v1/reviews', [
            'ma_chi_tiet_don_hang' => $deliveredItemId,
            'so_sao' => 5,
            'noi_dung_danh_gia' => 'Gửi trùng',
        ])->assertUnprocessable()
            ->assertJsonPath('code', 'DA_DANH_GIA');

        $this->postJson('/api/v1/reviews', [
            'ma_chi_tiet_don_hang' => $secondDeliveredItemId,
            'so_sao' => 5,
            'noi_dung_danh_gia' => 'Xe chạy rất êm',
        ])->assertCreated();

        $publicResponse = $this->getJson('/api/v1/products/'.$product->duong_dan_tinh.'/reviews')
            ->assertOk()
            ->assertJsonPath('summary.tong_danh_gia', 2)
            ->assertJsonPath('summary.so_sao_trung_binh', 3)
            ->assertJsonCount(2, 'data');

        $firstPublicRow = $publicResponse->json('data.0');
        $this->assertArrayNotHasKey('ma_don_hang', $firstPublicRow);
        $this->assertArrayNotHasKey('ma_hien_thi_don_hang', $firstPublicRow);
        $this->assertArrayNotHasKey('ma_chi_tiet_don_hang', $firstPublicRow);
        $this->assertArrayNotHasKey('ma_nguoi_dung', $firstPublicRow);
        $this->assertSame('C*** Đ***', $firstPublicRow['ten_nguoi_danh_gia']);

        $product->update(['trang_thai_ban' => false]);
        $this->getJson('/api/v1/products/'.$product->duong_dan_tinh.'/reviews')
            ->assertNotFound();
        $product->update(['trang_thai_ban' => true]);

        $this->getJson('/api/v1/products/'.$product->duong_dan_tinh.'/reviews?so_sao=5')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.so_sao', 5);

        $this->getJson('/api/v1/me/reviews')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_order_detail_reports_review_status_for_each_purchased_line(): void
    {
        $owner = User::factory()->create()->refresh();
        $other = User::factory()->create()->refresh();
        $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        [$product, $orderId, $firstLine] = $this->seedOrderItem($owner);
        [, , $secondLine] = $this->seedOrderItem($owner, product: $product, orderId: $orderId);
        [, $pendingId, $pendingLine] = $this->seedOrderItem($owner, DonHang::DANG_GIAO, $product);
        [, , $adminLine] = $this->seedOrderItem($admin, product: $product);
        DB::table('don_hang')->where('ma_don_hang', $orderId)->update(['tam_tinh' => 10_000_000, 'tong_tien' => 10_000_000]);
        $code = DonHang::findOrFail($orderId)->ma_hien_thi_don_hang;
        $pendingCode = DonHang::findOrFail($pendingId)->ma_hien_thi_don_hang;

        Sanctum::actingAs($owner, ['orders']);
        $this->postJson('/api/v1/reviews', ['ma_chi_tiet_don_hang' => $firstLine, 'so_sao' => 5])->assertCreated();
        $this->getJson('/api/v1/orders/'.$code)->assertOk()
            ->assertJsonCount(2, 'data.dong')
            ->assertJsonPath('data.dong.0.ma_chi_tiet_don_hang', (string) $firstLine)
            ->assertJsonPath('data.dong.0.da_danh_gia', true)
            ->assertJsonPath('data.dong.1.ma_chi_tiet_don_hang', (string) $secondLine)
            ->assertJsonPath('data.dong.1.da_danh_gia', false);
        $this->getJson('/api/v1/orders/'.$pendingCode)->assertOk()
            ->assertJsonPath('data.trang_thai_don_hang', DonHang::DANG_GIAO)
            ->assertJsonPath('data.dong.0.da_danh_gia', false);
        $this->postJson('/api/v1/reviews', ['ma_chi_tiet_don_hang' => $pendingLine, 'so_sao' => 5])->assertUnprocessable();

        Sanctum::actingAs($other, ['orders']);
        $this->getJson('/api/v1/orders/'.$code)->assertNotFound();

        Sanctum::actingAs($admin, ['orders:admin']);
        $this->getJson('/api/v1/admin/orders/'.$code)->assertOk()
            ->assertJsonPath('data.dong.0.da_danh_gia', true)
            ->assertJsonPath('data.dong.1.da_danh_gia', false);
        $this->postJson('/api/v1/reviews', ['ma_chi_tiet_don_hang' => $secondLine, 'so_sao' => 5])->assertForbidden();
        $this->postJson('/api/v1/reviews', ['ma_chi_tiet_don_hang' => $adminLine, 'so_sao' => 5])->assertForbidden();

        Sanctum::actingAs($owner, ['orders']);
        $this->postJson('/api/v1/reviews', ['ma_chi_tiet_don_hang' => $secondLine, 'so_sao' => 4])->assertCreated();
        $this->getJson('/api/v1/orders/'.$code)->assertOk()->assertJsonPath('data.dong.1.da_danh_gia', true);
    }

    public function test_admin_can_list_filter_and_view_reviews_while_customer_is_forbidden(): void
    {
        $customer = User::factory()->create(['vai_tro' => 'user'])->refresh();
        $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();

        [$product, , $itemId] = $this->seedOrderItem($customer, DonHang::DA_GIAO);

        Sanctum::actingAs($customer);
        $created = $this->postJson('/api/v1/reviews', [
            'ma_chi_tiet_don_hang' => $itemId,
            'so_sao' => 4,
            'noi_dung_danh_gia' => 'Đóng gói kỹ',
        ])->assertCreated();

        $reviewId = $created->json('data.ma_danh_gia');

        $this->getJson('/api/v1/admin/reviews')->assertForbidden();
        $this->getJson('/api/v1/admin/reviews/'.$reviewId)->assertForbidden();

        Sanctum::actingAs($admin);
        $this->getJson('/api/v1/admin/reviews?so_sao=4&ma_san_pham='.$product->getKey().'&q=Đóng')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.ma_danh_gia', $reviewId);

        $this->getJson('/api/v1/admin/reviews/'.$reviewId)
            ->assertOk()
            ->assertJsonPath('data.noi_dung_danh_gia', 'Đóng gói kỹ');
    }
}
