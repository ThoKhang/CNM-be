<?php

namespace App\Http\Controllers;

use App\Models\SocialAccount;
use App\Models\User;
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
    public function redirect(Request $request, string $provider): RedirectResponse
    {
        if (blank(config("services.$provider.client_id")) || blank(config("services.$provider.client_secret"))) {
            return $this->failure('chua_cau_hinh_oauth');
        }

        // Socialite dùng chung khóa state cho cả hai driver.
        $request->session()->put('oauth_provider', $provider);

        return Socialite::driver($provider)->redirect();
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        if ($request->session()->pull('oauth_provider') !== $provider
            || $request->has('error') || ! is_string($request->query('code'))) {
            $request->session()->forget('state');

            return $this->failure();
        }

        try {
            $identity = Socialite::driver($provider)->user();
        } catch (InvalidStateException|GuzzleException) {
            return $this->failure();
        }

        $id = (string) $identity->getId();
        if (blank($id) || mb_strlen($id) > 255) {
            return $this->failure();
        }

        $key = ['nha_cung_cap' => $provider, 'ma_nguoi_dung_nha_cung_cap' => $id];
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

        if (! $user->trang_thai_hoat_dong) {
            return $this->failure('tai_khoan_bi_khoa');
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->away(config('app.frontend_url').'?oauth_success=1');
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
