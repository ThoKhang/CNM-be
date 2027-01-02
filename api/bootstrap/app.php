<?php

use App\Exceptions\AccountLockedException;
use App\Http\Middleware\ChiQuanTri;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Responses\AdminProductError;
use App\Services\Cart\CartException;
use App\Services\Chat\ChatConflict;
use App\Services\EndSession;
use App\Services\Orders\OrderException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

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
        $middleware->trimStrings(except: ['mat_khau', 'mat_khau_confirmation', 'mat_khau_hien_tai', 'mat_khau_moi', 'mat_khau_moi_confirmation']);
        // Sau auth:sanctum, kiểm tra tài khoản trước quyền quản trị, giới hạn tần suất và tra cứu ID.
        $middleware->prependToPriorityList(ThrottleRequests::class, ChiQuanTri::class);
        $middleware->prependToPriorityList(ChiQuanTri::class, EnsureUserIsActive::class);
        $middleware->alias(['quan_tri' => ChiQuanTri::class]);
        // Chỉ webhook Stripe bỏ CSRF: route này xác thực bằng chữ ký trên raw body, không dùng cookie.
        $middleware->validateCsrfTokens(except: ['api/v1/stripe/webhook']);
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : route('login'));

        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: array_map('trim', explode(',', $proxies)));
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['token', 'mat_khau', 'mat_khau_confirmation', 'mat_khau_hien_tai', 'mat_khau_moi', 'mat_khau_moi_confirmation', 'noi_dung', 'tieu_de_phien']);
        $isConversation = static fn (Request $request): bool => $request->is('api/v1/chat/sessions', 'api/v1/chat/sessions/*');
        $isAccountRoute = static fn (Request $request): bool => $request->routeIs(
            'auth.*', 'me', 'me.update', 'me.password', 'me.social.*', 'admin.users.*',
        );
        $commonStatuses = [401, 403, 419, 429];
        $exceptions->report(function (Throwable $error) use ($isConversation) {
            if (! app()->bound('request') || ! $isConversation(request())) {
                return;
            }
            // QueryException có thể chứa tin nhắn đã ghép vào câu SQL. Không ghi cả chuỗi ngoại lệ.
            $id = (string) Str::uuid();
            request()->attributes->set('request_id', $id);
            Log::error('chat.request_failed', ['request_id' => $id, 'exception_type' => $error::class]);

            return false;
        });
        $exceptions->context(function () use ($isAccountRoute): array {
            if (! app()->bound('request') || ! $isAccountRoute(request())) {
                return [];
            }

            $id = (string) Str::uuid();
            request()->attributes->set('request_id', $id);

            return ['request_id' => $id];
        });
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) use ($isConversation, $commonStatuses): Response {
            if ($isConversation($request)) {
                // Các lỗi xác thực, CSRF và giới hạn tốc độ có thể xảy ra trước EnsureChatCustomer.
                $response->headers->set('Cache-Control', 'private, no-store');
            }
            // Không để bộ định dạng sản phẩm ghi đè lỗi phiên, quyền, CSRF hoặc Retry-After.
            if (! in_array($response->getStatusCode(), $commonStatuses, true)) {
                $response = AdminProductError::format($response, $exception, $request);
            }
            if ($request->is('api/v1/*') && $response instanceof JsonResponse) {
                $requestId = $response->getData()->request_id ?? null;
                if (is_string($requestId)) {
                    $response->headers->set('X-Request-Id', $requestId);
                }
            }

            return $response;
        });
        $exceptions->dontReport(CartException::class);
        $exceptions->dontReport(OrderException::class);
        // Thu hồi sau khi giao dịch nghiệp vụ đã rollback, trước bộ định dạng lỗi giỏ và đơn.
        $exceptions->render(function (AccountLockedException $exception, Request $request) {
            app(EndSession::class)->revokeLocked($request, $exception->user);
            if ($request->routeIs('oauth.callback')) {
                return redirect()->away(config('app.frontend_url').'?oauth_error=tai_khoan_bi_khoa');
            }

            return response()->json([
                'message' => $exception->getMessage(),
                'code' => 'TAI_KHOAN_BI_KHOA',
                'errors' => (object) [],
                'request_id' => (string) Str::uuid(),
            ], 403);
        });
        $exceptions->render(CartException::renderForRequest(...));
        $exceptions->render(OrderException::renderApi(...));
        $exceptions->context(CartException::logContext(...));
        $exceptions->context(OrderException::logContext(...));
        $exceptions->render(function (Throwable $exception, Request $request) use ($isAccountRoute, $commonStatuses) {
            if (! $request->is('api/v1/*')) {
                return null;
            }

            $status = match (true) {
                $exception instanceof AuthenticationException => 401,
                $exception instanceof ValidationException => 422,
                $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
                default => 500,
            };
            if (! $isAccountRoute($request)
                && ! $request->is('api/v1/chat/*')
                && ! $request->routeIs('admin.inventory.*')
                && ! in_array($status, $commonStatuses, true)) {
                return null;
            }

            [$code, $message] = match ($status) {
                401 => $request->routeIs('auth.login')
                    ? ['SAI_THONG_TIN_DANG_NHAP', 'Định danh hoặc mật khẩu không đúng.']
                    : ['CHUA_DANG_NHAP', 'Bạn cần đăng nhập.'],
                403 => ['KHONG_CO_QUYEN', 'Bạn không có quyền thực hiện thao tác này.'],
                422 => ['DU_LIEU_KHONG_HOP_LE', 'Dữ liệu gửi lên không hợp lệ.'],
                419 => ['CSRF_KHONG_HOP_LE', 'Phiên xác thực đã hết hạn.'],
                429 => ['QUA_NHIEU_YEU_CAU', 'Bạn gửi yêu cầu quá nhanh. Vui lòng thử lại sau.'],
                404 => ['KHONG_TIM_THAY', 'Không tìm thấy tài nguyên.'],
                409 => match (true) {
                    $exception instanceof ChatConflict => [$exception->errorCode, $exception->getMessage()],
                    $request->routeIs('admin.inventory.movements.store') => ['TON_KHO_KHONG_HOP_LE', $exception->getMessage()],
                    default => ['XUNG_DOT', 'Yêu cầu bị xung đột.'],
                },
                default => ['LOI_HE_THONG', 'Không thể xử lý yêu cầu lúc này.'],
            };

            return response()->json([
                'message' => $message,
                'code' => $code,
                'errors' => (object) ($exception instanceof ValidationException ? $exception->errors() : []),
                'request_id' => $request->attributes->get('request_id') ?? (string) Str::uuid(),
            ], $status, $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : []);
        });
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
