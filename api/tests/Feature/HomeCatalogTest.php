<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CatalogTaxonomySeeder;
use Database\Seeders\ProductDemoSeeder;
use Database\Seeders\ShopCatalogSeeder;
use Database\Seeders\ShowroomBikeSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HomeCatalogTest extends TestCase
{
    use DatabaseTransactions;

    public function test_home_uses_the_current_shop_and_showroom_seed(): void
    {
        $this->seed([ShopCatalogSeeder::class, ShowroomBikeSeeder::class]);
        $home = $this->getJson('/api/v1/home')->assertOk()
            ->assertJsonCount(3, 'data.banner')
            ->assertJsonCount(4, 'data.moi')
            ->assertJsonCount(4, 'data.noi_bat')
            ->assertJsonPath('data.ban_chay', [])
            ->assertJsonStructure(['data' => [
                'danh_muc' => [['duong_dan_tinh']],
                'thuong_hieu' => [['duong_dan_tinh']],
                'theo_danh_muc' => [['danh_muc', 'san_pham']],
            ]]);
        $types = ['duong-truong', 'dia-hinh', 'do-thi', 'gravel'];
        $this->assertEqualsCanonicalizing($types, $home->json('data.danh_muc.*.duong_dan_tinh'));
        $this->assertEqualsCanonicalizing($types, $home->json('data.theo_danh_muc.*.danh_muc.duong_dan_tinh'));
        $this->assertEmpty(array_intersect($home->json('data.noi_bat.*.ma_san_pham'), $home->json('data.moi.*.ma_san_pham')));
        foreach (['moi', 'noi_bat'] as $group) {
            foreach ($home->json("data.$group.*.danh_muc.duong_dan_tinh") as $slug) {
                $this->assertContains($slug, $types);
            }
        }
    }

    public function test_home_uses_public_catalog_and_counts_only_delivered_active_skus(): void
    {
        $this->seed([CatalogTaxonomySeeder::class, ProductDemoSeeder::class]);
        $user = User::factory()->create();
        $city = (int) DB::table('bien_the_san_pham')->where('ma_sku', 'CITY-S1-S')->value('ma_bien_the');
        $ridge = (int) DB::table('bien_the_san_pham')->where('ma_sku', 'RIDGE-X3-M')->value('ma_bien_the');
        $this->sale($user, 'delivered', 'da_giao', 101, 2);
        $this->sale($user, 'unpaid', 'cho_thanh_toan', $city, 80);
        $this->sale($user, 'inactive-sku', 'da_giao', $ridge, 90);
        DB::table('bien_the_san_pham')->whereIn('ma_bien_the', [102, $ridge])->update(['trang_thai_ban' => false]);

        $home = $this->getJson('/api/v1/home')->assertOk()->assertJsonCount(1, 'data.noi_bat')
            ->assertJsonPath('data.noi_bat.0.duong_dan_tinh', 'xe-mau-di-hoc-01')
            ->assertJsonCount(1, 'data.ban_chay')
            ->assertJsonPath('data.ban_chay.0.duong_dan_tinh', 'xe-mau-di-hoc-01')
            ->assertJsonCount(1, 'data.ban_chay.0.bien_the')
            ->assertJsonMissing(['duong_dan_tinh' => 'velo7-thu-nghiem'])
            ->assertJsonStructure(['data' => ['banner', 'danh_muc', 'thuong_hieu', 'moi', 'noi_bat', 'ban_chay', 'theo_danh_muc']]);
        $this->assertIsString($home->json('data.thuong_hieu.0.ma_thuong_hieu'));

        DB::table('danh_muc')->where('duong_dan_tinh', 'xe-dap')->update(['trang_thai_hien_thi' => false]);
        $this->getJson('/api/v1/home')->assertOk()->assertJsonPath('data.ban_chay', [])
            ->assertJsonPath('data.noi_bat', [])->assertJsonMissing(['duong_dan_tinh' => 'do-thi']);
    }

    public function test_admin_brand_visibility_controls_home_and_preserves_delivered_sales(): void
    {
        $this->seed([ShopCatalogSeeder::class, ShowroomBikeSeeder::class]);
        $admin = User::factory()->create(['vai_tro' => 'admin', 'trang_thai_hoat_dong' => true]);
        $buyer = User::factory()->create();
        $sku = (int) DB::table('bien_the_san_pham')->where('ma_sku', 'GCT3-A-S')->value('ma_bien_the');
        $brand = DB::table('thuong_hieu')->where('duong_dan_tinh', 'giant')->value('ma_thuong_hieu');
        $this->sale($buyer, 'home-giant-delivered', 'da_giao', $sku, 2);

        $this->getJson('/api/v1/home')->assertOk()
            ->assertJsonPath('data.ban_chay.0.duong_dan_tinh', 'giant-contend-3');

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/brands/{$brand}", ['trang_thai_hien_thi' => false])->assertOk();
        $this->getJson('/api/v1/home')->assertOk()
            ->assertJsonMissing(['duong_dan_tinh' => 'giant'])
            ->assertJsonMissing(['duong_dan_tinh' => 'giant-contend-3'])
            ->assertJsonPath('data.ban_chay', []);

        $this->patchJson("/api/v1/admin/brands/{$brand}", ['trang_thai_hien_thi' => true])->assertOk();
        $this->getJson('/api/v1/home')->assertOk()
            ->assertJsonPath('data.ban_chay.0.duong_dan_tinh', 'giant-contend-3');
    }

    private function sale(User $user, string $code, string $status, int $sku, int $quantity): void
    {
        $placed = now()->subDay();
        $amount = 100000 * $quantity;
        $id = DB::table('don_hang')->insertGetId([
            'ma_hien_thi_don_hang' => $code, 'ma_nguoi_dung' => $user->getKey(),
            'khoa_yeu_cau_dat_hang' => $code, 'ten_nguoi_nhan' => 'Khách thử',
            'so_dien_thoai_nhan' => '0900000000', 'dia_chi_giao_hang' => 'Địa chỉ thử',
            'tam_tinh' => $amount, 'tong_tien' => $amount, 'trang_thai_don_hang' => $status,
            'ngay_dat' => $placed, 'han_thanh_toan' => $placed->copy()->addHour(),
            'ngay_xac_nhan' => $status === 'da_giao' ? $placed->copy()->addMinutes(5) : null,
            'ngay_giao_hang' => $status === 'da_giao' ? now() : null,
        ]);

        DB::table('chi_tiet_don_hang')->insert([
            'ma_don_hang' => $id, 'ma_bien_the' => $sku, 'ma_sku_luc_mua' => 'SKU-THU-'.$sku,
            'ten_san_pham_luc_mua' => 'Xe thử', 'thong_tin_bien_the_luc_mua' => 'Đen',
            'so_luong' => $quantity, 'don_gia_luc_mua' => 100000, 'thanh_tien' => $amount,
        ]);
    }
}
