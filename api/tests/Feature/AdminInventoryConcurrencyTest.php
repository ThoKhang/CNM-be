<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Process;
use Tests\Support\CartDatabaseTestCase;

class AdminInventoryConcurrencyTest extends CartDatabaseTestCase
{
    public static function cases(): iterable
    {
        yield 'two receipts' => [10, [5, 3], [201, 201], 18];
        yield 'only one decrease fits' => [5, [-4, -4], [201, 409], 1];
    }

    #[DataProvider('cases')]
    public function test_concurrent_requests(int $start, array $changes, array $expected, int $end): void
    {
        $sku = $this->sku($this->category(), stock: $start);
        $id = $sku['ma_bien_the'];
        $admins = User::factory()->count(2)->create(['vai_tro' => 'admin']);
        $workers = [];
        try {
            $tokens = $admins->map(fn ($admin) => $admin->createToken('inventory-test')->plainTextToken);
            DB::beginTransaction();
            ProductVariant::query()->lockForUpdate()->findOrFail($id);
            foreach ($changes as $i => $delta) {
                $worker = new Process([PHP_BINARY, base_path('tests/Support/inventory-request.php'), $id, (string) $delta],
                    env: ['INVENTORY_TEST_TOKEN' => $tokens[$i]], timeout: 20);
                $workers[] = $worker;
                $worker->start();
            }

            // Chỉ mở khóa sau khi thấy cả hai kết nối đang chờ SELECT FOR UPDATE.
            $deadline = microtime(true) + 10;
            do {
                usleep(25000);
                $waiting = collect(DB::select('SHOW PROCESSLIST'))->filter(fn ($row) => $row->db === 'shop_xe_dap_test'
                    && str_contains($row->Info ?? '', 'bien_the_san_pham')
                    && str_contains(strtolower($row->Info ?? ''), 'for update'));
            } while ($waiting->count() < 2 && microtime(true) < $deadline);
            $this->assertCount(2, $waiting);
            DB::commit();

            $statuses = [];
            foreach ($workers as $worker) {
                $this->assertSame(0, $worker->wait(), $worker->getErrorOutput());
                $statuses[] = (int) $worker->getOutput();
            }
            $this->assertEqualsCanonicalizing($expected, $statuses);
            $rows = InventoryMovement::where('ma_bien_the', $id)->orderBy('ma_lich_su_ton_kho')->get();
            $this->assertCount(count(array_keys($expected, 201)), $rows);
            $balance = $start;
            foreach ($rows as $row) {
                $this->assertSame($balance, $row->so_luong_truoc);
                $balance += $row->so_luong_thay_doi;
                $this->assertSame($balance, $row->so_luong_sau);
                $this->assertGreaterThanOrEqual(0, $balance);
            }
            $this->assertSame($end, $balance);
            $this->assertSame($end, ProductVariant::findOrFail($id)->so_luong_ton);
        } finally {
            if (DB::transactionLevel()) {
                DB::rollBack();
            }
            foreach ($workers as $worker) {
                $worker->stop(1);
            }
            InventoryMovement::where('ma_bien_the', $id)->delete();
            foreach ($admins as $admin) {
                $admin->tokens()->delete();
                $admin->delete();
            }
            ProductVariant::whereKey($id)->delete();
            DB::table('san_pham')->where('ma_san_pham', $sku['ma_san_pham'])->delete();
            DB::table('danh_muc')->where('ma_danh_muc', $sku['ma_danh_muc'])->delete();
            DB::table('thuong_hieu')->where('ma_thuong_hieu', $sku['ma_thuong_hieu'])->delete();
        }
    }
}
