<?php

namespace Tests\Feature;

use Database\Seeders\ProductDemoSeeder;
use Database\Seeders\ShopCatalogSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class ShopCatalogSeederTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
    }

    public function test_catalog_can_be_loaded_before_the_legacy_demo_without_resetting_edits(): void
    {
        $this->seed(ShopCatalogSeeder::class);
        $this->assertDatabaseCount('san_pham', 36);
        $this->assertDatabaseCount('bien_the_san_pham', 123);
        $this->assertDatabaseCount('lich_su_ton_kho', 107);
        $this->assertDatabaseCount('hinh_anh_san_pham', 0);
        $this->assertDatabaseCount('mo_hinh_3d_san_pham', 0);
        $this->assertSame(735, (int) DB::table('bien_the_san_pham')->sum('so_luong_ton'));
        $this->assertSame(0, DB::table('bien_the_san_pham as b')
            ->leftJoin('lich_su_ton_kho as l', 'l.ma_bien_the', '=', 'b.ma_bien_the')
            ->whereRaw('b.so_luong_ton <> COALESCE(l.so_luong_sau, 0)')->count());

        $this->getJson('/api/v1/products/giant-contend-3')
            ->assertOk()->assertJsonPath('data.ten_san_pham', 'Giant Contend 3')
            ->assertJsonCount(3, 'data.bien_the')->assertJsonPath('data.hinh_anh', []);
        $this->getJson('/api/v1/products/giant-contend-3/related')->assertOk()->assertJsonCount(4, 'data');

        $sku = ['ma_sku' => 'GCT3-A-S'];
        $edits = ['so_luong_ton' => 0, 'gia_ban' => 15300000, 'trang_thai_ban' => false];
        DB::table('bien_the_san_pham')->where($sku)->update($edits);
        $this->seed(ShopCatalogSeeder::class);
        $this->assertDatabaseHas('bien_the_san_pham', $sku + $edits);
        $this->assertDatabaseCount('lich_su_ton_kho', 107);
        $this->assertDatabaseCount('bien_the_san_pham', 123);
        $this->seed(ProductDemoSeeder::class);
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => 101, 'ma_san_pham' => 11]);
    }

    public function test_photo_colors_upgrade_legacy_skus_without_restocking_or_losing_history(): void
    {
        $this->seed(ShopCatalogSeeder::class);
        $this->assertSame(27, DB::table('bien_the_san_pham')->where('trang_thai_ban', false)->count());
        foreach (['GTC2-C-M' => 'Xám đậm', 'SALS-C-52' => 'Xanh nhạt', 'CQU3-C-M' => 'Trắng'] as $sku => $color) {
            $this->assertDatabaseHas('bien_the_san_pham', [
                'ma_sku' => $sku, 'mau_sac' => $color, 'so_luong_ton' => 5, 'trang_thai_ban' => true,
            ]);
        }

        DB::table('bien_the_san_pham')->where('ma_sku', 'GCT3-A-S')->update(['mau_sac' => 'Đen']);
        DB::table('bien_the_san_pham')->where('ma_sku', 'GCT3-B-M')->update(['trang_thai_ban' => true]);
        DB::table('bien_the_san_pham')->where('ma_sku', 'SALS-C-52')->update(['so_luong_ton' => 0]);
        $history = DB::table('lich_su_ton_kho')->orderBy('ma_lich_su_ton_kho')->get();

        $this->seed(ShopCatalogSeeder::class);
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_sku' => 'GCT3-A-S', 'mau_sac' => 'Xám than']);
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_sku' => 'GCT3-B-M', 'trang_thai_ban' => false, 'so_luong_ton' => 3]);
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_sku' => 'SALS-C-52', 'so_luong_ton' => 0]);
        $this->assertEquals($history, DB::table('lich_su_ton_kho')->orderBy('ma_lich_su_ton_kho')->get());
        $this->getJson('/api/v1/products/giant-contend-3')->assertOk()->assertJsonMissing(['ma_sku' => 'GCT3-B-M']);
    }

    public function test_sku_collision_rolls_back_the_entire_catalog(): void
    {
        $this->seed(ProductDemoSeeder::class);
        DB::table('bien_the_san_pham')->where('ma_bien_the', 101)->update(['ma_sku' => 'LPRS-B']);
        try {
            $this->seed(ShopCatalogSeeder::class);
            $this->fail('Trùng mã SKU phải dừng nạp.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('LPRS-B', $e->getMessage());
        }

        $this->assertDatabaseMissing('san_pham', ['duong_dan_tinh' => 'giant-contend-3']);
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => 101, 'ma_sku' => 'LPRS-B']);
        $this->assertDatabaseCount('lich_su_ton_kho', 0);
    }

    public function test_3d_allows_one_default_and_one_override_per_variant_of_the_same_product(): void
    {
        $this->seed(ProductDemoSeeder::class);
        $this->seed(ShopCatalogSeeder::class);
        $base = ['ma_san_pham' => 11, 'duong_dan_glb' => 'models/chung.glb'];
        $models = DB::table('mo_hinh_3d_san_pham');
        $models->insert($base);
        $models->insert(['ma_bien_the' => 101, 'duong_dan_glb' => 'models/den/m.glb'] + $base);
        $this->assertSame(0, $models->where('trang_thai_hien_thi', true)->count());

        $other = DB::table('bien_the_san_pham')->where('ma_sku', 'GCT3-A-S')->value('ma_bien_the');
        foreach ([
            [[], 1062],
            [['ma_bien_the' => 101], 1062],
            [['ma_bien_the' => $other], 1452],
            [['ma_bien_the' => 102, 'duong_dan_glb' => 'models/../xe.glb'], 3819],
        ] as [$changes, $code]) {
            try {
                DB::table('mo_hinh_3d_san_pham')->insert($changes + $base);
                $this->fail("Thiếu ràng buộc MySQL $code.");
            } catch (QueryException $e) {
                $this->assertSame($code, $e->errorInfo[1]);
            }
        }
    }
}
