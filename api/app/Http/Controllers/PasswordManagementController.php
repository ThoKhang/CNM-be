<?php

namespace App\Http\Controllers;

use App\Exceptions\AccountLockedException;
use App\Models\User;
use App\Services\VerificationTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PasswordManagementController extends Controller
{
    public function forgot(Request $request, VerificationTokenService $tokens): JsonResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => mb_strtolower(trim($request->input('email')))]);
        }
        $data = $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);
        $tokens->sendPasswordReset($data['email']);

        return response()->json(['message' => 'Nếu email tồn tại trong hệ thống, chúng tôi đã gửi hướng dẫn đặt lại mật khẩu.']);
    }

    public function reset(Request $request, VerificationTokenService $tokens): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'mat_khau' => $this->passwordRules($request, 'mat_khau'),
        ]);
        $tokens->resetPassword($data['token'], $data['mat_khau']);
        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
        Auth::guard('sanctum')->forgetUser();

        return response()->json(['message' => 'Đặt lại mật khẩu thành công. Vui lòng đăng nhập lại.']);
    }

    public function change(Request $request): JsonResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $user = User::lockForUpdate()->findOrFail($request->user()->getKey());
            AccountLockedException::ensureActive($user);
            $data = $request->validate([
                'mat_khau_hien_tai' => [$user->mat_khau !== null ? 'required' : 'nullable', 'string'],
                'mat_khau_moi' => $this->passwordRules($request, 'mat_khau_moi'),
            ]);
            if ($user->mat_khau !== null) {
                if (! Hash::check($data['mat_khau_hien_tai'], $user->mat_khau)) {
                    throw ValidationException::withMessages(['mat_khau_hien_tai' => 'Mật khẩu hiện tại không đúng.']);
                }
                if (Hash::check($data['mat_khau_moi'], $user->mat_khau)) {
                    throw ValidationException::withMessages(['mat_khau_moi' => 'Mật khẩu mới phải khác mật khẩu hiện tại.']);
                }
            }
            $user->mat_khau = $data['mat_khau_moi'];
            $user->save();
            $user->tokens()->delete();
            $user->verificationTokens()->where('loai_xac_thuc', 'dat_lai_mat_khau')
                ->whereNull('thoi_gian_su_dung')->delete();

            return $user;
        });
        if ($request->hasSession()) {
            Auth::guard('web')->setUser($user);
            $request->session()->regenerate(true);
        }

        return response()->json(['message' => 'Đổi mật khẩu thành công.']);
    }

    private function passwordRules(Request $request, string $field): array
    {
        $rules = ['required', 'string', 'min:8'];
        if ($request->has($field.'_confirmation')) {
            $rules[] = 'confirmed';
        }

        return $rules;
    }
}
