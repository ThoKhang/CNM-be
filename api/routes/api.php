<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\MailLogController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\ProductVariantController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AdminTaxonomyController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\AuthSessionController;
use App\Http\Controllers\CatalogTaxonomyController;
use App\Http\Controllers\ChatMessageController;
use App\Http\Controllers\ChatSessionController;
use App\Http\Controllers\DiaChiController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KnowledgeController;
use App\Http\Controllers\PasswordManagementController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SocialLinkManagementController;
use App\Http\Controllers\ThanhToan\QuanTriThanhToanController;
use App\Http\Controllers\ThanhToan\QuanTriWebhookController;
use App\Http\Controllers\ThanhToan\StripeWebhookController;
use App\Http\Controllers\ThanhToan\ThanhToanController;
use App\Http\Middleware\EnsureCartCustomer;
use App\Http\Middleware\EnsureChatCustomer;
use App\Http\Middleware\EnsureOrderAccess;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

Route::get('/health', HealthController::class)->name('health');
Route::get('/chat/knowledge/{code}/{version}', [KnowledgeController::class, 'show'])
    ->where(['code' => '[a-z0-9-]{1,100}', 'version' => '[1-9][0-9]{0,9}'])
    ->middleware('throttle:60,1,knowledge-read-')->name('chat.knowledge.show');
Route::get('/categories', [CatalogTaxonomyController::class, 'categories']);
Route::get('/brands', [CatalogTaxonomyController::class, 'brands']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/catalog-logos/{name}', [AdminTaxonomyController::class, 'logo'])
    ->where('name', '[A-Za-z0-9]{40}\.(?:jpg|jpeg|png|webp)')->name('catalog-logos.show');
Route::get('/avatars/{name}', [ProfileController::class, 'avatar'])
    ->where('name', '[A-Za-z0-9]{40}\.(?:jpg|jpeg|png|webp)')->name('avatars.show');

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

// Cả khách và người đăng nhập đều cần phiên web, kể cả khi gọi qua Postman.
Route::prefix('chat/sessions')->name('chat.')
    ->withoutMiddleware(EnsureFrontendRequestsAreStateful::class)
    ->middleware(['web', EnsureUserIsActive::class.':optional', EnsureChatCustomer::class])
    ->where(['id' => '[1-9][0-9]{0,19}'])
    ->group(function (): void {
        Route::post('/', [ChatSessionController::class, 'store'])
            ->middleware('throttle:10,1,chat-create-')->name('sessions.store');
        Route::delete('/{id}/memory', [ChatSessionController::class, 'destroyMemory'])
            ->middleware('throttle:chat-messages')->name('memory.destroy');
        Route::post('/{id}/messages', [ChatMessageController::class, 'store'])
            ->middleware('throttle:chat-messages')->name('messages.store');
        Route::middleware('throttle:120,1,chat-read-')->group(function (): void {
            Route::get('/', [ChatSessionController::class, 'index'])->name('sessions.index');
            Route::get('/{id}', [ChatSessionController::class, 'show'])->name('sessions.show');
            Route::get('/{id}/messages', [ChatMessageController::class, 'index'])->name('messages.index');
        });
    });

Route::middleware(['auth:sanctum', EnsureUserIsActive::class, EnsureOrderAccess::class])->group(function (): void {
    Route::post('/checkout/quote', [OrderController::class, 'quote'])->name('orders.quote');
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::post('/orders/lookup', [OrderController::class, 'lookup'])->name('orders.lookup');
    Route::get('/orders/{ma}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{ma}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/orders/{ma}/reorder', [OrderController::class, 'reorder'])->name('orders.reorder');
});

Route::get('/home', HomeController::class);

Route::controller(ProductController::class)
    ->prefix('products/{slug}')
    ->where(['slug' => '[a-z0-9]+(?:-[a-z0-9]+)*'])
    ->group(function () {
        Route::get('/', 'show');
        Route::get('/related', 'related');
        Route::get('/reviews', [ReviewController::class, 'productReviews']);
    });

Route::middleware(['auth:sanctum', EnsureUserIsActive::class])->group(function (): void {
    Route::post('/me/social/{provider}/link', [SocialLinkManagementController::class, 'link'])
        ->whereIn('provider', ['google', 'facebook'])
        ->withoutMiddleware(EnsureFrontendRequestsAreStateful::class)
        ->middleware('web')->name('me.social.link');
    Route::delete('/me/social/{provider}', [SocialLinkManagementController::class, 'unlink'])
        ->whereIn('provider', ['google', 'facebook'])->name('me.social.unlink');
    Route::delete('/me/social-accounts/{provider}', [SocialLinkManagementController::class, 'unlink'])
        ->whereIn('provider', ['google', 'facebook'])->name('me.social.accounts.unlink');
    Route::patch('/me/password', [PasswordManagementController::class, 'change'])->name('me.password');
    Route::get('/me', [AuthSessionController::class, 'me'])->name('me');
    Route::patch('/me', [ProfileController::class, 'update'])->name('me.update');
    Route::post('/me/avatar', [ProfileController::class, 'uploadAvatar'])->name('me.avatar');
    Route::get('/me/reviews', [ReviewController::class, 'myReviews'])->name('me.reviews');
    Route::post('/reviews', [ReviewController::class, 'store'])->name('reviews.store');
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
        Route::controller(KnowledgeController::class)->prefix('knowledge')->name('knowledge.')
            ->middleware('can:review-knowledge')->where(['id' => '[1-9][0-9]{0,19}'])->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/semantic-search', 'semanticSearch')
                    ->middleware('throttle:5,1,knowledge-semantic-')->name('semantic-search');
                Route::post('/answer', 'answer')
                    ->middleware('throttle:5,1,knowledge-semantic-')->name('answer');
                Route::post('/hybrid-search', 'hybridSearch')
                    ->middleware('throttle:5,1,knowledge-semantic-')->name('hybrid-search');
                Route::post('/release', 'release')->middleware('throttle:5,1,knowledge-release-')->name('release');
                Route::get('/{id}', 'preview')->name('preview');
                Route::post('/{id}/{action}', 'decide')->whereIn('action', ['publish', 'revoke'])
                    ->middleware('throttle:30,1,knowledge-review-')->name('decide');
            });
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/mail-logs', [MailLogController::class, 'index'])->name('mail-logs.index');
        Route::get('/mail-logs/{id}', [MailLogController::class, 'show'])->whereNumber('id')->name('mail-logs.show');
        Route::get('/reviews', [ReviewController::class, 'adminIndex'])->name('reviews.index');
        Route::get('/reviews/{id}', [ReviewController::class, 'adminShow'])->whereNumber('id')->name('reviews.show');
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
            Route::get('/users/{id}/orders', [AdminUserController::class, 'orders'])->name('users.orders');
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

        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('/inventory/{variant}/history', [InventoryController::class, 'history'])
            ->where('variant', '[1-9][0-9]{0,19}')->name('inventory.history');
        Route::post('/inventory/{variant}/movements', [InventoryController::class, 'store'])
            ->where('variant', '[1-9][0-9]{0,19}')->name('inventory.movements.store');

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
