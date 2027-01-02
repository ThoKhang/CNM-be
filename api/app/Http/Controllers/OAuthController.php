<?php

namespace App\Http\Controllers;

use App\Exceptions\AccountLockedException;
use App\Exceptions\AccountServiceUnavailable;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\AccountServiceConfiguration;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\RedirectResponse;

class OAuthController extends Controller
{
    public function __construct(private readonly AccountServiceConfiguration $configuration) {}

    public function redirect(Request $request, string $provider): RedirectResponse
    {
        $this->checkConfiguration($request, $provider);

        // Socialite dùng chung khóa state cho cả hai driver.
        $request->session()->put('oauth_provider', $provider);
        $request->session()->put('oauth_linking', $request->session()->has(SocialLinkManagementController::INTENT));

        return Socialite::driver($provider)->redirect();
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        $this->checkConfiguration($request, $provider);
        $intent = $request->session()->pull(SocialLinkManagementController::INTENT);
        $linking = $request->session()->pull('oauth_linking', false);
        if ($intent !== null || $linking) {
            if (! is_array($intent) || ($intent['provider'] ?? null) !== $provider
                || ($intent['expires_at'] ?? 0) <= now()->timestamp
                || (string) ($intent['user_id'] ?? '') !== (string) Auth::guard('web')->id()) {
                $request->session()->forget(['state', 'oauth_provider']);

                return $this->failure('lien_ket_mxh_het_han');
            }
        }
        if ($request->session()->pull('oauth_provider') !== $provider
            || $request->has('error') || ! is_string($request->query('code'))) {
            $request->session()->forget('state');

            return $this->failure();
        }

        try {
            $identity = Socialite::driver($provider)->user();
        } catch (ClientException $error) {
            // Chỉ đọc mã lỗi. Nội dung phản hồi hoặc ngoại lệ có thể chứa thông tin client.
            $body = json_decode((string) $error->getResponse()->getBody(), true);
            if (($body['error'] ?? null) === 'invalid_client') {
                throw AccountServiceUnavailable::oauth();
            }

            return $this->failure();
        } catch (InvalidStateException|GuzzleException) {
            return $this->failure();
        }

        $id = (string) $identity->getId();
        if (blank($id) || mb_strlen($id) > 255) {
            return $this->failure();
        }

        $key = ['nha_cung_cap' => $provider, 'ma_nguoi_dung_nha_cung_cap' => $id];
        if ($intent !== null) {
            return $this->linkAccount($request, $key, $intent['user_id']);
        }
        $account = SocialAccount::where($key)->first();
        if ($account) {
            $user = $account->user;
        } else {
            $email = mb_strtolower(trim((string) $identity->getEmail()));
            if ($email === '') {
                return $this->failure('thieu_email_mxh');
            }
            if (mb_strlen($email) > 255 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return $this->failure();
            }

            // Email chỉ dùng để phát hiện xung đột, không dùng để đăng nhập tài khoản cũ.
            if (User::where('email', $email)->exists()) {
                return $this->failure('email_da_ton_tai');
            }

            $name = trim((string) $identity->getName());
            try {
                $user = $this->createUser($key, $email, $name);
            } catch (UniqueConstraintViolationException $exception) {
                // Một callback khác có thể đã ghi email hoặc liên kết trước khi giao dịch hoàn tất.
                return str_contains($exception->errorInfo[2] ?? '', 'uq_nguoi_dung_email')
                    ? $this->failure('email_da_ton_tai')
                    : $this->failure();
            }
        }

        AccountLockedException::ensureActive($user);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->away(config('app.frontend_url').'?oauth_success=1');
    }

    private function checkConfiguration(Request $request, string $provider): void
    {
        try {
            $this->configuration->ensureOAuth($provider);
        } catch (AccountServiceUnavailable $error) {
            $request->session()->forget(['state', 'oauth_provider', 'oauth_linking', SocialLinkManagementController::INTENT]);
            throw $error;
        }
    }

    private function linkAccount(Request $request, array $key, string $userId): RedirectResponse
    {
        try {
            $error = DB::transaction(function () use ($key, $userId): ?string {
                $user = User::lockForUpdate()->find($userId);
                if (! $user) {
                    return 'tai_khoan_bi_khoa';
                }
                AccountLockedException::ensureActive($user);
                $account = SocialAccount::where($key)->lockForUpdate()->first();
                if ($account && (string) $account->ma_nguoi_dung !== $userId) {
                    return 'tai_khoan_mxh_da_lien_ket_khac';
                }
                if ($user->socialAccounts()->where('nha_cung_cap', $key['nha_cung_cap'])->exists()) {
                    return 'nha_cung_cap_da_lien_ket';
                }
                $user->socialAccounts()->create($key);

                return null;
            });
        } catch (UniqueConstraintViolationException) {
            // Unique index bảo vệ cả khi hai tài khoản cùng liên kết một danh tính.
            $account = SocialAccount::where($key)->first();
            $error = $account && (string) $account->ma_nguoi_dung !== $userId
                ? 'tai_khoan_mxh_da_lien_ket_khac' : 'nha_cung_cap_da_lien_ket';
        }
        if ($error !== null) {
            return $this->failure($error);
        }
        $request->session()->regenerate(true);

        return redirect()->away(config('app.frontend_url').'?oauth_linked=1');
    }

    private function createUser(array $key, string $email, string $name): User
    {
        return DB::transaction(function () use ($key, $email, $name) {
            // User::creating sinh tên đăng nhập độc lập với email.
            $user = new User([
                'ho_ten' => $name === '' ? Str::ucfirst($key['nha_cung_cap']).' User' : mb_substr($name, 0, 150),
                'email' => $email,
                'mat_khau' => null,
            ]);
            $user->vai_tro = 'user';
            $user->trang_thai_hoat_dong = true;
            $user->ngay_tao = now();
            $user->thoi_gian_xac_thuc_email = $user->ngay_tao;
            $user->save();
            $user->socialAccounts()->create($key);

            return $user;
        });
    }

    private function failure(string $code = 'xac_thuc_mxh_that_bai'): RedirectResponse
    {
        return redirect()->away(config('app.frontend_url').'?oauth_error='.$code);
    }
}
