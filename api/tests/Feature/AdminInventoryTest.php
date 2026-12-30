<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\ProductDemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminInventoryTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/admin/inventory';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
        $this->assertStringStartsWith('shop_test@', DB::scalar('SELECT CURRENT_USER()'));
        $this->seed(ProductDemoSeeder::class);
    }

    private function admin(): void
    {
        Sanctum::actingAs(User::factory()->create(['vai_tro' => 'admin'])->refresh());
    }

    public static function denied(): iterable
    {
        yield 'guest' => [null, true, 401];
        yield 'customer' => ['user', true, 403];
        yield 'locked admin' => ['admin', false, 403];
    }

    #[DataProvider('denied')]
    public function test_access(?string $role, bool $active, int $status): void
    {
        if ($role) {
            Sanctum::actingAs(User::factory()->create([
                'vai_tro' => $role, 'trang_thai_hoat_dong' => $active,
            ])->refresh());
        }
        $this->getJson(self::URL)->assertStatus($status)->assertJsonStructure(['message', 'code', 'errors', 'request_id']);
        if (! $active) {
            $this->assertGuest('sanctum');
        }
    }

    public function test_two_skus_of_one_product_with_own_and_fallback_cover(): void
    {
        $this->admin();
        $result = $this->getJson(self::URL.'?q='.urlencode('  Đi Học  '))->assertOk()
            ->assertJsonPath('meta', ['page' => 1, 'per_page' => 12, 'total' => 2, 'last_page' => 1])
            ->assertJsonCount(2, 'data')->json('data');
        $this->assertSame([
            'ma_bien_the' => '101', 'ma_san_pham' => '11', 'ma_sku' => 'DH01-DEN-M-275',
            'mau_sac' => 'Đen', 'kich_thuoc_khung' => 'M', 'kich_thuoc_banh' => '27.5',
            'so_luong_ton' => 1, 'trang_thai_ban' => true, 'ten_san_pham' => 'Xe mẫu Đi Học 01',
            'anh_dai_dien' => '/images/xe3.jpg', 'trang_thai_ban_san_pham' => true, 'trang_thai_ton' => 'sap_het',
        ], $result[0]);
        $this->assertSame('102', $result[1]['ma_bien_the']);
        $this->assertSame('/images/urban.jpg', $result[1]['anh_dai_dien']);
        $this->assertSame('het_hang', $result[1]['trang_thai_ton']);
    }

    public function test_non_public_image_paths_fall_back_to_common_cover_then_null(): void
    {
        $this->admin();
        DB::table('hinh_anh_san_pham')->where('ma_bien_the', 101)->update(['duong_dan_anh' => '/var/private/sku.jpg']);
        $url = self::URL.'?q=DH01-DEN-M';
        $this->getJson($url)->assertOk()->assertJsonPath('data.0.anh_dai_dien', '/images/urban.jpg');
        DB::table('hinh_anh_san_pham')->where('ma_san_pham', 11)->whereNull('ma_bien_the')
            ->update(['duong_dan_anh' => 'C:\private\cover.jpg']);
        $this->getJson($url)->assertOk()->assertJsonPath('data.0.anh_dai_dien', null);
    }

    public function test_inactive_product_and_sku_with_remaining_stock_are_visible(): void
    {
        $this->admin();
        Product::whereKey(11)->update(['trang_thai_ban' => false]);
        ProductVariant::whereKey(101)->update(['trang_thai_ban' => false]);
        $this->getJson(self::URL.'?q=%20den-m-27%20')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.trang_thai_ban', false)->assertJsonPath('data.0.trang_thai_ban_san_pham', false)
            ->assertJsonPath('data.0.so_luong_ton', 1);
    }

    public static function boundaries(): iterable
    {
        yield 'empty' => [0, 'het_hang'];
        yield 'one' => [1, 'sap_het'];
        yield 'at threshold' => [3, 'sap_het'];
        yield 'above threshold' => [4, 'con_hang'];
    }

    #[DataProvider('boundaries')]
    public function test_stock_filters_and_labels(int $quantity, string $expected): void
    {
        $this->admin();
        ProductVariant::whereKey(101)->update(['so_luong_ton' => $quantity]);
        foreach (['het_hang', 'sap_het', 'con_hang'] as $status) {
            $response = $this->getJson(self::URL.'?q=DH01-DEN-M&trang_thai_ton='.$status)->assertOk();
            if ($status === $expected) {
                $response->assertJsonCount(1, 'data')->assertJsonPath('data.0.trang_thai_ton', $expected)
                    ->assertJsonPath('data.0.so_luong_ton', $quantity);
            } else {
                $response->assertJsonPath('data', [])->assertJsonPath('meta.total', 0);
            }
        }
    }

    public function test_name_and_sku_search_respect_filter_and_config(): void
    {
        $this->admin();
        foreach (['DH01', 'Đi Học'] as $term) {
            $this->getJson(self::URL.'?q='.urlencode($term).'&trang_thai_ton=het_hang')
                ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.ma_bien_the', '102');
        }
        config(['inventory.low_stock_threshold' => 4]);
        $this->getJson(self::URL.'?q=CITY-S1&trang_thai_ton=sap_het')->assertOk()
            ->assertJsonPath('data.0.so_luong_ton', 4)->assertJsonPath('data.0.trang_thai_ton', 'sap_het');
    }

    public function test_literal_search_and_empty_results(): void
    {
        $this->admin();
        foreach (['%', '_', '!', 'khong-co-sku-nay'] as $term) {
            $this->getJson(self::URL.'?q='.urlencode($term))->assertOk()->assertExactJson([
                'data' => [], 'meta' => ['page' => 1, 'per_page' => 12, 'total' => 0, 'last_page' => 1],
            ]);
        }
    }

    public function test_pages_include_every_variant_once_in_primary_key_order(): void
    {
        $this->admin();
        $expected = ProductVariant::orderBy('ma_bien_the')->get()->modelKeys();
        $last = (int) ceil(count($expected) / 2);
        $ids = [];
        for ($page = 1; $page <= $last; $page++) {
            $rows = $this->getJson(self::URL."?q=%20%20&trang_thai_ton=tat_ca&page=$page&per_page=2")
                ->assertOk()->assertJsonPath('meta', [
                    'page' => $page, 'per_page' => 2, 'total' => count($expected), 'last_page' => $last,
                ])->json('data');
            array_push($ids, ...array_column($rows, 'ma_bien_the'));
        }
        $this->assertSame($expected, $ids);
        $this->assertSame($ids, array_unique($ids));
    }

    public function test_rejects_invalid_parameters(): void
    {
        $this->admin();
        foreach (['page=0', 'page=2147483648', 'page=1.2', 'per_page=-1', 'per_page=51', 'per_page=x',
            'trang_thai_ton=invalid', 'trang_thai_ton=', 'sort=price', 'q[]=a', 'q='.str_repeat('a', 281)] as $query) {
            $this->getJson(self::URL.'?'.$query)->assertUnprocessable()->assertJsonPath('code', 'DU_LIEU_KHONG_HOP_LE')
                ->assertJsonStructure(['message', 'errors', 'request_id'])->assertJsonValidationErrors(strtok($query, '=['));
        }
    }

    public function test_query_count_is_constant_across_page_sizes(): void
    {
        $this->admin();
        $counts = [];
        DB::enableQueryLog();
        try {
            foreach ([1, 50] as $size) {
                DB::flushQueryLog();
                $this->getJson(self::URL.'?per_page='.$size)->assertOk();
                $counts[] = count(DB::getQueryLog());
            }
            $this->assertSame($counts[0], $counts[1]);
        } finally {
            DB::disableQueryLog();
        }
    }
}
