<?php

namespace Tests\Feature;

use App\Jobs\SendMailEvent;
use App\Models\DonHang;
use App\Models\ThanhToan;
use App\Models\User;
use App\Models\YeuCauHoanTien;
use App\Services\ThanhToan\DoiSoatService;
use App\Services\ThanhToan\Stripe\CongStripe;
use App\Services\ThanhToan\Stripe\CongStripeThat;
use Database\Seeders\ShopCatalogSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CartDatabaseTestCase;
use Tests\Support\DungDuLieuThanhToan;

class CheckoutOrderTest extends CartDatabaseTestCase
{
    use DatabaseTransactions;
    use DungDuLieuThanhToan;

    private const ORDERS = '/api/v1/orders';

    private const QUOTE = '/api/v1/checkout/quote';

    public function test_cart_order_snapshots_prices_removes_only_purchased_lines_and_replays_after_cart_removal(): void
    {
        $customer = User::factory()->create();
        $category = $this->category();
        $sku = $this->sku($category, stock: 2);
        $other = $this->sku($category);
        Sanctum::actingAs($customer->refresh(), ['cart', 'orders']);
        $selected = $this->addCartLine($sku['ma_bien_the']);
        $remaining = $this->addCartLine($other['ma_bien_the'], selected: false);
        $input = [
            'nguon' => 'gio_hang',
            'ma_dia_chi' => $this->shippingAddress($customer),
            'dong' => [['ma_chi_tiet_gio_hang' => $selected, 'so_luong' => 1]],
        ];
        $input['ma_bao_gia'] = $this->postJson(self::QUOTE, $input)
            ->assertOk()->assertJsonPath('data.tong_tien', 6_430_000)->json('data.ma_bao_gia');
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong_ton' => 2]);

        $headers = ['Idempotency-Key' => 'original-intention'];
        $order = $this->postJson(self::ORDERS, $input, $headers)->assertCreated()->json('data');
        $this->assertSame(6_400_000, $order['dong'][0]['don_gia_luc_mua']);
        $this->assertDatabaseMissing('chi_tiet_gio_hang', ['ma_chi_tiet_gio_hang' => $selected]);
        $this->assertDatabaseHas('chi_tiet_gio_hang', ['ma_chi_tiet_gio_hang' => $remaining]);

        $this->postJson(self::ORDERS, $input, $headers)->assertOk()->assertJsonPath('data.ma_don_hang', $order['ma_don_hang']);
        $this->postJson(self::ORDERS, $input + ['ghi_chu' => 'Đổi nội dung'], $headers)
            ->assertConflict()->assertJsonPath('code', 'KHOA_TRUNG_NOI_DUNG_KHAC');
        $this->postJson(self::ORDERS.'/lookup', ['khoa_yeu_cau_dat_hang' => 'original-intention'])
            ->assertOk()->assertJsonPath('data.ma_don_hang', $order['ma_don_hang']);
        Sanctum::actingAs(User::factory()->create()->refresh(), ['orders']);
        $this->postJson(self::ORDERS.'/lookup', ['khoa_yeu_cau_dat_hang' => 'original-intention'])->assertNotFound();
        Sanctum::actingAs($customer->refresh(), ['cart', 'orders']);
        $this->postJson(self::ORDERS, $input, ['Idempotency-Key' => 'new-intention'])
            ->assertConflict()->assertJsonPath('code', 'BAO_GIA_HET_HAN');
        DB::table('san_pham')->where('ma_san_pham', $sku['ma_san_pham'])->update(['ten_san_pham' => 'Tên mới']);
        $this->getJson(self::ORDERS.'/'.$order['ma_hien_thi_don_hang'])
            ->assertOk()->assertJsonPath('data.dong.0.ten_san_pham_luc_mua', 'Đi Học 01');
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong_ton' => 1]);
        $this->assertSame(1, DB::table('lich_su_ton_kho')->where('ma_don_hang', $order['ma_don_hang'])->count());
    }

