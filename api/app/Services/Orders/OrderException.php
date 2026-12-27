<?php

namespace App\Services\Orders;

use App\Http\Middleware\EnsureOrderAccess;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class OrderException extends RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $status = 409,
    ) {
        parent::__construct($message);
    }

    public function render(Request $request): JsonResponse
    {
        return self::respond($request, $this->status, $this->errorCode, $this->getMessage());
    }

    public static function renderApi(Throwable $exception, Request $request): ?JsonResponse
    {
        if (! self::isOrderRoute($request)) {
            return null;
        }
        if ($exception instanceof ValidationException) {
            return self::respond($request, 422, 'DU_LIEU_KHONG_HOP_LE', 'Dữ liệu gửi lên không hợp lệ.', $exception->errors());
        }
        if ($exception instanceof AuthenticationException) {
            return self::respond($request, 401, 'CHUA_DANG_NHAP', 'Bạn cần đăng nhập để quản lý đơn hàng.');
        }
        if ($exception instanceof HttpExceptionInterface) {
            $status = $exception->getStatusCode();
            [$code, $message] = match ($status) {
                403 => ['KHONG_CO_QUYEN', 'Bạn không có quyền quản lý đơn hàng.'],
                404 => ['KHONG_TIM_THAY', 'Không tìm thấy tài nguyên.'],
                419 => ['CSRF_KHONG_HOP_LE', 'Phiên xác thực đã hết hạn.'],
                429 => ['QUA_NHIEU_YEU_CAU', 'Bạn đã gửi quá nhiều yêu cầu.'],
                default => ['LOI_YEU_CAU', 'Không thể xử lý yêu cầu.'],
            };

            return self::respond($request, $status, $code, $message)->withHeaders($exception->getHeaders());
        }

        return self::respond($request, 500, 'LOI_HE_THONG', 'Không thể xử lý đơn hàng lúc này.');
    }

    public static function logContext(): array
    {
        return app()->bound('request') && self::isOrderRoute(request())
            ? ['request_id' => self::requestId(request())]
            : [];
    }

    private static function isOrderRoute(Request $request): bool
    {
        $middleware = $request->route()?->gatherMiddleware() ?? [];

        return in_array(EnsureOrderAccess::class, $middleware, true)
            || in_array(EnsureOrderAccess::class.':admin', $middleware, true);
    }

    private static function requestId(Request $request): string
    {
        if (! $request->attributes->has('order_request_id')) {
            $request->attributes->set('order_request_id', (string) Str::uuid());
        }

        return $request->attributes->get('order_request_id');
    }

    private static function respond(Request $request, int $status, string $code, string $message, array $errors = []): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'code' => $code,
            'errors' => (object) $errors,
            'request_id' => self::requestId($request),
        ], $status);
    }
}
