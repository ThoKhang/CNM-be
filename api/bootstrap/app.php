<?php

use App\Http\Middleware\ChiQuanTri;
use App\Services\Cart\CartException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->alias(['quan_tri' => ChiQuanTri::class]);
        // Chỉ webhook Stripe bỏ CSRF: route này xác thực bằng chữ ký trên raw body, không dùng cookie.
        $middleware->validateCsrfTokens(except: ['api/v1/stripe/webhook']);
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : route('login'));

        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: array_map('trim', explode(',', $proxies)));
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport(CartException::class);
        $exceptions->render(CartException::renderForRequest(...));
        $exceptions->context(CartException::logContext(...));
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

// Docker supplies the runtime environment directly. Tests must not load a developer's .env.
if (env('APP_ENV') === 'testing' && ! is_file($app->basePath('.env.testing'))) {
    $app->loadEnvironmentFrom('.env.example');
}

return $app;
