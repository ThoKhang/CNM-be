<?php

namespace Tests\Feature;

use App\Models\SocialAccount;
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
                'client_secret' => 'test-secret',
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

    public static function missingSettings(): array
    {
        return [['google', 'client_id'], ['google', 'client_secret'], ['google', 'redirect'], ['facebook', 'redirect']];
    }

    #[DataProvider('missingSettings')]
    public function test_incomplete_oauth_settings_return_a_configuration_error(string $provider, string $key): void
    {
        config(["services.$provider.$key" => '']);
        $this->get("/oauth/$provider/redirect")
            ->assertRedirect(self::FRONTEND.'?oauth_error=chua_cau_hinh_oauth')
            ->assertSessionMissing('state');
    }

    public function test_matching_email_never_links_or_logs_in_an_existing_user(): void
    {
        $this->facebookUser(true);
        $existing = User::factory()->unverified()->create(['email' => 'owner@example.test']);
        $counts = [User::count(), SocialAccount::count()];
        $this->mockCallback('google', '  OWNER@Example.Test ')
            ->assertRedirect(self::FRONTEND.'?oauth_error=email_da_ton_tai');
        $this->assertGuest('web');
        $this->assertSame($counts, [User::count(), SocialAccount::count()]);
        $this->assertFalse($existing->socialAccounts()->exists());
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

    public function test_missing_email_cannot_create_a_new_account(): void
    {
        $counts = [User::count(), SocialAccount::count()];
        $this->mockCallback('facebook', null)->assertRedirect(self::FRONTEND.'?oauth_error=thieu_email_mxh');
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
        $state = $this->begin($provider);
        Socialite::shouldReceive('driver')->never();
        $this->get("/oauth/$provider/callback?error=access_denied&state=$state")
            ->assertRedirect(self::FRONTEND.'?oauth_error=xac_thuc_mxh_that_bai')
            ->assertSessionMissing('state')->assertSessionMissing('oauth_provider');
        $this->get("/oauth/$provider/callback?code=test&state=$state")
            ->assertRedirect(self::FRONTEND.'?oauth_error=xac_thuc_mxh_that_bai');
        $this->assertGuest('web');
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
