<?php

namespace App\Http\Controllers;

use App\Exceptions\AccountLockedException;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AccountServiceConfiguration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SocialLinkManagementController extends Controller
{
    public const INTENT = 'oauth_link_intent';

    public function link(Request $request, string $provider, AccountServiceConfiguration $configuration): JsonResponse
    {
        // Callback chạy trong trình duyệt và phải nhận lại cùng phiên đã chứng minh quyền.
        abort_unless(Auth::guard('web')->id() === $request->user()->getAuthIdentifier(), 401);
        $configuration->ensureOAuth($provider);

        return DB::transaction(function () use ($request, $provider): JsonResponse {
            $user = User::lockForUpdate()->findOrFail($request->user()->getKey());
            AccountLockedException::ensureActive($user);
            if ($user->mat_khau !== null) {
                $data = $request->validate(['mat_khau_hien_tai' => ['required', 'string']]);
                if (! Hash::check($data['mat_khau_hien_tai'], $user->mat_khau)) {
                    throw ValidationException::withMessages(['mat_khau_hien_tai' => 'Mật khẩu hiện tại không đúng.']);
                }
            }
            if ($user->socialAccounts()->where('nha_cung_cap', $provider)->exists()) {
                return $this->conflict('NHA_CUNG_CAP_DA_LIEN_KET', 'Bạn đã liên kết nhà cung cấp này.');
            }
            $request->session()->forget(['state', 'oauth_provider', 'oauth_linking']);
            $request->session()->put(self::INTENT, [
                'user_id' => (string) $user->getKey(),
                'provider' => $provider,
                'expires_at' => now()->addMinutes(10)->timestamp,
            ]);

            return response()->json(['redirect_url' => route('oauth.redirect', ['provider' => $provider])]);
        });
    }

    public function unlink(Request $request, string $provider): UserResource|JsonResponse
    {
        return DB::transaction(function () use ($request, $provider): UserResource|JsonResponse {
            $user = User::lockForUpdate()->findOrFail($request->user()->getKey());
            AccountLockedException::ensureActive($user);
            $accounts = $user->socialAccounts()->lockForUpdate()->get();
            $account = $accounts->firstWhere('nha_cung_cap', $provider);
            abort_unless($account, 404);
            if ($user->mat_khau === null && $accounts->count() <= 1) {
                return $this->conflict('KHONG_THE_GO_PHUONG_THUC_CUOI', 'Không thể gỡ phương thức đăng nhập cuối cùng.');
            }
            $account->delete();

            return new UserResource($user->load('socialAccounts'));
        });
    }

    private function conflict(string $code, string $message): JsonResponse
    {
        $requestId = (string) Str::uuid();

        return response()->json([
            'message' => $message, 'code' => $code,
            'errors' => (object) [], 'request_id' => $requestId,
        ], 409, ['X-Request-Id' => $requestId]);
    }
}
