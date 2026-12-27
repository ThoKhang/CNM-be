<?php

namespace Tests\Feature;

use App\Models\DonHang;
use App\Models\InventoryMovement;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Inventory\InventoryMovementService;
use Database\Seeders\ProductDemoSeeder;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class InventoryMovementServiceTest extends TestCase
{
    private InventoryMovementService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
        $this->assertStringStartsWith('shop_test@', DB::scalar('SELECT CURRENT_USER()'));
        $this->assertSame(0, DB::transactionLevel());
        $this->service = app(InventoryMovementService::class);
    }

    private function fixtures(): int
    {
        DB::beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::rollBack(0));
        $this->seed(ProductDemoSeeder::class);

        return User::factory()->create(['vai_tro' => 'admin'])->getKey();
    }

    private function order(int $user): int
    {
        return DB::table('don_hang')->insertGetId([
            'ma_nguoi_dung' => $user, 'ma_hien_thi_don_hang' => (string) Str::uuid(),
            'khoa_yeu_cau_dat_hang' => (string) Str::uuid(), 'ten_nguoi_nhan' => 'DH test',
            'so_dien_thoai_nhan' => '0900000000', 'dia_chi_giao_hang' => 'Địa chỉ thử',
            'tam_tinh' => 6400000, 'tong_tien' => 6400000, 'han_thanh_toan' => now()->addHour(),
        ]);
    }

    private function stock(int $value): void
    {
        ProductVariant::query()->whereKey(101)->update(['so_luong_ton' => $value]);
    }

    public static function valid(): iterable
    {
        yield '01 nhập' => ['nhap_hang', 10, 5, 15];
        yield '02 giảm' => ['dieu_chinh', 10, -3, 7];
        yield '03 tăng' => ['dieu_chinh', 10, 3, 13];
        yield '04 giữ' => ['giu_hang', 1, -1, 0];
        yield '05 trả' => ['tra_hang', 0, 1, 1];
        yield '23 giữ hai xe' => ['giu_hang', 10, -2, 8];
    }

    #[DataProvider('valid')]
    public function test_records_only(string $type, int $before, int $delta, int $after): void
    {
        $actor = $this->fixtures();
        $order = in_array($type, ['giu_hang', 'tra_hang']) ? $this->order($actor) : null;
        $this->stock($before);
        $sku = ProductVariant::query()->lockForUpdate()->findOrFail(101);
        $sku->increment('so_luong_ton', $delta);
        $row = $this->service->ghiBienDong('101', $type, $before, $delta, $after, $order, $actor, 'Kiểm kho');
        $this->assertSame(1, DB::transactionLevel());
        $row->refresh();
        $this->assertSame([$type, $before, $delta, $after], [$row->loai_bien_dong, $row->so_luong_truoc, $row->so_luong_thay_doi, $row->so_luong_sau]);
        $this->assertSame($after, $row->variant->so_luong_ton);
        $this->assertSame($actor, $row->actor->getKey());
        $this->assertSame($order, $row->order?->getKey());
        $this->assertNotNull($row->ngay_tao);
    }

    public static function invalid(): iterable
    {
        yield '06 âm' => ['giu_hang', 1, -2, -1, true];
        yield '07 không đổi' => ['dieu_chinh', 1, 0, 1];
        yield '08 công thức' => ['giu_hang', 5, -2, 4, true];
        yield '09 giữ' => ['giu_hang', 0, 1, 1, true];
        yield '10 trả' => ['tra_hang', 2, -1, 1, true];
        yield '11 nhập' => ['nhap_hang', 2, -1, 1];
        yield '12 thiếu lý do' => ['dieu_chinh', 2, -1, 1, false, null];
        yield '13 lý do trắng' => ['dieu_chinh', 2, -1, 1, false, " \t\n\u{00a0}"];
        yield '14 giữ thiếu đơn' => ['giu_hang', 2, -1, 1];
        yield '14 trả thiếu đơn' => ['tra_hang', 0, 1, 1];
        yield '15 nhập có đơn' => ['nhap_hang', 0, 1, 1, true];
        yield '15 chỉnh có đơn' => ['dieu_chinh', 0, 1, 1, true];
        yield '16 loại' => ['xuat', 0, 1, 1];
        yield '17 SKU' => ['nhap_hang', 0, 1, 1, false, null, PHP_INT_MAX];
        yield '18 đơn' => ['tra_hang', 0, 1, 1, PHP_INT_MAX];
        yield 'tràn INT' => ['dieu_chinh', 2147483648, -2147483647, 1];
        yield 'phân số' => ['nhap_hang', 0, 1.1, 1];
        yield 'boolean' => ['nhap_hang', 0, true, 1];
        yield 'mã sai' => ['nhap_hang', 0, 1, 1, false, null, '101abc'];
        yield 'tràn BIGINT' => ['nhap_hang', 0, 1, 1, false, null, '18446744073709551616'];
    }

    #[DataProvider('invalid')]
    public function test_invalid_input($type, $before, $delta, $after, $order = false, $note = 'Kiểm', $sku = 101): void
    {
        $actor = $this->fixtures();
        $id = is_bool($order) ? ($order ? $this->order($actor) : null) : $order;
        $this->expectException(InvalidArgumentException::class);
        $this->service->ghiBienDong($sku, $type, $before, $delta, $after, $id, $actor, $note);
    }

    public function test_admin_required(): void
    {
        $admin = $this->fixtures();
        User::whereKey($admin)->update(['trang_thai_hoat_dong' => false]);
        foreach ([null, $admin, User::factory()->create()->getKey(), PHP_INT_MAX] as $actor) {
            $this->assertThrows(fn () => $this->service->ghiBienDong(101, 'nhap_hang', 0, 1, 1, null, $actor), InvalidArgumentException::class);
        }
    }

    public static function retries(): iterable
    {
        yield '19 giữ' => ['giu_hang', 2, -1];
        yield '20 trả' => ['tra_hang', 0, 1];
    }

    #[DataProvider('retries')]
    public function test_replay(string $type, int $before, int $delta): void
    {
        $id = $this->order($this->fixtures());
        $first = $this->service->ghiBienDong(101, $type, $before, $delta, 1, $id);
        $again = $this->service->ghiBienDong('101', $type, $before, $delta, 1, (string) $id);
        $this->assertTrue($first->is($again));
        $this->assertSame(1, InventoryMovement::where('ma_don_hang', $id)->count());
    }

    public function test_21_conflict(): void
    {
        $id = $this->order($this->fixtures());
        $this->service->ghiBienDong(101, 'giu_hang', 2, -1, 1, $id);
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('nội dung khác');
        $this->service->ghiBienDong(101, 'giu_hang', 3, -2, 1, $id);
    }

    public function test_22_outside_transaction(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('transaction');
        $this->service->ghiBienDong(101, 'giu_hang', 1, -1, 0, 1);
    }

    public static function rollbackCases(): iterable
    {
        yield '24 ghi lỗi' => [true];
        yield '25 lỗi sau ghi' => [false];
    }

    #[DataProvider('rollbackCases')]
    public function test_caller_rollback(bool $failDuringWrite): void
    {
        $user = $this->fixtures();
        $id = null;
        try {
            DB::transaction(function () use ($user, &$id, $failDuringWrite) {
                $id = $this->order($user);
                $this->stock(0);
                $this->service->ghiBienDong(101, 'giu_hang', 1, -1, 0, $failDuringWrite ? null : $id);
                $this->assertDatabaseHas('lich_su_ton_kho', ['ma_don_hang' => $id]);
                throw new RuntimeException('Lỗi sau ghi');
            });
            $this->fail();
        } catch (InvalidArgumentException|RuntimeException $e) {
            $this->assertSame($failDuringWrite ? 'Giữ/trả hàng cần mã đơn.' : 'Lỗi sau ghi', $e->getMessage());
        }
        $this->assertNotNull($id);
        $this->assertFalse(DonHang::whereKey($id)->exists());
        $this->assertDatabaseMissing('lich_su_ton_kho', ['ma_don_hang' => $id]);
        $this->assertSame(1, ProductVariant::findOrFail(101)->so_luong_ton);
    }

    public function test_24_mysql_insert_failure_reaches_caller(): void
    {
        $user = $this->fixtures();
        $id = null;
        // Giả lập lỗi ngay tại INSERT sau khi service đã kiểm tra dữ liệu.
        InventoryMovement::creating(function (InventoryMovement $row) {
            $row->so_luong_thay_doi = 0;
        });
        try {
            DB::transaction(function () use ($user, &$id) {
                $id = $this->order($user);
                $this->stock(0);
                $this->service->ghiBienDong(101, 'giu_hang', 1, -1, 0, $id);
            });
            $this->fail();
        } catch (QueryException $e) {
            $this->assertSame(3819, $e->errorInfo[1]);
        }
        $this->assertNotNull($id);
        $this->assertFalse(DonHang::whereKey($id)->exists());
        $this->assertDatabaseMissing('lich_su_ton_kho', ['ma_don_hang' => $id]);
        $this->assertSame(1, ProductVariant::findOrFail(101)->so_luong_ton);
    }

    public function test_26_independent_receipts(): void
    {
        $actor = $this->fixtures();
        $first = $this->service->ghiBienDong(101, 'nhap_hang', 0, 1, 1, null, $actor);
        $this->stock(0);
        $this->service->ghiBienDong(101, 'dieu_chinh', 1, -1, 0, null, $actor, 'Kiểm đếm');
        $this->stock(1);
        $next = $this->service->ghiBienDong(101, 'nhap_hang', 0, 1, 1, null, $actor);
        $this->assertNotSame($first->getKey(), $next->getKey());
        $this->assertSame(2, InventoryMovement::where('ma_nguoi_thuc_hien', $actor)->where('loai_bien_dong', 'nhap_hang')->count());
    }

    public function test_27_demo_stock(): void
    {
        $this->fixtures();
        foreach ([[101, 'DH01-DEN-M-275', 6400000, 1], [102, 'DH01-DEN-L-275', 7200000, 0]] as [$id, $code, $price, $stock]) {
            $this->assertDatabaseHas('bien_the_san_pham', [
                'ma_san_pham' => 11, 'ma_bien_the' => $id, 'ma_sku' => $code,
                'gia_ban' => $price, 'so_luong_ton' => $stock,
            ]);
        }
    }

    public function test_29_second_update_rolls_back(): void
    {
        $id = $this->order($this->fixtures());
        $this->stock(2);
        $this->stock(1);
        $this->service->ghiBienDong(101, 'giu_hang', 2, -1, 1, $id);
        foreach ([[2, -1, 1], [1, -1, 0]] as [$before, $delta, $after]) {
            $this->assertThrows(fn () => DB::transaction(function () use ($id, $before, $delta, $after) {
                $this->stock(0);
                $this->service->ghiBienDong(101, 'giu_hang', $before, $delta, $after, $id);
            }), DomainException::class);
            $this->assertSame(1, ProductVariant::findOrFail(101)->so_luong_ton);
            $this->assertSame(1, InventoryMovement::where('ma_don_hang', $id)->count());
        }
    }

    public function test_mysql_constraints(): void
    {
        $actor = $this->fixtures();
        foreach ([[101, 2, 3819], [PHP_INT_MAX, 1, 1452]] as [$sku, $after, $code]) {
            try {
                DB::table('lich_su_ton_kho')->insert([
                    'ma_bien_the' => $sku, 'loai_bien_dong' => 'nhap_hang', 'ma_nguoi_thuc_hien' => $actor,
                    'so_luong_truoc' => 0, 'so_luong_thay_doi' => 1, 'so_luong_sau' => $after,
                ]);
                $this->fail();
            } catch (QueryException $e) {
                $this->assertSame($code, $e->errorInfo[1]);
            }
        }
    }

    public function test_28_concurrent_replay(): void
    {
        // Dữ liệu riêng đã commit, không thay đổi SKU mẫu giữa các tiến trình.
        [$user, $id, $sku, $product, $category, $brand] = DB::transaction(function () {
            $tag = 'dh6-'.Str::lower(Str::random(16));
            $category = DB::table('danh_muc')->insertGetId(['ten_danh_muc' => $tag, 'duong_dan_tinh' => $tag]);
            $brand = DB::table('thuong_hieu')->insertGetId(['ten_thuong_hieu' => $tag, 'duong_dan_tinh' => $tag]);
            $product = DB::table('san_pham')->insertGetId([
                'ma_danh_muc' => $category, 'ma_thuong_hieu' => $brand,
                'ten_san_pham' => $tag, 'duong_dan_tinh' => $tag, 'gia_co_ban' => 6400000,
            ]);
            $sku = DB::table('bien_the_san_pham')->insertGetId([
                'ma_san_pham' => $product, 'ma_sku' => $tag, 'mau_sac' => 'Đen', 'gia_ban' => 6400000, 'so_luong_ton' => 1,
            ]);
            $user = User::factory()->create();

            return [$user, $this->order($user->getKey()), $sku, $product, $category, $brand];
        });

        $worker = new Process([PHP_BINARY, base_path('tests/Support/inventory-replay.php'), $sku, $id], env: [
            'APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'shop_xe_dap_test',
            'DB_USERNAME' => 'shop_test', 'DB_URL' => '',
        ], timeout: 20);
        try {
            DB::beginTransaction();
            ProductVariant::whereKey($sku)->decrement('so_luong_ton');
            $first = $this->service->ghiBienDong($sku, 'giu_hang', 1, -1, 0, $id);
            $worker->start();
            $deadline = microtime(true) + 10;
            do {
                usleep(10000);
                $waiting = collect(DB::select('SHOW FULL PROCESSLIST'))->contains(
                    fn ($p) => (string) $p->Id === trim($worker->getOutput())
                        && str_contains((string) $p->Info, 'bien_the_san_pham') && str_contains($p->Info, 'for update')
                );
            } while (! $waiting && $worker->isRunning() && microtime(true) < $deadline);
            $this->assertTrue($waiting, $worker->getErrorOutput());
            DB::commit();
            $this->assertSame(0, $worker->wait(), $worker->getErrorOutput());
            $this->assertSame($first->getKey(), InventoryMovement::where('ma_don_hang', $id)->sole()->getKey());
            $this->assertSame($first->getKey(), trim(explode("\n", $worker->getOutput())[1]));
            $this->assertSame(0, ProductVariant::findOrFail($sku)->so_luong_ton);
        } finally {
            $worker->stop(1);
            DB::rollBack(0);
            InventoryMovement::where('ma_don_hang', $id)->delete();
            DonHang::whereKey($id)->delete();
            $user->delete();
            ProductVariant::whereKey($sku)->delete();
            DB::table('san_pham')->where('ma_san_pham', $product)->delete();
            DB::table('danh_muc')->where('ma_danh_muc', $category)->delete();
            DB::table('thuong_hieu')->where('ma_thuong_hieu', $brand)->delete();
        }
    }
}
