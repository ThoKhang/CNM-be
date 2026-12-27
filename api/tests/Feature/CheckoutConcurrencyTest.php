<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\Process\Process;
use Tests\Support\CartDatabaseTestCase;

class CheckoutConcurrencyTest extends CartDatabaseTestCase
{
    public function test_two_customers_with_valid_quotes_cannot_both_buy_the_last_unit(): void
    {
        $sku = $this->sku($this->category(), stock: 1);
        $users = User::factory()->count(2)->create();
        $requests = $users->map(function (User $user) use ($sku) {
            Sanctum::actingAs($user->refresh(), ['orders']);
            $input = [
                'nguon' => 'mua_ngay',
                'ma_dia_chi' => $this->shippingAddress($user),
                'dong' => [['ma_bien_the' => $sku['ma_bien_the'], 'so_luong' => 1]],
            ];
            $input['ma_bao_gia'] = $this->postJson('/api/v1/checkout/quote', $input)->assertOk()->json('data.ma_bao_gia');

            return [
                'ORDER_TEST_TOKEN' => $user->createToken('checkout-concurrency', ['orders'])->plainTextToken,
                'ORDER_TEST_INPUT' => json_encode($input, JSON_THROW_ON_ERROR),
            ];
        });
        $workers = [];

        try {
            DB::beginTransaction();
            DB::table('bien_the_san_pham')->where('ma_bien_the', $sku['ma_bien_the'])->lockForUpdate()->first();
            foreach ($requests as $env) {
                $ready = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cnm-order-'.Str::random(16);
                $worker = new Process([PHP_BINARY, base_path('tests/Support/order-request.php'), $ready, (string) Str::uuid()], env: $env, timeout: 20);
                $workers[$ready] = $worker;
                $worker->start();
            }
            $deadline = microtime(true) + 10;
            foreach ($workers as $ready => $worker) {
                while (! is_file($ready) && $worker->isRunning() && microtime(true) < $deadline) {
                    usleep(10_000);
                    clearstatcache(true, $ready);
                }
                $this->assertFileExists($ready, $worker->getErrorOutput().' '.$worker->getOutput());
                $this->assertTrue($worker->isRunning());
            }
            DB::commit();

            $responses = [];
            foreach ($workers as $worker) {
                $this->assertSame(0, $worker->wait(), $worker->getErrorOutput());
                $responses[] = json_decode($worker->getOutput(), true, flags: JSON_THROW_ON_ERROR);
            }
            $this->assertEqualsCanonicalizing([201, 409], array_column($responses, 'status'), json_encode($responses));
            $this->assertSame('HET_HANG', collect($responses)->firstWhere('status', 409)['body']['code']);
            $this->assertSame(1, DB::table('don_hang')->whereIn('ma_nguoi_dung', $users->modelKeys())->count());
            $this->assertSame(1, DB::table('lich_su_ton_kho')->where('ma_bien_the', $sku['ma_bien_the'])->count());
            $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong_ton' => 0]);
        } finally {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            foreach ($workers as $ready => $worker) {
                $worker->stop(1);
                if (is_file($ready)) {
                    unlink($ready);
                }
            }

            $orders = DB::table('don_hang')->whereIn('ma_nguoi_dung', $users->modelKeys())->pluck('ma_don_hang');
            foreach (['lich_su_ton_kho', 'lich_su_trang_thai_don_hang', 'chi_tiet_don_hang', 'don_hang'] as $table) {
                DB::table($table)->whereIn('ma_don_hang', $orders)->delete();
            }
            DB::table('dia_chi_nguoi_dung')->whereIn('ma_nguoi_dung', $users->modelKeys())->delete();
            foreach ($users as $user) {
                $user->tokens()->delete();
                $user->delete();
            }
            DB::table('bien_the_san_pham')->where('ma_bien_the', $sku['ma_bien_the'])->delete();
            DB::table('san_pham')->where('ma_san_pham', $sku['ma_san_pham'])->delete();
            DB::table('danh_muc')->where('ma_danh_muc', $sku['ma_danh_muc'])->delete();
            DB::table('thuong_hieu')->where('ma_thuong_hieu', $sku['ma_thuong_hieu'])->delete();
        }
    }
}
