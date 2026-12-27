<?php

namespace App\Providers;

use App\Contracts\DonHangThanhToan;
use App\Services\Orders\OrderHistory;
use App\Services\ThanhToan\Stripe\CongStripe;
use App\Services\ThanhToan\Stripe\CongStripeThat;
use Illuminate\Support\ServiceProvider;

class ThanhToanServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CongStripe::class, fn () => new CongStripeThat(config('services.stripe.secret')));
        $this->app->bindIf(DonHangThanhToan::class, OrderHistory::class);
    }
}
