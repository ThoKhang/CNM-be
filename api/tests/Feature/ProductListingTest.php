<?php

namespace Tests\Feature;

use App\Services\ProductCatalog;
use Database\Seeders\CatalogTaxonomySeeder;
use Database\Seeders\ProductDemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductListingTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('shop_xe_dap_test', DB::connection()->getDatabaseName());
        $this->seed([CatalogTaxonomySeeder::class, ProductDemoSeeder::class]);
    }

    public function test_variant_filters_match_the_same_sku_and_preserve_its_price(): void
    {
        $url = '/api/v1/products?danh_muc=xe-dap&thuong_hieu=velo7&khung=L';
        $this->getJson($url.'&gia_den=7000000')->assertOk()->assertJsonPath('data', []);
        $this->getJson($url.'&con_hang=1')->assertOk()->assertJsonPath('data', []);
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'data.0.bien_the')
            ->assertJsonPath('data.0.bien_the.0.ma_bien_the', '102')
            ->assertJsonPath('data.0.bien_the.0.gia_ban', 7200000);
        $this->getJson('/api/v1/products?q=DH01-DEN-L-275')->assertOk()
            ->assertJsonCount(1, 'data.0.bien_the')->assertJsonPath('data.0.bien_the.0.ma_bien_the', '102');
    }

    public function test_pagination_and_shared_candidates_use_the_visible_catalog(): void
    {
        DB::table('danh_muc')->where('duong_dan_tinh', 'phu-kien')->update(['trang_thai_hien_thi' => false]);
        $this->getJson('/api/v1/categories')->assertOk()->assertJsonMissing(['duong_dan_tinh' => 'mu-bao-hiem']);
        $this->getJson('/api/v1/brands')->assertOk()->assertJsonMissing(['duong_dan_tinh' => 'velo7-thu-nghiem']);

        $url = '/api/v1/products?danh_muc[]=xe-dap&danh_muc[]=phu-kien&sort=gia_tang';
        $page = $this->getJson($url.'&per_page=1&page=2')->assertOk()
            ->assertJsonPath('meta.page', 2)->assertJsonPath('meta.total', 5);
        $page->assertJsonPath('data.0.duong_dan_tinh', 'city-s1');

        $response = $this->getJson($url)->assertOk();
        $ids = collect($response->json('data'))->flatMap(fn ($product) => array_column($product['bien_the'], 'ma_bien_the'));
        $candidates = app(ProductCatalog::class)->candidateVariants(['danh_muc' => ['xe-dap', 'phu-kien']])->pluck('ma_bien_the');
        $this->assertEqualsCanonicalizing($ids->all(), $candidates->all());
        $this->getJson('/api/v1/products?gia_tu=100&gia_den=10')->assertUnprocessable();
    }
}
