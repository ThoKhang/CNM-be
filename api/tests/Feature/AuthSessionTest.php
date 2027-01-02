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

    private const ORDERS = '/api/v1/orders';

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

    private function assertApiError(TestResponse $response, int $status, string $code): void
    {
        $response->assertStatus($status)
            ->assertExactJsonStructure(['message', 'code', 'errors', 'request_id'])
            ->assertJsonPath('code', $code);
        $this->assertNotEmpty($response->json('message'));
        $this->assertIsObject($response->getData()->errors);
        $this->assertSame([], $response->json('errors'));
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
        $user->createToken('tablet');
        $this->login($user->email, 'wrong')->assertUnauthorized();
        $this->assertSame(1, $user->tokens()->count());
        $response = $this->login($user->email);
        $this->assertApiError($response, 403, 'TAI_KHOAN_BI_KHOA');
        $this->assertSame(0, $user->tokens()->count());
        $this->assertGuest('web');
        $this->useSession($response);
        $this->assertApiError($this->getJson(self::ME), 401, 'CHUA_DANG_NHAP');
    }

    public static function adminRoutes(): array
    {
        return [
            'admin.users' => ['/api/v1/admin/users'],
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
            'orders' => [self::ORDERS, 'user'],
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
        $this->assertApiError($denied, 403, 'TAI_KHOAN_BI_KHOA');
        $this->assertGuest('web');
        $this->assertNotSame($oldId, $this->useSession($denied));
        $this->assertApiError($this->getJson(self::ME), 401, 'CHUA_DANG_NHAP');

        User::whereKey($user->getKey())->update(['trang_thai_hoat_dong' => true]);
        Auth::forgetGuards();
        $this->withCookie(config('session.cookie'), $oldId);
        $this->assertApiError($this->getJson(self::ME), 401, 'CHUA_DANG_NHAP');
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
        $this->assertApiError($this->getJson($path), 401, 'CHUA_DANG_NHAP');
        $this->postJson(self::LOGOUT)->assertUnauthorized();
        $user = $this->account();
        $id = $this->useSession($this->login($user->email)->assertOk());
        $denied = $this->getJson($path);
        $this->assertApiError($denied, 403, 'KHONG_CO_QUYEN');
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

    public function test_lock_detected_by_bearer_revokes_all_devices_of_only_that_account(): void
    {
        $user = $this->account();
        $token = $user->createToken('mobile');
        $tablet = $user->createToken('tablet');
        $other = User::factory()->create();
        $other->createToken('other');
        foreach ([$user, $other] as $owner) {
            DB::table('sessions')->insert([
                'id' => Str::random(40), 'user_id' => $owner->getKey(),
                'payload' => 'test', 'last_activity' => now()->timestamp,
            ]);
        }
        User::whereKey($user->getKey())->update(['trang_thai_hoat_dong' => false]);
        $this->withoutHeader('Origin')->withToken($token->plainTextToken);
        $this->assertApiError($this->getJson('/api/v1/me/addresses'), 403, 'TAI_KHOAN_BI_KHOA');
        $this->assertSame(0, $user->tokens()->count());
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->getKey()]);
        $this->assertSame(1, $other->tokens()->count());
        $this->assertDatabaseHas('sessions', ['user_id' => $other->getKey()]);
        Auth::forgetGuards();
        $this->assertApiError($this->getJson(self::ME), 401, 'CHUA_DANG_NHAP');
        User::whereKey($user->getKey())->update(['trang_thai_hoat_dong' => true]);
        Auth::forgetGuards();
        $this->assertApiError($this->withToken($tablet->plainTextToken)->getJson(self::ME), 401, 'CHUA_DANG_NHAP');
    }

    public function test_locked_login_revokes_the_target_sessions_without_logging_out_a_different_user(): void
    {
        config(['session.driver' => 'database']);
        $user = $this->account();
        $other = User::factory()->create(['mat_khau' => self::PASSWORD]);
        $this->useSession($this->login($user->email)->assertOk());
        $this->assertDatabaseHas('sessions', ['user_id' => $user->getKey()]);
        User::whereKey($user->getKey())->update(['trang_thai_hoat_dong' => false]);
        $this->app->forgetInstance('auth.driver');
        session()->flush();
        $this->withCookie(config('session.cookie'), Str::random(40));
        $id = $this->useSession($this->login($other->email)->assertOk());
        $response = $this->login($user->email);
        $this->assertApiError($response, 403, 'TAI_KHOAN_BI_KHOA');
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->getKey()]);
        $this->assertSame($id, $this->useSession($response));
        session()->flush();
        $this->getJson(self::ME)->assertOk()->assertJsonPath('data.ma_nguoi_dung', (string) $other->getKey());
    }

    public function test_guest_cannot_read_orders_or_profile(): void
    {
        $this->assertApiError($this->getJson(self::ORDERS), 401, 'CHUA_DANG_NHAP');
        $this->assertApiError($this->getJson(self::ME), 401, 'CHUA_DANG_NHAP');
    }

    public function test_admin_lock_ends_a_session_still_recognized_by_sanctum(): void
    {
        // Driver array lưu phiên ngoài bảng sessions nên Sanctum vẫn nhận diện được chủ phiên.
        $user = $this->account();
        $cookie = $this->useSession($this->login($user->email)->assertOk());
        $admin = User::factory()->create(['vai_tro' => 'admin']);
        session()->flush();
        $this->withoutHeader('Origin')->withToken($admin->createToken('admin')->plainTextToken)
            ->patchJson('/api/v1/admin/users/'.$user->getKey().'/status', ['trang_thai_hoat_dong' => false])
            ->assertOk()->assertJsonPath('data.trang_thai_hoat_dong', false);

        Auth::forgetGuards();
        $this->withoutHeader('Authorization')->withHeader('Origin', config('cors.allowed_origins.0'));
        $denied = $this->getJson(self::ORDERS);
        $this->assertApiError($denied, 403, 'TAI_KHOAN_BI_KHOA');
        $this->assertNotSame($cookie, $this->useSession($denied));
        $this->assertApiError($this->getJson(self::ME), 401, 'CHUA_DANG_NHAP');
    }

    public function test_admin_unlock_does_not_restore_a_revoked_personal_access_token(): void
    {
        $user = $this->account();
        $token = $user->createToken('mobile', ['orders']);
        $tablet = $user->createToken('tablet', ['orders']);
        $admin = User::factory()->create(['vai_tro' => 'admin']);
        $adminToken = $admin->createToken('admin')->plainTextToken;
        $url = '/api/v1/admin/users/'.$user->getKey().'/status';
        $this->withoutHeader('Origin')->withToken($token->plainTextToken);
        $this->getJson(self::ME)->assertOk()->assertJsonPath('data.ma_nguoi_dung', (string) $user->getKey());
        Auth::forgetGuards();
        $this->getJson(self::ORDERS)->assertOk();

        Auth::forgetGuards();
        $this->withToken($adminToken)->patchJson($url, ['trang_thai_hoat_dong' => false])
            ->assertOk()->assertJsonPath('data.trang_thai_hoat_dong', false);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->accessToken->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $tablet->accessToken->id]);

        // Chỉ dùng token máy tính bảng khi đang khóa. Token điện thoại được thử lại sau khi mở.
        Auth::forgetGuards();
        $this->assertApiError($this->withToken($tablet->plainTextToken)->getJson(self::ME), 401, 'CHUA_DANG_NHAP');
        Auth::forgetGuards();
        $this->withToken($adminToken)->patchJson($url, ['trang_thai_hoat_dong' => true])
            ->assertOk()->assertJsonPath('data.trang_thai_hoat_dong', true);

        $this->withToken($token->plainTextToken);
        foreach ([self::ORDERS, self::ME] as $path) {
            Auth::forgetGuards();
            $this->assertApiError($this->getJson($path), 401, 'CHUA_DANG_NHAP');
        }
    }

    public function test_unlinking_the_last_login_method_preserves_the_link_and_session(): void
    {
        $user = $this->account(['mat_khau' => null]);
        $user->socialAccounts()->create(['nha_cung_cap' => 'google', 'ma_nguoi_dung_nha_cung_cap' => 'private-id']);
        $this->withSession([Auth::guard('web')->getName() => $user->getKey()]);
        foreach (['social', 'social-accounts'] as $segment) {
            $response = $this->deleteJson("/api/v1/me/$segment/google");
            $this->assertApiError($response, 409, 'KHONG_THE_GO_PHUONG_THUC_CUOI');
            $this->useSession($response);
            $this->getJson(self::ME)->assertOk()->assertJsonPath('data.ma_nguoi_dung', (string) $user->getKey())
                ->assertJsonPath('data.co_mat_khau', false)->assertJsonPath('data.nha_cung_cap_da_lien_ket', ['google']);
        }
    }
}
