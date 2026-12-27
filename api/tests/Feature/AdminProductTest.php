<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\ProductDemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/admin/products';

    private const ITEM = self::URL.'/11';

    private const PUBLIC_URL = '/api/v1/products/xe-mau-di-hoc-01';

    private array $payload;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
        $this->assertStringStartsWith('shop_test@', DB::scalar('SELECT CURRENT_USER()'));
        $this->seed(ProductDemoSeeder::class);
        $bike = Product::findOrFail(11);
        $this->payload = [
            'ma_danh_muc' => $bike->ma_danh_muc, 'ma_thuong_hieu' => $bike->ma_thuong_hieu,
            'ten_san_pham' => 'Xe kiểm thử A06', 'duong_dan_tinh' => 'dh-test-06', 'gia_co_ban' => 7500000,
        ];
    }

    private function login(string $role = 'admin', bool $active = true): void
    {
        Sanctum::actingAs(User::factory()->create(['vai_tro' => $role, 'trang_thai_hoat_dong' => $active]));
    }

    public static function denied(): iterable
    {
        yield 'guest' => [null, true, 401];
        yield 'customer' => ['user', true, 403];
        yield 'locked' => ['admin', false, 403];
    }

    #[DataProvider('denied')]
    public function test_access(?string $role, bool $active, int $status): void
    {
        foreach (['GET', 'POST', 'GET/11', 'PATCH/11', 'DELETE/11', 'GET/99999999'] as $route) {
            // Mỗi yêu cầu cần phiên riêng vì EnsureUserIsActive hủy phiên bị khóa.
            if ($role) {
                $this->login($role, $active);
            }
            [$verb, $suffix] = array_pad(explode('/', $route), 2, null);
            $this->json($verb, self::URL.($suffix ? '/'.$suffix : ''))->assertStatus($status)
                ->assertJsonStructure(['message', 'code', 'errors', 'request_id']);
            if (! $active) {
                $this->assertGuest('sanctum');
            }
        }
    }

    public function test_create_defaults_detail_and_delete(): void
    {
        $this->login();
        $response = $this->postJson(self::URL, $this->payload)->assertCreated()
            ->assertJsonPath('data.trang_thai_ban', true)->assertJsonPath('data.noi_bat', false)
            ->assertJsonPath('data.gia_co_ban', 7500000)->assertJsonPath('data.so_bien_the', 0)
            ->assertJsonPath('data.anh_dai_dien', null)->assertJsonPath('data.thuong_hieu.ten_thuong_hieu', 'VELO7')
            ->assertJsonStructure(['data' => ['ngay_tao', 'ngay_cap_nhat', 'mo_ta_chi_tiet', 'thong_so_ky_thuat']]);
        $id = $response->json('data.ma_san_pham');
        $this->assertIsString($id);
        $this->getJson(self::URL.'/'.$id)->assertOk()->assertExactJson($response->json());
        $this->deleteJson(self::URL.'/'.$id)->assertNoContent();
        $this->assertDatabaseMissing('san_pham', ['ma_san_pham' => $id]);
        foreach (['GET', 'PATCH', 'DELETE'] as $verb) {
            $this->json($verb, self::URL.'/'.$id)->assertNotFound()->assertJsonPath('code', 'KHONG_TIM_THAY');
        }
    }

    public function test_update_all_fields_and_preserve_sku(): void
    {
        $this->login();
        $other = Product::where('duong_dan_tinh', 'mu-v1')->firstOrFail();
        $payload = [
            'ma_danh_muc' => $other->ma_danh_muc, 'ma_thuong_hieu' => $other->ma_thuong_hieu,
            'mo_ta_chi_tiet' => 'Mô tả mới', 'thong_so_ky_thuat' => ['phanh' => 'Đĩa'],
            'gia_co_ban' => 0, 'trang_thai_ban' => false, 'noi_bat' => false,
        ] + $this->payload;
        $before = Product::findOrFail(11)->variants()->orderBy('ma_bien_the')->get()->toArray();
        $this->patchJson(self::ITEM, $payload)->assertOk()->assertJson(['data' => $payload]);
        $this->getJson(self::ITEM)->assertOk()->assertJson(['data' => $payload]);
        $this->assertSame($before, Product::findOrFail(11)->variants()->orderBy('ma_bien_the')->get()->toArray());
    }

    public function test_partial_updates_and_json_objects(): void
    {
        $this->login();
        $body = $this->payload + ['mo_ta_chi_tiet' => 'Mô tả', 'thong_so_ky_thuat' => ['nested' => (object) []]];
        $url = self::URL.'/'.$this->postJson(self::URL, $body)->assertCreated()->json('data.ma_san_pham');
        $response = $this->patchJson($url, ['gia_co_ban' => 99999999999999])->assertOk()
            ->assertJsonPath('data.mo_ta_chi_tiet', 'Mô tả')->assertJsonPath('data.gia_co_ban', 99999999999999);
        $this->assertIsObject(json_decode($response->getContent())->data->thong_so_ky_thuat->nested);
        $this->patchJson($url, ['thong_so_ky_thuat' => ['nested' => []]])->assertOk();
        $this->assertIsArray(json_decode($this->getJson($url)->getContent())->data->thong_so_ky_thuat->nested);
        $response = $this->patchJson($url, ['mo_ta_chi_tiet' => null, 'thong_so_ky_thuat' => (object) []])
            ->assertOk()->assertJsonPath('data.mo_ta_chi_tiet', null);
        $this->assertIsObject(json_decode($response->getContent())->data->thong_so_ky_thuat);
        $this->patchJson($url, ['thong_so_ky_thuat' => null])->assertOk()->assertJsonPath('data.thong_so_ky_thuat', null);
        $this->patchJson($url, ['duong_dan_tinh' => 'dh-test-06'])->assertOk();
        $this->patchJson($url, ['duong_dan_tinh' => 'mu-v1'])->assertUnprocessable()->assertJsonValidationErrors('duong_dan_tinh');
        $this->patchJson($url, [])->assertUnprocessable();
    }

    public function test_sale_and_feature_flags_control_visibility(): void
    {
        $this->login();
        $related = '/api/v1/products/city-s1/related';
        foreach ([false, true] as $enabled) {
            $this->patchJson(self::ITEM, ['trang_thai_ban' => $enabled])->assertOk()->assertJsonPath('data.trang_thai_ban', $enabled);
            $this->patchJson(self::ITEM, ['noi_bat' => $enabled])->assertOk()->assertJsonPath('data.noi_bat', $enabled);
            $this->getJson(self::ITEM)->assertOk()->assertJsonPath('data.trang_thai_ban', $enabled);
            $this->getJson(self::PUBLIC_URL)->assertStatus($enabled ? 200 : 404);
            $this->assertSame($enabled, in_array('11', $this->getJson($related)->assertOk()->json('data.*.ma_san_pham'), true));
        }
    }

    public static function invalid(): iterable
    {
        foreach ([
            'ten_san_pham' => ['   ', str_repeat('x', 256)],
            'duong_dan_tinh' => ['Chữ HOA', 'a--b', 'bad_slug', 'mu-v1', str_repeat('a', 281)],
            'ma_danh_muc' => ['99999999', '0', true], 'ma_thuong_hieu' => ['99999999', '1a'],
            'gia_co_ban' => [-1, 1.25, 100000000000000, '100', true],
            'thong_so_ky_thuat' => [[], ['abc'], 'text', 123, ''],
            'trang_thai_ban' => ['false', 1], 'noi_bat' => [0, '1'],
            'mo_ta_chi_tiet' => [str_repeat('a', 65536)],
            'ma_san_pham' => [11], 'ngay_tao' => [null], 'ngay_cap_nhat' => [null],
            'so_luong_ton' => [1], 'gia_ban' => [1], 'unknown' => [1],
        ] as $field => $values) {
            foreach ($values as $i => $value) {
                yield $field.'-'.$i => [$field, $value];
            }
        }
    }

    #[DataProvider('invalid')]
    public function test_invalid_fields(string $field, mixed $value): void
    {
        $this->login();
        $this->postJson(self::URL, [$field => $value] + $this->payload)
            ->assertUnprocessable()->assertJsonValidationErrors($field)
            ->assertJsonPath('code', 'DU_LIEU_KHONG_HOP_LE')->assertJsonStructure(['request_id', 'message']);
        $this->assertDatabaseMissing('san_pham', ['duong_dan_tinh' => 'dh-test-06']);
    }

    public function test_required_and_protected_fields(): void
    {
        $this->login();
        $this->postJson(self::URL, [])->assertUnprocessable()->assertJsonValidationErrors(array_keys($this->payload));
        $this->patchJson(self::ITEM, ['so_luong_ton' => 10, 'ma_san_pham' => 1, 'gia_co_ban' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors(['so_luong_ton', 'ma_san_pham']);
        $this->assertDatabaseHas('san_pham', ['ma_san_pham' => 11, 'gia_co_ban' => 6500000]);
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => 101, 'so_luong_ton' => 1]);
    }

    public static function references(): iterable
    {
        yield 'variant' => ['bien_the_san_pham', ['ma_sku' => 'DH-06', 'mau_sac' => 'Đỏ', 'gia_ban' => 10]];
        yield 'image' => ['hinh_anh_san_pham', ['duong_dan_anh' => 'demo.jpg']];
        yield 'rag' => ['nguon_tri_thuc', [
            'ma_nguon' => 'dh06', 'phien_ban' => 1, 'loai' => 'san_pham', 'tieu_de' => 'DH',
            'duong_dan' => 'dh06', 'dau_noi_dung' => 'demo',
        ]];
    }

    #[DataProvider('references')]
    public function test_delete_conflict(string $table, array $attributes): void
    {
        $this->login();
        $id = $this->postJson(self::URL, $this->payload)->assertCreated()->json('data.ma_san_pham');
        $row = ['ma_san_pham' => $id] + $attributes;
        DB::table($table)->insert($row);
        $this->deleteJson(self::URL.'/'.$id)->assertConflict()->assertJsonPath('code', 'SAN_PHAM_DANG_SU_DUNG')
            ->assertJsonMissingPath('trace')->assertJsonMissingPath('exception');
        $this->assertDatabaseHas('san_pham', ['ma_san_pham' => $id]);
        $this->assertDatabaseHas($table, $row);
    }

    public function test_search_and_filters(): void
    {
        $this->login();
        $this->getJson(self::URL.'?q=Đi%20Học')->assertOk()->assertJsonPath('data.0.ma_san_pham', '11')
            ->assertJsonPath('data.0.so_bien_the', 2)->assertJsonPath('meta.per_page', 12)
            ->assertJsonMissingPath('data.0.thong_so_ky_thuat');
        $params = [
            'ma_danh_muc' => $this->payload['ma_danh_muc'], 'ma_thuong_hieu' => $this->payload['ma_thuong_hieu'],
            'trang_thai_ban' => 1, 'noi_bat' => 1, 'q' => 'xe-mau-di-hoc-01',
        ];
        foreach ($params as $field => $value) {
            $this->assertContains('11', $this->getJson(self::URL.'?'.http_build_query([$field => $value]))->assertOk()->json('data.*.ma_san_pham'));
        }
        $this->getJson(self::URL.'?'.http_build_query($params))->assertOk()->assertJsonCount(1, 'data');
        $this->patchJson(self::ITEM, ['trang_thai_ban' => false, 'noi_bat' => false])->assertOk();
        $this->getJson(self::URL.'?'.http_build_query($params))->assertOk()->assertJsonCount(0, 'data');
        $this->getJson(self::URL.'?trang_thai_ban=0&noi_bat=0&q=xe-mau-di-hoc-01')
            ->assertOk()->assertJsonPath('data.0.ma_san_pham', '11');
        $this->getJson(self::URL.'?q=%25')->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_stable_pages(): void
    {
        $this->login();
        $ids = [];
        foreach (range(1, 3) as $number) {
            $ids[] = $this->postJson(self::URL, ['duong_dan_tinh' => 'page-'.$number] + $this->payload)
                ->assertCreated()->json('data.ma_san_pham');
        }
        Product::whereKey($ids)->update(['ngay_tao' => '2026-01-01 00:00:00']);
        foreach (['gia_tang', 'gia_giam', 'moi_nhat', 'ten_tang'] as $sort) {
            $expected = in_array($sort, ['gia_giam', 'moi_nhat']) ? array_reverse($ids) : $ids;
            $url = self::URL.'?q=page-&per_page=2&sort='.$sort;
            $this->getJson($url)->assertOk()->assertJsonPath('data.*.ma_san_pham', array_slice($expected, 0, 2))
                ->assertJsonPath('meta', ['page' => 1, 'per_page' => 2, 'total' => 3, 'last_page' => 2]);
            $this->getJson($url.'&page=2')->assertOk()->assertJsonPath('data.*.ma_san_pham', [$expected[2]]);
        }
    }

    public function test_list_query_count_and_cover(): void
    {
        $this->login();
        $this->getJson(self::URL)->assertOk();
        $counts = [];
        DB::enableQueryLog();
        foreach ([1, 50] as $size) {
            DB::flushQueryLog();
            $response = $this->getJson(self::URL.'?per_page='.$size)->assertOk();
            $counts[] = count(DB::getQueryLog());
        }
        DB::disableQueryLog();
        $this->assertSame($counts[0], $counts[1]);
        $items = collect($response->json('data'));
        $this->assertGreaterThan(1, $items->count());
        $this->assertNotEmpty($items->firstWhere('ma_san_pham', '11')['anh_dai_dien']);
    }

    public function test_filter_excludes_other_category_and_brand(): void
    {
        $this->login();
        foreach (['ma_danh_muc', 'ma_thuong_hieu'] as $field) {
            $id = $this->payload[$field];
            $rows = $this->getJson(self::URL.'?'.$field.'='.$id)->assertOk()->json('data');
            $this->assertNotEmpty($rows);
            $this->assertSame([$id], array_values(array_unique(array_column($rows, $field))));
        }
    }

    public function test_admin_token_can_read_products(): void
    {
        $admin = User::factory()->create(['vai_tro' => 'admin']);
        $token = $admin->createToken('a06-test')->plainTextToken;
        $this->withToken($token)->getJson(self::ITEM)->assertOk()->assertJsonPath('data.ma_san_pham', '11');
    }

    public function test_invalid_filters(): void
    {
        $this->login();
        foreach (['per_page=51', 'page=0', 'page=1.5', 'sort=bad', 'noi_bat=2', 'ma_danh_muc=0', 'q[]=x', 'other=1'] as $query) {
            $this->getJson(self::URL.'?'.$query)->assertUnprocessable()->assertJsonPath('code', 'DU_LIEU_KHONG_HOP_LE');
        }
    }
}
