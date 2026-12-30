<?php

namespace Tests\Feature;

use App\Services\ProductCatalog;
use Database\Seeders\CatalogTaxonomySeeder;
use Database\Seeders\ProductDemoSeeder;
use Database\Seeders\ShopCatalogSeeder;
use Database\Seeders\ShowroomBikeSeeder;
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
    }

    public function test_variant_filters_match_the_same_sku_and_preserve_its_price(): void
    {
        $this->seed([CatalogTaxonomySeeder::class, ProductDemoSeeder::class]);
        $url = '/api/v1/products?danh_muc=xe-dap&thuong_hieu=velo7&khung=L';
        $this->getJson($url.'&gia_den=7000000')->assertOk()->assertJsonPath('data', []);
        $this->getJson($url.'&con_hang=1')->assertOk()->assertJsonPath('data', []);
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'data.0.bien_the')
            ->assertJsonPath('data.0.bien_the.0.ma_bien_the', '102')
            ->assertJsonPath('data.0.bien_the.0.gia_ban', 7200000);
        $this->getJson('/api/v1/products?q=DH01-DEN-L-275')->assertOk()
            ->assertJsonCount(1, 'data.0.bien_the')->assertJsonPath('data.0.bien_the.0.ma_bien_the', '102');
    }

    public function test_filters_only_offer_variants_and_brands_from_the_selected_category(): void
    {
        $this->seed(ShopCatalogSeeder::class);
        $road = $this->getJson('/api/v1/products?danh_muc=duong-truong')->assertOk()->json('meta.bo_loc');
        $bottles = $this->getJson('/api/v1/products?danh_muc=binh-nuoc')->assertOk()->json('meta.bo_loc');
        $this->assertSame(['700C'], $road['banh']);
        $this->assertContains('M', $road['khung']);
        $this->assertNotEmpty($road['ma_thuong_hieu']);
        $this->assertNotEmpty($bottles['ma_thuong_hieu']);
        $this->assertEmpty(array_intersect($road['ma_thuong_hieu'], $bottles['ma_thuong_hieu']));
        $this->assertSame([], $bottles['banh']);
        $this->assertSame([], $bottles['khung']);
    }

    public function test_pagination_and_shared_candidates_use_the_visible_catalog(): void
    {
        $this->seed([CatalogTaxonomySeeder::class, ProductDemoSeeder::class]);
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

    public function test_shared_filters_match_the_shop_seed_without_per_item_listing_queries(): void
    {
        $this->seed([CatalogTaxonomySeeder::class, ProductDemoSeeder::class, ShopCatalogSeeder::class]);
        $catalog = require database_path('seeders/data/catalog.php');
        $this->assertSame(36, DB::table('san_pham')->whereIn('duong_dan_tinh', array_keys($catalog))->count());

        $filters = ['danh_muc' => ['xe-dap'], 'thuong_hieu' => ['giant'], 'con_hang' => true];
        $url = '/api/v1/products?'.http_build_query($filters);
        DB::enableQueryLog();
        try {
            $counts = $lists = [];
            foreach ([1, 12, 50] as $size) {
                DB::flushQueryLog();
                $lists[$size] = $this->getJson($url.'&per_page='.$size)->assertOk()->json('data');
                $counts[$size] = count(DB::getQueryLog());
            }
            $this->assertCount(1, $lists[1]);
            $this->assertGreaterThan(1, count($lists[12]));
            $this->assertSame([1 => 8, 12 => 8, 50 => 8], $counts);

            DB::flushQueryLog();
            $candidates = app(ProductCatalog::class)->candidateVariants($filters)->pluck('ma_bien_the');
            $this->assertCount(1, DB::getQueryLog());
            $ids = collect($lists[50])->flatMap(fn ($product) => array_column($product['bien_the'], 'ma_bien_the'));
            $this->assertEqualsCanonicalizing($ids->all(), $candidates->all());
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    }

    public function test_rag_handoff_cases_match_product_listing_and_expected_shop_skus(): void
    {
        $this->seed([ShopCatalogSeeder::class, ShowroomBikeSeeder::class]);
        $this->assertSame(41, DB::table('san_pham')->count());
        $this->assertSame(129, DB::table('bien_the_san_pham')->count());
        $cases = [
            'Các biến thể cùng sản phẩm' => [
                ['q' => 'Giant Contend 3', 'danh_muc' => ['xe-dap'], 'thuong_hieu' => ['giant']],
                ['GCT3-A-S', 'GCT3-A-M', 'GCT3-A-L'],
            ],
            'Đúng mã SKU' => [
                ['q' => 'GCT3-A-L'],
                ['GCT3-A-L'],
            ],
            'Khớp mọi điều kiện trên cùng SKU' => [
                ['q' => 'Specialized Allez Sport', 'mau' => ['Xám bạc'], 'khung' => ['52'], 'banh' => ['700C'], 'con_hang' => true],
                ['SALS-B-52'],
            ],
            'Màu và giá khớp ở hai SKU khác nhau' => [
                ['q' => 'Specialized Allez Sport', 'mau' => ['Xám bạc'], 'gia_den' => 33000000],
                [],
            ],
            'Loại SKU hết hàng' => [
                ['q' => 'SALS-A-49', 'con_hang' => true],
                [],
            ],
            'Phụ kiện trong nhánh danh mục con' => [
                ['q' => 'CPC21-A', 'danh_muc' => ['phu-kien'], 'thuong_hieu' => ['camelbak'], 'con_hang' => true],
                ['CPC21-A'],
            ],
            'Hai SKU Đi Học 01 trong dữ liệu showroom' => [
                ['q' => 'DH01-DEN-', 'danh_muc' => ['xe-dap']],
                ['DH01-DEN-M-275', 'DH01-DEN-L-275'],
            ],
            'Đi Học 01 chỉ chọn SKU còn hàng' => [
                ['q' => 'DH01-DEN-', 'con_hang' => true],
                ['DH01-DEN-M-275'],
            ],
            'Tìm tên tiếng Việt không dấu' => [
                ['q' => 'di hoc 01', 'con_hang' => true],
                ['DH01-DEN-M-275'],
            ],
        ];

        $catalog = app(ProductCatalog::class);
        foreach ($cases as $name => [$filters, $expected]) {
            $data = $this->getJson('/api/v1/products?'.http_build_query($filters + ['per_page' => 50]))
                ->assertOk()->json('data');
            $listed = collect($data)->flatMap(fn (array $product) => $product['bien_the']);
            $candidates = $catalog->candidateVariants($filters)->get(['ma_bien_the', 'ma_sku']);

            $this->assertEqualsCanonicalizing($expected, $listed->pluck('ma_sku')->all(), $name);
            $this->assertEqualsCanonicalizing($expected, $candidates->pluck('ma_sku')->all(), $name);
            $this->assertSame(
                $listed->pluck('ma_bien_the')->sort()->values()->all(),
                $candidates->pluck('ma_bien_the')->map(fn ($id) => (string) $id)->sort()->values()->all(),
                $name,
            );
        }
    }
}