    public function test_one_unavailable_line_preserves_the_whole_cart_and_other_stock(): void
    {
        $customer = User::factory()->create();
        $category = $this->category();
        $first = $this->sku($category, stock: 1);
        $second = $this->sku($category, stock: 1);
        Sanctum::actingAs($customer->refresh(), ['cart', 'orders']);
        $lines = array_map(fn (array $sku) => [
            'ma_chi_tiet_gio_hang' => $this->addCartLine($sku['ma_bien_the']),
            'so_luong' => 1,
        ], [$first, $second]);
        $input = ['nguon' => 'gio_hang', 'ma_dia_chi' => $this->shippingAddress($customer), 'dong' => $lines];
        $input['ma_bao_gia'] = $this->postJson(self::QUOTE, $input)->assertOk()->json('data.ma_bao_gia');
        DB::table('bien_the_san_pham')->where('ma_bien_the', $second['ma_bien_the'])->update(['so_luong_ton' => 0]);

        $this->postJson(self::ORDERS, $input, ['Idempotency-Key' => 'out-of-stock'])
            ->assertConflict()->assertJsonPath('code', 'HET_HANG');
        $this->assertDatabaseMissing('don_hang', ['ma_nguoi_dung' => $customer->getKey()]);
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => $first['ma_bien_the'], 'so_luong_ton' => 1]);
        $this->assertSame(2, $customer->cart()->sole()->items()->count());
        $this->assertDatabaseMissing('lich_su_ton_kho', ['ma_bien_the' => $first['ma_bien_the']]);
    }

    public function test_buy_now_requires_current_price_and_keeps_the_cart(): void
    {
        $customer = User::factory()->create();
        $sku = $this->sku($this->category());
        Sanctum::actingAs($customer->refresh(), ['cart', 'orders']);
        $line = $this->addCartLine($sku['ma_bien_the']);
        $input = $this->buyNow($customer, $sku['ma_bien_the']);
        DB::table('bien_the_san_pham')->where('ma_bien_the', $sku['ma_bien_the'])->update(['gia_ban' => 6_500_000]);
        $this->postJson(self::ORDERS, $input, ['Idempotency-Key' => 'price-changed'])
            ->assertConflict()->assertJsonPath('code', 'GIA_DA_DOI');
        unset($input['ma_bao_gia']);
        $input['ma_bao_gia'] = $this->postJson(self::QUOTE, $input)->assertOk()->json('data.ma_bao_gia');
        $order = $this->postJson(self::ORDERS, $input, ['Idempotency-Key' => 'fresh-price'])->assertCreated()
            ->assertJsonPath('data.tong_tien', 6_530_000)->json('data');
        $this->assertDatabaseHas('chi_tiet_gio_hang', ['ma_chi_tiet_gio_hang' => $line, 'so_luong' => 1]);

        DB::table('bien_the_san_pham')->where('ma_bien_the', $sku['ma_bien_the'])->update(['gia_ban' => 6_600_000]);
        $this->postJson(self::ORDERS.'/'.$order['ma_hien_thi_don_hang'].'/reorder')
            ->assertOk()->assertJsonPath('data.dong.0.so_luong', 2)->assertJsonPath('data.dong.0.gia_ban', 6_600_000);
    }

    public function test_seeded_bike_requires_a_new_quote_when_address_quantity_or_expiry_changes(): void
    {
        $this->seed(ShopCatalogSeeder::class);
        $buyer = User::factory()->create()->refresh();
        $sku = DB::table('bien_the_san_pham')->where('ma_sku', 'GES3-A-M')->firstOrFail();
        Sanctum::actingAs($buyer, ['orders']);
        $input = [
            'nguon' => 'mua_ngay',
            'ma_dia_chi' => $this->shippingAddress($buyer),
            'dong' => [['ma_bien_the' => (string) $sku->ma_bien_the, 'so_luong' => 1]],
        ];
        $quote = $this->postJson(self::QUOTE, $input)->assertOk()
            ->assertJsonPath('data.tam_tinh', 8_490_000)
            ->assertJsonPath('data.phi_van_chuyen', 30_000)
            ->assertJsonPath('data.tong_tien', 8_520_000)->json('data');
        $input['ma_bao_gia'] = $quote['ma_bao_gia'];
        $headers = ['Idempotency-Key' => 'escape-quote-changes'];
        $changed = array_replace($input, ['ma_dia_chi' => $this->shippingAddress($buyer)]);
        $this->postJson(self::ORDERS, $changed, $headers)->assertConflict()->assertJsonPath('code', 'BAO_GIA_KHONG_KHOP');
        $changed['dong'][0]['so_luong'] = 2;
        $this->postJson(self::ORDERS, array_replace($input, ['dong' => $changed['dong']]), $headers)
            ->assertConflict()->assertJsonPath('code', 'BAO_GIA_KHONG_KHOP');

        $this->travel((int) config('orders.quote_minutes') + 1)->minutes();
        $this->postJson(self::ORDERS, $input, $headers)->assertConflict()->assertJsonPath('code', 'BAO_GIA_HET_HAN');
        $this->assertDatabaseMissing('don_hang', ['ma_nguoi_dung' => $buyer->getKey()]);
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => $sku->ma_bien_the, 'so_luong_ton' => $sku->so_luong_ton]);

        unset($changed['ma_bao_gia']);
        $changed['ma_bao_gia'] = $this->postJson(self::QUOTE, $changed)->assertOk()
            ->assertJsonPath('data.tong_tien', 17_010_000)->json('data.ma_bao_gia');
        $this->postJson(self::ORDERS, $changed, $headers)->assertCreated()->assertJsonPath('data.dong.0.so_luong', 2);
    }

    public function test_failed_stock_history_write_rolls_back_order_stock_and_quote_consumption(): void
    {
        $customer = User::factory()->create();
        $category = $this->category();
        $skus = [$this->sku($category, stock: 1), $this->sku($category, stock: 1)];
        Sanctum::actingAs($customer->refresh(), ['cart', 'orders']);
        $input = [
            'nguon' => 'gio_hang',
            'ma_dia_chi' => $this->shippingAddress($customer),
            'dong' => array_map(fn (array $sku) => [
                'ma_chi_tiet_gio_hang' => $this->addCartLine($sku['ma_bien_the']),
                'so_luong' => 1,
            ], $skus),
        ];
        $input['ma_bao_gia'] = $this->postJson(self::QUOTE, $input)->assertOk()->json('data.ma_bao_gia');
        $headers = ['Idempotency-Key' => 'retry-after-rollback'];
        $writes = 0;
        DB::connection()->beforeExecuting(function (string $sql) use (&$writes): void {
            if (str_starts_with($sql, 'insert into `lich_su_ton_kho`') && ++$writes === 2) {
                throw new \RuntimeException('Simulated stock history write failure.');
            }
        });

        config(['app.debug' => true]);
        $this->postJson(self::ORDERS, $input, $headers)->assertServerError()
            ->assertJsonPath('code', 'LOI_HE_THONG')->assertJsonMissingPath('trace');
        $this->assertSame(2, $writes);
        $this->assertDatabaseMissing('don_hang', ['ma_nguoi_dung' => $customer->getKey()]);
        foreach ($skus as $sku) {
            $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong_ton' => 1]);
            $this->assertDatabaseMissing('lich_su_ton_kho', ['ma_bien_the' => $sku['ma_bien_the']]);
        }
        $this->assertSame(2, $customer->cart()->sole()->items()->count());
        $this->assertDatabaseHas('bao_gia_dat_hang', ['ma_bao_gia' => $input['ma_bao_gia'], 'da_su_dung' => null]);
        $this->postJson(self::ORDERS, $input, $headers)->assertCreated();
    }

    public function test_customer_ownership_admin_transition_and_single_inventory_release(): void
    {
        Queue::fake([SendMailEvent::class]);
        $buyer = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->create(['vai_tro' => 'admin']);
        $sku = $this->sku($this->category(), stock: 1);
        Sanctum::actingAs($buyer->refresh(), ['orders']);
        $order = $this->createOrder($buyer, $sku['ma_bien_the']);
        $url = self::ORDERS.'/'.$order['ma_hien_thi_don_hang'];
        $adminUrl = '/api/v1/admin/orders/'.$order['ma_hien_thi_don_hang'].'/transition';
        Sanctum::actingAs($other->refresh(), ['orders']);
        $this->getJson($url)->assertNotFound();
        $this->postJson($url.'/cancel', ['ly_do_huy' => 'Thử hủy'])->assertNotFound();
        $this->getJson(self::ORDERS)->assertJsonCount(0, 'data');
        Sanctum::actingAs($buyer->refresh(), ['cart']);
        $this->getJson($url)->assertForbidden();
        Sanctum::actingAs($admin->refresh(), ['orders:admin']);
        $this->getJson('/api/v1/admin/orders?trang_thai_thanh_toan=chua_thanh_toan&ma_nguoi_dung='.$buyer->getKey())
            ->assertOk()->assertJsonPath('data.0.ma_don_hang', $order['ma_don_hang'])
            ->assertJsonPath('data.0.ten_nguoi_nhan', 'Khách thử')
            ->assertJsonPath('data.0.trang_thai_thanh_toan', 'chua_thanh_toan');
        $this->postJson($adminUrl, ['trang_thai_don_hang' => DonHang::DANG_GIAO])->assertConflict()->assertJsonPath('code', 'SAI_TRANG_THAI');
        Sanctum::actingAs($buyer->refresh(), ['orders']);
        foreach ([1, 2] as $attempt) {
            $this->postJson($url.'/cancel', ['ly_do_huy' => 'Khách đổi ý'])->assertOk()
                ->assertJsonPath('data.trang_thai_don_hang', DonHang::DA_HUY)->assertJsonCount(2, 'data.lich_su');
        }
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong_ton' => 1]);
        $this->assertSame(1, DB::table('lich_su_ton_kho')->where('ma_don_hang', $order['ma_don_hang'])->where('loai_bien_dong', 'tra_hang')->count());
        $this->assertSame(1, $this->orderMailCount($buyer, $order['ma_don_hang'], DonHang::DA_HUY));
    }

    public function test_missing_stripe_key_does_not_block_cancellation_or_expiration(): void
    {
        Queue::fake([SendMailEvent::class]);
        $this->app->instance(CongStripe::class, new CongStripeThat(null));
        $buyer = User::factory()->create()->refresh();
        Sanctum::actingAs($buyer, ['orders']);
        $sku = $this->sku($this->category(), stock: 2);
        $manual = $this->createOrder($buyer, $sku['ma_bien_the']);
        $automatic = $this->createOrder($buyer, $sku['ma_bien_the']);

        foreach ([$manual, $automatic] as $order) {
            $this->postJson(self::ORDERS.'/'.$order['ma_hien_thi_don_hang'].'/checkout-session', [
                'khoa_yeu_cau' => (string) Str::uuid(),
            ])->assertStatus(503)->assertJsonPath('code', 'STRIPE_CHUA_SAN_SANG')->assertDontSee('STRIPE_SECRET');
            $this->assertDatabaseMissing('thanh_toan', ['ma_don_hang' => $order['ma_don_hang']]);
        }
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong_ton' => 0]);

        $url = self::ORDERS.'/'.$manual['ma_hien_thi_don_hang'].'/cancel';
        $this->postJson($url, ['ly_do_huy' => 'Đổi ý'])->assertOk();
        $this->postJson($url, ['ly_do_huy' => 'Đổi ý'])->assertOk();
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong_ton' => 1]);
        $this->travel(65)->minutes();
        $this->artisan('don-hang:het-han')->assertSuccessful();
        $this->artisan('don-hang:het-han')->assertSuccessful();

        foreach ([$manual, $automatic] as $order) {
            $id = $order['ma_don_hang'];
            $this->assertDatabaseHas('don_hang', ['ma_don_hang' => $id, 'trang_thai_don_hang' => DonHang::DA_HUY]);
            $this->assertSame(1, DB::table('lich_su_ton_kho')->where('ma_don_hang', $id)->where('loai_bien_dong', 'tra_hang')->count());
            $this->assertSame(1, $this->orderMailCount($buyer, $id, DonHang::DA_HUY));
        }
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong_ton' => 2]);
    }

    public function test_lost_stripe_reply_keeps_stock_until_the_same_session_can_be_closed(): void
    {
        $this->setUpThanhToan();
        $buyer = User::factory()->create()->refresh();
        Sanctum::actingAs($buyer, ['orders']);
        $sku = $this->sku($this->category(), stock: 1);
        $order = $this->createOrder($buyer, $sku['ma_bien_the']);
        $url = self::ORDERS.'/'.$order['ma_hien_thi_don_hang'];
        $this->stripe->matPhanHoiLanToi = true;
        $this->postJson($url.'/checkout-session', ['khoa_yeu_cau' => 'lost-response'])->assertStatus(202);
        $payment = ThanhToan::query()->where('ma_don_hang', $order['ma_don_hang'])->sole();
        $this->assertNull($payment->ma_phien_stripe);

        // Sau khi Stripe đã tạo phiên, máy chủ mất cấu hình trước khi nhận lại mã.
        $this->app->instance(CongStripe::class, new CongStripeThat(''));
        $this->postJson($url.'/cancel', ['ly_do_huy' => 'Đổi ý'])
            ->assertConflict()->assertJsonPath('code', 'THANH_TOAN_CHUA_RO');
        $this->travel(65)->minutes();
        $this->artisan('don-hang:het-han')->assertSuccessful();
        $this->assertTrue($payment->refresh()->dangMo());
        $this->assertSame('chua_ro', $payment->trang_thai_doi_soat);
        $this->assertDatabaseHas('don_hang', ['ma_don_hang' => $order['ma_don_hang'], 'trang_thai_don_hang' => DonHang::CHO_THANH_TOAN]);
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong_ton' => 0]);

        $this->app->instance(CongStripe::class, $this->stripe);
        $this->artisan('don-hang:het-han')->assertSuccessful();
        $this->assertSame(1, $this->stripe->soLanTaoPhienThat);
        $this->assertSame(ThanhToan::HET_HAN, $payment->refresh()->trang_thai_thanh_toan);
        $this->assertSame('khop', $payment->trang_thai_doi_soat);
        $this->assertSame(array_key_first($this->stripe->phien), $payment->ma_phien_stripe);
        $this->assertDatabaseHas('don_hang', ['ma_don_hang' => $order['ma_don_hang'], 'trang_thai_don_hang' => DonHang::DA_HUY]);
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong_ton' => 1]);
    }

    public function test_restoring_stripe_access_after_payment_does_not_expire_a_paid_order(): void
    {
        $this->setUpThanhToan();
        $buyer = User::factory()->create()->refresh();
        Sanctum::actingAs($buyer, ['orders']);
        $sku = $this->sku($this->category(), stock: 1);
        $order = $this->createOrder($buyer, $sku['ma_bien_the']);
        $model = DonHang::query()->findOrFail($order['ma_don_hang']);
        $payment = $this->thanhToanMoi($buyer, $model);
        $this->stripe->traTien($payment->ma_phien_stripe);
        $this->app->instance(CongStripe::class, new CongStripeThat(null));
        $this->travel(65)->minutes();
        $this->artisan('don-hang:het-han')->assertSuccessful();
        $this->assertSame(DonHang::CHO_THANH_TOAN, $model->refresh()->trang_thai_don_hang);

        $this->app->instance(CongStripe::class, $this->stripe);
        $this->artisan('don-hang:het-han')->assertSuccessful();
        $this->assertSame(DonHang::CHO_XAC_NHAN, $model->refresh()->trang_thai_don_hang);
        $this->assertSame(ThanhToan::DA_THANH_TOAN, $payment->refresh()->trang_thai_thanh_toan);
        $this->assertTrue($payment->la_giao_dich_chot);
        $this->assertDatabaseMissing('lich_su_ton_kho', ['ma_don_hang' => $model->getKey(), 'loai_bien_dong' => 'tra_hang']);
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong_ton' => 0]);
    }

    public function test_expiration_reconciles_paid_open_and_uncertain_stripe_sessions(): void
    {
        $this->setUpThanhToan();
        $buyer = User::factory()->create();
        $sku = $this->sku($this->category(), stock: 4);
        Sanctum::actingAs($buyer->refresh(), ['orders']);
        $expired = $this->createOrder($buyer, $sku['ma_bien_the']);
        $paid = $this->createOrder($buyer, $sku['ma_bien_the']);
        $unknown = $this->createOrder($buyer, $sku['ma_bien_the']);
        $fresh = $this->createOrder($buyer, $sku['ma_bien_the']);
        $expiredModel = DonHang::query()->findOrFail($expired['ma_don_hang']);
        $paidModel = DonHang::query()->findOrFail($paid['ma_don_hang']);
        $unknownModel = DonHang::query()->findOrFail($unknown['ma_don_hang']);
        $this->thanhToanMoi($buyer, $expiredModel);
        $paidPayment = $this->thanhToanMoi($buyer, $paidModel);
        $this->thanhToanMoi($buyer, $unknownModel);
        $this->stripe->traTien($paidPayment->ma_phien_stripe);
        foreach ([$expiredModel, $paidModel, $unknownModel] as $model) {
            $model->ngay_dat = now()->subHours(2);
            $model->han_thanh_toan = now()->subHour();
            $model->save();
        }
        $this->stripe->loiLanToi = 'ket_noi';
        $this->artisan('don-hang:het-han')->assertSuccessful();
        $this->assertSame(DonHang::CHO_THANH_TOAN, $expiredModel->refresh()->trang_thai_don_hang);
        $this->assertSame(DonHang::CHO_XAC_NHAN, $paidModel->refresh()->trang_thai_don_hang);
        $this->assertSame(DonHang::DA_HUY, $unknownModel->refresh()->trang_thai_don_hang);
        $this->artisan('don-hang:het-han')->assertSuccessful();
        $this->assertSame(DonHang::DA_HUY, $expiredModel->refresh()->trang_thai_don_hang);
        $this->assertSame(DonHang::CHO_THANH_TOAN, DonHang::findOrFail($fresh['ma_don_hang'])->trang_thai_don_hang);
        $this->assertDatabaseMissing('lich_su_ton_kho', ['ma_don_hang' => $fresh['ma_don_hang'], 'loai_bien_dong' => 'tra_hang']);

        Sanctum::actingAs($buyer->refresh(), ['orders']);
        $this->postJson(self::ORDERS.'/'.$paid['ma_hien_thi_don_hang'].'/cancel', ['ly_do_huy' => 'Đổi ý'])
            ->assertOk()->assertJsonPath('data.trang_thai_don_hang', DonHang::DA_HUY);
        $this->assertDatabaseHas('yeu_cau_hoan_tien', [
            'ma_thanh_toan' => $paidPayment->getKey(),
            'trang_thai_hoan' => YeuCauHoanTien::CHO_GUI,
            'nguon_yeu_cau' => 'huy_don',
        ]);
        $this->assertSame(0, $this->stripe->soLanTaoHoanThat);
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong_ton' => 3]);
    }

    public function test_repeat_late_webhook_after_expiration_does_not_reopen_the_order_or_reserve_stock_again(): void
    {
        $this->setUpThanhToan();
        $buyer = User::factory()->create();
        $sku = $this->sku($this->category(), stock: 1);
        Sanctum::actingAs($buyer->refresh(), ['orders']);
        $order = $this->createOrder($buyer, $sku['ma_bien_the']);
        $model = DonHang::query()->findOrFail($order['ma_don_hang']);
        $payment = $this->thanhToanMoi($buyer, $model);
        $model->ngay_dat = now()->subHours(2);
        $model->han_thanh_toan = now()->subHour();
        $model->save();
        $this->artisan('don-hang:het-han')->assertSuccessful();
        $event = $this->suKien('checkout.session.completed', $this->stripe->traTien($payment->ma_phien_stripe));
        $this->guiWebhook($event)->assertOk();
        $this->guiWebhook($event)->assertOk();

        $this->assertSame(DonHang::DA_HUY, $model->refresh()->trang_thai_don_hang);
        $this->assertFalse($payment->refresh()->la_giao_dich_chot);
        $this->assertSame('lech', $payment->trang_thai_doi_soat);
        $this->assertSame(1, DB::table('canh_bao_doi_soat')->where('ma_thanh_toan', $payment->getKey())
            ->where('loai_canh_bao', 'tien_den_muon')->count());
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong_ton' => 1]);
        $this->assertSame(2, DB::table('lich_su_ton_kho')->where('ma_don_hang', $model->getKey())->count());
        $this->assertSame(1, $this->orderMailCount($buyer, $model->getKey(), DonHang::DA_HUY));
    }

    public function test_repeat_late_webhook_after_manual_cancellation_does_not_reopen_the_order_or_double_release_stock(): void
    {
        Queue::fake([SendMailEvent::class]);
        $this->setUpThanhToan();
        $buyer = User::factory()->create()->refresh();
        $sku = $this->sku($this->category(), stock: 1);
        Sanctum::actingAs($buyer, ['orders']);
        $order = $this->createOrder($buyer, $sku['ma_bien_the']);
        $model = DonHang::query()->findOrFail($order['ma_don_hang']);
        $payment = $this->thanhToanMoi($buyer, $model);

        $cancelUrl = self::ORDERS.'/'.$order['ma_hien_thi_don_hang'].'/cancel';
        $this->postJson($cancelUrl, ['ly_do_huy' => 'Khách đổi ý'])->assertOk()
            ->assertJsonPath('data.trang_thai_don_hang', DonHang::DA_HUY);
        $this->postJson($cancelUrl, ['ly_do_huy' => 'Khách đổi ý'])->assertOk()
            ->assertJsonPath('data.trang_thai_don_hang', DonHang::DA_HUY);

        $event = $this->suKien('checkout.session.completed', $this->stripe->traTien($payment->ma_phien_stripe));
        $this->guiWebhook($event)->assertOk();
        $this->guiWebhook($event)->assertOk();

        $this->assertSame(DonHang::DA_HUY, $model->refresh()->trang_thai_don_hang);
        $this->assertFalse($payment->refresh()->la_giao_dich_chot);
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong_ton' => 1]);
        $this->assertSame(1, DB::table('lich_su_ton_kho')->where('ma_don_hang', $model->getKey())->where('loai_bien_dong', 'giu_hang')->count());
        $this->assertSame(1, DB::table('lich_su_ton_kho')->where('ma_don_hang', $model->getKey())->where('loai_bien_dong', 'tra_hang')->count());
        $this->assertOrderMailMatchesHistory($buyer, $model, DonHang::DA_HUY);
    }

    public function test_webhook_committed_during_expiration_reconciliation_keeps_the_order_and_stock(): void
    {
        $this->setUpThanhToan();
        $buyer = User::factory()->create();
        $sku = $this->sku($this->category(), stock: 1);
        Sanctum::actingAs($buyer->refresh(), ['orders']);
        $order = $this->createOrder($buyer, $sku['ma_bien_the']);
        $model = DonHang::query()->findOrFail($order['ma_don_hang']);
        $payment = $this->thanhToanMoi($buyer, $model);
        $model->ngay_dat = now()->subHours(2);
        $model->han_thanh_toan = now()->subHour();
        $model->save();

        $this->mock(DoiSoatService::class)->shouldReceive('doiSoatTruocHuy')->once()
            ->with((int) $model->getKey())->andReturnUsing(function () use ($payment) {
                $event = $this->suKien('checkout.session.completed', $this->stripe->traTien($payment->ma_phien_stripe));
                $this->guiWebhook($event)->assertOk();
                $this->guiWebhook($event)->assertOk();

                return ['co_the_huy' => false, 'da_thu' => [(string) $payment->getKey()], 'chua_ro' => []];
            });

        $this->artisan('don-hang:het-han')->assertSuccessful();
        $this->assertSame(DonHang::CHO_XAC_NHAN, $model->refresh()->trang_thai_don_hang);
        $this->assertTrue($payment->refresh()->la_giao_dich_chot);
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong_ton' => 0]);
        $this->assertDatabaseMissing('lich_su_ton_kho', ['ma_don_hang' => $model->getKey(), 'loai_bien_dong' => 'tra_hang']);
        $this->assertSame(0, $this->orderMailCount($buyer, $model->getKey(), DonHang::DA_HUY));
    }

    public function test_admin_can_confirm_ship_and_deliver_a_paid_order_in_sequence(): void
    {
        $this->setUpThanhToan();
        $buyer = User::factory()->create();
        $admin = User::factory()->create(['vai_tro' => 'admin']);
        $otherAdmin = User::factory()->create(['vai_tro' => 'admin']);
        $sku = $this->sku($this->category(), stock: 1);
        Sanctum::actingAs($buyer->refresh(), ['orders']);
        $order = $this->createOrder($buyer, $sku['ma_bien_the']);
        $model = DonHang::query()->findOrFail($order['ma_don_hang']);
        $payment = $this->thanhToanMoi($buyer, $model);
        $this->guiWebhook($this->suKien('checkout.session.completed', $this->stripe->traTien($payment->ma_phien_stripe)))->assertOk();

        $url = '/api/v1/admin/orders/'.$order['ma_hien_thi_don_hang'].'/transition';
        $this->postJson($url, ['trang_thai_don_hang' => DonHang::DA_XAC_NHAN])->assertForbidden();
        Sanctum::actingAs($admin->refresh(), ['orders:admin']);
        $this->postJson($url, ['trang_thai_don_hang' => DonHang::DA_GIAO])
            ->assertConflict()->assertJsonPath('code', 'SAI_TRANG_THAI');
        foreach ([DonHang::DA_XAC_NHAN, DonHang::DANG_GIAO, DonHang::DA_GIAO] as $target) {
            $this->postJson($url, ['trang_thai_don_hang' => $target])->assertOk()->assertJsonPath('data.trang_thai_don_hang', $target);
            Sanctum::actingAs($otherAdmin->refresh(), ['orders:admin']);
            $this->postJson($url, ['trang_thai_don_hang' => $target])->assertOk()->assertJsonPath('data.trang_thai_don_hang', $target);
            if ($target !== DonHang::DA_XAC_NHAN) {
                $this->postJson($url, ['trang_thai_don_hang' => DonHang::DA_XAC_NHAN])
                    ->assertConflict()->assertJsonPath('code', 'SAI_TRANG_THAI');
            }
            Sanctum::actingAs($admin->refresh(), ['orders:admin']);
            $this->assertOrderMailMatchesHistory($buyer, $model, $target);
            $this->assertDatabaseHas('lich_su_trang_thai_don_hang', [
                'ma_don_hang' => $model->getKey(),
                'trang_thai_moi' => $target,
                'ma_nguoi_thuc_hien' => $admin->getKey(),
            ]);
            if ($target === DonHang::DANG_GIAO) {
                $this->assertNull($model->fresh()->ngay_giao_hang);
            }
            if ($target === DonHang::DA_GIAO) {
                $this->assertNotNull($model->fresh()->ngay_giao_hang);
            }
        }
        $this->postJson($url, ['trang_thai_don_hang' => DonHang::DA_HUY, 'ly_do_huy' => 'Đã giao'])
            ->assertConflict()->assertJsonPath('code', 'SAI_TRANG_THAI');
        $this->assertSame(5, DB::table('lich_su_trang_thai_don_hang')->where('ma_don_hang', $model->getKey())->count());
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong_ton' => 0]);
    }

    private function assertOrderMailMatchesHistory(User $recipient, DonHang $order, string $status): void
    {
        $history = DB::table('lich_su_trang_thai_don_hang')->where('ma_don_hang', $order->getKey())
            ->where('trang_thai_moi', $status)->pluck('ma_lich_su');
        $events = DB::table('su_kien_gui_mail')->where('ma_nguoi_nhan', $recipient->getKey())
            ->where('loai_su_kien', $status)->where('du_lieu_an_toan->ma_don_hang', (int) $order->getKey())->pluck('ma_su_kien');

        $this->assertCount(1, $history);
        $this->assertSame(['don-hang:'.$history->first()], $events->all());
    }

    private function orderMailCount(User $recipient, int|string $orderId, string $status): int
    {
        return DB::table('su_kien_gui_mail')->where('ma_nguoi_nhan', $recipient->getKey())
            ->where('loai_su_kien', $status)->where('du_lieu_an_toan->ma_don_hang', (int) $orderId)->count();
    }

    private function buyNow(User $user, string $variant): array
    {
        $input = [
            'nguon' => 'mua_ngay',
            'ma_dia_chi' => $this->shippingAddress($user),
            'dong' => [['ma_bien_the' => $variant, 'so_luong' => 1]],
        ];

        return $input + ['ma_bao_gia' => $this->postJson(self::QUOTE, $input)->assertOk()->json('data.ma_bao_gia')];
    }

    private function createOrder(User $user, string $variant): array
    {
        return $this->postJson(self::ORDERS, $this->buyNow($user, $variant), ['Idempotency-Key' => (string) Str::uuid()])
            ->assertCreated()->json('data');
    }

    private function addCartLine(string $variant, bool $selected = true): string
    {
        $cart = $this->postJson(self::CART.'/items', ['ma_bien_the' => $variant, 'so_luong' => 1])->assertCreated()->json('data.dong');
        $line = collect($cart)->firstWhere('ma_bien_the', $variant);
        if ($selected) {
            $this->patchJson(self::CART.'/items/'.$line['ma_chi_tiet_gio_hang'].'/selection', [
                'da_chon' => true,
                'gia_da_xem' => $line['gia_ban'],
            ])->assertOk();
        }

        return $line['ma_chi_tiet_gio_hang'];
    }
}
