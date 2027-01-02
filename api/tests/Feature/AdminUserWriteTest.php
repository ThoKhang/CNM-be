<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DungDuLieuThanhToan;
use Tests\TestCase;

class AdminUserWriteTest extends TestCase
{
    use DatabaseTransactions, DungDuLieuThanhToan;

    private const URL = '/api/v1/admin/users';

    private const PASSWORD = '  MatKhau!2026  ';

    private const INPUT = [
        'ho_ten' => 'Minh Huy',
        'ten_dang_nhap' => '  Huy.MH_29  ',
        'email' => '  HUY-MH-29@Example.Test  ',
        'mat_khau' => self::PASSWORD,
        'vai_tro' => 'user',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['vai_tro' => 'admin', 'trang_thai_hoat_dong' => true]);
        Sanctum::actingAs($admin, ['orders:admin']);

        return $admin;
    }

    private function addSession(User $user): void
    {
        DB::table('sessions')->insert([
            'id' => Str::random(40), 'user_id' => $user->getKey(),
            'payload' => 'test', 'last_activity' => now()->timestamp,
        ]);
    }

    public static function denied(): iterable
    {
        foreach (['POST' => '', 'PATCH' => '/1', 'STATUS' => '/1/status', 'DELETE' => '/1'] as $action => $suffix) {
            $method = $action === 'STATUS' ? 'PATCH' : $action;
            yield "$action guest" => [$method, $suffix, null, true, 401];
            yield "$action customer" => [$method, $suffix, 'user', true, 403];
            yield "$action locked" => [$method, $suffix, 'admin', false, 403];
        }
    }

    #[DataProvider('denied')]
    public function test_authorization_precedes_validation_and_lookup(string $method, string $suffix, ?string $role, bool $active, int $status): void
    {
        if ($role !== null) {
            Sanctum::actingAs(User::factory()->create(['vai_tro' => $role, 'trang_thai_hoat_dong' => $active]));
        }
        $this->json($method, self::URL.$suffix)->assertStatus($status)
            ->assertJsonStructure(['message', 'code', 'errors', 'request_id']);
    }

    public static function roles(): array
    {
        return [['user'], ['admin']];
    }

    #[DataProvider('roles')]
    public function test_creation_normalizes_verifies_and_allows_username_login(string $role): void
    {
        $this->admin();
        $this->freezeSecond();
        $response = $this->postJson(self::URL, [
            'vai_tro' => $role, 'mat_khau_confirmation' => self::PASSWORD,
            'so_dien_thoai' => '+84901234567', 'thoi_gian_xac_thuc_email' => '2001-01-01',
        ] + self::INPUT)->assertCreated()
            ->assertJsonPath('data.ten_dang_nhap', 'huy.mh_29')->assertJsonPath('data.email', 'huy-mh-29@example.test')
            ->assertJsonPath('data.vai_tro', $role)->assertJsonPath('data.trang_thai_hoat_dong', true)
            ->assertJsonPath('data.co_mat_khau', true)->assertJsonPath('data.so_don_hang', 0)
            ->assertJsonPath('data.thoi_gian_xac_thuc_email', now()->toIso8601String())
            ->assertJsonMissingPath('data.mat_khau')->assertDontSee(self::PASSWORD);
        $user = User::findOrFail($response->json('data.ma_nguoi_dung'));
        $this->assertTrue(Hash::check(self::PASSWORD, $user->mat_khau));
        $response->assertDontSee($user->mat_khau);
        Auth::forgetGuards();
        $this->postJson('/api/v1/auth/login', [
            'dinh_danh' => 'huy.mh_29', 'mat_khau' => self::PASSWORD,
        ])->assertOk()->assertJsonPath('data.ma_nguoi_dung', (string) $user->getKey());
    }

    public function test_rejects_bad_inputs_and_duplicate_identities_on_both_writes(): void
    {
        $this->admin();
        $this->postJson(self::URL)->assertUnprocessable()->assertJsonValidationErrors(array_keys(self::INPUT));
        $this->postJson(self::URL, ['trang_thai_hoat_dong' => false] + self::INPUT)
            ->assertCreated()->assertJsonPath('data.trang_thai_hoat_dong', false);
        $target = User::factory()->create();
        $bad = [
            'ho_ten' => str_repeat('x', 151), 'ten_dang_nhap' => 'ab@ cd', 'email' => 'a@local',
            'so_dien_thoai' => str_repeat('9', 21), 'vai_tro' => 'root',
            'mat_khau' => 'short', 'trang_thai_hoat_dong' => 'no',
        ];
        foreach (['POST' => self::URL, 'PATCH' => self::URL.'/'.$target->getKey()] as $verb => $url) {
            $this->json($verb, $url, self::INPUT)->assertUnprocessable()
                ->assertJsonValidationErrors(['ten_dang_nhap', 'email'])->assertJsonPath('code', 'DU_LIEU_KHONG_HOP_LE');
            $this->json($verb, $url, $bad)->assertUnprocessable()->assertJsonValidationErrors(array_keys($bad));
            $this->json($verb, $url, ['mat_khau_confirmation' => 'wrong'] + self::INPUT)
                ->assertUnprocessable()->assertJsonValidationErrors('mat_khau');
        }
        $this->assertSame($target->email, $target->fresh()->email);
    }

    public function test_partial_update_ignores_own_identity_preserves_login_then_revokes_on_password_reset(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create(['ten_dang_nhap' => 'mh.edit_01', 'so_dien_thoai' => '0901234567']);
        $url = self::URL.'/'.$user->getKey();
        $this->addSession($user);
        $this->addSession($admin);
        $user->createToken('test');
        $admin->createToken('keep');
        $this->patchJson($url, [
            'ho_ten' => 'Họ tên mới', 'ten_dang_nhap' => strtoupper($user->ten_dang_nhap),
            'email' => ' '.strtoupper($user->email).' ', 'so_dien_thoai' => null,
        ])->assertOk()->assertJsonPath('data.ho_ten', 'Họ tên mới')
            ->assertJsonPath('data.so_dien_thoai', null)->assertJsonPath('data.email', $user->email);
        $this->assertSame(1, $user->tokens()->count());
        $this->assertDatabaseHas('sessions', ['user_id' => $user->getKey()]);

        $this->patchJson($url, ['mat_khau' => self::PASSWORD])
            ->assertOk()->assertJsonPath('data.vai_tro', 'user')
            ->assertJsonPath('data.ho_ten', 'Họ tên mới')->assertJsonMissingPath('data.mat_khau');
        $this->assertTrue(Hash::check(self::PASSWORD, $user->refresh()->mat_khau));
        $this->assertSame(0, $user->tokens()->count());
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->getKey()]);
        $this->assertSame(1, $admin->tokens()->count());
        $this->assertDatabaseHas('sessions', ['user_id' => $admin->getKey()]);
    }

    public function test_changing_identity_invalidates_old_email_codes_and_allows_promotion(): void
    {
        $this->admin();
        $user = User::factory()->create();
        foreach (['xac_thuc_email', 'dat_lai_mat_khau'] as $purpose) {
            $user->verificationTokens()->create([
                'loai_xac_thuc' => $purpose, 'ma_token_bam' => hash('sha256', Str::random(64)),
                'thoi_gian_het_han' => now()->addHour(),
            ]);
        }
        $this->patchJson(self::URL.'/'.$user->getKey(), [
            'ten_dang_nhap' => ' MH_New.01 ', 'email' => ' NEW-MH@Example.test ', 'vai_tro' => 'admin',
        ])->assertOk()->assertJsonPath('data.ten_dang_nhap', 'mh_new.01')
            ->assertJsonPath('data.email', 'new-mh@example.test')->assertJsonPath('data.vai_tro', 'admin');
        $this->assertSame(0, $user->verificationTokens()->count());
    }

    private function resetBrowserState(): void
    {
        // Mỗi request đọc lại cookie từ DB. DatabaseSessionHandler lấy user_id từ singleton auth.driver.
        Auth::forgetGuards();
        $this->app->forgetInstance('auth.driver');
        session()->flush();
    }

    public function test_admin_changing_own_password_ends_the_current_browser_session(): void
    {
        config(['session.driver' => 'database']);
        $admin = User::factory()->create(['vai_tro' => 'admin', 'mat_khau' => self::PASSWORD]);
        $cookie = config('session.cookie');
        $this->withCredentials()->withHeader('Origin', config('cors.allowed_origins.0'));
        $login = $this->postJson('/api/v1/auth/login', [
            'dinh_danh' => $admin->email, 'mat_khau' => self::PASSWORD,
        ])->assertOk();
        $this->resetBrowserState();
        $this->withCookie($cookie, $login->getCookie($cookie)->getValue());
        $response = $this->patchJson(self::URL.'/'.$admin->getKey(), ['mat_khau' => 'NewPassword!2026'])
            ->assertOk()->assertJsonMissingPath('data.mat_khau');
        $this->assertDatabaseMissing('sessions', ['user_id' => $admin->getKey()]);
        $this->resetBrowserState();
        $this->withCookie($cookie, $response->getCookie($cookie)->getValue())->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_concurrent_demotion_of_the_acting_admin_prevents_a_stale_write(): void
    {
        $actor = $this->admin();
        $target = User::factory()->create(['vai_tro' => 'admin']);
        User::whereKey($actor->getKey())->update(['vai_tro' => 'user']);
        $this->deleteJson(self::URL.'/'.$target->getKey())->assertForbidden();
        $this->assertTrue($target->refresh()->trang_thai_hoat_dong);
    }

    public function test_admin_demotion_and_general_patch_lock_both_revoke_access(): void
    {
        $this->admin();
        $user = User::factory()->create(['vai_tro' => 'admin']);
        foreach (['vai_tro' => 'user', 'trang_thai_hoat_dong' => false] as $field => $value) {
            $this->addSession($user);
            $user->createToken('phone');
            $this->patchJson(self::URL.'/'.$user->getKey(), [$field => $value])
                ->assertOk()->assertJsonPath("data.$field", $value);
            $this->assertSame(0, $user->tokens()->count());
            $this->assertDatabaseMissing('sessions', ['user_id' => $user->getKey()]);
        }
    }

    public function test_unlock_removes_credentials_left_by_a_lock_outside_the_admin_api(): void
    {
        $this->admin();
        $user = User::factory()->create(['trang_thai_hoat_dong' => false]);
        $this->addSession($user);
        $user->createToken('mobile');
        $this->patchJson(self::URL.'/'.$user->getKey().'/status', ['trang_thai_hoat_dong' => true])
            ->assertOk()->assertJsonPath('data.trang_thai_hoat_dong', true);
        $this->assertSame(0, $user->tokens()->count());
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->getKey()]);
    }

    public function test_lock_revokes_live_cookie_and_bearer_tokens_even_after_unlock(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create(['mat_khau' => self::PASSWORD]);
        $admin = User::factory()->create(['vai_tro' => 'admin']);
        $url = self::URL.'/'.$user->getKey().'/status';
        $bearer = $user->createToken('mobile')->plainTextToken;
        $user->createToken('tablet');
        $cookie = config('session.cookie');
        $session = $this->postJson('/api/v1/auth/login', [
            'dinh_danh' => $user->email, 'mat_khau' => self::PASSWORD,
        ])->assertOk()->getCookie($cookie)->getValue();
        $this->assertDatabaseHas('sessions', ['id' => $session, 'user_id' => $user->getKey()]);
        $this->addSession($user);
        $this->resetBrowserState();
        $this->withCredentials()->withCookie($cookie, $session)->withHeader('Origin', config('cors.allowed_origins.0'));
        $this->getJson('/api/v1/me')->assertOk();
        $this->resetBrowserState();
        Sanctum::actingAs($admin->refresh());
        $this->withoutHeader('Origin')->patchJson($url, [
            'trang_thai_hoat_dong' => false, 'ly_do' => 'Kiểm tra', 'vai_tro' => 'admin',
        ])->assertOk()->assertJsonPath('data.trang_thai_hoat_dong', false)->assertJsonPath('data.vai_tro', 'user');
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->getKey()]);
        $this->assertSame(0, $user->tokens()->count());
        $this->resetBrowserState();
        $this->withHeader('Origin', config('cors.allowed_origins.0'))->getJson('/api/v1/me')->assertUnauthorized();
        $this->resetBrowserState();
        $this->withoutHeader('Origin')->withToken($bearer)->getJson('/api/v1/me')->assertUnauthorized();
        $this->resetBrowserState();
        Sanctum::actingAs($admin);
        $this->withoutHeader('Authorization')->patchJson($url, ['trang_thai_hoat_dong' => true])
            ->assertOk()->assertJsonPath('data.trang_thai_hoat_dong', true);
        $this->resetBrowserState();
        $this->withHeader('Origin', config('cors.allowed_origins.0'))->getJson('/api/v1/me')->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', [
            'dinh_danh' => $user->email, 'mat_khau' => self::PASSWORD,
        ])->assertOk();
    }

    public static function protectedChanges(): iterable
    {
        foreach ([true, false] as $last) {
            $case = $last ? 'last' : 'self';
            yield "$case demote" => [$last, 'PATCH', '', ['vai_tro' => 'user'], 'vai_tro'];
            yield "$case lock" => [$last, 'PATCH', '/status', ['trang_thai_hoat_dong' => false], 'trang_thai_hoat_dong'];
            yield "$case patch" => [$last, 'PATCH', '', ['trang_thai_hoat_dong' => false], 'trang_thai_hoat_dong'];
            yield "$case delete" => [$last, 'DELETE', '', [], 'trang_thai_hoat_dong'];
        }
    }

    #[DataProvider('protectedChanges')]
    public function test_self_and_last_active_admin_are_protected(bool $last, string $method, string $suffix, array $payload, string $field): void
    {
        $admin = $this->admin();
        User::factory()->create(['vai_tro' => 'admin', 'trang_thai_hoat_dong' => ! $last]);
        if ($last) {
            User::where('vai_tro', 'admin')->whereKeyNot($admin->getKey())->update(['trang_thai_hoat_dong' => false]);
        }
        $admin->createToken('keep');
        $this->json($method, self::URL.'/'.$admin->getKey().$suffix, $payload)
            ->assertUnprocessable()->assertJsonPath('code', 'DU_LIEU_KHONG_HOP_LE')
            ->assertJsonValidationErrors($field)->assertJsonPath("errors.$field.0", $last
                ? 'Phải giữ ít nhất một quản trị viên đang hoạt động.'
                : 'Không thể tự đổi vai trò hoặc vô hiệu hóa chính mình.');
        $this->assertSame('admin', $admin->refresh()->vai_tro);
        $this->assertTrue($admin->trang_thai_hoat_dong);
        $this->assertSame(1, $admin->tokens()->count());
    }

    public function test_delete_keeps_order_and_payment_history_and_revokes_access(): void
    {
        $this->setUpThanhToan();
        $user = $this->taoNguoiDung();
        $order = $this->taoDon($user);
        $payment = $this->thanhToanMoi($user, $order);
        $this->addSession($user);
        $user->createToken('mobile');
        $this->admin();
        $this->deleteJson(self::URL.'/'.$user->getKey())->assertOk()
            ->assertJsonPath('message', 'Đã vô hiệu hóa tài khoản và giữ nguyên lịch sử giao dịch.');
        $this->assertFalse($user->refresh()->trang_thai_hoat_dong);
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->getKey()]);
        $this->assertSame(0, $user->tokens()->count());
        $this->assertModelExists($order);
        $this->assertModelExists($payment);
        $this->getJson('/api/v1/admin/orders?ma_nguoi_dung='.$user->getKey())->assertOk()
            ->assertJsonPath('data.0.ma_don_hang', (string) $order->getKey());
    }

    public function test_status_validation_and_missing_accounts(): void
    {
        $admin = $this->admin();
        $url = self::URL.'/'.$admin->getKey().'/status';
        $this->patchJson($url)->assertUnprocessable()->assertJsonValidationErrors('trang_thai_hoat_dong');
        $this->patchJson($url, ['trang_thai_hoat_dong' => 'false', 'ly_do' => str_repeat('x', 256)])
            ->assertUnprocessable()->assertJsonValidationErrors(['trang_thai_hoat_dong', 'ly_do']);
        foreach (['missing', '999999999999999999'] as $id) {
            $missing = self::URL.'/'.$id;
            foreach ([$this->patchJson($missing), $this->patchJson($missing.'/status'), $this->deleteJson($missing)] as $response) {
                $response->assertNotFound()->assertJsonPath('code', 'KHONG_TIM_THAY')
                    ->assertJsonStructure(['message', 'errors', 'request_id']);
            }
        }
    }
}
