<?php

namespace App\Providers;

use App\Contracts\DonHangThanhToan;
use App\Services\ThanhToan\DonHangThanhToanMacDinh;
use App\Services\ThanhToan\Stripe\CongStripe;
use App\Services\ThanhToan\Stripe\CongStripeThat;
use Illuminate\Support\ServiceProvider;

/** DQ · Đăng ký cổng Stripe và hợp đồng đơn hàng. CH thay DonHangThanhToan bằng lớp của mình khi merge. */
class ThanhToanServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CongStripe::class, fn () => new CongStripeThat(config('services.stripe.secret')));
        $this->app->bindIf(DonHangThanhToan::class, DonHangThanhToanMacDinh::class);
    }
}
