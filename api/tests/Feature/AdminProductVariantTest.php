<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminProductVariantTest extends TestCase
{
    use DatabaseTransactions;

    private const ROOT = '/api/v1/admin/products/';

    private Product $product;

    private Product $other;

    private string $url;

    private array $payload;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
        $this->assertStringStartsWith('shop_test@', DB::scalar('SELECT CURRENT_USER()'));

        $slug = 'dh-'.Str::lower(Str::random(12));
        $brand = Brand::create(['ten_thuong_hieu' => $slug, 'duong_dan_tinh' => $slug]);
        $category = Category::create(['ten_danh_muc' => $slug, 'duong_dan_tinh' => $slug]);
        $this->product = Product::create([
            'ma_danh_muc' => $category->getKey(), 'ma_thuong_hieu' => $brand->getKey(),
            'ten_san_pham' => 'Xe thử', 'duong_dan_tinh' => $slug, 'gia_co_ban' => 5000000,
        ]);
        $this->other = $this->product->replicate();
        $this->other->duong_dan_tinh = $slug.'-other';
        $this->other->save();
        $this->url = self::ROOT.$this->product->getKey().'/variants';
        $this->payload = [
            'ma_sku' => strtoupper($slug), 'mau_sac' => 'Đen', 'kich_thuoc_khung' => 'M',
            'kich_thuoc_banh' => '27.5', 'gia_ban' => 6400000,
        ];
    }

    private function admin(): User
    {
        $user = User::factory()->create(['vai_tro' => 'admin']);
        Sanctum::actingAs($user->refresh());

        return $user;
    }

    private function variant(array $changes = []): ProductVariant
    {
        return $this->product->variants()->create($changes + $this->payload)->refresh();
    }

    public static function access(): iterable
    {
        foreach (['GET', 'POST', 'SHOW', 'PATCH', 'DELETE'] as $verb) {
            yield 'guest '.$verb => [$verb, null, 401];
            yield 'customer '.$verb => [$verb, 'user', 403];
            yield 'locked '.$verb => [$verb, 'admin', 403];
        }
    }

    #[DataProvider('access')]
    public function test_access(string $verb, ?string $role, int $status): void
    {
        $row = $this->variant();
        if ($role) {
            Sanctum::actingAs(User::factory()->create(['vai_tro' => $role, 'trang_thai_hoat_dong' => $role !== 'admin']));
        }
        $url = in_array($verb, ['POST', 'GET']) ? $this->url : $this->url.'/'.$row->getKey();
        $this->json($verb === 'SHOW' ? 'GET' : $verb, $url, ['gia_ban' => 0])
            ->assertStatus($status)->assertJsonStructure(['message', 'code', 'errors', 'request_id']);
        $this->assertSame(6400000, $row->refresh()->gia_ban);
    }

    public function test_create_and_read(): void
    {
        $user = User::factory()->create(['vai_tro' => 'admin']);
        $this->withToken($user->createToken('variant-test')->plainTextToken);
        $response = $this->postJson($this->url, $this->payload)->assertCreated();
        $id = $response->json('data.ma_bien_the');
        $this->assertIsString($id);
        $data = $this->payload + [
            'ma_bien_the' => $id, 'ma_san_pham' => $this->product->getKey(),
            'so_luong_ton' => 0, 'trang_thai_ban' => true,
        ];
        $response->assertExactJson(['data' => $data]);
        $this->assertDatabaseHas('bien_the_san_pham', $data);
        $this->getJson($this->url.'/'.$id)->assertOk()->assertExactJson(['data' => $data]);
        $this->getJson(self::ROOT.$this->product->getKey())->assertOk()->assertJsonPath('data.so_bien_the', 1);
    }

    public function test_list_scoped_and_paginated(): void
    {
        $this->admin();
        $this->other->variants()->create(['ma_sku' => 'other-'.$this->payload['ma_sku']] + $this->payload);
        $this->getJson($this->url)->assertOk()->assertExactJson([
            'data' => [], 'meta' => ['page' => 1, 'per_page' => 12, 'total' => 0, 'last_page' => 1],
        ]);
        $first = $this->variant(['trang_thai_ban' => false]);
        $second = $this->variant(['mau_sac' => 'Đỏ', 'ma_sku' => $first->ma_sku.'-2']);
        $this->getJson($this->url.'?per_page=1')->assertOk()->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.ma_bien_the', $first->getKey())->assertJsonPath('data.0.trang_thai_ban', false);
        $this->getJson($this->url.'?page=2&per_page=1')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.ma_bien_the', $second->getKey());
        foreach (['page=0', 'per_page=51'] as $query) {
            $this->getJson($this->url.'?'.$query)->assertUnprocessable();
        }
    }

    public function test_list_query_count_is_independent_of_page_size(): void
    {
        $this->admin();
        foreach (range(1, 4) as $i) {
            $this->variant(['ma_sku' => $this->payload['ma_sku'].'-'.$i, 'mau_sac' => 'Màu '.$i]);
        }
        $this->getJson($this->url)->assertOk();
        DB::enableQueryLog();
        try {
            foreach ([1, 4] as $size) {
                DB::flushQueryLog();
                $this->getJson($this->url.'?per_page='.$size)->assertOk()->assertJsonCount($size, 'data');
                $counts[$size] = count(DB::getQueryLog());
            }
            $this->assertSame($counts[1], $counts[4]);
        } finally {
            DB::disableQueryLog();
        }
    }

    public function test_failure_after_update_rolls_back(): void
    {
        $this->admin();
        $row = $this->variant();
        ProductVariant::updated(function (ProductVariant $updated) use ($row) {
            if ($updated->is($row)) {
                throw new \RuntimeException('Lỗi thử sau khi ghi biến thể');
            }
        });
        $response = $this->patchJson($this->url.'/'.$row->getKey(), ['gia_ban' => 0]);
        $response->assertStatus(500)->assertJsonMissingPath('trace')->assertDontSee('Lỗi thử', false);
        $this->assertSame(6400000, $row->refresh()->gia_ban);
    }

    public function test_missing_or_wrong_parent(): void
    {
        $this->admin();
        $row = $this->variant();
        $wrong = self::ROOT.$this->other->getKey().'/variants/'.$row->getKey();
        foreach (['GET', 'PATCH', 'DELETE'] as $method) {
            foreach ([$wrong, $this->url.'/'.PHP_INT_MAX] as $url) {
                $this->json($method, $url, ['gia_ban' => 0])->assertNotFound()->assertJsonPath('code', 'KHONG_TIM_THAY');
            }
        }
        $this->assertSame(6400000, $row->refresh()->gia_ban);
        $missing = self::ROOT.PHP_INT_MAX.'/variants';
        $this->getJson($missing)->assertNotFound();
        $this->postJson($missing, $this->payload)->assertNotFound();
    }

    public static function invalid(): iterable
    {
        foreach ([
            'ma_sku' => [null, '   ', 123, str_repeat('a', 81)],
            'mau_sac' => ['', [], str_repeat('x', 61)],
            'kich_thuoc_khung' => [false, '-2', str_repeat('x', 31)],
            'kich_thuoc_banh' => [27.5, '0', '-27.5', str_repeat('x', 31)],
            'gia_ban' => [-1, 1.5, '10', true, 100000000000000],
            'trang_thai_ban' => [0, 'true', null],
            'ma_san_pham' => [1], 'product_id' => [1], 'ma_bien_the' => [1], 'so_luong_ton' => [5],
            'so_luong_da_giu' => [1], 'so_luong_da_ban' => [1], 'lich_su_ton_kho' => [[]], 'ngay_tao' => [null],
        ] as $field => $values) {
            foreach ($values as $index => $value) {
                yield $field.' '.$index => [$field, $value];
            }
        }
    }

    #[DataProvider('invalid')]
    public function test_rejected_writes_leave_data_intact(string $field, mixed $value): void
    {
        $this->admin();
        $body = [$field => $value] + $this->payload;
        $this->postJson($this->url, $body)->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertFalse($this->product->variants()->exists());
        $row = $this->variant();
        $before = $row->getAttributes();
        $this->patchJson($this->url.'/'.$row->getKey(), [$field => $value] + ['gia_ban' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertSame($before, $row->refresh()->getAttributes());
    }

    public function test_required_and_empty_patch(): void
    {
        $this->admin();
        $this->postJson($this->url, [])->assertUnprocessable()->assertJsonValidationErrors(['ma_sku', 'mau_sac', 'gia_ban']);
        $this->patchJson($this->url.'/'.$this->variant()->getKey(), [])->assertUnprocessable()->assertJsonValidationErrors('body');
    }

    public function test_sku_unique_globally_including_inactive_variants(): void
    {
        $this->admin();
        $first = $this->variant(['trang_thai_ban' => false]);
        $other = self::ROOT.$this->other->getKey().'/variants';
        $this->postJson($other, ['ma_sku' => ' '.$first->ma_sku.' '] + $this->payload)
            ->assertUnprocessable()->assertJsonValidationErrors('ma_sku');
        $this->postJson($other, ['ma_sku' => strtolower($first->ma_sku)] + $this->payload)->assertCreated();
        $second = $this->variant(['ma_sku' => $first->ma_sku.'-2', 'mau_sac' => 'Đỏ']);
        $this->patchJson($this->url.'/'.$second->getKey(), ['ma_sku' => $first->ma_sku])
            ->assertUnprocessable()->assertJsonValidationErrors('ma_sku');
        $this->assertSame($first->ma_sku.'-2', $second->refresh()->ma_sku);
    }

    public function test_combination_uses_existing_attributes_on_patch(): void
    {
        $this->admin();
        $first = $this->variant();
        $data = ['ma_sku' => $first->ma_sku.'-2', 'mau_sac' => ' đen '] + $this->payload;
        $this->postJson($this->url, $data)->assertUnprocessable()->assertJsonValidationErrors('mau_sac');
        $row = $this->variant(['kich_thuoc_khung' => 'L', 'ma_sku' => $data['ma_sku']]);
        $this->patchJson($this->url.'/'.$row->getKey(), ['kich_thuoc_khung' => 'M', 'gia_ban' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors('mau_sac');
        $this->assertSame('L', $row->refresh()->kich_thuoc_khung);
        $this->assertSame(6400000, $row->gia_ban);
    }

    public function test_accessories_and_null_sizes(): void
    {
        $this->admin();
        $data = ['ma_sku' => ' '.$this->payload['ma_sku'].' ', 'mau_sac' => ' Đỏ ', 'gia_ban' => 0];
        $created = $this->postJson($this->url, $data)->assertCreated()->assertJsonPath('data.ma_sku', $this->payload['ma_sku'])
            ->assertJsonPath('data.mau_sac', 'Đỏ')->assertJsonPath('data.kich_thuoc_khung', 'khong_ap_dung')
            ->assertJsonPath('data.kich_thuoc_banh', 'khong_ap_dung')->assertJsonPath('data.gia_ban', 0);
        $this->postJson($this->url, ['ma_sku' => $this->payload['ma_sku'].'-2', 'kich_thuoc_khung' => null, 'kich_thuoc_banh' => ' '] + $data)
            ->assertUnprocessable()->assertJsonValidationErrors('mau_sac');
        $url = $this->url.'/'.$created->json('data.ma_bien_the');
        $this->patchJson($url, ['kich_thuoc_banh' => '700C'])->assertOk()->assertJsonPath('data.kich_thuoc_banh', '700C');
        $this->patchJson($url, ['kich_thuoc_banh' => null])->assertOk()->assertJsonPath('data.kich_thuoc_banh', 'khong_ap_dung');
    }

    public function test_edit_price_and_public_availability(): void
    {
        $this->admin();
        $row = $this->variant();
        $url = $this->url.'/'.$row->getKey();
        $public = '/api/v1/products/'.$this->product->duong_dan_tinh;
        $this->patchJson($url, ['ma_sku' => $row->ma_sku, 'mau_sac' => 'Xanh', 'kich_thuoc_khung' => 'XL', 'kich_thuoc_banh' => '29'])
            ->assertOk()->assertJsonPath('data.kich_thuoc_khung', 'XL');
        $this->patchJson($url, ['gia_ban' => 99999999999999])->assertOk()->assertJsonPath('data.gia_ban', 99999999999999)
            ->assertJsonPath('data.mau_sac', 'Xanh')->assertJsonPath('data.kich_thuoc_banh', '29');
        $this->assertSame(5000000, $this->product->refresh()->gia_co_ban);
        $this->patchJson($url, ['trang_thai_ban' => false])->assertOk();
        $this->getJson($public)->assertNotFound();
        $this->getJson($url)->assertOk()->assertJsonPath('data.trang_thai_ban', false);
        $this->patchJson($url, ['trang_thai_ban' => true])->assertOk();
        $this->getJson($public)->assertOk()->assertJsonPath('data.bien_the.0.so_luong_ton', 0)
            ->assertJsonPath('data.bien_the.0.gia_ban', 99999999999999);
        $this->deleteJson($url)->assertNoContent();
        $this->assertDatabaseMissing('bien_the_san_pham', ['ma_bien_the' => $row->getKey()]);
    }

    public static function links(): iterable
    {
        yield 'order' => ['chi_tiet_don_hang'];
        yield 'stock history' => ['lich_su_ton_kho'];
        yield 'cart' => ['chi_tiet_gio_hang'];
        yield 'image' => ['hinh_anh_san_pham'];
        yield 'stock' => ['bien_the_san_pham'];
    }

    #[DataProvider('links')]
    public function test_delete_blocked_and_history_preserved(string $table): void
    {
        $this->admin();
        $row = $this->variant();
        $id = $row->getKey();
        $url = $this->url.'/'.$id;
        $key = ['ma_bien_the' => $id];
        $user = User::factory()->create();
        if ($table === 'chi_tiet_don_hang') {
            $order = DB::table('don_hang')->insertGetId([
                'ma_nguoi_dung' => $user->getKey(), 'ma_hien_thi_don_hang' => (string) Str::uuid(),
                'khoa_yeu_cau_dat_hang' => (string) Str::uuid(), 'ten_nguoi_nhan' => 'Khách thử',
                'so_dien_thoai_nhan' => '0900000000', 'dia_chi_giao_hang' => 'Địa chỉ thử',
                'tam_tinh' => $row->gia_ban, 'tong_tien' => $row->gia_ban, 'han_thanh_toan' => now()->addHour(),
            ]);
            DB::table($table)->insert($key + [
                'ma_don_hang' => $order, 'ma_sku_luc_mua' => $row->ma_sku,
                'ten_san_pham_luc_mua' => $this->product->ten_san_pham, 'thong_tin_bien_the_luc_mua' => $row->mau_sac,
                'so_luong' => 1, 'don_gia_luc_mua' => $row->gia_ban, 'thanh_tien' => $row->gia_ban,
            ]);
        } elseif ($table === 'chi_tiet_gio_hang') {
            $cart = DB::table('gio_hang')->insertGetId(['ma_nguoi_dung' => $user->getKey()]);
            DB::table($table)->insert($key + ['ma_gio_hang' => $cart]);
        } elseif ($table === 'lich_su_ton_kho') {
            DB::table($table)->insert($key + [
                'loai_bien_dong' => 'dieu_chinh', 'so_luong_truoc' => 1, 'so_luong_thay_doi' => -1,
                'so_luong_sau' => 0, 'ghi_chu' => 'Kiểm kho',
            ]);
        } elseif ($table === 'hinh_anh_san_pham') {
            DB::table($table)->insert($key + ['ma_san_pham' => $this->product->getKey(), 'duong_dan_anh' => 'test.jpg']);
        } else {
            $row->increment('so_luong_ton');
        }

        $before = DB::table($table)->where($key)->first();
        $this->deleteJson($url)->assertConflict()->assertJsonPath('code', 'BIEN_THE_DANG_SU_DUNG')
            ->assertJsonMissingPath('trace')->assertJsonMissingPath('exception');
        $this->assertTrue($row->refresh()->trang_thai_ban);
        $this->patchJson($url, ['gia_ban' => 100, 'trang_thai_ban' => false, 'ma_sku' => $row->ma_sku.'-new'])
            ->assertOk()->assertJsonPath('data.trang_thai_ban', false);
        $this->deleteJson($url)->assertConflict();
        $this->assertSame($table === 'bien_the_san_pham' ? 1 : 0, $row->refresh()->so_luong_ton);
        if ($table !== 'bien_the_san_pham') {
            $this->assertEquals($before, DB::table($table)->where($key)->first());
        }
    }
}
