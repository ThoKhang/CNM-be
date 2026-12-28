<?php

namespace Tests\Feature;

use Database\Seeders\ProductDemoSeeder;
use Database\Seeders\ShopCatalogSeeder;
use Database\Seeders\ShowroomBikeSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class ShowroomBikeSeederTest extends TestCase
{
    use DatabaseTransactions;

    public function test_showroom_matches_product_pages_and_keeps_stock_and_user_edits_on_repeat(): void
    {
        $this->seed(ShopCatalogSeeder::class);
        $this->seed(ShowroomBikeSeeder::class);
        $this->assertDatabaseCount('san_pham', 41);
        $this->assertDatabaseCount('bien_the_san_pham', 126);
        $this->assertSame(735, (int) DB::table('bien_the_san_pham')->sum('so_luong_ton'));
        $this->assertDatabaseMissing('san_pham', ['duong_dan_tinh' => 'mu-v1']);

        foreach ([
            'aero-r1' => ['xe0', 'AERO-R1-54'],
            'ridge-x3' => ['xe1', 'RIDGE-X3-M'],
            'terra-g2' => ['terra', 'TERRA-G2-L'],
            'city-s1' => ['xe2', 'CITY-S1-S'],
            'di-hoc-01' => ['xe3', 'DH01-DEN-M-275', 'DH01-DEN-L-275'],
        ] as $slug => $expected) {
            $image = array_shift($expected);
            $product = $this->getJson("/api/v1/products/$slug")->assertOk()
                ->assertJsonPath('data.noi_bat', true)
                ->assertJsonPath('data.hinh_anh.0.duong_dan_anh', "/images/$image.jpg")
                ->json('data');
            $this->assertSame($expected, array_column($product['bien_the'], 'ma_sku'));
            $this->assertDatabaseHas('mo_hinh_3d_san_pham', [
                'ma_san_pham' => $product['ma_san_pham'],
                'ma_bien_the' => null,
                'duong_dan_glb' => "models/showroom/$slug.glb",
                'trang_thai_hien_thi' => true,
            ]);
        }

        $sku = ['ma_sku' => 'AERO-R1-54'];
        $edits = ['so_luong_ton' => 2, 'gia_ban' => 31000000];
        DB::table('bien_the_san_pham')->where($sku)->update($edits);
        $model = ['duong_dan_glb' => 'models/showroom/aero-r1.glb'];
        DB::table('mo_hinh_3d_san_pham')->where($model)->update(['trang_thai_hien_thi' => false]);
        $this->seed(ShowroomBikeSeeder::class);
        $this->assertDatabaseHas('bien_the_san_pham', $sku + $edits);
        $this->assertDatabaseHas('mo_hinh_3d_san_pham', $model + ['trang_thai_hien_thi' => false]);
        $this->assertDatabaseCount('mo_hinh_3d_san_pham', 5);
        $this->assertDatabaseCount('hinh_anh_san_pham', 5);
        $this->assertDatabaseCount('lich_su_ton_kho', 109);
    }

    public function test_a_conflicting_legacy_sku_cancels_the_import_and_keeps_the_original_bike(): void
    {
        $this->seed(ProductDemoSeeder::class);
        try {
            $this->seed(ShowroomBikeSeeder::class);
            $this->fail('SKU thuộc sản phẩm khác phải chặn nạp.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('DH01-DEN-M-275', $error->getMessage());
        }

        $this->assertDatabaseMissing('san_pham', ['duong_dan_tinh' => 'di-hoc-01']);
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_san_pham' => 11, 'ma_sku' => 'DH01-DEN-M-275']);
        $this->assertDatabaseCount('mo_hinh_3d_san_pham', 0);
    }
}
