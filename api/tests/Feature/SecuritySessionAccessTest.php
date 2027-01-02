<?php

namespace Tests\Feature;

use App\Http\Controllers\SocialLinkManagementController;
use App\Http\Middleware\ChiQuanTri;
use App\Http\Middleware\EnsureCartCustomer;
use App\Http\Middleware\EnsureChatCustomer;
use App\Http\Middleware\EnsureOrderAccess;
use App\Http\Middleware\EnsureUserIsActive;
use App\Mail\ResetPasswordMail;
use App\Mail\VerifyEmail;
use App\Models\User;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Socialite\Facades\Socialite;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DungDuLieuThanhToan;
use Tests\TestCase;

class SecuritySessionAccessTest extends TestCase
{
    use DatabaseTransactions, DungDuLieuThanhToan;

    private const ME = '/api/v1/me';

    private const CHAT = '/api/v1/chat/sessions';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
        config(['session.driver' => 'database']);
        $this->freezeSecond();
    }

    public function test_active_account_check_precedes_authorization_on_every_private_route(): void
    {
        foreach (Route::getRoutes() as $route) {
            $path = $route->uri();
            $chat = str_starts_with($path, 'api/v1/chat/sessions');
            if (! $chat && ! preg_match('~^api/v1/(me|cart|orders|checkout|admin|reviews|auth/logout)(/|$)~', $path)) {
                continue;
            }

            $stack = app('router')->gatherRouteMiddleware($route);
            $label = $route->methods()[0].' '.$path;
            $check = EnsureUserIsActive::class.($chat ? ':optional' : '');
            $this->assertContains($check, $stack, $label);
            $active = array_search($check, $stack, true);
            if ($chat) {
                $this->assertContains(EnsureChatCustomer::class, $stack, $label);
            } else {
                $auth = Authenticate::class.':sanctum';
                $this->assertContains($auth, $stack, $label);
                $this->assertLessThan($active, array_search($auth, $stack, true), $label);
            }
            if (str_starts_with($path, 'api/v1/admin/')) {
                $this->assertContains(ChiQuanTri::class, $stack, $label);
            }
            foreach ($stack as $index => $middleware) {
                if (in_array(explode(':', $middleware)[0], [
                    Authorize::class, ChiQuanTri::class, EnsureChatCustomer::class, EnsureCartCustomer::class,
                    EnsureOrderAccess::class, SubstituteBindings::class, ThrottleRequests::class,
                ], true)) {
                    $this->assertGreaterThan($active, $index, $label.' '.$middleware);
                }
            }
        }
    }

    private function assertError(TestResponse $response, int $status, string $code): void
    {
        $response->assertStatus($status)->assertExactJsonStructure(['message', 'code', 'errors', 'request_id'])
            ->assertJsonPath('code', $code);
        $this->assertNotEmpty($response->json('message'));
        $this->assertIsObject($response->getData()->errors);
        $this->assertSame([], $response->json('errors'));
        $this->assertTrue(Str::isUuid($response->json('request_id')));
        $response->assertHeader('X-Request-Id', $response->json('request_id'));
    }

    // Mỗi yêu cầu đọc lại cookie từ DB thay vì dùng guard của lần gọi trước.
    private function nextRequest(): void
    {
        Auth::forgetGuards();
        Auth::shouldUse('web');
        $this->app->forgetInstance('auth.driver');
        session()->flush();
    }

    private function login(User $user): string
    {
        $this->withCredentials()->withHeader('Origin', config('cors.allowed_origins.0'));
        $response = $this->postJson('/api/v1/auth/login', [
            'dinh_danh' => $user->email, 'mat_khau' => 'password',
        ])->assertOk();
        $cookie = config('session.cookie');
        $id = $response->getCookie($cookie)->getValue();
        $this->assertDatabaseHas('sessions', ['id' => $id, 'user_id' => $user->getKey()]);
        $this->withCookie($cookie, $id);
        $this->nextRequest();

        return $id;
    }

    public static function endpoints(): iterable
    {
        // Đơn thanh toán thuộc khách hàng. Admin truy cập đường dẫn cá nhân của khách nhận 404.
        yield 'me' => [self::ME, 200, 200];
        yield 'addresses' => [self::ME.'/addresses', 200, 200];
        yield 'cart' => ['/api/v1/cart', 200, 403];
        yield 'orders' => ['/api/v1/orders', 200, 403];
        yield 'payments' => ['/api/v1/orders/{ma}/payments', 200, 404];
        yield 'chat' => [self::CHAT, 200, 403];
        foreach (['users', 'orders', 'payments', 'products'] as $resource) {
            yield 'admin.'.$resource => ['/api/v1/admin/'.$resource, 403, 200];
        }
    }

    public static function guestRequests(): iterable
    {
        foreach (self::endpoints() as $name => [$path]) {
            yield $name => [$path];
        }
    }

    #[DataProvider('guestRequests')]
    public function test_guest_access(string $path): void
    {
        if ($path === self::CHAT) {
            $this->getJson($path)->assertOk()->assertCookie(config('session.cookie'))->assertJsonPath('data', []);
            $this->nextRequest();
            $this->assertError($this->withToken(User::factory()->create()->createToken('chat')->plainTextToken)
                ->getJson($path), 401, 'CHUA_DANG_NHAP');

            return;
        }
        $this->assertError($this->getJson(str_replace('{ma}', 'XD-TEST', $path)), 401, 'CHUA_DANG_NHAP');
    }

    #[DataProvider('endpoints')]
    public function test_active_user_and_admin_permissions_preserve_the_cookie(string $path, int $customerStatus, int $adminStatus): void
    {
        $customer = User::factory()->create(['vai_tro' => 'user']);
        $admin = User::factory()->create(['vai_tro' => 'admin']);
        if (str_contains($path, '{ma}')) {
            $path = str_replace('{ma}', $this->taoDon($customer)->ma_hien_thi_don_hang, $path);
        }

        foreach ([[$customer, $customerStatus], [$admin, $adminStatus]] as [$user, $status]) {
            $cookie = $this->login($user);
            $response = $this->getJson($path);
            if ($status === 403) {
                $this->assertError($response, 403, 'KHONG_CO_QUYEN');
            } else {
                $response->assertStatus($status);
            }
            $this->assertSame($cookie, $response->getCookie(config('session.cookie'))->getValue());
            $this->nextRequest();
            $this->getJson(self::ME)->assertOk()->assertJsonPath('data.ma_nguoi_dung', (string) $user->getKey());
            $this->nextRequest();
        }
    }

    public static function lockedRequests(): iterable
    {
        foreach (self::endpoints() as $name => [$path]) {
            yield "$name cookie" => [$path, false, 'user'];
            if ($path !== self::CHAT) {
                yield "$name bearer" => [$path, true, 'user'];
            }
            if (str_starts_with($name, 'admin.')) {
                yield "$name admin cookie" => [$path, false, 'admin'];
                yield "$name admin bearer" => [$path, true, 'admin'];
            }
        }
    }

    #[DataProvider('lockedRequests')]
    public function test_locked_account_loses_both_credentials_even_after_unlock(string $path, bool $bearer, string $role): void
    {
        $user = User::factory()->create(['vai_tro' => $role]);
        $cookie = $this->login($user);
        $token = $user->createToken('mobile')->plainTextToken;
        // Khóa trực tiếp trong DB để Sanctum vẫn nhận diện được chủ phiên ở lần gọi đầu.
        User::whereKey($user->getKey())->update(['trang_thai_hoat_dong' => false]);
        if ($bearer) {
            $this->withoutHeader('Origin')->withToken($token);
        }
        $this->assertError($this->getJson(str_replace('{ma}', 'XD-TEST', $path)), 403, 'TAI_KHOAN_BI_KHOA');
        $this->assertDatabaseMissing('sessions', ['id' => $cookie]);
        $this->assertSame(0, $user->tokens()->count());

        User::whereKey($user->getKey())->update(['trang_thai_hoat_dong' => true]);
        $this->nextRequest();
        $this->withoutToken()->withHeader('Origin', config('cors.allowed_origins.0'));
        $this->assertError($this->getJson(self::ME), 401, 'CHUA_DANG_NHAP');
        $this->nextRequest();
        $this->withoutHeader('Origin')->withToken($token);
        $this->assertError($this->getJson(self::ME), 401, 'CHUA_DANG_NHAP');
    }

    public function test_lock_revokes_a_token_even_when_checkout_is_already_throttled(): void
    {
        $user = User::factory()->create();
        $this->withToken($user->createToken('checkout')->plainTextToken);
        $path = '/api/v1/orders/XD-TEST/checkout-session';
        // Thiếu khóa yêu cầu nên dừng ở bước kiểm tra đầu vào, không gọi Stripe.
        for ($i = 0; $i < 10; $i++) {
            $this->postJson($path)->assertUnprocessable();
            $this->nextRequest();
        }
        $this->postJson($path)->assertTooManyRequests();
        $this->nextRequest();
        User::whereKey($user->getKey())->update(['trang_thai_hoat_dong' => false]);
        $this->assertError($this->postJson($path), 403, 'TAI_KHOAN_BI_KHOA');
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_idle_database_session_cannot_be_revived_by_replaying_its_cookie(): void
    {
        $this->login(User::factory()->create());
        $this->travel(config('session.lifetime') * 60 + 1)->seconds();
        $this->assertError($this->getJson(self::ME), 401, 'CHUA_DANG_NHAP');
        $this->nextRequest();
        $this->assertError($this->getJson(self::ME), 401, 'CHUA_DANG_NHAP');
    }

    public function test_bearer_lifetime_is_measured_from_issue_not_last_use(): void
    {
        $minutes = config('sanctum.expiration');
        $this->assertGreaterThan(0, $minutes);
        $token = User::factory()->create()->createToken('mobile');
        $this->withToken($token->plainTextToken);
        $this->travel($minutes * 60 - 1)->seconds();
        $this->getJson(self::ME)->assertOk();
        $this->nextRequest();
        $this->travel(1)->second();
        $this->assertError($this->getJson(self::ME), 401, 'CHUA_DANG_NHAP');
        $this->assertTrue($token->accessToken->refresh()->last_used_at->equalTo(now()->subSecond()));
    }

    public function test_explicit_token_expiry_is_exclusive_and_never_extended(): void
    {
        $deadline = now()->addSeconds(30);
        $token = User::factory()->create()->createToken('short', ['*'], $deadline);
        $this->withToken($token->plainTextToken)->getJson(self::ME)->assertOk();
        $this->travelTo($deadline);
        for ($i = 0; $i < 2; $i++) {
            $this->nextRequest();
            $this->assertError($this->getJson(self::ME), 401, 'CHUA_DANG_NHAP');
            $this->travel(1)->second();
        }
        $this->assertTrue($token->accessToken->refresh()->expires_at->equalTo($deadline));
    }

    public static function oneTimeCodes(): array
    {
        return [
            'email' => ['resend', 'verify', VerifyEmail::class, 60],
            'password' => ['forgot-password', 'reset-password', ResetPasswordMail::class, 15],
        ];
    }

    #[DataProvider('oneTimeCodes')]
    public function test_expired_codes_are_rejected_without_consuming_or_renewing_them(string $issue, string $consume, string $mail, int $minutes): void
    {
        Mail::fake();
        $user = User::factory()->unverified()->create();
        $password = $user->mat_khau;
        $this->postJson('/api/v1/auth/'.$issue, ['email' => $user->email])->assertOk();
        $record = $user->verificationTokens()->sole();
        $deadline = now()->addMinutes($minutes);
        $this->assertTrue($record->thoi_gian_het_han->equalTo($deadline));
        $body = ['token' => Mail::sent($mail)->sole()->token, 'mat_khau' => 'NewPassword2027!'];
        $this->travelTo($deadline);
        $this->assertError($this->postJson('/api/v1/auth/'.$consume, $body), 422, 'TOKEN_DA_HET_HAN');
        $this->assertNull($record->refresh()->thoi_gian_su_dung);
        $this->assertTrue($record->thoi_gian_het_han->equalTo($deadline));
        $this->assertNull($user->refresh()->thoi_gian_xac_thuc_email);
        $this->assertSame($password, $user->mat_khau);
    }

    public function test_expired_oauth_link_intent_is_discarded_before_provider_exchange(): void
    {
        config(['services.google.client_id' => 'test-client', 'services.google.client_secret' => Str::random(32)]);
        $user = User::factory()->create();
        $this->login($user);
        $this->postJson('/api/v1/me/social/google/link', ['mat_khau_hien_tai' => 'password'])
            ->assertOk()->assertSessionHas(SocialLinkManagementController::INTENT.'.expires_at', now()->addMinutes(10)->timestamp);
        $this->nextRequest();
        $this->travel(10)->minutes();
        Socialite::shouldReceive('driver')->never();
        $this->get('/oauth/google/callback?code=test&state=test')
            ->assertRedirect(config('app.frontend_url').'?oauth_error=lien_ket_mxh_het_han')
            ->assertSessionMissing(SocialLinkManagementController::INTENT);
        $this->assertSame(0, $user->socialAccounts()->count());
    }
}
