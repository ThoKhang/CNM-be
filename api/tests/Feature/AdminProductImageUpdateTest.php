<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Services\ProductCatalog;
use Database\Seeders\ProductDemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminProductImageUpdateTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/admin/products/11/images';

    private string $common;

    private string $red;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
        $this->assertStringStartsWith('shop_test@', DB::scalar('SELECT CURRENT_USER()'));
        $this->seed(ProductDemoSeeder::class);
        $this->common = $this->cover(null);
        $this->red = $this->cover(101);
    }

    private function login(string $role = 'admin'): void
    {
        Sanctum::actingAs(User::factory()->create(['vai_tro' => $role])->refresh());
    }

    private function cover(?int $sku): string
    {
        return ProductImage::where('ma_san_pham', 11)->where('ma_bien_the', $sku)
            ->where('la_anh_chinh', true)->soleValue('ma_hinh_anh');
    }

    private function add(?int $sku = null, bool $primary = false, string $path = '/images/extra.jpg'): string
    {
        return DB::table('hinh_anh_san_pham')->insertGetId([
            'ma_san_pham' => 11, 'ma_bien_the' => $sku, 'la_anh_chinh' => $primary,
            'duong_dan_anh' => $path, 'thu_tu_hien_thi' => 5,
        ]);
    }

    public function test_access_and_scoped_image_lookup(): void
    {
        $body = ['la_anh_chinh' => false];
        $url = self::URL.'/'.$this->common;
        $this->patchJson($url, $body)->assertUnauthorized();
        $this->login('user');
        $this->patchJson($url, $body)->assertForbidden();
        Sanctum::actingAs(User::factory()->create(['vai_tro' => 'admin', 'trang_thai_hoat_dong' => false])->refresh());
        $this->patchJson($url, $body)->assertForbidden();
        $this->login();
        $other = Product::where('duong_dan_tinh', 'city-s1')->firstOrFail();
        $this->patchJson(self::URL.'/'.$other->images()->firstOrFail()->getKey(), $body)->assertNotFound();
        $this->patchJson(self::URL.'/999999999', $body)->assertNotFound();
        $this->patchJson('/api/v1/admin/products/999999999/images/'.$this->common, $body)->assertNotFound();
        $images = DB::table('hinh_anh_san_pham')->orderBy('ma_hinh_anh');
        $before = $images->get();
        foreach ([$other->variants()->firstOrFail()->getKey(), 999999999] as $sku) {
            $this->patchJson($url, [
                'ma_bien_the' => $sku, 'la_anh_chinh' => true, 'thu_tu_hien_thi' => 9,
            ])->assertUnprocessable()->assertJsonValidationErrors('ma_bien_the');
            $this->assertEquals($before, $images->get());
        }
        $this->assertSame($this->common, $this->cover(null));
    }

    public function test_only_supported_json_fields_and_strict_types(): void
    {
        $this->login();
        $url = self::URL.'/'.$this->red;
        $this->patchJson($url, [])->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->patch($url, ['ma_bien_the' => 102], ['Accept' => 'application/json'])->assertUnprocessable();
        foreach ([
            'ma_hinh_anh' => [1], 'ma_san_pham' => [11], 'khoa_anh_chinh' => [null],
            'duong_dan_anh' => ['/private'], 'hinh_anh' => ['file'], 'other' => [null],
            'ma_bien_the' => [false, true, 0, -1, '01', '', ' ', '101.0', 101.5, [], (object) [], '18446744073709551616'],
            'la_anh_chinh' => [1, 0, 'true', '', null, []],
            'thu_tu_hien_thi' => [-1, 2147483648, '1', 0.5, false, null, '', []],
        ] as $field => $values) {
            foreach ($values as $value) {
                $this->patchJson($url, [$field => $value])->assertUnprocessable()
                    ->assertJsonPath('code', 'DU_LIEU_KHONG_HOP_LE')->assertJsonValidationErrors($field);
            }
        }
        $this->assertSame($this->red, $this->cover(101));
    }

    public function test_partial_order_update_keeps_url_scope_and_cover(): void
    {
        $this->login();
        $url = self::URL.'/'.$this->red;
        $before = $this->getJson($url)->assertOk()->json('data');
        foreach ([0, 2147483647] as $order) {
            $before['thu_tu_hien_thi'] = $order;
            $this->patchJson($url, ['thu_tu_hien_thi' => $order])->assertOk()->assertExactJson(['data' => $before]);
            $this->getJson($url)->assertExactJson(['data' => $before]);
        }
    }

    public function test_replacing_covers_and_repeating_requests_is_scoped(): void
    {
        $this->login();
        $black = $this->add(102);
        $new = $this->add();
        $next = $this->add(101);
        foreach ([$black, $new, $next, $next] as $id) {
            $this->patchJson(self::URL.'/'.$id, ['la_anh_chinh' => true])->assertOk()->assertJsonPath('data.la_anh_chinh', true);
            $this->assertSame($black, $this->cover(102));
            $this->assertSame($id === $black ? $this->common : $new, $this->cover(null));
            $this->assertSame($id === $next ? $next : $this->red, $this->cover(101));
        }
        $this->patchJson(self::URL.'/'.$new, ['la_anh_chinh' => false])->assertOk();
        $this->assertDatabaseMissing('hinh_anh_san_pham', ['ma_san_pham' => 11, 'ma_bien_the' => null, 'la_anh_chinh' => true]);
    }

    public function test_move_without_flag_preserves_destination_cover_and_carries_cover_to_empty_scope(): void
    {
        $this->login();
        $url = self::URL.'/'.$this->common;
        foreach ([102, '102', 101, null] as $sku) {
            $this->patchJson($url, ['ma_bien_the' => $sku])->assertOk()
                ->assertJsonPath('data.ma_bien_the', $sku === null ? null : (string) $sku)
                ->assertJsonPath('data.la_anh_chinh', (string) $sku === '102');
            $this->assertSame($this->red, $this->cover(101));
        }
        $this->assertDatabaseHas('hinh_anh_san_pham', ['ma_hinh_anh' => $this->common, 'ma_bien_the' => null, 'la_anh_chinh' => false]);
    }

    public function test_move_and_replace_in_one_request(): void
    {
        $this->login();
        $black = $this->add(102, true);
        $body = ['ma_bien_the' => null, 'la_anh_chinh' => true, 'thu_tu_hien_thi' => 7];
        $this->patchJson(self::URL.'/'.$this->red, $body)->assertOk()->assertJsonFragment($body);
        $this->assertSame($this->red, $this->cover(null));
        $this->assertSame($black, $this->cover(102));
        $this->assertDatabaseMissing('hinh_anh_san_pham', ['ma_san_pham' => 11, 'ma_bien_the' => 101, 'la_anh_chinh' => true]);
    }

    public function test_stable_order_in_admin_catalog_and_k06(): void
    {
        $this->login();
        $a = $this->add();
        $b = $this->add();
        $last = $this->add();
        foreach ([$b, $a] as $id) {
            $this->patchJson(self::URL.'/'.$id, ['thu_tu_hien_thi' => 0])->assertOk();
        }
        $expected = [$this->common, $a, $b, $last];
        $product = app(ProductCatalog::class)->find('xe-mau-di-hoc-01');
        $this->assertSame($expected, $product->images->modelKeys());
        $admin = $this->getJson(self::URL.'?pham_vi=chung')->assertOk()->json('data');
        $public = $this->getJson('/api/v1/products/xe-mau-di-hoc-01')->assertOk()->json('data.hinh_anh');
        foreach ([$admin, $public] as $rows) {
            $this->assertSame($expected, array_column($rows, 'ma_hinh_anh'));
        }
    }

    public function test_sku_order_after_reassignment_is_visible_in_k06(): void
    {
        $this->login();
        $a = $this->add();
        $b = $this->add(101, path: '/images/second.jpg');
        foreach ([$b, $a] as $id) {
            $this->patchJson(self::URL.'/'.$id, ['ma_bien_the' => '101', 'thu_tu_hien_thi' => 0])->assertOk();
        }
        $data = $this->getJson('/api/v1/products/xe-mau-di-hoc-01')->assertOk()->json('data');
        $this->assertSame([$this->common], array_column($data['hinh_anh'], 'ma_hinh_anh'));
        $this->assertSame([$this->red, $a, $b], array_column($data['bien_the'][0]['hinh_anh'], 'ma_hinh_anh'));
    }

    public function test_same_color_sizes_share_a_path_but_not_cover_or_order_changes(): void
    {
        $this->login();
        $medium = $this->add(101);
        $large = $this->add(102, true);
        $detail = '/api/v1/products/xe-mau-di-hoc-01';
        $before = $this->getJson($detail)->assertOk()->json('data');
        $this->assertSame(['M', 'L'], array_column($before['bien_the'], 'kich_thuoc_khung'));
        $this->assertSame(['Đen', 'Đen'], array_column($before['bien_the'], 'mau_sac'));

        $this->patchJson(self::URL.'/'.$medium, ['la_anh_chinh' => true, 'thu_tu_hien_thi' => 9])
            ->assertOk()->assertJsonPath('data.ma_bien_the', '101');
        $after = $this->getJson($detail)->assertOk()->json('data');
        $this->assertSame($before['hinh_anh'], $after['hinh_anh']);
        $this->assertSame($before['bien_the'][1], $after['bien_the'][1]);
        $this->assertSame([$medium, $this->red], array_column($after['bien_the'][0]['hinh_anh'], 'ma_hinh_anh'));
        $this->assertSame([$large], array_column($after['bien_the'][1]['hinh_anh'], 'ma_hinh_anh'));
        foreach ($after['bien_the'] as $variant) {
            $cover = $variant['hinh_anh'][0];
            $this->assertSame($variant['ma_bien_the'], $cover['ma_bien_the']);
            $this->assertSame('/images/extra.jpg', $cover['duong_dan_anh']);
            $this->assertTrue($cover['la_anh_chinh']);
        }

        $this->patchJson(self::URL.'/'.$large, ['ma_bien_the' => null])
            ->assertOk()->assertJsonPath('data.ma_bien_the', null)->assertJsonPath('data.la_anh_chinh', false);
        $restored = $this->getJson($detail)->assertOk()->json('data');
        $this->assertSame([$this->common, $large], array_column($restored['hinh_anh'], 'ma_hinh_anh'));
        $this->assertSame($before['hinh_anh'][0], $restored['hinh_anh'][0]);
        $this->assertSame($after['bien_the'][0], $restored['bien_the'][0]);
        $this->assertSame([], $restored['bien_the'][1]['hinh_anh']);
    }

    public function test_move_to_duplicate_path_cannot_replace_the_destination_cover(): void
    {
        $this->login();
        $source = $this->add(102, true);
        $this->add(101);
        $this->add();
        $rows = DB::table('hinh_anh_san_pham')->orderBy('ma_hinh_anh');
        $before = $rows->get();
        foreach ([101, null] as $target) {
            $this->patchJson(self::URL.'/'.$source, ['ma_bien_the' => $target, 'la_anh_chinh' => true])
                ->assertUnprocessable()->assertJsonValidationErrors('ma_bien_the');
            $this->assertEquals($before, $rows->get());
        }
    }

    public static function failures(): iterable
    {
        yield 'cover constraint' => [true, 409, 'XUNG_DOT_ANH_CHINH'];
        yield 'different constraint' => [false, 500, 'LOI_YEU_CAU'];
    }

    #[DataProvider('failures')]
    public function test_mysql_error_after_demotion_rolls_back(bool $duplicate, int $status, string $code): void
    {
        $this->login();
        $id = $this->add();
        ProductImage::updating(function (ProductImage $image) use ($duplicate) {
            $this->assertDatabaseHas('hinh_anh_san_pham', ['ma_hinh_anh' => $this->common, 'la_anh_chinh' => false]);
            if ($duplicate) {
                $this->add(null, true);
            } else {
                $image->thu_tu_hien_thi = -1;
            }
        });
        $this->patchJson(self::URL.'/'.$id, ['la_anh_chinh' => true])->assertStatus($status)
            ->assertJsonPath('code', $code)->assertDontSee('SQLSTATE');
        $this->assertSame($this->common, $this->cover(null));
        $this->assertDatabaseHas('hinh_anh_san_pham', ['ma_hinh_anh' => $id, 'la_anh_chinh' => false, 'thu_tu_hien_thi' => 5]);
    }
}
