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
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SecurityCrossAccountProfileAuditTest extends TestCase
{
    use DatabaseTransactions;

    private const ADDRESSES = '/api/v1/me/addresses';

    private const GOOGLE = '/api/v1/me/social/google';

    private const FRONTEND = 'https://shop.example.test';

    private User $a;

    private User $b;

    private string $cookieA;

    private string $cookieB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
        config(['session.driver' => 'database', 'app.frontend_url' => self::FRONTEND]);
        $this->withCredentials()->withHeader('Origin', config('cors.allowed_origins.0'));
        $this->a = User::factory()->create();
        $this->b = User::factory()->create();
        $this->cookieA = $this->login($this->a);
        $this->cookieB = $this->login($this->b);
        $this->assertNotSame($this->cookieA, $this->cookieB);
    }

    private function login(User $user): string
    {
        $response = $this->browser('')->postJson('/api/v1/auth/login', [
            'dinh_danh' => $user->email, 'mat_khau' => 'password',
        ])->assertOk()->assertJsonPath('data.ma_nguoi_dung', (string) $user->getKey());
        $id = $response->getCookie(config('session.cookie'))->getValue();
        $this->assertDatabaseHas('sessions', ['id' => $id, 'user_id' => $user->getKey()]);

        return $id;
    }

    private function browser(string $cookie): self
    {
        // Buộc Laravel đọc lại phiên từ cookie thay vì dùng guard của yêu cầu trước.
        Auth::forgetGuards();
        Auth::shouldUse('web');
        $this->app->forgetInstance('auth.driver');
        session()->flush();

        return $this->withCookie(config('session.cookie'), $cookie);
    }

    private function createAddress(string $cookie, string $detail): array
    {
        return $this->browser($cookie)->postJson(self::ADDRESSES, [
            'ten_nguoi_nhan' => 'Người nhận', 'so_dien_thoai_nhan' => '0901234567',
            'tinh_thanh' => 'Hà Nội', 'phuong_xa' => 'Phường thử', 'dia_chi_chi_tiet' => $detail,
        ])->assertCreated()->json('data');
    }

    public function test_address_list_and_all_operations_are_scoped_to_the_cookie_owner(): void
    {
        $default = $this->createAddress($this->cookieA, 'Nhà riêng A');
        $target = $this->createAddress($this->cookieA, 'Văn phòng A');
        $own = $this->createAddress($this->cookieB, 'Nhà riêng B');
        $this->assertTrue($default['la_dia_chi_mac_dinh']);
        $this->assertFalse($target['la_dia_chi_mac_dinh']);
        $this->assertSame((string) $this->b->getKey(), $own['ma_nguoi_dung']);
        $url = self::ADDRESSES.'/'.$target['ma_dia_chi'];
        $this->browser($this->cookieA)->getJson($url)->assertOk()->assertExactJson(['data' => $target]);

        $snapshot = fn () => DB::table('dia_chi_nguoi_dung')
            ->whereIn('ma_nguoi_dung', [$this->a->getKey(), $this->b->getKey()])
            ->orderBy('ma_dia_chi')->get()->toJson();
        $before = $snapshot();
        $this->browser($this->cookieB)->getJson(self::ADDRESSES)->assertOk()->assertExactJson(['data' => [$own]]);

        foreach ([
            ['GET', $url, []],
            ['PATCH', $url, ['dia_chi_chi_tiet' => 'Thay đổi từ B']],
            ['PATCH', $url.'/default', []],
            ['DELETE', $url, []],
        ] as [$method, $path, $body]) {
            $this->browser($this->cookieB)->json($method, $path, $body)
                ->assertNotFound()->assertJsonMissingPath('data')->assertDontSee($target['so_dien_thoai_nhan']);
            $this->assertSame($before, $snapshot(), "$method $path");
        }
    }

    public function test_unlink_only_removes_the_current_users_google_identity(): void
    {
        $link = $this->a->socialAccounts()->create([
            'nha_cung_cap' => 'google', 'ma_nguoi_dung_nha_cung_cap' => (string) Str::uuid(),
        ])->refresh();
        $this->browser($this->cookieB)->deleteJson(self::GOOGLE)->assertNotFound()
            ->assertJsonPath('code', 'KHONG_TIM_THAY');
        $this->assertDatabaseHas('tai_khoan_mang_xa_hoi', $link->getAttributes());

        $this->b->socialAccounts()->create([
            'nha_cung_cap' => 'google', 'ma_nguoi_dung_nha_cung_cap' => (string) Str::uuid(),
        ]);
        $this->browser($this->cookieB)->deleteJson(self::GOOGLE)->assertOk()
            ->assertJsonPath('data.ma_nguoi_dung', (string) $this->b->getKey())
            ->assertJsonPath('data.nha_cung_cap_da_lien_ket', []);
        $this->assertFalse($this->b->socialAccounts()->exists());
        $this->assertDatabaseHas('tai_khoan_mang_xa_hoi', $link->getAttributes());
    }

    private function mockGoogle(string $identity): MockHandler
    {
        config(['services.google' => [
            'client_id' => 'test-client', 'client_secret' => Str::random(32),
            'redirect' => 'http://localhost:8080/oauth/google/callback',
        ]]);
        $http = new MockHandler([
            new Response(200, [], json_encode(['access_token' => Str::random(32)], JSON_THROW_ON_ERROR)),
            new Response(200, [], json_encode(['sub' => $identity], JSON_THROW_ON_ERROR)),
        ]);
        // Giữ kiểm tra state của Socialite, chỉ mô phỏng hai lượt HTTP tới Google.
        $driver = Socialite::driver('google')->setHttpClient(new Client(['handler' => HandlerStack::create($http)]));
        Socialite::shouldReceive('driver')->with('google')->andReturnUsing(fn () => $driver->setRequest(request()));

        return $http;
    }

    private function openGoogleLink(string $cookie, User $user): string
    {
        $intent = $this->browser($cookie)->postJson(self::GOOGLE.'/link', ['mat_khau_hien_tai' => 'password'])
            ->assertOk()->assertSessionHas(SocialLinkManagementController::INTENT.'.user_id', (string) $user->getKey());
        $redirect = $this->browser($cookie)->get($intent->json('redirect_url'))->assertRedirect();
        parse_str(parse_url($redirect->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertNotEmpty($query['state']);
        $redirect->assertSessionHas('state', $query['state']);

        return '/oauth/google/callback?'.http_build_query(['code' => 'test-code', 'state' => $query['state']]);
    }

    #[TestWith([false], 'B chưa mở liên kết')]
    #[TestWith([true], 'B đã mở liên kết riêng')]
    public function test_b_cannot_complete_or_consume_the_callback_opened_by_a(bool $hasOwnIntent): void
    {
        $identity = (string) Str::uuid();
        $http = $this->mockGoogle($identity);
        $callback = $this->openGoogleLink($this->cookieA, $this->a);
        if ($hasOwnIntent) {
            $callbackB = $this->openGoogleLink($this->cookieB, $this->b);
            $this->assertNotSame($callback, $callbackB);
        }

        $this->browser($this->cookieB)->get($callback)
            ->assertRedirect(self::FRONTEND.'?oauth_error=xac_thuc_mxh_that_bai')
            ->assertSessionMissing(SocialLinkManagementController::INTENT)->assertSessionMissing('state');
        $this->assertCount(2, $http);
        $this->assertFalse($this->a->socialAccounts()->exists());
        $this->assertFalse($this->b->socialAccounts()->exists());
        $this->browser($this->cookieB)->getJson('/api/v1/me')->assertOk()
            ->assertJsonPath('data.ma_nguoi_dung', (string) $this->b->getKey());

        $this->browser($this->cookieA)->get($callback)->assertRedirect(self::FRONTEND.'?oauth_linked=1');
        $this->assertCount(0, $http);
        $this->assertSame($identity, $this->a->socialAccounts()->sole()->ma_nguoi_dung_nha_cung_cap);
        $this->assertFalse($this->b->socialAccounts()->exists());
    }

    public function test_b_cannot_link_a_google_identity_already_owned_by_a(): void
    {
        $identity = (string) Str::uuid();
        $link = $this->a->socialAccounts()->create([
            'nha_cung_cap' => 'google', 'ma_nguoi_dung_nha_cung_cap' => $identity,
        ])->refresh();
        $http = $this->mockGoogle($identity);
        $callback = $this->openGoogleLink($this->cookieB, $this->b);
        $this->browser($this->cookieB)->get($callback)
            ->assertRedirect(self::FRONTEND.'?oauth_error=tai_khoan_mxh_da_lien_ket_khac')
            ->assertSessionMissing(SocialLinkManagementController::INTENT)->assertSessionMissing('state');
        $this->assertCount(0, $http);
        $this->assertDatabaseHas('tai_khoan_mang_xa_hoi', $link->getAttributes());
        $this->assertFalse($this->b->socialAccounts()->exists());
        $this->browser($this->cookieB)->getJson('/api/v1/me')->assertOk()
            ->assertJsonPath('data.ma_nguoi_dung', (string) $this->b->getKey())
            ->assertJsonPath('data.nha_cung_cap_da_lien_ket', []);
    }
}
