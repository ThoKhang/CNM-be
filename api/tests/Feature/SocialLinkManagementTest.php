<?php

namespace Tests\Feature;

use App\Http\Controllers\SocialLinkManagementController;
use App\Models\User;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Laravel\Socialite\Facades\Socialite;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SocialLinkManagementTest extends TestCase
{
    use DatabaseTransactions;

    private const PASSWORD = '  MatKhau!123  ';

    private const FRONTEND = 'https://shop.example.test';

    private const ID = 'social-identity-123';

    private const INTENT = SocialLinkManagementController::INTENT;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
        $this->freezeSecond();
        $this->withCredentials()->withHeader('Origin', config('cors.allowed_origins.0'));
        config(['app.frontend_url' => self::FRONTEND]);
        foreach (['google', 'facebook'] as $provider) {
            config(["services.$provider" => [
                'client_id' => 'test-client', 'client_secret' => 'test-secret',
                'redirect' => "http://localhost:8080/oauth/$provider/callback",
            ]]);
        }
    }

    private function account(array $attributes = []): User
    {
        return User::factory()->create($attributes + [
            'mat_khau' => self::PASSWORD, 'trang_thai_hoat_dong' => true,
        ]);
    }

    private function attach(User $user, string $provider, string $id = self::ID): void
    {
        $user->socialAccounts()->create(['nha_cung_cap' => $provider, 'ma_nguoi_dung_nha_cung_cap' => $id]);
    }

    private function useSession(TestResponse $response): void
    {
        $cookie = config('session.cookie');
        $this->withCookie($cookie, $response->getCookie($cookie)->getValue());
        Auth::forgetGuards();
    }

    private function login(User $user): void
    {
        $this->useSession($this->postJson('/api/v1/auth/login', [
            'dinh_danh' => $user->email, 'mat_khau' => self::PASSWORD,
        ])->assertOk());
    }

    private function intent(string $provider = 'google'): TestResponse
    {
        return $this->postJson("/api/v1/me/social/$provider/link", ['mat_khau_hien_tai' => self::PASSWORD]);
    }

    private function providerCallback(string $provider = 'google', bool $forged = false): TestResponse
    {
        $start = $this->get("/oauth/$provider/redirect")->assertRedirect();
        parse_str(parse_url($start->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->useSession($start);
        $handler = new MockHandler([
            new Response(200, [], '{"access_token":"private-provider-token"}'),
            new Response(200, [], json_encode([
                $provider === 'google' ? 'sub' : 'id' => self::ID,
                'name' => 'Phạm Minh Huy', 'email' => null,
            ], JSON_THROW_ON_ERROR)),
        ]);
        $driver = Socialite::driver($provider)->setHttpClient(new Client(['handler' => HandlerStack::create($handler)]));
        Socialite::shouldReceive('driver')->once()->with($provider)
            ->andReturnUsing(fn () => $driver->setRequest(request()));
        $state = $forged ? 'forged' : $query['state'];
        $response = $this->get("/oauth/$provider/callback?code=test-code&state=$state");
        $this->assertCount($forged ? 2 : 0, $handler);

        return $response->assertSessionMissing(self::INTENT)->assertSessionMissing('state');
    }

    public function test_intent_requires_correct_password_and_stores_only_short_lived_identity(): void
    {
        $user = $this->account();
        $this->login($user);
        foreach ([[], ['mat_khau_hien_tai' => 'wrong']] as $payload) {
            $this->postJson('/api/v1/me/social/google/link', $payload)->assertUnprocessable()
                ->assertJsonValidationErrors('mat_khau_hien_tai')->assertSessionMissing(self::INTENT);
        }
        $this->intent()->assertOk()->assertExactJson([
            'redirect_url' => route('oauth.redirect', ['provider' => 'google']),
        ])->assertSessionHas(self::INTENT, [
            'user_id' => (string) $user->getKey(), 'provider' => 'google',
            'expires_at' => now()->addMinutes(10)->timestamp,
        ]);
    }

    public function test_social_only_session_can_open_intent_without_password(): void
    {
        $user = $this->account(['mat_khau' => null]);
        $this->attach($user, 'facebook');
        $this->actingAs($user, 'web')->postJson('/api/v1/me/social/google/link', [])
            ->assertOk()->assertSessionHas(self::INTENT);
    }

    public function test_social_only_user_can_switch_providers_and_unlink_the_last_one_after_setting_a_password(): void
    {
        $user = $this->account(['mat_khau' => null]);
        $this->attach($user, 'facebook');
        $this->withSession([Auth::guard('web')->getName() => $user->getKey()]);
        $this->useSession($this->postJson('/api/v1/me/social/google/link')->assertOk());
        $this->useSession($this->providerCallback()->assertRedirect(self::FRONTEND.'?oauth_linked=1'));

        $this->getJson('/api/v1/me')->assertOk()
            ->assertJsonPath('data.co_mat_khau', false)
            ->assertJsonCount(2, 'data.socialAccounts');
        $this->deleteJson('/api/v1/me/social/facebook')->assertOk()
            ->assertJsonPath('data.co_mat_khau', false)
            ->assertJsonPath('data.nha_cung_cap_da_lien_ket', ['google']);
        $this->deleteJson('/api/v1/me/social/google')->assertConflict()
            ->assertJsonPath('code', 'KHONG_THE_GO_PHUONG_THUC_CUOI');

        $this->useSession($this->patchJson('/api/v1/me/password', ['mat_khau_moi' => self::PASSWORD])->assertOk());
        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.co_mat_khau', true);
        $this->deleteJson('/api/v1/me/social/google')->assertOk()
            ->assertJsonPath('data.co_mat_khau', true)
            ->assertJsonPath('data.nha_cung_cap_da_lien_ket', [])
            ->assertJsonPath('data.socialAccounts', [])
            ->assertJsonMissingPath('data.mat_khau');
        $this->assertFalse($user->socialAccounts()->exists());
    }

    public static function providers(): array
    {
        return [['google'], ['facebook']];
    }

    #[DataProvider('providers')]
    public function test_callback_links_to_current_user_without_email_and_rejects_replay(string $provider): void
    {
        $user = $this->account();
        $count = User::count();
        $this->login($user);
        $this->useSession($this->intent($provider)->assertOk());
        $response = $this->providerCallback($provider)->assertRedirect(self::FRONTEND.'?oauth_linked=1');
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertSame($count, User::count());
        $this->assertDatabaseHas('tai_khoan_mang_xa_hoi', [
            'ma_nguoi_dung' => $user->getKey(), 'nha_cung_cap' => $provider,
            'ma_nguoi_dung_nha_cung_cap' => self::ID,
        ]);
        $this->useSession($response);
        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.nha_cung_cap_da_lien_ket', [$provider]);
        $this->get("/oauth/$provider/callback?code=test-code&state=replay")
            ->assertRedirect(self::FRONTEND.'?oauth_error=xac_thuc_mxh_that_bai');
        $this->assertSame(1, $user->socialAccounts()->count());
    }

    #[DataProvider('providers')]
    public function test_cancelling_link_consumes_intent_and_keeps_the_original_session(string $provider): void
    {
        $user = $this->account();
        $this->login($user);
        $this->useSession($this->intent($provider)->assertOk());
        $start = $this->get("/oauth/$provider/redirect")->assertRedirect();
        $state = session('state');
        $this->assertNotEmpty($state);
        $this->useSession($start);
        Socialite::shouldReceive('driver')->never();
        $cancelled = $this->get("/oauth/$provider/callback?error=access_denied&state=$state")
            ->assertRedirect(self::FRONTEND.'?oauth_error=xac_thuc_mxh_that_bai')
            ->assertSessionMissing(self::INTENT)->assertSessionMissing('state')
            ->assertSessionMissing('oauth_provider')->assertSessionMissing('oauth_linking');
        $this->useSession($cancelled);
        $this->get("/oauth/$provider/callback?code=test&state=$state")
            ->assertRedirect(self::FRONTEND.'?oauth_error=xac_thuc_mxh_that_bai');
        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.ma_nguoi_dung', (string) $user->getKey())
            ->assertJsonPath('data.nha_cung_cap_da_lien_ket', []);
    }

    #[DataProvider('providers')]
    public function test_identity_owned_by_another_user_cannot_be_linked_or_switch_session(string $provider): void
    {
        $owner = $this->account();
        $this->attach($owner, $provider);
        $user = $this->account();
        $this->login($user);
        $this->useSession($this->intent($provider)->assertOk());
        $this->providerCallback($provider)->assertRedirect(self::FRONTEND.'?oauth_error=tai_khoan_mxh_da_lien_ket_khac');
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertSame(0, $user->socialAccounts()->count());
        $this->assertSame(1, $owner->socialAccounts()->count());
    }

    public static function invalidIntents(): array
    {
        return [['expired'], ['provider'], ['user'], ['logged_out']];
    }

    #[DataProvider('invalidIntents')]
    public function test_invalid_intent_is_consumed_without_provider_request(string $case): void
    {
        $user = $this->account();
        $this->login($user);
        $this->useSession($this->intent()->assertOk());
        if ($case === 'expired') {
            $this->travel(10)->minutes();
        } elseif ($case === 'user') {
            $this->actingAs($this->account(), 'web');
        } elseif ($case === 'logged_out') {
            Auth::guard('web')->logout();
        }
        Socialite::shouldReceive('driver')->never();
        $provider = $case === 'provider' ? 'facebook' : 'google';
        $this->get("/oauth/$provider/callback?code=test-code&state=test")
            ->assertRedirect(self::FRONTEND.'?oauth_error=lien_ket_mxh_het_han')
            ->assertSessionMissing(self::INTENT)->assertSessionMissing('state');
        $this->assertSame(0, $user->socialAccounts()->count());
    }

    public function test_invalid_state_consumes_intent_without_creating_link(): void
    {
        $user = $this->account();
        $this->login($user);
        $this->useSession($this->intent()->assertOk());
        $this->providerCallback(forged: true)->assertRedirect(self::FRONTEND.'?oauth_error=xac_thuc_mxh_that_bai');
        $this->assertSame(0, $user->socialAccounts()->count());
    }

    public function test_lock_after_intent_prevents_callback_link(): void
    {
        $user = $this->account();
        $this->login($user);
        $this->useSession($this->intent()->assertOk());
        $user->trang_thai_hoat_dong = false;
        $user->save();
        $response = $this->providerCallback()->assertRedirect(self::FRONTEND.'?oauth_error=tai_khoan_bi_khoa');
        $this->assertGuest('web');
        $this->useSession($response);
        $user->trang_thai_hoat_dong = true;
        $user->save();
        $this->getJson('/api/v1/me')->assertUnauthorized()->assertJsonPath('code', 'CHUA_DANG_NHAP');
        $this->assertSame(0, $user->socialAccounts()->count());
    }

    public function test_already_linked_provider_cannot_open_another_intent(): void
    {
        $user = $this->account();
        $this->attach($user, 'google');
        $this->login($user);
        $this->intent()->assertConflict()->assertJsonPath('code', 'NHA_CUNG_CAP_DA_LIEN_KET');
    }

    public function test_provider_linked_while_waiting_for_callback_cannot_be_replaced(): void
    {
        $user = $this->account();
        $this->login($user);
        $this->useSession($this->intent()->assertOk());
        $this->attach($user, 'google', 'already-linked-id');
        $this->providerCallback()->assertRedirect(self::FRONTEND.'?oauth_error=nha_cung_cap_da_lien_ket');
        $this->assertSame('already-linked-id', $user->socialAccounts()->sole()->ma_nguoi_dung_nha_cung_cap);
    }

    public function test_opening_intent_invalidates_an_earlier_login_oauth_state(): void
    {
        $user = $this->account();
        $this->login($user);
        $this->get('/oauth/google/redirect')->assertSessionHas('state');
        $this->intent()->assertOk()->assertSessionMissing('state')->assertSessionMissing('oauth_provider');
        Socialite::shouldReceive('driver')->never();
        $this->get('/oauth/google/callback?code=old-code&state=old-state')
            ->assertRedirect(self::FRONTEND.'?oauth_error=xac_thuc_mxh_that_bai')
            ->assertSessionMissing(self::INTENT);
        $this->assertSame(0, $user->socialAccounts()->count());
    }

    public function test_bearer_without_browser_login_cannot_open_link_intent(): void
    {
        $user = $this->account();
        $token = $user->createToken('mobile');
        $this->withoutHeader('Origin')->withToken($token->plainTextToken);
        $this->intent()->assertUnauthorized()->assertSessionMissing(self::INTENT);
    }

    public static function remainingMethods(): array
    {
        return [[true, false], [false, true], [false, false]];
    }

    #[DataProvider('remainingMethods')]
    public function test_unlink_only_when_another_login_method_remains(bool $password, bool $second): void
    {
        $user = $this->account(['mat_khau' => $password ? self::PASSWORD : null]);
        $this->attach($user, 'google');
        if ($second) {
            $this->attach($user, 'facebook');
        }
        $this->actingAs($user, 'web');
        $response = $this->deleteJson('/api/v1/me/social/google');
        if (! $password && ! $second) {
            $response->assertConflict()->assertJsonPath('code', 'KHONG_THE_GO_PHUONG_THUC_CUOI');
            $this->assertSame(1, $user->socialAccounts()->count());
        } else {
            $response->assertOk()->assertJsonPath('data.nha_cung_cap_da_lien_ket', $second ? ['facebook'] : [])
                ->assertJsonMissingPath('data.mat_khau')->assertDontSee('ma_nguoi_dung_nha_cung_cap');
            $this->assertFalse($user->socialAccounts()->where('nha_cung_cap', 'google')->exists());
        }
    }

    public function test_guests_locked_users_unsupported_providers_and_missing_links(): void
    {
        $this->intent()->assertUnauthorized();
        $this->deleteJson('/api/v1/me/social/google')->assertUnauthorized();
        $user = $this->account();
        $this->actingAs($user, 'web');
        $this->intent('github')->assertNotFound();
        $this->deleteJson('/api/v1/me/social/github')->assertNotFound();
        $this->deleteJson('/api/v1/me/social/google')->assertNotFound();
        $user->trang_thai_hoat_dong = false;
        $user->save();
        $this->intent()->assertForbidden();
        $this->actingAs($user, 'web')->deleteJson('/api/v1/me/social/google')->assertForbidden();
    }
}
