<?php

namespace Tests\Feature;

use App\Models\DonHang;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\CartDatabaseTestCase;

class AccountSessionIsolationTest extends CartDatabaseTestCase
{
    use DatabaseTransactions;

    private const ORDERS = '/api/v1/orders';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withCredentials()->withHeader('Origin', config('cors.allowed_origins.0'));

        // Kiểm tra CSRF cả trên nhóm web (login) và middleware SPA của Sanctum.
        $csrf = new class($this->app, $this->app['encrypter']) extends ValidateCsrfToken
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        };
        $this->app->instance(PreventRequestForgery::class, $csrf);
        $this->app->instance(ValidateCsrfToken::class, $csrf);
    }

    private function spa(string $method, string $url, array $body = [], array $headers = []): TestResponse
    {
        // Đọc lại phiên đã lưu bằng cookie, tránh dùng dữ liệu còn trong bộ nhớ của request trước.
        Auth::forgetGuards();
        session()->flush();
        $response = $this->json($method, $url, $body, $headers);

        foreach ($response->headers->getCookies() as $cookie) {
            // Cookie từ Set-Cookie đã được Laravel mã hóa.
            $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue());
            if ($cookie->getName() === 'XSRF-TOKEN') {
                $this->withHeader('X-XSRF-TOKEN', $cookie->getValue());
            }
        }

        return $response;
    }

    private function login(User $user): void
    {
        $this->spa('POST', '/api/v1/auth/login', [
            'dinh_danh' => $user->email, 'mat_khau' => 'password',
        ])->assertOk()->assertJsonPath('data.ma_nguoi_dung', (string) $user->getKey());

        $this->spa('GET', '/api/v1/me')->assertOk()
            ->assertJsonPath('data.ma_nguoi_dung', (string) $user->getKey())
            ->assertJsonPath('data.ho_ten', $user->ho_ten)
            ->assertJsonPath('data.ten_dang_nhap', $user->ten_dang_nhap)
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.so_dien_thoai', $user->so_dien_thoai);
    }

    private function logout(): void
    {
        $this->spa('POST', '/api/v1/auth/logout')->assertOk();
        $this->spa('GET', '/api/v1/me')->assertUnauthorized();
    }

    private function assertOrderHidden(TestResponse $response): void
    {
        $response->assertNotFound()->assertExactJson([
            'message' => 'Không tìm thấy đơn hàng.',
            'code' => 'KHONG_TIM_THAY',
            'errors' => [],
            'request_id' => $response->json('request_id'),
        ]);
        $this->assertTrue(Str::isUuid($response->json('request_id')));
    }

    public function test_switching_customers_in_one_browser_isolates_the_pending_order_and_preserves_stock(): void
    {
        $this->freezeSecond();
        $a = User::factory()->create(['ho_ten' => 'Khách A', 'so_dien_thoai' => '0900000001']);
        $b = User::factory()->create(['ho_ten' => 'Khách B', 'so_dien_thoai' => '0900000002']);
        $this->spa('GET', '/sanctum/csrf-cookie')->assertNoContent()
            ->assertCookie(config('session.cookie'))->assertCookie('XSRF-TOKEN');
        $this->login($a);

        $variant = $this->sku($this->category(), stock: 4)['ma_bien_the'];
        $input = [
            'nguon' => 'mua_ngay',
            'ma_dia_chi' => $this->shippingAddress($a),
            'dong' => [['ma_bien_the' => $variant, 'so_luong' => 1]],
        ];
        $input['ma_bao_gia'] = $this->spa('POST', '/api/v1/checkout/quote', $input)->assertOk()->json('data.ma_bao_gia');
        $key = (string) Str::uuid();
        $order = $this->spa('POST', self::ORDERS, $input, ['Idempotency-Key' => $key])
            ->assertCreated()->assertJsonPath('data.ma_nguoi_dung', (string) $a->getKey())
            ->assertJsonPath('data.trang_thai_don_hang', DonHang::CHO_THANH_TOAN)->json('data');
        $detail = self::ORDERS.'/'.$order['ma_hien_thi_don_hang'];
        $lookup = ['khoa_yeu_cau_dat_hang' => $key];
        $stock = DB::table('bien_the_san_pham')->where('ma_bien_the', $variant);
        $reservedStock = $stock->value('so_luong_ton');
        $this->assertSame(3, $reservedStock);

        $this->logout();
        $this->login($b);
        $this->spa('GET', self::ORDERS)->assertOk()->assertJsonPath('total', 0)->assertJsonPath('data', []);
        $this->assertOrderHidden($this->spa('GET', $detail));
        $this->assertOrderHidden($this->spa('POST', self::ORDERS.'/lookup', $lookup));

        $this->logout();
        $this->login($a);
        $this->spa('GET', self::ORDERS)->assertOk()->assertJsonPath('total', 1)
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.ma_don_hang', $order['ma_don_hang'])
            ->assertJsonPath('data.0.ma_hien_thi_don_hang', $order['ma_hien_thi_don_hang']);
        $this->spa('GET', $detail)->assertOk()->assertJsonPath('data', $order);
        $this->spa('POST', self::ORDERS.'/lookup', $lookup)->assertOk()->assertJsonPath('data', $order);

        $onlyOrder = DonHang::whereIn('ma_nguoi_dung', [$a->getKey(), $b->getKey()])->sole();
        $this->assertSame($order['ma_don_hang'], (string) $onlyOrder->getKey());
        $this->assertSame($key, $onlyOrder->khoa_yeu_cau_dat_hang);
        $this->assertSame($reservedStock, $stock->value('so_luong_ton'));
        $movement = DB::table('lich_su_ton_kho')->where('ma_bien_the', $variant)->sole();
        $this->assertSame($onlyOrder->getKey(), $movement->ma_don_hang);
        $this->assertSame('giu_hang', $movement->loai_bien_dong);
    }
}
