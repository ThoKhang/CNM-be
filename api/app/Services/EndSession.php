<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class EndSession
{
    /** Gọi khi đang giữ khóa dòng người dùng. */
    public function revokeAll(User $user): void
    {
        $user->tokens()->delete();
        DB::connection(config('session.connection'))->table(config('session.table'))
            ->where('user_id', $user->getKey())->delete();
    }

    public function revokeLocked(Request $request, User $user): void
    {
        DB::transaction(function () use ($user): void {
            // Không xóa phiên mới nếu admin đã mở khóa trong lúc xử lý yêu cầu.
            $locked = User::whereKey($user->getKey())->where('trang_thai_hoat_dong', false)
                ->lockForUpdate()->first();
            if ($locked) {
                $this->revokeAll($locked);
            }
        }, 3);

        // Đăng nhập thất bại có thể đến từ trình duyệt đang dùng tài khoản khác.
        if ($request->user()?->is($user)) {
            $this->clearCurrentSession($request);
        }
    }

    public function __invoke(Request $request): void
    {
        $token = $request->user()->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        $this->clearCurrentSession($request);
    }

    private function clearCurrentSession(Request $request): void
    {
        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        Auth::guard('sanctum')->forgetUser();
    }
}
