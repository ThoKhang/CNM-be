<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\ProductDemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/admin/products';

    private const ERROR = ['message', 'code', 'errors', 'request_id'];

    private array $payload;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
        $this->assertStringStartsWith('shop_test@', DB::scalar('SELECT CURRENT_USER()'));
        $this->seed(ProductDemoSeeder::class);
        $sample = Product::findOrFail(11);
        $this->payload = [
            'ten_san_pham' => 'Xe thử A06',
            'duong_dan_tinh' => 'dh-a06-test',
            'ma_danh_muc' => $sample->ma_danh_muc,
            'ma_thuong_hieu' => $sample->ma_thuong_hieu,
            'gia_co_ban' => 0,
        ];
    }

    private function admin(): void
    {
        $this->actingAs(User::factory()->create(['vai_tro' => 'admin', 'trang_thai_hoat_dong' => true]), 'web');
    }

    public function test_all_routes_require_an_active_admin(): void
    {
        $this->get(self::URL)->assertUnauthorized()->assertJsonStructure(self::ERROR);
        foreach ([null, ['user', true], ['admin', false]] as $role) {
            if ($role) {
                $this->actingAs(User::factory()->create(['vai_tro' => $role[0], 'trang_thai_hoat_dong' => $role[1]]), 'web');
            }
            foreach (['GET' => '', 'POST' => '', 'PATCH' => '/11', 'DELETE' => '/11'] as $method => $path) {
                $this->json($method, self::URL.$path)->assertStatus($role ? 403 : 401)->assertJsonStructure(self::ERROR);
            }
            $this->getJson(self::URL.'/11')->assertStatus($role ? 403 : 401);
        }
    }

    public function test_create_read_patch_and_delete(): void
    {
        $this->admin();
        $created = $this->postJson(self::URL, $this->payload + [
            'mo_ta_chi_tiet' => 'Mẫu mới',
            'thong_so_ky_thuat' => ['Khung' => 'Nhôm'],
        ])->assertCreated()->assertJsonPath('data.gia_co_ban', 0)
            ->assertJsonPath('data.trang_thai_ban', true)->assertJsonPath('data.noi_bat', false)
            ->assertJsonPath('data.so_bien_the', 0)->assertJsonPath('data.thong_so_ky_thuat.Khung', 'Nhôm')
            ->json('data');
        $this->assertIsString($created['ma_san_pham']);
        $this->assertSame($this->payload['ma_danh_muc'], $created['danh_muc']['ma_danh_muc']);
        $this->assertSame($this->payload['ma_thuong_hieu'], $created['thuong_hieu']['ma_thuong_hieu']);
        $this->assertMatchesRegularExpression('/T.*Z$/', $created['ngay_tao']);
        $url = self::URL.'/'.$created['ma_san_pham'];
        $this->getJson($url)->assertOk()->assertExactJson(['data' => $created]);
        $other = Product::where('duong_dan_tinh', 'terra-g2')->firstOrFail();
        $this->patchJson($url, [
            'duong_dan_tinh' => $created['duong_dan_tinh'],
            'ma_danh_muc' => $other->ma_danh_muc,
            'ma_thuong_hieu' => $other->ma_thuong_hieu,
            'gia_co_ban' => 99999999999999,
            'noi_bat' => true,
            'mo_ta_chi_tiet' => null,
        ])->assertOk()->assertJsonPath('data.mo_ta_chi_tiet', null)
            ->assertJsonPath('data.thong_so_ky_thuat.Khung', 'Nhôm')
            ->assertJsonPath('data.noi_bat', true)->assertJsonPath('data.gia_co_ban', 99999999999999)
            ->assertJsonPath('data.thuong_hieu.ten_thuong_hieu', 'Terra')
            ->assertJsonPath('data.danh_muc.ma_danh_muc', $other->ma_danh_muc);
        $this->patchJson($url, ['thong_so_ky_thuat' => (object) []])->assertOk()->assertSee('"thong_so_ky_thuat":{}', false);
        $this->patchJson($url, ['thong_so_ky_thuat' => null])->assertOk()->assertJsonPath('data.thong_so_ky_thuat', null);
        $this->deleteJson($url)->assertNoContent();
        $this->getJson($url)->assertNotFound()->assertJsonStructure(self::ERROR);
        $this->deleteJson($url)->assertNotFound();
    }

    public function test_rejects_invalid_data_and_protected_attributes(): void
    {
        $this->admin();
        foreach ([
            ['ten_san_pham', '  '], ['ten_san_pham', str_repeat('x', 256)],
            ['duong_dan_tinh', 'bad_slug'], ['duong_dan_tinh', 'city-s1'],
            ['gia_co_ban', -1], ['gia_co_ban', 0.5], ['gia_co_ban', 100000000000000],
            ['ma_danh_muc', '999999999999999999'], ['ma_thuong_hieu', '999999999999999999'],
            ['ma_thuong_hieu', '18446744073709551616'], ['ma_danh_muc', '1e0'],
            ['thong_so_ky_thuat', 'bad'], ['thong_so_ky_thuat', []], ['thong_so_ky_thuat', ['x']],
            ['trang_thai_ban', 2], ['noi_bat', 'yes'],
        ] as [$field, $value]) {
            $this->postJson(self::URL, [$field => $value] + $this->payload)->assertUnprocessable()
                ->assertJsonStructure(self::ERROR)->assertJsonValidationErrors($field);
        }
        $this->patchJson(self::URL.'/11', ['duong_dan_tinh' => 'city-s1'])->assertUnprocessable();
        $this->patchJson(self::URL.'/11', ['ten_san_pham' => null])->assertUnprocessable();
        $this->patchJson(self::URL.'/11', ['ma_san_pham' => '99', 'so_luong_ton' => 88])->assertUnprocessable();
        $this->patchJson(self::URL.'/11', [])->assertUnprocessable();
        foreach (['0', '-1', '11e0', '11.0', '18446744073709551616'] as $bad) {
            $this->getJson(self::URL.'/'.$bad)->assertNotFound()->assertJsonStructure(self::ERROR);
        }
    }

    public function test_admin_filters_pagination_and_sort_are_stable(): void
    {
        $this->admin();
        $this->getJson(self::URL)->assertOk()->assertJsonPath('meta.per_page', 12)->assertJsonPath('meta.page', 1);
        foreach (['q=city-s1', 'q=Classic'] as $query) {
            $this->getJson(self::URL.'?'.$query)->assertJsonPath('data.0.duong_dan_tinh', 'city-s1');
        }
        $ids = [];
        foreach (['a', 'b', 'c'] as $suffix) {
            $ids[] = $this->postJson(self::URL, [
                'duong_dan_tinh' => 'a06-'.$suffix, 'trang_thai_ban' => false,
            ] + $this->payload)->assertCreated()->json('data.ma_san_pham');
        }
        $filters = http_build_query([
            'q' => 'Xe thử A06', 'danh_muc' => $this->payload['ma_danh_muc'],
            'thuong_hieu' => $this->payload['ma_thuong_hieu'], 'noi_bat' => 0,
            'trang_thai_ban' => 0, 'sort' => 'gia_tang', 'per_page' => 2, 'page' => 2,
        ]);
        $this->getJson(self::URL.'?'.$filters)->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.ma_san_pham', $ids[2])->assertJsonPath('data.0.trang_thai_ban', false)
            ->assertJsonPath('meta', ['page' => 2, 'per_page' => 2, 'total' => 3, 'last_page' => 2]);
        $this->getJson(self::URL.'?q=xe-mau-di-hoc-01&noi_bat=1')->assertJsonPath('data.0.so_bien_the', 2);
        $this->getJson(self::URL.'?q=xe-mau-di-hoc-01&noi_bat=0')->assertJsonCount(0, 'data');
        $this->getJson(self::URL.'?per_page=51&page=0&sort=bad')->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page', 'page', 'sort']);
    }

    public function test_disable_removes_product_from_public_catalog(): void
    {
        $this->admin();
        $public = '/api/v1/products/xe-mau-di-hoc-01';
        $this->getJson($public)->assertOk();
        $this->patchJson(self::URL.'/11', ['trang_thai_ban' => false])->assertOk()->assertJsonPath('data.trang_thai_ban', false);
        $this->getJson($public)->assertNotFound();
        $this->getJson('/api/v1/products/city-s1/related')->assertJsonMissing(['ma_san_pham' => '11']);
        $this->getJson(self::URL.'/11')->assertOk();
        $this->patchJson(self::URL.'/11', ['trang_thai_ban' => true])->assertOk();
        $this->getJson($public)->assertOk();
    }

    public function test_delete_returns_conflict_when_another_connection_holds_the_row(): void
    {
        $this->admin();
        // The fixture is inside the test transaction, which holds its write lock.
        $id = $this->postJson(self::URL, $this->payload)->assertCreated()->json('data.ma_san_pham');
        $original = DB::getDefaultConnection();
        config(['database.connections.competing' => config('database.connections.'.$original)]);
        try {
            DB::setDefaultConnection('competing');
            DB::statement('SET SESSION innodb_lock_wait_timeout = 1');
            $this->deleteJson(self::URL.'/'.$id)->assertConflict()->assertJsonPath('code', 'XUNG_DOT_CAP_NHAT');
        } finally {
            DB::setDefaultConnection($original);
            DB::purge('competing');
        }
        $this->assertDatabaseHas('san_pham', ['ma_san_pham' => $id]);
    }

    public function test_every_direct_reference_blocks_deletion(): void
    {
        $this->admin();
        foreach ([
            'bien_the_san_pham' => ['ma_sku' => 'A06-TEST', 'mau_sac' => 'Đen', 'gia_ban' => 1],
            'hinh_anh_san_pham' => ['duong_dan_anh' => '/images/xe3.jpg'],
            'nguon_tri_thuc' => ['ma_nguon' => 'a06', 'phien_ban' => 1, 'loai' => 'san_pham',
                'tieu_de' => 'Xe', 'duong_dan' => '/xe', 'dau_noi_dung' => 'test'],
        ] as $table => $reference) {
            $id = $this->postJson(self::URL, ['duong_dan_tinh' => str_replace('_', '-', $table)] + $this->payload)
                ->assertCreated()->json('data.ma_san_pham');
            DB::table($table)->insert($reference + ['ma_san_pham' => $id]);
            $this->deleteJson(self::URL.'/'.$id)->assertConflict()->assertJsonStructure(self::ERROR)
                ->assertJsonPath('code', 'SAN_PHAM_DANG_SU_DUNG');
            $this->assertDatabaseHas('san_pham', ['ma_san_pham' => $id]);
            $this->assertDatabaseHas($table, ['ma_san_pham' => $id]);
        }
    }
}
