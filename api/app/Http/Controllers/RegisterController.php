<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\VerificationTokenService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class RegisterController extends Controller
{
    public function __invoke(RegisterRequest $request, VerificationTokenService $tokens): JsonResponse
    {
        $data = $request->validated();
        $data['mat_khau'] = Hash::make($data['mat_khau']);
        $user = new User($data);
        $user->vai_tro = 'user';
        $user->trang_thai_hoat_dong = true;

        try {
            DB::transaction(function () use ($user, $tokens): void {
                $user->save();
                $tokens->sendEmailVerification($user->email);
            });
        } catch (UniqueConstraintViolationException $exception) {
            // Hai yêu cầu có thể cùng vượt qua kiểm tra unique trước khi ghi.
            $detail = $exception->errorInfo[2] ?? '';
            $field = match (true) {
                str_contains($detail, 'uq_nguoi_dung_ten_dang_nhap') => 'ten_dang_nhap',
                str_contains($detail, 'uq_nguoi_dung_email') => 'email',
                default => throw $exception,
            };

            throw ValidationException::withMessages([$field => $request->messages()[$field.'.unique']]);
        }

        return (new UserResource($user))->response()->setStatusCode(201);
    }
}
