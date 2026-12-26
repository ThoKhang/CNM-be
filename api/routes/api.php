<?php

use App\Http\Controllers\AdminTaxonomyController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\CatalogTaxonomyController;
use App\Http\Controllers\DiaChiController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ThanhToan\QuanTriThanhToanController;
use App\Http\Controllers\ThanhToan\QuanTriWebhookController;
use App\Http\Controllers\ThanhToan\StripeWebhookController;
use App\Http\Controllers\ThanhToan\ThanhToanController;
use App\Http\Middleware\EnsureCartCustomer;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class)->name('health');
Route::get('/categories', [CatalogTaxonomyController::class, 'categories']);
Route::get('/brands', [CatalogTaxonomyController::class, 'brands']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/home', HomeController::class);
Route::get('/catalog-logos/{name}', [AdminTaxonomyController::class, 'logo'])
    ->where('name', '[A-Za-z0-9]{40}\.(?:jpg|jpeg|png|webp)')->name('catalog-logos.show');

Route::controller(ProductController::class)
    ->prefix('products/{slug}')
    ->where(['slug' => '[a-z0-9]+(?:-[a-z0-9]+)*'])
    ->group(function () {
        Route::get('/', 'show');
        Route::get('/related', 'related');
    });
Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/me/addresses', [DiaChiController::class, 'index'])->name('me.addresses.index');
    Route::post('/me/addresses', [DiaChiController::class, 'store'])->name('me.addresses.store');
    Route::get('/me/addresses/{id}', [DiaChiController::class, 'show'])->name('me.addresses.show');
    Route::patch('/me/addresses/{id}', [DiaChiController::class, 'update'])->name('me.addresses.update');
    Route::delete('/me/addresses/{id}', [DiaChiController::class, 'destroy'])->name('me.addresses.destroy');
    Route::patch('/me/addresses/{id}/default', [DiaChiController::class, 'setDefault'])->name('me.addresses.default');
});
// DQ · Thanh toán Stripe. Webhook chỉ dựa vào chữ ký Stripe, không cookie, không CSRF.
Route::post('/stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/orders/{ma}/checkout-session', [ThanhToanController::class, 'taoPhien'])
        ->middleware('throttle:10,1')->name('orders.checkout-session');
    Route::get('/orders/{ma}/payments', [ThanhToanController::class, 'danhSach'])->name('orders.payments');

    Route::middleware('quan_tri')->prefix('admin')->name('admin.')->group(function () {
        Route::post('/brands/{id}/logo', [AdminTaxonomyController::class, 'uploadLogo'])
            ->where('id', '[1-9][0-9]{0,19}');
        Route::controller(AdminTaxonomyController::class)
            ->where(['kind' => 'categories|brands', 'id' => '[1-9][0-9]{0,19}'])->group(function () {
                Route::get('/{kind}', 'index');
                Route::post('/{kind}', 'store');
                Route::get('/{kind}/{id}', 'show');
                Route::patch('/{kind}/{id}', 'update');
                Route::delete('/{kind}/{id}', 'destroy');
            });

        Route::get('/payments', [QuanTriThanhToanController::class, 'index'])->name('payments.index');
        Route::get('/payments/summary', [QuanTriThanhToanController::class, 'summary'])->name('payments.summary');
        Route::get('/payments/{id}', [QuanTriThanhToanController::class, 'show'])->whereNumber('id')->name('payments.show');
        Route::post('/payments/{id}/reconcile', [QuanTriThanhToanController::class, 'reconcile'])->whereNumber('id')->name('payments.reconcile');
        Route::post('/payments/{id}/refund', [QuanTriThanhToanController::class, 'refund'])->whereNumber('id')->name('payments.refund');
        Route::get('/webhooks', [QuanTriWebhookController::class, 'index'])->name('webhooks.index');
        Route::get('/webhooks/{id}', [QuanTriWebhookController::class, 'show'])->whereNumber('id')->name('webhooks.show');
        Route::post('/webhooks/{id}/retry', [QuanTriWebhookController::class, 'retry'])->whereNumber('id')->name('webhooks.retry');
    });
});//thokhang 
Route::prefix('cart')->name('cart.')->middleware(['auth:sanctum', EnsureCartCustomer::class])->group(function () {
    Route::get('/', [CartController::class, 'show'])->name('show');
    Route::post('/items', [CartController::class, 'store'])->name('items.store');
    Route::patch('/items/{id}', [CartController::class, 'update'])->where('id', '[1-9][0-9]{0,19}')->name('items.update');
    Route::delete('/items/{id}', [CartController::class, 'destroy'])->where('id', '[1-9][0-9]{0,19}')->name('items.destroy');
    Route::patch('/items/{id}/selection', [CartController::class, 'updateItemSelection'])->where('id', '[1-9][0-9]{0,19}')->name('items.selection');
    Route::patch('/selection', [CartController::class, 'updateSelection'])->name('selection');
    Route::delete('/items', [CartController::class, 'clear'])->name('clear');
    Route::get('/summary', [CartController::class, 'summary'])->name('summary');
    Route::post('/validate', [CartController::class, 'validateCheckout'])->name('validate');
});
