<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Database\Seeders\ProductDemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminProductImageTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/admin/products/11/images';

    private Product $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
        $this->assertStringStartsWith('shop_test@', DB::scalar('SELECT CURRENT_USER()'));
        $this->seed(ProductDemoSeeder::class);
        $this->other = Product::where('duong_dan_tinh', 'city-s1')->firstOrFail();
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
        $id = ProductImage::where('ma_san_pham', 11)->firstOrFail()->getKey();
        foreach ([self::URL, self::URL.'/'.$id] as $url) {
            // Middleware hủy phiên bị khóa sau mỗi yêu cầu.
            if ($role) {
                Sanctum::actingAs(User::factory()->create([
                    'vai_tro' => $role, 'trang_thai_hoat_dong' => $active,
                ])->refresh());
            }
            $this->getJson($url)->assertStatus($status)
                ->assertJsonStructure(['message', 'code', 'errors', 'request_id']);
            if (! $active) {
                $this->assertGuest('sanctum');
            }
        }
    }

    public function test_list_and_detail_match_public_seed_without_internal_fields(): void
    {
        $public = $this->getJson('/api/v1/products/xe-mau-di-hoc-01')->assertOk()->json('data');
        $this->admin();
        $images = $this->getJson(self::URL)->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('meta', ['page' => 1, 'per_page' => 12, 'total' => 2, 'last_page' => 1])
            ->json('data');

        foreach ([$public['hinh_anh'][0], $public['bien_the'][0]['hinh_anh'][0]] as $i => $seed) {
            $id = $seed['ma_hinh_anh'];
            $expected = [
                'ma_hinh_anh' => $id,
                'ma_san_pham' => '11',
                'ma_bien_the' => $i === 0 ? null : '101',
                'duong_dan_anh' => $i === 0 ? '/images/urban.jpg' : '/images/xe3.jpg',
                'la_anh_chinh' => true,
                'thu_tu_hien_thi' => 1,
            ];
            $this->assertIsString($id);
            $this->assertSame($expected, $images[$i]);
            $this->assertSame($seed['duong_dan_anh'], $images[$i]['duong_dan_anh']);
            $this->getJson(self::URL.'/'.$id)->assertOk()->assertExactJson(['data' => $expected]);
        }
    }

    public function test_inactive_product_and_variant_are_visible_to_admin(): void
    {
        $this->admin();
        $product = Product::findOrFail(11);
        $product->update(['trang_thai_ban' => false]);
        $product->variants()->update(['trang_thai_ban' => false]);
        $id = $this->getJson(self::URL.'?ma_bien_the=101')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.ma_bien_the', '101')->json('data.0.ma_hinh_anh');
        $this->getJson(self::URL.'/'.$id)->assertOk()->assertJsonPath('data.ma_san_pham', '11');
    }

    public function test_filters_and_empty_sku(): void
    {
        $this->admin();
        $this->getJson(self::URL.'?pham_vi=chung')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.ma_bien_the', null);
        $this->getJson(self::URL.'?pham_vi=sku')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.ma_bien_the', '101');
        $this->getJson(self::URL.'?pham_vi=sku&ma_bien_the=102')->assertOk()
            ->assertJsonPath('data', [])->assertJsonPath('meta.total', 0);
    }

    public function test_empty_product(): void
    {
        $this->admin();
        $product = $this->other->replicate();
        $product->duong_dan_tinh = 'dh-empty-images';
        $product->save();
        $this->getJson('/api/v1/admin/products/'.$product->getKey().'/images')->assertOk()->assertExactJson([
            'data' => [],
            'meta' => ['page' => 1, 'per_page' => 12, 'total' => 0, 'last_page' => 1],
        ]);
    }

    public function test_other_products_image_and_sku_cannot_be_read(): void
    {
        $this->admin();
        $otherImage = $this->other->images()->firstOrFail();
        $otherSku = $this->other->variants()->firstOrFail();
        $this->getJson(self::URL.'/'.$otherImage->getKey())->assertNotFound();
        $this->getJson(self::URL.'?ma_bien_the='.$otherSku->getKey())
            ->assertUnprocessable()->assertJsonValidationErrors('ma_bien_the');
    }

    public function test_missing_product_or_image(): void
    {
        $this->admin();
        foreach (['/api/v1/admin/products/999999999/images', '/api/v1/admin/products/999999999/images/1',
            self::URL.'/999999999', self::URL.'/abc'] as $url) {
            $this->getJson($url)->assertNotFound()->assertJsonPath('code', 'KHONG_TIM_THAY')
                ->assertJsonStructure(['message', 'errors', 'request_id']);
        }
    }

    public function test_invalid_filters(): void
    {
        $this->admin();
        foreach (['page=0', 'page=2147483648', 'per_page=-1', 'per_page=51', 'page=1.5',
            'ma_bien_the=0', 'ma_bien_the=01', 'ma_bien_the=', 'ma_bien_the=999999999',
            'ma_bien_the=18446744073709551616', 'ma_bien_the=101&pham_vi=chung',
            'pham_vi=unknown', 'ma_san_pham=11'] as $query) {
            $this->getJson(self::URL.'?'.$query)->assertUnprocessable()
                ->assertJsonPath('code', 'DU_LIEU_KHONG_HOP_LE')
                ->assertJsonValidationErrors(explode('=', $query)[0]);
        }
    }

    public function test_stable_order_across_scopes_and_pages(): void
    {
        $this->admin();
        foreach ([3, 0, 0] as $i => $order) {
            DB::table('hinh_anh_san_pham')->insert([
                'ma_san_pham' => 11, 'ma_bien_the' => $i === 1 ? 101 : null,
                'duong_dan_anh' => "/images/test-$i.jpg", 'thu_tu_hien_thi' => $order,
            ]);
        }
        $paths = [];
        foreach ([1, 2, 3] as $number) {
            $items = $this->getJson(self::URL.'?per_page=2&page='.$number)->assertOk()
                ->assertJsonPath('meta', ['page' => $number, 'per_page' => 2, 'total' => 5, 'last_page' => 3])
                ->json('data');
            array_push($paths, ...array_column($items, 'duong_dan_anh'));
        }
        $this->assertSame(['/images/urban.jpg', '/images/xe3.jpg', '/images/test-1.jpg',
            '/images/test-2.jpg', '/images/test-0.jpg'], $paths);
    }

    public function test_query_count_does_not_grow_with_page_size(): void
    {
        $this->admin();
        $counts = [];
        DB::enableQueryLog();
        try {
            foreach ([1, 50] as $size) {
                DB::flushQueryLog();
                $this->getJson(self::URL.'?per_page='.$size)->assertOk()->assertJsonCount(min($size, 2), 'data');
                $counts[] = count(DB::getQueryLog());
            }
            $this->assertSame($counts[0], $counts[1]);
        } finally {
            DB::disableQueryLog();
        }
    }

    public function test_filesystem_paths_are_not_exposed(): void
    {
        $this->admin();
        foreach (['/var/www/private/photo.jpg', 'C:\\private\\photo.jpg', 'file:///tmp/private.jpg'] as $path) {
            $id = DB::table('hinh_anh_san_pham')->insertGetId(['ma_san_pham' => 11, 'duong_dan_anh' => $path]);
            $this->getJson(self::URL.'/'.$id)->assertOk()->assertJsonPath('data.duong_dan_anh', null);
        }
    }
}
