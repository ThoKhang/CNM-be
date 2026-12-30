<?php

namespace Tests\Feature\ThanhToan;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\Support\CartDatabaseTestCase;
use Tests\Support\DungDuLieuThanhToan;

/** BE-DQ-2 · Hai tiến trình thật trên MySQL. Dữ liệu được commit nên tự dọn ở cuối. */
class PhienDongThoiTest extends CartDatabaseTestCase
{
    use DungDuLieuThanhToan;

    public function test_hai_khach_mo_phien_cung_luc_khong_khoa_cheo(): void
    {
        $khach = User::factory()->count(2)->create();
        $don = $khach->map(fn (User $u) => $this->taoDon($u));
        $di = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cnm-pay-go-'.Str::random(16);
        $tienTrinh = [];

        try {
            foreach ($khach as $i => $u) {
                $sanSang = $di.'-'.$i;
                $tienTrinh[$sanSang] = new Process(
                    [PHP_BINARY, base_path('tests/Support/payment-request.php'), $sanSang, $di, $don[$i]->ma_hien_thi_don_hang, 'tra-dong-thoi-'.$i.'-'.Str::random(8)],
                    env: ['PAYMENT_TEST_TOKEN' => $u->createToken('payment-concurrency', ['orders'])->plainTextToken],
                    timeout: 30,
                );
                $tienTrinh[$sanSang]->start();
            }
            $han = microtime(true) + 10;
            foreach ($tienTrinh as $sanSang => $tt) {
                while (! is_file($sanSang) && $tt->isRunning() && microtime(true) < $han) {
                    usleep(10_000);
                    clearstatcache(true, $sanSang);
                }
                $this->assertFileExists($sanSang, $tt->getErrorOutput().' '.$tt->getOutput());
            }
            touch($di);

            foreach ($tienTrinh as $tt) {
                $this->assertSame(0, $tt->wait(), $tt->getErrorOutput());
                $this->assertSame(201, json_decode($tt->getOutput(), true, flags: JSON_THROW_ON_ERROR)['status'], $tt->getOutput());
            }
            foreach ($don as $d) {
                $this->assertSame(1, DB::table('thanh_toan')->where('ma_don_hang', $d->getKey())->whereNotNull('ma_phien_stripe')->count());
            }
        } finally {
            foreach ($tienTrinh as $sanSang => $tt) {
                $tt->stop(1);
                @unlink($sanSang);
            }
            @unlink($di);
            $maDon = $don->map->getKey();
            DB::table('thanh_toan')->whereIn('ma_don_hang', $maDon)->delete();
            DB::table('don_hang')->whereIn('ma_don_hang', $maDon)->delete();
            foreach ($khach as $u) {
                $u->tokens()->delete();
                $u->delete();
            }
        }
    }
}
