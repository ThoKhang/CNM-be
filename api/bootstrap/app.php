<?php

use App\Http\Middleware\ChiQuanTri;
use App\Http\Responses\AdminProductError;
use App\Services\Cart\CartException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Symfony\Component\Console\Input\ArgvInput;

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
        // Kiểm quyền trước khi Laravel tra cứu sản phẩm theo ID.
        $middleware->prependToPriorityList(SubstituteBindings::class, ChiQuanTri::class);
        $middleware->alias(['quan_tri' => ChiQuanTri::class]);
        // Chỉ webhook Stripe bỏ CSRF: route này xác thực bằng chữ ký trên raw body, không dùng cookie.
        $middleware->validateCsrfTokens(except: ['api/v1/stripe/webhook']);
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : route('login'));

        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: array_map('trim', explode(',', $proxies)));
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(AdminProductError::format(...));
        $exceptions->dontReport(CartException::class);
        $exceptions->render(CartException::renderForRequest(...));
        $exceptions->context(CartException::logContext(...));
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

// Only PHPUnit may fall back to the tracked example. Artisan can write to the env file.
$testingRequested = $app->runningInConsole() && (new ArgvInput)->getParameterOption('--env') === 'testing';
if (env('APP_ENV') === 'testing' || $testingRequested) {
    $useExample = defined('PHPUNIT_COMPOSER_INSTALL') && ! is_file($app->basePath('.env.testing'));
    $app->loadEnvironmentFrom($useExample ? '.env.testing.example' : '.env.testing');

    // Check the effective settings before any service provider or migration runs.
    $app->afterBootstrapping(LoadConfiguration::class, function (Application $app): void {
        $mysql = config('database.connections.mysql');

        if (
            ! $app->environment('testing')
            || config('database.default') !== 'mysql'
            || $mysql['database'] !== 'shop_xe_dap_test'
            || $mysql['username'] !== 'shop_test'
            || ! empty($mysql['url'])
        ) {
            throw new RuntimeException('Testing requires shop_test on shop_xe_dap_test with no DB_URL. Check the environment and config cache.');
        }
    });
}

return $app;
