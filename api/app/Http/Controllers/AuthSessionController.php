<?php

namespace App\Http\Controllers;

use App\Exceptions\AccountLockedException;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\EndSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthSessionController extends Controller
{
    public function login(LoginRequest $request): UserResource
    {
        $identifier = $request->validated('dinh_danh');
        $password = $request->validated('mat_khau');
        $column = str_contains($identifier, '@') ? 'email' : 'ten_dang_nhap';
        $user = User::where($column, $identifier)->first();

        if (! $user?->getAuthPassword()) {
            // Giữ chi phí băm tương đương cho định danh lạ và tài khoản chỉ dùng OAuth.
            Hash::make($password);
            abort(401);
        }

        abort_unless(Hash::check($password, $user->getAuthPassword()), 401);
        throw_unless($user->trang_thai_hoat_dong, AccountLockedException::class);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return new UserResource($user);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('socialAccounts'));
    }

    public function logout(Request $request, EndSession $endSession): JsonResponse
    {
        $endSession($request);

        return response()->json(['message' => 'Đăng xuất thành công.']);
    }
}
