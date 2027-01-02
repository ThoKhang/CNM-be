<?php

namespace Tests\Feature;

use App\Http\Controllers\SocialLinkManagementController;
use App\Models\SocialAccount;
use App\Models\User;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Socialite\Facades\Socialite;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SocialAuthTest extends TestCase
{
    use DatabaseTransactions;

    private const FRONTEND = 'https://shop.example.test';

    private const PROVIDER_ID = '12345678901234567890';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
        config(['app.frontend_url' => self::FRONTEND]);
        foreach (['google', 'facebook'] as $provider) {
            config(["services.$provider" => [
                'client_id' => 'test-client',
                'client_secret' => Str::random(32),
                'redirect' => "http://localhost:8080/oauth/$provider/callback",
            ]]);
        }
    }

    private function begin(string $provider): string
    {
        $response = $this->get("/oauth/$provider/redirect")->assertRedirect();
        $location = $response->headers->get('Location');
        $host = $provider === 'google' ? 'accounts.google.com' : 'www.facebook.com';
        $this->assertSame($host, parse_url($location, PHP_URL_HOST));
        parse_str(parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame(config("services.$provider.redirect"), $query['redirect_uri']);
        $this->assertNotEmpty($query['state']);
        $response->assertSessionHas('state', $query['state']);
        $cookie = config('session.cookie');
        $this->withCookie($cookie, $response->getCookie($cookie)->getValue());

        return $query['state'];
    }

    // Giữ nguyên kiểm tra state và cách đọc hồ sơ của Socialite, chỉ giả lập hai phản hồi HTTP.
    private function mockCallback(string $provider, ?string $email, bool $forged = false): TestResponse
    {
        $state = $this->begin($provider);
        $profile = [
            ($provider === 'google' ? 'sub' : 'id') => self::PROVIDER_ID,
            'email' => $email,
            'name' => 'Phạm Minh Huy',
        ];
        $handler = new MockHandler([
            new Response(200, [], '{"access_token":"private-token"}'),
            new Response(200, [], json_encode($profile, JSON_THROW_ON_ERROR)),
        ]);
        $driver = Socialite::driver($provider)->setHttpClient(new Client(['handler' => HandlerStack::create($handler)]));
        Socialite::shouldReceive('driver')->once()->with($provider)
            ->andReturnUsing(fn () => $driver->setRequest(request()));

        $query = http_build_query(['state' => $forged ? 'forged' : $state, 'code' => 'test-code']);
        $response = $this->get("/oauth/$provider/callback?$query");
        $this->assertCount($forged ? 2 : 0, $handler);

        return $response->assertSessionMissing('state')->assertSessionMissing('oauth_provider');
    }

    public static function providers(): array
    {
        return [['google'], ['facebook']];
    }

    #[DataProvider('providers')]
    public function test_redirect_stores_state_for_only_the_supported_providers(string $provider): void
    {
        $this->begin($provider);
        $this->get('/oauth/github/redirect')->assertNotFound();
        $this->get('/oauth/github/callback')->assertNotFound();
    }

    public function test_google_creates_user_link_and_session_with_safe_profile(): void
    {
        $count = User::count();
        $links = SocialAccount::count();
        $response = $this->mockCallback('google', '  HUY.OAUTH@Example.Test ')
            ->assertRedirect(self::FRONTEND.'?oauth_success=1');

        $this->assertSame($count + 1, User::count());
        $this->assertSame($links + 1, SocialAccount::count());
        $user = User::where('email', 'huy.oauth@example.test')->sole();
        $this->assertSame('huy.oauth@example.test', $user->email);
        $this->assertSame('Phạm Minh Huy', $user->ho_ten);
        $this->assertMatchesRegularExpression('/^[a-z0-9._]{3,50}$/', $user->ten_dang_nhap);
        $this->assertNull($user->mat_khau);
        $this->assertSame('user', $user->vai_tro);
        $this->assertTrue($user->trang_thai_hoat_dong);
        $this->assertNotNull($user->thoi_gian_xac_thuc_email);
        $this->assertDatabaseHas('tai_khoan_mang_xa_hoi', [
            'ma_nguoi_dung' => $user->getKey(),
            'nha_cung_cap' => 'google',
            'ma_nguoi_dung_nha_cung_cap' => self::PROVIDER_ID,
        ]);
        $this->assertAuthenticatedAs($user, 'web');

        Auth::forgetGuards();
        $cookie = config('session.cookie');
        $this->withCredentials()->withCookie($cookie, $response->getCookie($cookie)->getValue())
            ->getJson('/api/v1/me', ['Origin' => config('cors.allowed_origins.0')])
            ->assertOk()->assertJsonPath('data.ma_nguoi_dung', (string) $user->getKey())
            ->assertJsonPath('data.nha_cung_cap_da_lien_ket', ['google'])
            ->assertJsonPath('data.socialAccounts.0.nha_cung_cap', 'google')
            ->assertJsonMissingPath('data.mat_khau')
            ->assertDontSee('ma_nguoi_dung_nha_cung_cap')
            ->assertDontSee(self::PROVIDER_ID)->assertDontSee('private-token');
    }

    private function facebookUser(bool $active): User
    {
        $user = User::factory()->unverified()->create(['trang_thai_hoat_dong' => $active]);
        $user->socialAccounts()->create([
            'nha_cung_cap' => 'facebook',
            'ma_nguoi_dung_nha_cung_cap' => self::PROVIDER_ID,
        ]);

        return $user;
    }

    public function test_existing_facebook_identity_logs_in_even_without_email(): void
    {
        $user = $this->facebookUser(true);
        $counts = [User::count(), SocialAccount::count()];
        $this->mockCallback('facebook', null)->assertRedirect(self::FRONTEND.'?oauth_success=1');
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertSame($counts, [User::count(), SocialAccount::count()]);
    }

    public function test_link_conflict_rolls_back_new_user_and_does_not_start_session(): void
    {
        $owner = User::factory()->unverified()->create();
        // Mô phỏng cùng mã provider đã được ghi ngay trước khi Eloquent chèn liên kết.
        SocialAccount::creating(function (SocialAccount $account) use ($owner): void {
            DB::table('tai_khoan_mang_xa_hoi')->insert([
                'ma_nguoi_dung' => $owner->getKey(),
                'nha_cung_cap' => $account->nha_cung_cap,
                'ma_nguoi_dung_nha_cung_cap' => $account->ma_nguoi_dung_nha_cung_cap,
            ]);
        });

        $this->mockCallback('google', 'conflict@example.test')
            ->assertRedirect(self::FRONTEND.'?oauth_error=xac_thuc_mxh_that_bai');
        $this->assertDatabaseMissing('nguoi_dung', ['email' => 'conflict@example.test']);
        $this->assertGuest('web');
    }

    public static function missingSettings(): iterable
    {
        foreach (self::providers() as [$provider]) {
            foreach (['client_id', 'client_secret', 'redirect'] as $field) {
                yield "$provider $field" => [$provider, $field, '  '];
            }
            yield "$provider invalid redirect" => [$provider, 'redirect', 'invalid-url'];
            yield "$provider wrong callback" => [$provider, 'redirect', 'https://example.test/oauth/other/callback'];
        }
    }

    #[DataProvider('missingSettings')]
    public function test_incomplete_oauth_settings_return_a_configuration_error(string $provider, string $key, string $value): void
    {
        $secret = config("services.$provider.client_secret");
        config(["services.$provider.$key" => $value]);
        Socialite::shouldReceive('driver')->never();
        $this->withSession(['state' => 'old-state', 'oauth_provider' => $provider, 'oauth_linking' => true]);
        $this->get("/oauth/$provider/redirect")
            ->assertRedirect(self::FRONTEND.'?oauth_error=chua_cau_hinh_oauth')
            ->assertSessionMissing('state')->assertSessionMissing('oauth_provider')->assertSessionMissing('oauth_linking');
        foreach (['redirect', 'callback'] as $action) {
            $this->assertConfigurationError($this->getJson("/oauth/$provider/$action"), $secret);
        }
        $this->assertGuest('web');
    }

    private function assertConfigurationError(TestResponse $response, string $secret): void
    {
        $response->assertStatus(503)->assertExactJsonStructure(['message', 'code', 'errors', 'request_id'])
            ->assertJsonPath('code', 'CHUA_CAU_HINH_OAUTH')->assertDontSee($secret)
            ->assertHeader('X-Request-Id', $response->json('request_id'));
        $this->assertNotEmpty($response->json('message'));
        $this->assertEquals((object) [], $response->getData()->errors);
        $this->assertTrue(Str::isUuid($response->json('request_id')));
    }

    #[DataProvider('providers')]
    public function test_provider_rejection_of_client_credentials_is_redacted(string $provider): void
    {
        $state = $this->begin($provider);
        $secret = config("services.$provider.client_secret");
        $handler = new MockHandler([new Response(401, [], json_encode([
            'error' => 'invalid_client', 'error_description' => $secret,
        ], JSON_THROW_ON_ERROR))]);
        $driver = Socialite::driver($provider)->setHttpClient(new Client(['handler' => HandlerStack::create($handler)]));
        Socialite::shouldReceive('driver')->once()->with($provider)
            ->andReturnUsing(fn () => $driver->setRequest(request()));
        $response = $this->withCredentials()->getJson("/oauth/$provider/callback?code=test&state=$state");
        $this->assertConfigurationError($response, $secret);
        $response->assertSessionMissing('state')->assertSessionMissing('oauth_provider');
        $this->assertGuest('web');
    }

    #[DataProvider('providers')]
    public function test_missing_oauth_client_cannot_open_link_intent_or_end_the_session(string $provider): void
    {
        $user = User::factory()->create()->refresh();
        config(["services.$provider.client_id" => null]);
        $response = $this->actingAs($user, 'web')->postJson("/api/v1/me/social/$provider/link", [
            'mat_khau_hien_tai' => 'password',
        ]);
        $this->assertConfigurationError($response, config("services.$provider.client_secret"));
        $response->assertSessionMissing(SocialLinkManagementController::INTENT);
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertFalse($user->socialAccounts()->exists());
    }

    #[DataProvider('providers')]
    public function test_matching_email_never_links_or_logs_in_an_existing_user(string $provider): void
    {
        $existing = User::factory()->unverified()->create(['email' => 'owner@example.test']);
        $password = $existing->mat_khau;
        $counts = [User::count(), SocialAccount::count()];
        $this->mockCallback($provider, '  OWNER@Example.Test ')
            ->assertRedirect(self::FRONTEND.'?oauth_error=email_da_ton_tai');
        $this->assertGuest('web');
        $this->assertSame($counts, [User::count(), SocialAccount::count()]);
        $this->assertFalse($existing->socialAccounts()->exists());
        $this->assertSame($password, $existing->refresh()->mat_khau);
    }

    public function test_locked_facebook_user_cannot_log_in(): void
    {
        $user = $this->facebookUser(false);
        $user->createToken('tablet');
        $this->mockCallback('facebook', 'other@example.test')
            ->assertRedirect(self::FRONTEND.'?oauth_error=tai_khoan_bi_khoa');
        $this->assertSame(0, $user->tokens()->count());
        $this->assertGuest('web');
        $this->assertDatabaseMissing('nguoi_dung', ['email' => 'other@example.test']);
    }

    #[DataProvider('providers')]
    public function test_missing_email_cannot_create_a_new_account(string $provider): void
    {
        $counts = [User::count(), SocialAccount::count()];
        $this->mockCallback($provider, null)->assertRedirect(self::FRONTEND.'?oauth_error=thieu_email_mxh');
        $this->assertGuest('web');
        $this->assertSame($counts, [User::count(), SocialAccount::count()]);
    }

    public function test_invalid_state_stops_before_token_exchange(): void
    {
        $this->mockCallback('google', 'forged@example.test', forged: true)
            ->assertRedirect(self::FRONTEND.'?oauth_error=xac_thuc_mxh_that_bai');
        $this->assertGuest('web');
        $this->assertDatabaseMissing('nguoi_dung', ['email' => 'forged@example.test']);
    }

    #[DataProvider('providers')]
    public function test_cancellation_clears_state_and_rejects_replay(string $provider): void
    {
        $counts = [User::count(), SocialAccount::count()];
        $state = $this->begin($provider);
        Socialite::shouldReceive('driver')->never();
        $this->get("/oauth/$provider/callback?error=access_denied&state=$state")
            ->assertRedirect(self::FRONTEND.'?oauth_error=xac_thuc_mxh_that_bai')
            ->assertSessionMissing('state')->assertSessionMissing('oauth_provider');
        $this->get("/oauth/$provider/callback?code=test&state=$state")
            ->assertRedirect(self::FRONTEND.'?oauth_error=xac_thuc_mxh_that_bai');
        $this->assertGuest('web');
        $this->assertSame($counts, [User::count(), SocialAccount::count()]);
    }

    #[DataProvider('providers')]
    public function test_link_and_unlink_are_scoped_to_the_browser_account(string $provider): void
    {
        $owner = User::factory()->create()->refresh();
        $other = User::factory()->create();
        $foreign = $other->socialAccounts()->create([
            'nha_cung_cap' => $provider, 'ma_nguoi_dung_nha_cung_cap' => 'other-id',
        ]);
        $this->actingAs($owner, 'web')->postJson("/api/v1/me/social/$provider/link", [
            'mat_khau_hien_tai' => 'password', 'ma_nguoi_dung' => $other->getKey(),
        ])->assertOk();
        $this->mockCallback($provider, null)->assertRedirect(self::FRONTEND.'?oauth_linked=1');
        $this->assertSame(self::PROVIDER_ID, $owner->socialAccounts()->sole()->ma_nguoi_dung_nha_cung_cap);
        $this->deleteJson("/api/v1/me/social/$provider", ['ma_nguoi_dung' => $other->getKey()])
            ->assertOk()->assertJsonPath('data.ma_nguoi_dung', (string) $owner->getKey())
            ->assertJsonPath('data.nha_cung_cap_da_lien_ket', []);
        $this->assertFalse($owner->socialAccounts()->exists());
        $this->assertTrue($other->socialAccounts()->sole()->is($foreign));
        $this->assertAuthenticatedAs($owner, 'web');
    }

    public function test_google_state_cannot_be_used_for_facebook(): void
    {
        $state = $this->begin('google');
        Socialite::shouldReceive('driver')->never();
        $this->get("/oauth/facebook/callback?code=test&state=$state")
            ->assertRedirect(self::FRONTEND.'?oauth_error=xac_thuc_mxh_that_bai')
            ->assertSessionMissing('state');
        $this->assertGuest('web');
    }
}
