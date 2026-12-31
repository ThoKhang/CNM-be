<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class AccountLockedException extends AccessDeniedHttpException
{
    public function render(): JsonResponse
    {
        return response()->json([
            'message' => 'Tài khoản đã bị khóa.',
            'code' => 'TAI_KHOAN_BI_KHOA',
            'errors' => (object) [],
            'request_id' => (string) Str::uuid(),
        ], 403);
    }
}
