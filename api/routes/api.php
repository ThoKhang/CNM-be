<?php

use App\Http\Controllers\HealthController;
use App\Http\Controllers\ThanhToan\QuanTriThanhToanController;
use App\Http\Controllers\ThanhToan\QuanTriWebhookController;
use App\Http\Controllers\ThanhToan\StripeWebhookController;
use App\Http\Controllers\ThanhToan\ThanhToanController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class)->name('health');

// DQ · Thanh toán Stripe. Webhook chỉ dựa vào chữ ký Stripe, không cookie, không CSRF.
Route::post('/stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/orders/{ma}/checkout-session', [ThanhToanController::class, 'taoPhien'])
        ->middleware('throttle:10,1')->name('orders.checkout-session');
    Route::get('/orders/{ma}/payments', [ThanhToanController::class, 'danhSach'])->name('orders.payments');

    Route::middleware('quan_tri')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/payments', [QuanTriThanhToanController::class, 'index'])->name('payments.index');
        Route::get('/payments/summary', [QuanTriThanhToanController::class, 'summary'])->name('payments.summary');
        Route::get('/payments/{id}', [QuanTriThanhToanController::class, 'show'])->whereNumber('id')->name('payments.show');
        Route::post('/payments/{id}/reconcile', [QuanTriThanhToanController::class, 'reconcile'])->whereNumber('id')->name('payments.reconcile');
        Route::post('/payments/{id}/refund', [QuanTriThanhToanController::class, 'refund'])->whereNumber('id')->name('payments.refund');
        Route::get('/webhooks', [QuanTriWebhookController::class, 'index'])->name('webhooks.index');
        Route::get('/webhooks/{id}', [QuanTriWebhookController::class, 'show'])->whereNumber('id')->name('webhooks.show');
        Route::post('/webhooks/{id}/retry', [QuanTriWebhookController::class, 'retry'])->whereNumber('id')->name('webhooks.retry');
    });
});
