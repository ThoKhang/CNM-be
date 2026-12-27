<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthSessionTest extends TestCase
{
    use DatabaseTransactions;

    private const LOGIN = '/api/v1/auth/login';

    private const LOGOUT = '/api/v1/auth/logout';

    private const ME = '/api/v1/me';

    private const PASSWORD = '  MatKhau!123 ';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
        $this->withCredentials()->withHeader('Origin', config('cors.allowed_origins.0'));
    }

    private function account(array $attributes = []): User
    {
        return User::factory()->unverified()->create($attributes + [
            'ten_dang_nhap' => 'minh.huy_22',
            'email' => 'phien22@example.test',
            'mat_khau' => self::PASSWORD,
            'trang_thai_hoat_dong' => true,
            'vai_tro' => 'user',
        ]);
    }

    private function login(string $identifier, string $password = self::PASSWORD): TestResponse
    {
        return $this->postJson(self::LOGIN, ['dinh_danh' => $identifier, 'mat_khau' => $password]);
    }

    // Dùng lại cookie của trình duyệt, không dùng User đang lưu trong guard của request trước.
    private function useSession(TestResponse $response): string
    {
        $cookie = config('session.cookie');
        $id = $response->assertCookie($cookie)->getCookie($cookie)->getValue();
        Auth::forgetGuards();
        $this->withCookie($cookie, $id);

        return $id;
    }

    private function assertAccessDenied(TestResponse $response): void
    {
        $response->assertForbidden()
            ->assertExactJsonStructure(['message', 'code', 'errors', 'request_id'])
            ->assertJsonPath('code', 'KHONG_CO_QUYEN');
        $this->assertNotEmpty($response->json('message'));
        $this->assertIsObject($response->getData()->errors);
        $this->assertTrue(Str::isUuid($response->json('request_id')));
        $response->assertHeader('X-Request-Id', $response->json('request_id'));
    }

    public static function identifiers(): array
    {
        return [
            'username' => ['  MINH.Huy_22  '],
            'email' => ['  PHIEN22@Example.TEST  '],
        ];
    }

    #[DataProvider('identifiers')]
    public function test_login_rotates_session_and_me_only_exposes_public_fields(string $identifier): void
    {
        $user = $this->account();
        $link = $user->socialAccounts()->create([
            'nha_cung_cap' => 'google',
            'ma_nguoi_dung_nha_cung_cap' => 'private-provider-id',
        ]);
        $guestId = $this->useSession($this->getJson('/sanctum/csrf-cookie')->assertNoContent());
        $response = $this->login($identifier)->assertOk()
            ->assertJsonPath('data.ma_nguoi_dung', (string) $user->getKey())
            ->assertJsonPath('data.vai_tro', 'user')
            ->assertJsonMissingPath('data.mat_khau')
            ->assertDontSee($user->mat_khau);
        $this->assertNotSame($guestId, $this->useSession($response));

        $this->getJson(self::ME)->assertOk()
            ->assertJsonPath('data.ma_nguoi_dung', (string) $user->getKey())
            ->assertJsonPath('data.socialAccounts', [[
                'ma_tai_khoan_mxh' => (string) $link->getKey(),
                'nha_cung_cap' => 'google',
                'ngay_lien_ket' => $link->ngay_lien_ket->toIso8601String(),
            ]])
            ->assertJsonMissingPath('data.mat_khau')
            ->assertDontSee('private-provider-id');
    }

    public function test_login_requires_two_non_blank_strings(): void
    {
        foreach ([[], ['dinh_danh' => '  ', 'mat_khau' => ''], ['dinh_danh' => [], 'mat_khau' => 123]] as $body) {
            $this->postJson(self::LOGIN, $body)->assertUnprocessable()
                ->assertJsonValidationErrors(['dinh_danh', 'mat_khau'])
                ->assertJsonStructure(['message', 'code', 'errors', 'request_id']);
        }
    }

    public function test_invalid_credentials_and_social_only_accounts_have_identical_errors(): void
    {
        $user = $this->account();
        $social = $this->account(['ten_dang_nhap' => 'oauth_user', 'email' => 'oauth@example.test', 'mat_khau' => null]);
        foreach ([$user->email, 'unknown@example.test', 'unknown_user', $social->email] as $identifier) {
            $response = $this->login($identifier, 'wrong-password')->assertUnauthorized()
                ->assertDontSee($identifier)->assertDontSee('wrong-password')->assertDontSee($user->mat_khau);
            $this->assertTrue(Str::isUuid($response->json('request_id')));
            $response->assertExactJson([
                'message' => 'Định danh hoặc mật khẩu không đúng.',
                'code' => 'SAI_THONG_TIN_DANG_NHAP',
                'errors' => [],
                'request_id' => $response->json('request_id'),
            ]);
            $this->assertGuest('web');
        }
    }

    public function test_locked_account_cannot_start_a_session(): void
    {
        $user = $this->account(['trang_thai_hoat_dong' => false]);
        $this->login($user->email, 'wrong')->assertUnauthorized();
        $response = $this->login($user->email)->assertForbidden()
            ->assertJsonPath('code', 'TAI_KHOAN_BI_KHOA')->assertJsonStructure(['request_id']);
        $this->assertGuest('web');
        $this->useSession($response);
        $this->getJson(self::ME)->assertUnauthorized();
    }

    public static function adminRoutes(): array
    {
        return [
            'admin.payments' => ['/api/v1/admin/payments'],
            'admin.products' => ['/api/v1/admin/products'],
            'admin.orders' => ['/api/v1/admin/orders'],
        ];
    }

    public static function protectedRoutes(): iterable
    {
        yield from [
            'profile' => [self::ME, 'user'],
            'addresses' => ['/api/v1/me/addresses', 'user'],
            'cart' => ['/api/v1/cart', 'user'],
            'orders' => ['/api/v1/orders', 'user'],
            'payments' => ['/api/v1/orders/XD-TEST/payments', 'user'],
        ];
        foreach (self::adminRoutes() as $name => [$path]) {
            yield $name => [$path, 'admin'];
        }
    }

    #[DataProvider('protectedRoutes')]
    public function test_lock_ends_existing_session_on_next_request(string $path, string $role): void
    {
        $user = $this->account(['vai_tro' => $role]);
        $oldId = $this->useSession($this->login($user->ten_dang_nhap)->assertOk());
        User::whereKey($user->getKey())->update(['trang_thai_hoat_dong' => false]);
        $denied = $this->getJson($path);
        $this->assertAccessDenied($denied);
        $this->assertGuest('web');
        $this->assertNotSame($oldId, $this->useSession($denied));
        $this->getJson(self::ME)->assertUnauthorized();

        User::whereKey($user->getKey())->update(['trang_thai_hoat_dong' => true]);
        Auth::forgetGuards();
        $this->withCookie(config('session.cookie'), $oldId)->getJson(self::ME)
            ->assertUnauthorized()->assertJsonPath('code', 'CHUA_DANG_NHAP');
    }

    public function test_logout_invalidates_the_cookie_and_rotates_csrf_token(): void
    {
        $user = $this->account();
        $oldId = $this->useSession($this->login($user->email)->assertOk());
        $token = session()->token();
        $response = $this->postJson(self::LOGOUT)->assertOk()->assertJsonPath('message', 'Đăng xuất thành công.');
        $this->assertNotSame($token, session()->token());
        $this->assertNotSame($oldId, $this->useSession($response));
        $this->getJson(self::ME)->assertUnauthorized();
        Auth::forgetGuards();
        $this->withCookie(config('session.cookie'), $oldId)->getJson(self::ME)->assertUnauthorized();
    }

    #[DataProvider('adminRoutes')]
    public function test_guest_is_unauthorized_and_forbidden_customer_keeps_the_session(string $path): void
    {
        $this->getJson($path)->assertUnauthorized()->assertJsonPath('code', 'CHUA_DANG_NHAP')
            ->assertJsonStructure(['request_id']);
        $this->postJson(self::LOGOUT)->assertUnauthorized();
        $user = $this->account();
        $id = $this->useSession($this->login($user->email)->assertOk());
        $denied = $this->getJson($path);
        $this->assertAccessDenied($denied);
        $this->assertSame($id, $this->useSession($denied));
        $this->getJson(self::ME)->assertOk()->assertJsonPath('data.ma_nguoi_dung', (string) $user->getKey());
    }

    #[DataProvider('adminRoutes')]
    public function test_active_admin_can_access_admin_routes(string $path): void
    {
        $admin = $this->account(['vai_tro' => 'admin']);
        $this->useSession($this->login($admin->email)->assertOk()->assertJsonPath('data.vai_tro', 'admin'));
        $this->getJson($path)->assertOk();
    }

    public function test_lock_revokes_the_presented_sanctum_token_without_a_session(): void
    {
        $user = $this->account();
        $token = $user->createToken('mobile');
        User::whereKey($user->getKey())->update(['trang_thai_hoat_dong' => false]);
        $this->withoutHeader('Origin')->withToken($token->plainTextToken)
            ->getJson('/api/v1/me/addresses')->assertForbidden();
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->accessToken->id]);
        Auth::forgetGuards();
        $this->getJson(self::ME)->assertUnauthorized();
    }
}
