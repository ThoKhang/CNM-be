<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\ProductDemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class AdminInventoryMovementTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/admin/inventory/101/movements';

    private const BODY = ['loai_bien_dong' => 'nhap_hang', 'so_luong_thay_doi' => 5, 'ghi_chu' => 'Nhận hàng'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
        $this->assertStringStartsWith('shop_test@', DB::scalar('SELECT CURRENT_USER()'));
        $this->seed(ProductDemoSeeder::class);
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        Sanctum::actingAs($admin);

        return $admin;
    }

    private function assertState(int $stock, int $count): void
    {
        $this->assertSame($stock, ProductVariant::findOrFail(101)->so_luong_ton);
        $this->assertSame($count, InventoryMovement::where('ma_bien_the', 101)->count());
    }

    public static function allowed(): iterable
    {
        yield 'receipt' => ['nhap_hang', 10, 5, 15];
        yield 'empty stock' => ['nhap_hang', 0, 5, 5];
        yield 'max stock' => ['nhap_hang', 0, 2147483647, 2147483647];
        yield 'increase' => ['dieu_chinh', 10, 3, 13];
        yield 'decrease' => ['dieu_chinh', 10, -4, 6];
        yield 'zero stock' => ['dieu_chinh', 10, -10, 0];
    }

    #[DataProvider('allowed')]
    public function test_one_change_one_record(string $type, int $before, int $delta, int $after): void
    {
        $admin = $this->admin();
        ProductVariant::whereKey(101)->update(['so_luong_ton' => $before]);
        $body = ['loai_bien_dong' => $type, 'so_luong_thay_doi' => $delta, 'ghi_chu' => 'Kiểm kho'];
        $row = $this->postJson(self::URL, $body)->assertCreated()->assertJsonPath('data.ma_bien_the', '101')
            ->assertJsonPath('data.ma_sku', 'DH01-DEN-M-275')->assertJsonPath('data.ma_don_hang', null)
            ->assertJsonPath('data.ten_nguoi_thuc_hien', $admin->ho_ten)->json('data');
        $this->assertState($after, 1);
        $this->assertIsString($row['ma_lich_su_ton_kho']);
        $this->assertNotEmpty($row['ngay_tao']);
        $expected = $body + ['ma_nguoi_thuc_hien' => (string) $admin->getKey(), 'so_luong_truoc' => $before, 'so_luong_sau' => $after];
        foreach ($expected as $key => $value) {
            $this->assertSame($value, $row[$key]);
        }
        $this->assertDatabaseHas('lich_su_ton_kho', $expected + ['ma_lich_su_ton_kho' => $row['ma_lich_su_ton_kho'], 'ma_don_hang' => null]);
        $this->getJson('/api/v1/admin/inventory/101/history')->assertOk()->assertJsonPath('data.0', $row);
    }

    public function test_list_receive_adjust_reject_and_reconcile_history(): void
    {
        $admin = $this->admin();
        $sku = ProductVariant::findOrFail(101)->replicate();
        $sku->ma_sku = 'QA-A09-FLOW';
        $sku->mau_sac = 'Xanh QA';
        $sku->so_luong_ton = 10;
        $sku->save();
        $id = $sku->getKey();
        $list = '/api/v1/admin/inventory?q='.$sku->ma_sku;
        $url = "/api/v1/admin/inventory/$id/movements";
        $this->getJson($list)->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.ma_bien_the', $id)->assertJsonPath('data.0.so_luong_ton', 10);

        $inserted = [];
        foreach ([['nhap_hang', 10, 5, 15, 'Nhập từ nhà cung cấp'], ['dieu_chinh', 15, -3, 12, 'Kiểm kê thiếu']] as [$type, $before, $delta, $after, $reason]) {
            $body = ['loai_bien_dong' => $type, 'so_luong_thay_doi' => $delta, 'ghi_chu' => $reason];
            $row = $this->postJson($url, $body)->assertCreated()->assertJsonPath('data.ma_bien_the', $id)
                ->assertJsonPath('data.ma_nguoi_thuc_hien', (string) $admin->getKey())
                ->assertJsonPath('data.ghi_chu', $reason)->assertJsonPath('data.loai_bien_dong', $type)
                ->assertJsonPath('data.so_luong_truoc', $before)->assertJsonPath('data.so_luong_thay_doi', $delta)
                ->assertJsonPath('data.so_luong_sau', $after)->json('data');
            $inserted[] = $row;
            $this->assertSame($after, $sku->refresh()->so_luong_ton);
            $this->assertSame(count($inserted), InventoryMovement::where('ma_bien_the', $id)->count());
        }

        $this->postJson($url, ['loai_bien_dong' => 'dieu_chinh', 'so_luong_thay_doi' => -13, 'ghi_chu' => 'Vượt tồn'])
            ->assertConflict()->assertJsonPath('code', 'TON_KHO_KHONG_HOP_LE');
        $this->assertSame(12, $sku->refresh()->so_luong_ton);
        $this->getJson("/api/v1/admin/inventory/$id/history")->assertOk()
            ->assertJsonPath('meta.total', 2)->assertJsonPath('data', array_reverse($inserted));
        $this->getJson($list)->assertOk()->assertJsonPath('data.0.so_luong_ton', 12)
            ->assertJsonPath('data.0.trang_thai_ton', config('inventory.low_stock_threshold') < 12 ? 'con_hang' : 'sap_het');
    }

    public function test_inactive_sku_and_sequential_updates(): void
    {
        $this->admin();
        ProductVariant::whereKey(101)->update(['trang_thai_ban' => false]);
        $this->postJson(self::URL, self::BODY)->assertCreated()->assertJsonPath('data.so_luong_sau', 6);
        $this->postJson(self::URL, ['loai_bien_dong' => 'dieu_chinh', 'so_luong_thay_doi' => -3] + self::BODY)
            ->assertCreated()->assertJsonPath('data.so_luong_truoc', 6)->assertJsonPath('data.so_luong_sau', 3);
        $this->assertState(3, 2);
        $this->assertFalse(ProductVariant::findOrFail(101)->trang_thai_ban);
    }

    public static function invalid(): iterable
    {
        foreach (['nhap_hang', 'dieu_chinh'] as $type) {
            foreach ([0, 1.5, true, '3', null, 2147483648, -2147483649] as $value) {
                yield [[$type, $value], 'so_luong_thay_doi'];
            }
            yield [[$type, 1], 'ghi_chu', false];
        }
        yield [['nhap_hang', -1], 'so_luong_thay_doi'];
        foreach (['giu_hang', 'tra_hang', 'other'] as $type) {
            yield [[$type, 1], 'loai_bien_dong'];
        }
    }

    #[DataProvider('invalid')]
    public function test_invalid_values(array $input, string $field, bool $reason = true): void
    {
        $this->admin();
        $body = ['loai_bien_dong' => $input[0], 'so_luong_thay_doi' => $input[1]];
        if ($reason) {
            $body['ghi_chu'] = 'Kiểm kê';
        }
        $this->postJson(self::URL, $body)->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertState(1, 0);
    }

    public function test_invalid_reasons_and_utf8_byte_limit(): void
    {
        $this->admin();
        foreach (['', " \t\n ", "\u{00A0}", [], str_repeat('ư', 32768)] as $reason) {
            $this->postJson(self::URL, ['ghi_chu' => $reason] + self::BODY)->assertUnprocessable()->assertJsonValidationErrors('ghi_chu');
        }
        $this->assertState(1, 0);
        $reason = str_repeat('ư', 32767).'x';
        $this->postJson(self::URL, ['ghi_chu' => $reason] + self::BODY)->assertCreated();
        $this->assertSame($reason, InventoryMovement::where('ma_bien_the', 101)->sole()->ghi_chu);
    }

    public function test_forbidden_fields_and_non_json(): void
    {
        $this->admin();
        foreach (['ma_bien_the', 'ma_don_hang', 'ma_nguoi_thuc_hien', 'so_luong_truoc', 'so_luong_sau', 'so_luong_ton', 'ngay_tao', 'id'] as $field) {
            $this->postJson(self::URL, [$field => 123] + self::BODY)->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        $this->postJson(self::URL.'?ma_don_hang=1', self::BODY)->assertUnprocessable();
        $this->post(self::URL, self::BODY, ['Accept' => 'application/json'])->assertUnprocessable();
        $this->assertState(1, 0);
    }

    public function test_access_and_missing_sku(): void
    {
        $this->postJson(self::URL, self::BODY)->assertUnauthorized();
        Sanctum::actingAs(User::factory()->create(['vai_tro' => 'user'])->refresh());
        $this->postJson(self::URL, self::BODY)->assertForbidden();
        Sanctum::actingAs(User::factory()->create(['vai_tro' => 'admin', 'trang_thai_hoat_dong' => false])->refresh());
        $this->postJson(self::URL, self::BODY)->assertForbidden();
        $this->admin();
        $this->postJson('/api/v1/admin/inventory/999999999/movements', self::BODY)->assertNotFound();
        $this->assertState(1, 0);
    }

    public function test_stock_conflicts(): void
    {
        $this->admin();
        foreach ([['dieu_chinh', -2], ['nhap_hang', 2147483647], ['dieu_chinh', 2147483647]] as [$type, $delta]) {
            $this->postJson(self::URL, ['loai_bien_dong' => $type, 'so_luong_thay_doi' => $delta] + self::BODY)
                ->assertConflict()->assertJsonPath('code', 'TON_KHO_KHONG_HOP_LE');
            $this->assertState(1, 0);
        }
    }

    public function test_failed_stock_update_prevents_insert(): void
    {
        $this->admin();
        ProductVariant::updating(fn () => false);
        $this->postJson(self::URL, self::BODY)->assertStatus(500)->assertJsonPath('code', 'LOI_HE_THONG');
        $this->assertState(1, 0);
    }

    public function test_failure_after_ledger_insert_rolls_back_both_writes(): void
    {
        $this->admin();
        $observed = false;
        InventoryMovement::created(function () use (&$observed) {
            $observed = ProductVariant::findOrFail(101)->so_luong_ton === 6
                && InventoryMovement::where('ma_bien_the', 101)->count() === 1;
            throw new RuntimeException('internal failure');
        });
        $this->postJson(self::URL, self::BODY)->assertStatus(500)->assertDontSee('internal failure')->assertDontSee('trace');
        $this->assertTrue($observed);
        $this->assertState(1, 0);
    }
}
