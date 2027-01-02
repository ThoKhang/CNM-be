<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\RedirectResponse;

final class AccountServiceUnavailable extends RuntimeException implements ShouldntReport
{
    public function __construct(private readonly string $errorCode, string $message)
    {
        parent::__construct($message);
    }

    public static function oauth(): self
    {
        return new self('CHUA_CAU_HINH_OAUTH', 'Cấu hình đăng nhập mạng xã hội chưa hợp lệ.');
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->routeIs('oauth.*') && ! $request->expectsJson()) {
            return redirect()->away(config('app.frontend_url').'?oauth_error=chua_cau_hinh_oauth');
        }

        $id = (string) Str::uuid();

        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode,
            'errors' => (object) [],
            'request_id' => $id,
        ], 503, ['X-Request-Id' => $id]);
    }
}
