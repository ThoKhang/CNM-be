<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Services\VerificationTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class EmailVerificationController extends Controller
{
    public function verify(Request $request, VerificationTokenService $tokens): UserResource
    {
        $data = $request->validate(['token' => ['required', 'string']]);

        return new UserResource($tokens->verifyEmail($data['token']));
    }

    public function resend(Request $request, VerificationTokenService $tokens): JsonResponse
    {
        if ($request->missing('email') && $request->user()) {
            $request->merge(['email' => $request->user()->email]);
        }
        $data = $request->validate(['email' => ['bail', 'required', 'string', 'max:255', 'email']]);
        $email = mb_strtolower(trim($data['email']));

        // Áp dụng cả với địa chỉ lạ và đã xác thực để không phân biệt qua lần gửi thứ hai.
        $key = 'auth.resend:'.hash('sha256', $email);
        if (RateLimiter::tooManyAttempts($key, 1)) {
            throw new TooManyRequestsHttpException(RateLimiter::availableIn($key));
        }
        $tokens->sendEmailVerification($email);
        RateLimiter::hit($key, VerificationTokenService::COOLDOWN_SECONDS);

        return response()->json([
            'message' => 'Nếu tài khoản cần xác thực, bạn sẽ nhận được email hướng dẫn.',
        ]);
    }
}
