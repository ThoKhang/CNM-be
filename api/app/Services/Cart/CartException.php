<?php

namespace App\Services\Cart;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class CartException extends RuntimeException
{
    public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        string $message,
        public readonly array $errors = [],
        public readonly ?array $data = null,
    ) {
        parent::__construct($message);
    }

    public static function renderForRequest(Throwable $exception, Request $request): ?JsonResponse
    {
        if (! self::isCartRequest($request)) {
            return null;
        }

        if ($exception instanceof self) {
            return self::respond(
                $request,
                $exception->status,
                $exception->errorCode,
                $exception->getMessage(),
                $exception->errors,
                $exception->data,
            );
        }

        if ($exception instanceof ValidationException) {
            return self::respond($request, 422, 'DU_LIEU_KHONG_HOP_LE', 'Dữ liệu gửi lên không hợp lệ.', $exception->errors());
        }

        if ($exception instanceof AuthenticationException) {
            return self::respond($request, 401, 'CHUA_DANG_NHAP', 'Bạn cần đăng nhập để quản lý giỏ hàng.');
        }

        if ($exception instanceof HttpExceptionInterface) {
            $status = $exception->getStatusCode();
            [$code, $message] = match ($status) {
                403 => ['KHONG_CO_QUYEN', 'Bạn không có quyền quản lý giỏ hàng.'],
                404 => ['KHONG_TIM_THAY', 'Không tìm thấy tài nguyên.'],
                405 => ['SAI_PHUONG_THUC', 'Phương thức HTTP không được hỗ trợ.'],
                419 => ['CSRF_KHONG_HOP_LE', 'Phiên xác thực đã hết hạn.'],
                429 => ['QUA_NHIEU_YEU_CAU', 'Bạn đã gửi quá nhiều yêu cầu.'],
                default => ['LOI_YEU_CAU', 'Không thể xử lý yêu cầu.'],
            };

            return self::respond($request, $status, $code, $message)->withHeaders($exception->getHeaders());
        }

        return self::respond($request, 500, 'LOI_HE_THONG', 'Không thể xử lý giỏ hàng lúc này.');
    }

    public static function logContext(): array
    {
        return app()->bound('request') && self::isCartRequest(request())
            ? ['request_id' => self::requestId(request())]
            : [];
    }

    private static function isCartRequest(Request $request): bool
    {
        return $request->is('api/v1/cart', 'api/v1/cart/*');
    }

    private static function requestId(Request $request): string
    {
        if (! $request->attributes->has('cart_request_id')) {
            $request->attributes->set('cart_request_id', (string) Str::uuid());
        }

        return $request->attributes->get('cart_request_id');
    }

    private static function respond(Request $request, int $status, string $code, string $message, array $errors = [], ?array $data = null): JsonResponse
    {
        $body = [
            'message' => $message,
            'code' => $code,
            'errors' => (object) $errors,
            'request_id' => self::requestId($request),
        ];

        if ($data !== null) {
            $body['data'] = $data;
        }

        return response()->json($body, $status);
    }
}
