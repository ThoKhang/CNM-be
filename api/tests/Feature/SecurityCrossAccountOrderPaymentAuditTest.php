<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\DonHang;
use App\Models\Product;
use App\Models\User;
use App\Services\ThanhToan\Stripe\CongStripe;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\StripeGiaLap;
use Tests\TestCase;

class SecurityCrossAccountOrderPaymentAuditTest extends TestCase
{
    use DatabaseTransactions;

    private const ORDERS = '/api/v1/orders';

    private User $owner;

    private User $other;

    private DonHang $order;

    private string $url;

    private StripeGiaLap $stripe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
        $this->stripe = new StripeGiaLap;
        $this->app->instance(CongStripe::class, $this->stripe);
        $this->owner = User::factory()->create();
        $this->other = User::factory()->create();
        $this->asCustomer($this->owner);
        $this->order = $this->placeOrder();
        $this->url = self::ORDERS.'/'.$this->order->ma_hien_thi_don_hang;
    }

    private function asCustomer(User $user): void
    {
        // Cả hai khách đều có quyền gọi API đơn hàng. Mỗi lần đổi khách phải đọc lại token.
        Auth::forgetGuards();
        $this->withToken($user->createToken('audit', ['orders'])->plainTextToken);
    }

    private function placeOrder(): DonHang
    {
        $slug = 'audit-'.Str::lower(Str::random(12));
        $product = Product::create([
            'ma_danh_muc' => Category::create(['ten_danh_muc' => $slug, 'duong_dan_tinh' => $slug])->getKey(),
            'ma_thuong_hieu' => Brand::create(['ten_thuong_hieu' => $slug, 'duong_dan_tinh' => $slug])->getKey(),
            'ten_san_pham' => 'Xe thử', 'duong_dan_tinh' => $slug, 'gia_co_ban' => 6_400_000,
        ]);
        $variant = $product->variants()->make([
            'ma_sku' => Str::upper($slug), 'mau_sac' => 'Đen', 'kich_thuoc_khung' => 'M',
            'kich_thuoc_banh' => '27.5', 'gia_ban' => 6_400_000,
        ]);
        $variant->so_luong_ton = 5;
        $variant->save();
        $address = $this->owner->diaChis()->create([
            'ten_nguoi_nhan' => 'Khách A', 'so_dien_thoai_nhan' => '0901234567',
            'tinh_thanh' => 'Hà Nội', 'phuong_xa' => 'Phường thử', 'dia_chi_chi_tiet' => 'Nhà riêng A',
        ]);
        $input = [
            'nguon' => 'mua_ngay', 'ma_dia_chi' => (string) $address->getKey(),
            'dong' => [['ma_bien_the' => $variant->getKey(), 'so_luong' => 1]],
        ];
        $input['ma_bao_gia'] = $this->postJson('/api/v1/checkout/quote', $input)->assertOk()->json('data.ma_bao_gia');
        $key = (string) Str::uuid();
        $id = $this->postJson(self::ORDERS, $input, ['Idempotency-Key' => $key])->assertCreated()
            ->assertJsonPath('data.ma_nguoi_dung', (string) $this->owner->getKey())
            ->assertJsonPath('data.trang_thai_don_hang', DonHang::CHO_THANH_TOAN)
            ->assertJsonPath('data.dong.0.ma_bien_the', (string) $variant->getKey())
            ->json('data.ma_don_hang');
        $order = $this->owner->orders()->findOrFail($id);
        $this->assertSame($key, $order->khoa_yeu_cau_dat_hang);

        return $order;
    }

    private function assertOrderHidden(TestResponse $response): void
    {
        $response->assertNotFound()->assertJsonPath('code', 'KHONG_TIM_THAY')
            ->assertJsonMissingPath('data')->assertJsonMissingPath('don_hang')
            ->assertDontSee($this->order->ma_hien_thi_don_hang)
            ->assertDontSee($this->order->khoa_yeu_cau_dat_hang);
        $this->assertAuthenticatedAs($this->other, 'sanctum');
        $this->assertSame($this->order->getAttributes(), $this->order->fresh()->getAttributes());
    }

    public function test_other_customer_cannot_list_read_cancel_reorder_or_look_up_the_order(): void
    {
        $lookup = ['khoa_yeu_cau_dat_hang' => $this->order->khoa_yeu_cau_dat_hang];
        $detail = $this->getJson($this->url)->assertOk()->assertJsonCount(1, 'data.dong')->json('data');
        $this->postJson(self::ORDERS.'/lookup', $lookup)->assertOk()->assertJsonPath('data', $detail);

        $this->asCustomer($this->other);
        $this->getJson(self::ORDERS)->assertOk()->assertJsonPath('total', 0)->assertJsonPath('data', []);
        $this->assertOrderHidden($this->getJson($this->url));
        $this->assertOrderHidden($this->postJson($this->url.'/cancel', ['ly_do_huy' => 'Đổi ý']));
        $this->assertOrderHidden($this->postJson($this->url.'/reorder'));
        $this->assertOrderHidden($this->postJson(self::ORDERS.'/lookup', $lookup));

        $this->assertDatabaseMissing('gio_hang', ['ma_nguoi_dung' => $this->other->getKey()]);
        $this->assertDatabaseHas('bien_the_san_pham', [
            'ma_bien_the' => $detail['dong'][0]['ma_bien_the'], 'so_luong_ton' => 4,
        ]);
        $this->asCustomer($this->owner);
        $this->getJson($this->url)->assertOk()->assertJsonPath('data', $detail);
    }

    public function test_other_customer_cannot_read_payments_or_create_or_reuse_checkout(): void
    {
        $checkout = $this->url.'/checkout-session';
        $payments = $this->url.'/payments';
        $this->asCustomer($this->other);
        $this->assertOrderHidden($this->postJson($checkout, ['khoa_yeu_cau' => (string) Str::uuid()]));
        $this->assertFalse($this->order->thanhToan()->exists());
        $this->assertSame(0, $this->stripe->soLanGoi);

        $this->asCustomer($this->owner);
        $key = (string) Str::uuid();
        $this->postJson($checkout, ['khoa_yeu_cau' => $key])->assertCreated();
        $payment = $this->order->thanhToan()->sole();
        $this->assertSame($key, $payment->khoa_yeu_cau);
        $this->assertNotEmpty($payment->ma_phien_stripe);
        $this->getJson($payments)->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.ma_thanh_toan', (string) $payment->getKey());
        $calls = $this->stripe->soLanGoi;

        $this->asCustomer($this->other);
        $this->assertOrderHidden($this->getJson($payments)->assertDontSee($payment->ma_phien_stripe));
        foreach ([$key, (string) Str::uuid()] as $attempt) {
            $this->assertOrderHidden($this->postJson($checkout, ['khoa_yeu_cau' => $attempt])
                ->assertDontSee($payment->ma_phien_stripe));
        }
        $this->assertSame($payment->getAttributes(), $this->order->thanhToan()->sole()->getAttributes());
        $this->assertSame($calls, $this->stripe->soLanGoi);
    }
}
