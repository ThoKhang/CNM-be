<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecurityCrossAccountCartChatAuditTest extends TestCase
{
    use DatabaseTransactions;

    private const CART = '/api/v1/cart';

    private const CHAT = '/api/v1/chat/sessions';

    private User $a;

    private User $b;

    private string $cookieA;

    private string $cookieB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
        Http::preventStrayRequests();
        config(['session.driver' => 'database']);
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
        // Đọc lại phiên theo cookie, tránh dùng tài khoản của yêu cầu trước.
        Auth::forgetGuards();
        Auth::shouldUse('web');
        $this->app->forgetInstance('auth.driver');
        session()->flush();

        return $this->withCookie(config('session.cookie'), $cookie);
    }

    private function createVariant(): string
    {
        $suffix = Str::lower(Str::random(12));
        $category = DB::table('danh_muc')->insertGetId([
            'ten_danh_muc' => "Xe $suffix", 'duong_dan_tinh' => "xe-$suffix",
        ]);
        $brand = DB::table('thuong_hieu')->insertGetId([
            'ten_thuong_hieu' => "Velo $suffix", 'duong_dan_tinh' => "velo-$suffix",
        ]);
        $product = DB::table('san_pham')->insertGetId([
            'ma_danh_muc' => $category, 'ma_thuong_hieu' => $brand,
            'ten_san_pham' => 'Xe thử', 'duong_dan_tinh' => "xe-thu-$suffix", 'gia_co_ban' => 5_000_000,
        ]);

        return (string) DB::table('bien_the_san_pham')->insertGetId([
            'ma_san_pham' => $product, 'ma_sku' => "TEST-$suffix", 'mau_sac' => 'Đen',
            'kich_thuoc_khung' => 'M', 'kich_thuoc_banh' => '27.5', 'gia_ban' => 5_000_000, 'so_luong_ton' => 5,
        ]);
    }

    public function test_other_customer_sees_an_empty_cart_and_cannot_modify_the_owners_selected_item(): void
    {
        $variant = $this->createVariant();
        $cart = $this->browser($this->cookieA)->postJson(self::CART.'/items', [
            'ma_bien_the' => $variant, 'so_luong' => 2,
        ])->assertCreated()->json('data');
        $item = $cart['dong'][0]['ma_chi_tiet_gio_hang'];
        $url = self::CART.'/items/'.$item;
        $selected = $this->browser($this->cookieA)->patchJson($url.'/selection', ['da_chon' => true])
            ->assertOk()->assertJsonPath('data.dong.0.da_chon', true)
            ->assertJsonPath('data.tong_hop.so_luong_da_chon', 2)->json('data');

        $empty = [
            'so_dong' => 0, 'tong_so_luong' => 0, 'tong_tien' => 0,
            'so_dong_da_chon' => 0, 'so_luong_da_chon' => 0, 'tong_tien_da_chon' => 0,
        ];
        $this->browser($this->cookieB)->getJson(self::CART)->assertOk()->assertExactJson([
            'data' => ['ma_gio_hang' => null, 'dong' => [], 'tong_hop' => $empty],
        ]);
        $this->browser($this->cookieB)->getJson(self::CART.'/summary')->assertOk()->assertExactJson(['data' => $empty]);

        foreach ([
            ['PATCH', $url, ['so_luong' => 3]],
            ['PATCH', $url.'/selection', ['da_chon' => false]],
            ['DELETE', $url, []],
        ] as [$method, $path, $body]) {
            $this->browser($this->cookieB)->json($method, $path, $body)
                ->assertNotFound()->assertJsonPath('code', 'DONG_GIO_KHONG_TIM_THAY')->assertJsonMissingPath('data');
            $this->assertDatabaseHas('chi_tiet_gio_hang', [
                'ma_chi_tiet_gio_hang' => $item, 'ma_gio_hang' => $cart['ma_gio_hang'],
                'ma_bien_the' => $variant, 'so_luong' => 2, 'da_chon' => true,
            ]);
        }

        $this->assertDatabaseHas('gio_hang', ['ma_gio_hang' => $cart['ma_gio_hang'], 'ma_nguoi_dung' => $this->a->getKey()]);
        $this->assertDatabaseMissing('gio_hang', ['ma_nguoi_dung' => $this->b->getKey()]);
        $this->browser($this->cookieA)->getJson(self::CART)->assertOk()->assertExactJson(['data' => $selected]);
    }

    public function test_other_customer_cannot_list_read_or_append_to_the_owners_chat(): void
    {
        $id = $this->browser($this->cookieA)->postJson(self::CHAT)->assertCreated()->json('data.ma_phien_chat');
        $this->assertDatabaseHas('phien_chat', [
            'ma_phien_chat' => $id, 'ma_nguoi_dung' => $this->a->getKey(), 'ma_khach_vang_lai' => null,
        ]);
        $url = self::CHAT."/$id/messages";
        $input = ['ma_yeu_cau' => (string) Str::uuid(), 'noi_dung' => 'Tin nhắn riêng của A'];
        $message = $this->browser($this->cookieA)->postJson($url, $input)->assertCreated()
            ->assertJsonPath('data.ma_phien_chat', $id)->assertJsonPath('data.noi_dung', $input['noi_dung'])->json('data');
        $history = DB::table('tin_nhan_chat')->where('ma_phien_chat', $id);
        $before = $history->sole();
        $this->assertSame($input['ma_yeu_cau'], $before->ma_yeu_cau);

        $this->browser($this->cookieB)->getJson(self::CHAT)->assertOk()
            ->assertJsonPath('data', [])->assertJsonPath('meta.total', 0);
        $this->assertAuthenticatedAs($this->b, 'web');
        foreach ([
            ['GET', []],
            ['POST', ['ma_yeu_cau' => (string) Str::uuid(), 'noi_dung' => 'Tin nhắn từ B']],
        ] as [$method, $body]) {
            $this->browser($this->cookieB)->json($method, $url, $body)
                ->assertNotFound()->assertJsonPath('code', 'KHONG_TIM_THAY')
                ->assertJsonMissingPath('data')->assertDontSee($input['ma_yeu_cau']);
            $this->assertAuthenticatedAs($this->b, 'web');
            $this->assertSame((array) $before, (array) $history->sole());
        }

        $this->browser($this->cookieA)->getJson($url)->assertOk()->assertJsonPath('data', [$message]);
        Http::assertNothingSent();
    }
}
