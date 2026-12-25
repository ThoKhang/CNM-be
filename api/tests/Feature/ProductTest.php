<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\ProductDemoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/products/xe-mau-di-hoc-01';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('shop_xe_dap_test', DB::connection()->getDatabaseName());
        $this->seed(ProductDemoSeeder::class);
    }

    public function test_detail_and_repeat_seed(): void
    {
        $initial = $this->getJson(self::URL)->assertOk()
            ->assertJsonPath('data.ma_san_pham', '11')
            ->assertJsonPath('data.gia_co_ban', 6500000)
            ->assertJsonPath('data.noi_bat', true)
            ->assertJsonPath('data.thuong_hieu.ten_thuong_hieu', 'VELO7')
            ->assertJsonPath('data.thong_so_ky_thuat.Chất liệu', 'Nhôm')
            ->assertJsonPath('data.hinh_anh.0.la_anh_chinh', true)
            ->assertJsonPath('data.bien_the.0.ma_bien_the', '101')
            ->assertJsonPath('data.bien_the.0.gia_ban', 6400000)
            ->assertJsonPath('data.bien_the.0.so_luong_ton', 1)
            ->assertJsonPath('data.bien_the.0.hinh_anh.0.ma_bien_the', '101')
            ->assertJsonPath('data.bien_the.1.ma_bien_the', '102')
            ->assertJsonPath('data.bien_the.1.gia_ban', 7200000)
            ->assertJsonPath('data.bien_the.1.so_luong_ton', 0)
            ->assertJsonPath('data.bien_the.1.trang_thai_ban', true)
            ->assertJsonPath('data.bien_the.1.hinh_anh', []);
        $this->seed(ProductDemoSeeder::class);
        $this->getJson(self::URL)->assertExactJson($initial->json());
        $this->getJson('/api/v1/products/mu-v1')->assertJsonPath('data.bien_the.0.kich_thuoc_banh', 'khong_ap_dung');
    }

    public function test_public_visibility(): void
    {
        foreach (['missing', 'bad_slug'] as $slug) {
            $this->getJson('/api/v1/products/'.$slug)->assertNotFound();
        }
        foreach ([['danh_muc', 'xe-dap'], ['danh_muc', 'do-thi'], ['thuong_hieu', 'velo7'], ['san_pham', 'xe-mau-di-hoc-01']] as [$table,$slug]) {
            $field = $table === 'san_pham' ? 'trang_thai_ban' : 'trang_thai_hien_thi';
            $row = DB::table($table)->where('duong_dan_tinh', $slug);
            $row->update([$field => false]);
            $this->getJson(self::URL)->assertNotFound();
            $this->getJson(self::URL.'/related')->assertNotFound();
            $row->update([$field => true]);
        }
        DB::table('bien_the_san_pham')->where('ma_bien_the', 101)->update(['trang_thai_ban' => false]);
        $this->getJson(self::URL)->assertJsonCount(1, 'data.bien_the')->assertJsonPath('data.bien_the.0.ma_bien_the', '102')->assertJsonMissing(['ma_bien_the' => '101']);
        DB::table('bien_the_san_pham')->where('ma_bien_the', 102)->update(['trang_thai_ban' => false]);
        $this->getJson(self::URL)->assertNotFound();
    }

    public function test_cart_covers_and_ids(): void
    {
        $product = Product::with(['cover', 'variants.cover'])->findOrFail(11);
        $this->assertSame('/images/urban.jpg', $product->cover->duong_dan_anh);
        $this->assertSame('/images/xe3.jpg', $product->variants->find('101')->cover->duong_dan_anh);
        $this->assertNull($product->variants->find('102')->cover);
        $this->assertIsString($product->cover->ma_hinh_anh);
    }

    public function test_related(): void
    {
        $this->getJson(self::URL.'/related')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.duong_dan_tinh', 'city-s1');
        DB::table('thuong_hieu')->where('duong_dan_tinh', 'city')->update(['trang_thai_hien_thi' => false]);
        $this->getJson(self::URL.'/related')->assertJsonPath('data', []);
    }

    public function test_seed_conflict_preserves_stock(): void
    {
        $row = DB::table('bien_the_san_pham')->where('ma_bien_the', 101);
        $row->update(['so_luong_ton' => 9]);
        try {
            $this->seed(ProductDemoSeeder::class);
            $this->fail('Expected conflict');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Xung đột', $e->getMessage());
            $this->assertSame(9, $row->value('so_luong_ton'));
        }
    }

    public function test_schema_constraints(): void
    {
        $other = DB::table('san_pham')->where('duong_dan_tinh', 'city-s1')->value('ma_san_pham');
        foreach ([
            ['bien_the_san_pham', ['ma_san_pham' => 11, 'ma_sku' => 'DH01-DEN-M-275', 'mau_sac' => 'Cam', 'gia_ban' => 1], 1062],
            ['hinh_anh_san_pham', ['ma_san_pham' => $other, 'ma_bien_the' => 101, 'duong_dan_anh' => '/bad.jpg'], 1452],
            ['hinh_anh_san_pham', ['ma_san_pham' => 11, 'la_anh_chinh' => true, 'duong_dan_anh' => '/bad.jpg'], 1062],
        ] as [$table,$data,$errno]) {
            try {
                DB::table($table)->insert($data);
                $this->fail('Expected constraint violation');
            } catch (QueryException $e) {
                $this->assertSame($errno, $e->errorInfo[1]);
            }
        }
    }
}
