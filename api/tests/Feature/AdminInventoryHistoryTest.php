<?php

namespace Tests\Feature;

use App\Models\DonHang;
use App\Models\InventoryMovement;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Inventory\InventoryMovementService;
use Database\Seeders\ProductDemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminInventoryHistoryTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/admin/inventory/101/history';

    private User $admin;

    private User $buyer;

    private int $order;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
        $this->assertStringStartsWith('shop_test@', DB::scalar('SELECT CURRENT_USER()'));
        $this->seed(ProductDemoSeeder::class);
        $this->admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        $this->buyer = User::factory()->create(['vai_tro' => 'user'])->refresh();
        $this->order = DB::table('don_hang')->insertGetId([
            'ma_nguoi_dung' => $this->buyer->getKey(), 'ma_hien_thi_don_hang' => 'XD-20261229-ABC123',
            'khoa_yeu_cau_dat_hang' => (string) Str::uuid(), 'ten_nguoi_nhan' => 'Người nhận thử',
            'so_dien_thoai_nhan' => '0900000000', 'dia_chi_giao_hang' => 'Địa chỉ thử',
            'tam_tinh' => 6400000, 'tong_tien' => 6400000, 'han_thanh_toan' => now()->addHour(),
            'trang_thai_don_hang' => DonHang::DA_HUY, 'ngay_dat' => now()->subMinute(),
            'ngay_huy' => now(), 'ly_do_huy' => 'Hủy thử',
        ]);
    }

    private function history(): array
    {
        Sanctum::actingAs($this->admin);
        $ids = [];
        foreach ([
            [InventoryMovementService::NHAP, 0, 5, null, $this->admin->getKey(), '2026-12-28 16:59:59'],
            [InventoryMovementService::DIEU_CHINH, 5, -2, null, $this->admin->getKey(), '2026-12-28 17:00:00'],
            [InventoryMovementService::GIU, 3, -1, $this->order, $this->buyer->getKey(), '2026-12-29 16:59:59'],
            [InventoryMovementService::TRA, 2, 1, $this->order, null, '2026-12-29 17:00:00'],
        ] as [$type, $before, $delta, $order, $actor, $time]) {
            $ids[] = (string) DB::table('lich_su_ton_kho')->insertGetId([
                'ma_bien_the' => 101, 'loai_bien_dong' => $type, 'ma_don_hang' => $order,
                'ma_nguoi_thuc_hien' => $actor, 'ngay_tao' => $time, 'so_luong_truoc' => $before,
                'so_luong_thay_doi' => $delta, 'so_luong_sau' => $before + $delta,
                'ghi_chu' => $type === InventoryMovementService::DIEU_CHINH ? 'Kiểm kê' : null,
            ]);
        }

        return $ids;
    }

    public static function denied(): iterable
    {
        yield 'guest' => [null, true, 401];
        yield 'customer' => ['user', true, 403];
        yield 'locked admin' => ['admin', false, 403];
    }

    #[DataProvider('denied')]
    public function test_permissions(?string $role, bool $active, int $status): void
    {
        if ($role) {
            Sanctum::actingAs(User::factory()->create(['vai_tro' => $role, 'trang_thai_hoat_dong' => $active])->refresh());
        }
        $this->getJson(self::URL)->assertStatus($status)->assertJsonStructure(['message', 'code', 'errors', 'request_id']);
    }

    public function test_missing_and_empty_variant(): void
    {
        $this->history();
        $this->getJson('/api/v1/admin/inventory/999999999/history')->assertNotFound()->assertJsonPath('code', 'KHONG_TIM_THAY');
        $this->getJson('/api/v1/admin/inventory/102/history')->assertOk()->assertExactJson([
            'data' => [], 'meta' => ['page' => 1, 'per_page' => 12, 'total' => 0, 'last_page' => 1],
        ]);
    }

    public function test_stored_values_nullable_relations_scope_and_no_writes(): void
    {
        $ids = $this->history();
        $other = InventoryMovement::findOrFail($ids[0])->replicate();
        $other->ma_bien_the = 102;
        $other->save();
        $stock = ProductVariant::findOrFail(101)->so_luong_ton;
        $before = DB::table('lich_su_ton_kho')->orderBy('ma_lich_su_ton_kho')->get();
        $rows = $this->getJson(self::URL)->assertOk()->assertJsonPath('meta.total', 4)
            ->assertDontSee($this->buyer->email)->assertDontSee($this->buyer->ho_ten)
            ->assertDontSee('0900000000')->assertDontSee('dia_chi_giao_hang')->json('data');
        $this->assertSame(array_reverse($ids), array_column($rows, 'ma_lich_su_ton_kho'));
        $this->assertSame(['tra_hang', 'giu_hang', 'dieu_chinh', 'nhap_hang'], array_column($rows, 'loai_bien_dong'));
        $this->assertSame([2, 3, 5, 0], array_column($rows, 'so_luong_truoc'));
        $this->assertSame([1, -1, -2, 5], array_column($rows, 'so_luong_thay_doi'));
        $this->assertSame([3, 2, 3, 5], array_column($rows, 'so_luong_sau'));
        $this->assertNull($rows[0]['ma_nguoi_thuc_hien']);
        $this->assertNull($rows[1]['ten_nguoi_thuc_hien']);
        $this->assertSame((string) $this->order, $rows[0]['ma_don_hang']);
        $this->assertSame('XD-20261229-ABC123', $rows[0]['ma_hien_thi_don_hang']);
        $this->assertSame('da_huy', $rows[0]['trang_thai_don_hang']);
        $this->assertNull($rows[2]['ma_hien_thi_don_hang']);
        $this->assertSame('Kiểm kê', $rows[2]['ghi_chu']);
        $this->assertSame($this->admin->ho_ten, $rows[2]['ten_nguoi_thuc_hien']);
        $this->assertSame('101', $rows[2]['ma_bien_the']);
        $this->assertSame('DH01-DEN-M-275', $rows[2]['ma_sku']);
        $this->assertSame('Xe mẫu Đi Học 01', $rows[2]['ten_san_pham']);
        $this->assertSame('2026-12-28T17:00:00.000000Z', $rows[2]['ngay_tao']);
        $this->assertSame($stock, ProductVariant::findOrFail(101)->so_luong_ton);
        $this->assertEquals($before, DB::table('lich_su_ton_kho')->orderBy('ma_lich_su_ton_kho')->get());
    }

    public function test_filter_type_display_code_and_combined_filters(): void
    {
        $this->history();
        foreach (['giu_hang', 'tra_hang', 'nhap_hang', 'dieu_chinh'] as $type) {
            $this->getJson(self::URL.'?loai_bien_dong='.$type)->assertOk()->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.loai_bien_dong', $type);
        }
        $this->getJson(self::URL.'?q=%20ABC12%20')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson(self::URL.'?q=%25')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson(self::URL.'?q=XD-2026&loai_bien_dong=giu_hang&tu_ngay=2026-12-29&den_ngay=2026-12-29')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.so_luong_thay_doi', -1);
    }

    public function test_vietnam_day_includes_first_and_last_seconds(): void
    {
        $this->history();
        $this->getJson(self::URL.'?tu_ngay=2026-12-29&den_ngay=2026-12-29')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.loai_bien_dong', 'giu_hang')->assertJsonPath('data.1.loai_bien_dong', 'dieu_chinh');
        $this->getJson(self::URL.'?tu_ngay=2026-12-30')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson(self::URL.'?den_ngay=2026-12-28')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_invalid_filters(): void
    {
        Sanctum::actingAs($this->admin);
        foreach (['tu_ngay=2026-02-29', 'den_ngay=29-12-2026', 'den_ngay=2026-12-28&tu_ngay=2026-12-29',
            'loai_bien_dong=hold', 'q='.str_repeat('X', 41), 'per_page=51', 'page=0', 'ma_bien_the=102'] as $query) {
            $this->getJson(self::URL.'?'.$query)->assertUnprocessable()->assertJsonPath('code', 'DU_LIEU_KHONG_HOP_LE')
                ->assertJsonValidationErrors(strtok($query, '='));
        }
    }

    public function test_relations_are_loaded_in_batches(): void
    {
        $this->history();
        DB::enableQueryLog();
        try {
            foreach ([2, 50] as $size) {
                DB::flushQueryLog();
                $this->getJson(self::URL.'?per_page='.$size)->assertOk();
                $counts[] = count(DB::getQueryLog());
            }
            $this->assertSame($counts[0], $counts[1]);
        } finally {
            DB::disableQueryLog();
        }
    }

    public function test_ties_are_paginated_by_descending_id(): void
    {
        $ids = $this->history();
        DB::table('lich_su_ton_kho')->whereIn('ma_lich_su_ton_kho', $ids)->update(['ngay_tao' => '2026-12-29 10:00:00']);
        $seen = [];
        foreach ([1, 2] as $page) {
            $rows = $this->getJson(self::URL.'?per_page=2&page='.$page)->assertOk()
                ->assertJsonPath('meta', ['page' => $page, 'per_page' => 2, 'total' => 4, 'last_page' => 2])->json('data');
            array_push($seen, ...array_column($rows, 'ma_lich_su_ton_kho'));
        }
        $this->assertSame(array_reverse($ids), $seen);
    }
}
