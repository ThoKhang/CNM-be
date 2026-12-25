<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Process;
use Tests\Support\CartDatabaseTestCase;

class CartConcurrencyTest extends CartDatabaseTestCase
{
    #[DataProvider('stockLimits')]
    public function test_two_concurrent_add_requests_create_one_cart_line(int $stock, int $quantity, int $mergedStatus): void
    {
        $user = User::factory()->create();
        $categoryId = $this->category();
        $sku = $this->sku($categoryId, stock: $stock);
        $token = $user->createToken('cart-concurrency', ['cart'])->plainTextToken;
        $barrier = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cnm-cart-'.Str::random(16);
        $workers = [];

        try {
            DB::beginTransaction();
            User::query()->lockForUpdate()->findOrFail($user->getKey());

            foreach ([$barrier.'-a', $barrier.'-b'] as $file) {
                $worker = new Process([
                    PHP_BINARY, base_path('tests/Support/cart-request.php'),
                    $sku['ma_bien_the'], '2', $file,
                ], env: ['CART_TEST_TOKEN' => $token], timeout: 20);
                $worker->start();
                $workers[$file] = $worker;
            }

            $deadline = microtime(true) + 10;

            foreach ($workers as $file => $worker) {
                while (! is_file($file) && $worker->isRunning() && microtime(true) < $deadline) {
                    usleep(10_000);
                    clearstatcache(true, $file);
                }

                $this->assertFileExists($file, $worker->getErrorOutput().' '.$worker->getOutput());
                $this->assertTrue($worker->isRunning());
            }

            DB::commit();
            $responses = [];

            foreach ($workers as $worker) {
                $this->assertSame(0, $worker->wait(), $worker->getErrorOutput());
                $responses[] = json_decode($worker->getOutput(), true, flags: JSON_THROW_ON_ERROR);
            }

            $this->assertEqualsCanonicalizing([201, $mergedStatus], array_column($responses, 'status'), json_encode($responses));

            if ($mergedStatus === 409) {
                $conflict = collect($responses)->firstWhere('status', 409);
                $this->assertSame('VUOT_TON_KHO', $conflict['body']['code']);
            }

            $this->assertSame(1, $user->cart()->count());
            $cart = $user->cart()->firstOrFail();
            $this->assertSame(1, $cart->items()->count());
            $this->assertSame($quantity, $cart->items()->sole()->so_luong);
            $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong_ton' => $stock]);
        } finally {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            foreach ($workers as $file => $worker) {
                $worker->stop(1);

                if (is_file($file)) {
                    unlink($file);
                }
            }

            $user->tokens()->delete();
            $user->delete();
            DB::table('bien_the_san_pham')->where('ma_bien_the', $sku['ma_bien_the'])->delete();
            DB::table('san_pham')->where('ma_san_pham', $sku['ma_san_pham'])->delete();
            DB::table('danh_muc')->where('ma_danh_muc', $categoryId)->delete();
            DB::table('thuong_hieu')->where('ma_thuong_hieu', $sku['ma_thuong_hieu'])->delete();
        }
    }

    public static function stockLimits(): iterable
    {
        yield 'both fit' => [4, 4, 200];
        yield 'second exceeds stock' => [3, 2, 409];
    }
}
