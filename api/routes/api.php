<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\ProductVariantController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AdminTaxonomyController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\AuthSessionController;
use App\Http\Controllers\CatalogTaxonomyController;
use App\Http\Controllers\DiaChiController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\PasswordManagementController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\SocialLinkManagementController;
use App\Http\Controllers\ThanhToan\QuanTriThanhToanController;
use App\Http\Controllers\ThanhToan\QuanTriWebhookController;
use App\Http\Controllers\ThanhToan\StripeWebhookController;
use App\Http\Controllers\ThanhToan\ThanhToanController;
use App\Http\Middleware\EnsureCartCustomer;
use App\Http\Middleware\EnsureOrderAccess;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

Route::get('/health', HealthController::class)->name('health');
Route::get('/categories', [CatalogTaxonomyController::class, 'categories']);
Route::get('/brands', [CatalogTaxonomyController::class, 'brands']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/catalog-logos/{name}', [AdminTaxonomyController::class, 'logo'])
    ->where('name', '[A-Za-z0-9]{40}\.(?:jpg|jpeg|png|webp)')->name('catalog-logos.show');

Route::post('/auth/register', RegisterController::class)->name('auth.register');
Route::post('/auth/verify', [EmailVerificationController::class, 'verify'])->name('auth.verify');
Route::post('/auth/resend', [EmailVerificationController::class, 'resend'])->name('auth.resend');
Route::post('/auth/forgot-password', [PasswordManagementController::class, 'forgot'])->name('auth.forgot-password');
Route::post('/auth/reset-password', [PasswordManagementController::class, 'reset'])->name('auth.reset-password');
// Login luôn cần session và CSRF. Chỉ chạy một lần qua nhóm web.
Route::post('/auth/login', [AuthSessionController::class, 'login'])
    ->withoutMiddleware(EnsureFrontendRequestsAreStateful::class)
    ->middleware('web')->name('auth.login');

// Stripe xác thực bằng chữ ký trên raw body.
Route::post('/stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');

Route::middleware(['auth:sanctum', EnsureUserIsActive::class, EnsureOrderAccess::class])->group(function (): void {
    Route::post('/checkout/quote', [OrderController::class, 'quote'])->name('orders.quote');
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::post('/orders/lookup', [OrderController::class, 'lookup'])->name('orders.lookup');
    Route::get('/orders/{ma}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{ma}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/orders/{ma}/reorder', [OrderController::class, 'reorder'])->name('orders.reorder');
});

Route::controller(ProductController::class)
    ->prefix('products/{slug}')
    ->where(['slug' => '[a-z0-9]+(?:-[a-z0-9]+)*'])
    ->group(function () {
        Route::get('/', 'show');
        Route::get('/related', 'related');
    });

Route::middleware(['auth:sanctum', EnsureUserIsActive::class])->group(function (): void {
    Route::post('/me/social/{provider}/link', [SocialLinkManagementController::class, 'link'])
        ->whereIn('provider', ['google', 'facebook'])
        ->withoutMiddleware(EnsureFrontendRequestsAreStateful::class)
        ->middleware('web')->name('me.social.link');
    Route::delete('/me/social/{provider}', [SocialLinkManagementController::class, 'unlink'])
        ->whereIn('provider', ['google', 'facebook'])->name('me.social.unlink');
    Route::patch('/me/password', [PasswordManagementController::class, 'change'])->name('me.password');
    Route::get('/me', [AuthSessionController::class, 'me'])->name('me');
    Route::post('/auth/logout', [AuthSessionController::class, 'logout'])->name('auth.logout');

    Route::get('/me/addresses', [DiaChiController::class, 'index'])->name('me.addresses.index');
    Route::post('/me/addresses', [DiaChiController::class, 'store'])->name('me.addresses.store');
    Route::get('/me/addresses/{id}', [DiaChiController::class, 'show'])->name('me.addresses.show');
    Route::patch('/me/addresses/{id}', [DiaChiController::class, 'update'])->name('me.addresses.update');
    Route::delete('/me/addresses/{id}', [DiaChiController::class, 'destroy'])->name('me.addresses.destroy');
    Route::patch('/me/addresses/{id}/default', [DiaChiController::class, 'setDefault'])->name('me.addresses.default');

    Route::post('/orders/{ma}/checkout-session', [ThanhToanController::class, 'taoPhien'])
        ->middleware('throttle:10,1')->name('orders.checkout-session');
    Route::get('/orders/{ma}/payments', [ThanhToanController::class, 'danhSach'])->name('orders.payments');

    Route::middleware('quan_tri')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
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

        Route::middleware(EnsureOrderAccess::class.':admin')->group(function (): void {
            Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
            Route::get('/orders/{ma}', [OrderController::class, 'show'])->name('orders.show');
            Route::post('/orders/{ma}/transition', [OrderController::class, 'transition'])->name('orders.transition');
        });
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::get('/users/{id}', [AdminUserController::class, 'show'])->name('users.show');
        Route::patch('/users/{id}', [AdminUserController::class, 'update'])->name('users.update');
        Route::patch('/users/{id}/status', [AdminUserController::class, 'update'])->name('users.status');
        Route::delete('/users/{id}', [AdminUserController::class, 'destroy'])->name('users.destroy');

        Route::controller(AdminProductController::class)->prefix('products')->name('products.')
            ->where(['product' => '[1-9][0-9]{0,19}'])->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::get('/{product}', 'show')->name('show');
                Route::patch('/{product}', 'update')->name('update');
                Route::delete('/{product}', 'destroy')->name('destroy');

                Route::controller(ProductImageController::class)
                    ->prefix('{product}/images')->name('images.')
                    ->where(['image' => '[1-9][0-9]{0,19}'])->group(function () {
                        Route::get('/', 'index')->name('index');
                        Route::post('/', 'store')->name('store');
                        Route::get('/{image}', 'show')->name('show');
                        Route::patch('/{image}', 'update')->name('update');
                        Route::delete('/{image}', 'destroy')->name('destroy');
                    });

                Route::controller(ProductVariantController::class)->scopeBindings()
                    ->prefix('{product}/variants')->name('variants.')
                    ->where(['variant' => '[1-9][0-9]{0,19}'])->group(function () {
                        Route::get('/', 'index')->name('index');
                        Route::post('/', 'store')->name('store');
                        Route::get('/{variant}', 'show')->name('show');
                        Route::patch('/{variant}', 'update')->name('update');
                        Route::delete('/{variant}', 'destroy')->name('destroy');
                    });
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

    Route::prefix('cart')->name('cart.')->middleware(EnsureCartCustomer::class)->group(function () {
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
});
