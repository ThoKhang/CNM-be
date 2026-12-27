<?php

namespace App\Console\Commands;

use App\Models\DonHang;
use App\Services\Orders\OrderException;
use App\Services\Orders\OrderLifecycle;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class ExpireOrders extends Command
{
    protected $signature = 'don-hang:het-han';

    protected $description = 'Đối soát và hủy đơn hết hạn thanh toán, trả số hàng đã giữ';

    public function handle(OrderLifecycle $orders): int
    {
        $cancelled = $pending = $errors = 0;
        $expired = DonHang::query()->where('trang_thai_don_hang', DonHang::CHO_THANH_TOAN)
            ->where('han_thanh_toan', '<=', now())->lazyById(100, 'ma_don_hang');

        foreach ($expired as $order) {
            try {
                $orders->cancel($order, null, 'Hết hạn thanh toán.');
                $cancelled++;
            } catch (OrderException $exception) {
                if (in_array($exception->errorCode, ['SAI_TRANG_THAI', 'THANH_TOAN_CHUA_RO'], true)) {
                    $pending++;
                } else {
                    report($exception);
                    $errors++;
                }
            } catch (Throwable $exception) {
                report($exception);
                $errors++;
            }
        }
        DB::table('bao_gia_dat_hang')->where('het_han', '<', now()->subDay())->delete();
        $this->info("Đã hủy: $cancelled · Chờ đối soát: $pending · Lỗi: $errors");

        return $errors > 0 ? self::FAILURE : self::SUCCESS;
    }
}
