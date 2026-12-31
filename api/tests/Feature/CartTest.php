<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Cart\CartService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Support\CartDatabaseTestCase;

class CartTest extends CartDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::rollBack());
    }

    public function test_views_empty_cart_and_summary_without_creating_a_cart(): void
    {
        $user = User::factory()->create();
        $this->actingAsCustomer($user)->getJson(self::CART)
            ->assertOk()
            ->assertJsonPath('data.ma_gio_hang', null)
            ->assertJsonPath('data.dong', [])
            ->assertJsonPath('data.tong_hop.tong_tien', 0);

        $this->getJson(self::CART.'/summary')->assertExactJson(['data' => [
            'so_dong' => 0,
            'tong_so_luong' => 0,
            'tong_tien' => 0,
            'so_dong_da_chon' => 0,
            'so_luong_da_chon' => 0,
            'tong_tien_da_chon' => 0,
        ]]);
        $this->postJson(self::CART.'/validate')->assertBadRequest()->assertJsonPath('data.co_the_thanh_toan', false);
        $this->assertDatabaseMissing('gio_hang', ['ma_nguoi_dung' => $user->getKey()]);
    }

    public function test_adds_and_merges_a_sku_and_displays_catalog_data(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $sku = $this->sku($this->category(), stock: 4);
        $this->image($sku, null, '/common.webp');
        $this->image($sku, $sku['ma_bien_the'], '/first.webp');
        $this->image($sku, $sku['ma_bien_the'], '/main.webp', true);

        $cart = $this->actingAsCustomer($user)->postJson(self::CART.'/items', [
            'ma_bien_the' => $sku['ma_bien_the'],
            'so_luong' => 2,
            'ma_nguoi_dung' => $other->getKey(),
            'gia_ban' => 1,
            'da_chon' => true,
        ])->assertCreated()->assertJsonPath('data.dong.0.thanh_tien', 12_800_000)->json('data');

        $this->postJson(self::CART.'/items', ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong' => 2])
            ->assertOk()
            ->assertJsonCount(1, 'data.dong')
            ->assertJsonPath('data.dong.0.ma_chi_tiet_gio_hang', $cart['dong'][0]['ma_chi_tiet_gio_hang'])
            ->assertJsonPath('data.dong.0.so_luong', 4);

        $this->getJson(self::CART)->assertOk()->assertJsonFragment([
            'ma_san_pham' => (string) $sku['ma_san_pham'],
            'ma_bien_the' => $sku['ma_bien_the'],
            'ten_san_pham' => 'Đi Học 01',
            'mau_sac' => 'Đen',
            'kich_thuoc_khung' => 'M',
            'kich_thuoc_banh' => '27.5',
            'gia_ban' => 6_400_000,
            'gia_luc_xac_nhan' => 6_400_000,
            'da_chon' => false,
            'duong_dan_anh' => '/main.webp',
            'con_hang' => true,
            'du_ton_kho' => true,
            'trang_thai_ban_san_pham' => true,
            'trang_thai_ban_bien_the' => true,
        ])->assertJsonPath('data.tong_hop.tong_tien', 25_600_000);

        DB::table('hinh_anh_san_pham')->where('ma_bien_the', $sku['ma_bien_the'])->delete();
        $this->getJson(self::CART)->assertJsonPath('data.dong.0.duong_dan_anh', '/common.webp');

        $this->assertDatabaseHas('gio_hang', ['ma_gio_hang' => $cart['ma_gio_hang'], 'ma_nguoi_dung' => $user->getKey()]);
        $this->assertDatabaseMissing('gio_hang', ['ma_nguoi_dung' => $other->getKey()]);
        $this->assertDatabaseHas('chi_tiet_gio_hang', [
            'ma_gio_hang' => $cart['ma_gio_hang'],
            'ma_bien_the' => $sku['ma_bien_the'],
            'so_luong' => 4,
            'da_chon' => false,
            'gia_luc_xac_nhan' => 6_400_000,
        ]);
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong_ton' => 4]);
    }

    public function test_rejects_missing_or_unavailable_skus_without_writing_cart_data(): void
    {
        $user = User::factory()->create();
        $sku = $this->sku($this->category(), stock: 2);
        $this->actingAsCustomer($user)->postJson(self::CART.'/items', ['ma_bien_the' => '18446744073709551615', 'so_luong' => 1])
            ->assertNotFound()->assertJsonPath('code', 'BIEN_THE_KHONG_TIM_THAY');

        $body = ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong' => 3];
        $this->postJson(self::CART.'/items', $body)->assertConflict()->assertJsonPath('code', 'VUOT_TON_KHO');

        DB::table('bien_the_san_pham')->where('ma_bien_the', $sku['ma_bien_the'])->update(['so_luong_ton' => 0]);
        $this->postJson(self::CART.'/items', $body)->assertConflict()->assertJsonPath('code', 'HET_HANG');

        DB::table('bien_the_san_pham')->where('ma_bien_the', $sku['ma_bien_the'])->update(['trang_thai_ban' => false]);
        $this->postJson(self::CART.'/items', $body)->assertConflict()->assertJsonPath('code', 'BIEN_THE_NGUNG_BAN');

        DB::table('san_pham')->where('ma_san_pham', $sku['ma_san_pham'])->update(['trang_thai_ban' => false]);
        $this->postJson(self::CART.'/items', $body)->assertConflict()->assertJsonPath('code', 'SAN_PHAM_NGUNG_BAN');
        $this->assertDatabaseMissing('gio_hang', ['ma_nguoi_dung' => $user->getKey()]);
    }

    public function test_updates_quantity_and_rejects_accumulation_beyond_stock(): void
    {
        $sku = $this->sku($this->category(), stock: 4);
        $this->actingAsCustomer(User::factory()->create());
        $item = $this->addItem($sku['ma_bien_the'], 3);

        $this->postJson(self::CART.'/items', ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong' => 2])->assertConflict();
        $this->patchJson(self::CART.'/items/'.$item, ['so_luong' => 5])->assertConflict();
        $this->assertDatabaseHas('chi_tiet_gio_hang', ['ma_chi_tiet_gio_hang' => $item, 'so_luong' => 3]);

        $this->patchJson(self::CART.'/items/'.$item, ['so_luong' => 4])->assertOk()->assertJsonPath('data.dong.0.thanh_tien', 25_600_000);
        $this->patchJson(self::CART.'/items/'.$item, ['so_luong' => 2])->assertOk()->assertJsonPath('data.tong_hop.tong_tien', 12_800_000);
        $this->assertDatabaseHas('chi_tiet_gio_hang', ['ma_chi_tiet_gio_hang' => $item, 'so_luong' => 2]);
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong_ton' => 4]);
    }

    #[DataProvider('invalidQuantities')]
    public function test_requires_a_positive_json_integer_quantity(mixed $quantity): void
    {
        $sku = $this->sku($this->category());
        $this->actingAsCustomer(User::factory()->create());
        $item = $this->addItem($sku['ma_bien_the']);

        $this->postJson(self::CART.'/items', ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong' => $quantity], options: JSON_PRESERVE_ZERO_FRACTION)
            ->assertUnprocessable()->assertJsonValidationErrors('so_luong');
        $this->patchJson(self::CART.'/items/'.$item, ['so_luong' => $quantity], options: JSON_PRESERVE_ZERO_FRACTION)
            ->assertUnprocessable()->assertJsonPath('code', 'DU_LIEU_KHONG_HOP_LE')->assertJsonValidationErrors('so_luong');
        $this->assertDatabaseHas('chi_tiet_gio_hang', ['ma_chi_tiet_gio_hang' => $item, 'so_luong' => 1]);
    }

    public static function invalidQuantities(): iterable
    {
        yield [0];
        yield [-1];
        yield [1.5];
        yield [1.0];
        yield ['2'];
        yield [true];
        yield [2_147_483_648];
    }

    public function test_scopes_deletion_quantity_and_selection_to_the_current_cart(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $categoryId = $this->category();
        $this->actingAsCustomer($owner);
        $item = $this->addItem($this->sku($categoryId)['ma_bien_the']);
        $this->actingAsCustomer($other);
        $ownItem = $this->addItem($this->sku($categoryId)['ma_bien_the']);

        $this->getJson(self::CART)->assertJsonMissing(['ma_chi_tiet_gio_hang' => $item])->assertJsonCount(1, 'data.dong');
        $this->deleteJson(self::CART.'/items/'.$item)->assertNotFound()->assertJsonPath('code', 'DONG_GIO_KHONG_TIM_THAY');
        $this->patchJson(self::CART.'/items/'.$item, ['so_luong' => 3])->assertNotFound();
        $this->patchJson(self::CART.'/items/'.$item.'/selection', ['da_chon' => true])->assertNotFound();
        $this->assertDatabaseHas('chi_tiet_gio_hang', ['ma_chi_tiet_gio_hang' => $item, 'so_luong' => 1, 'da_chon' => false]);

        $this->deleteJson(self::CART.'/items/'.$ownItem)->assertOk()->assertJsonPath('data.tong_hop.tong_tien', 0);
        $this->assertDatabaseMissing('chi_tiet_gio_hang', ['ma_chi_tiet_gio_hang' => $ownItem]);
    }

    public function test_selects_and_deselects_one_line_and_calculates_both_totals(): void
    {
        $categoryId = $this->category();
        $this->actingAsCustomer(User::factory()->create());
        $item = $this->addItem($this->sku($categoryId, price: 100)['ma_bien_the'], 2);
        $this->addItem($this->sku($categoryId, price: 25)['ma_bien_the'], 3);

        $this->patchJson(self::CART.'/items/'.$item.'/selection', ['da_chon' => 'true'])->assertUnprocessable();
        $this->patchJson(self::CART.'/items/'.$item.'/selection', ['da_chon' => true])
            ->assertOk()->assertJsonPath('data.dong.0.da_chon', true);
        $this->assertDatabaseHas('chi_tiet_gio_hang', ['ma_chi_tiet_gio_hang' => $item, 'da_chon' => true]);

        $this->getJson(self::CART.'/summary')->assertExactJson(['data' => [
            'so_dong' => 2,
            'tong_so_luong' => 5,
            'tong_tien' => 275,
            'so_dong_da_chon' => 1,
            'so_luong_da_chon' => 2,
            'tong_tien_da_chon' => 200,
        ]]);

        $this->patchJson(self::CART.'/items/'.$item.'/selection', ['da_chon' => false])
            ->assertOk()->assertJsonPath('data.tong_hop.tong_tien_da_chon', 0);
        $this->assertDatabaseHas('chi_tiet_gio_hang', ['ma_chi_tiet_gio_hang' => $item, 'da_chon' => false]);
    }

    public function test_bulk_selection_reports_and_deselects_unavailable_items(): void
    {
        $categoryId = $this->category();
        $this->actingAsCustomer(User::factory()->create());
        $available = $this->addItem($this->sku($categoryId, price: 75)['ma_bien_the'], 2);
        $sku = $this->sku($categoryId);
        $unavailable = $this->addItem($sku['ma_bien_the']);
        $this->patchJson(self::CART.'/items/'.$unavailable.'/selection', ['da_chon' => true])->assertOk();
        DB::table('bien_the_san_pham')->where('ma_bien_the', $sku['ma_bien_the'])->update(['so_luong_ton' => 0]);

        $this->patchJson(self::CART.'/selection', ['da_chon' => true])
            ->assertOk()->assertJsonPath('van_de.0.ma_chi_tiet_gio_hang', $unavailable)
            ->assertJsonPath('van_de.0.ma_loi', ['HET_HANG'])
            ->assertJsonPath('van_de.0.da_chon', false)
            ->assertJsonPath('data.tong_hop.tong_tien_da_chon', 150);
        $this->assertDatabaseHas('chi_tiet_gio_hang', ['ma_chi_tiet_gio_hang' => $available, 'da_chon' => true]);
        $this->assertDatabaseHas('chi_tiet_gio_hang', ['ma_chi_tiet_gio_hang' => $unavailable, 'da_chon' => false]);

        $this->postJson(self::CART.'/validate')->assertOk()->assertJsonPath('co_the_thanh_toan', true)->assertJsonCount(1, 'van_de');
        $this->patchJson(self::CART.'/selection', ['da_chon' => false])
            ->assertOk()->assertJsonPath('van_de', [])->assertJsonPath('data.tong_hop.tong_tien_da_chon', 0);
        $this->assertDatabaseHas('chi_tiet_gio_hang', ['ma_chi_tiet_gio_hang' => $available, 'da_chon' => false]);
    }

    public function test_clear_removes_only_current_cart_lines_and_is_idempotent(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $sku = $this->sku($this->category());
        $this->actingAsCustomer($other);
        $otherItem = $this->addItem($sku['ma_bien_the']);
        $this->actingAsCustomer($owner);
        $ownerItem = $this->addItem($sku['ma_bien_the']);

        $this->deleteJson(self::CART.'/items')->assertOk()->assertJsonPath('data.dong', [])->assertJsonPath('data.tong_hop.tong_tien', 0);
        $this->deleteJson(self::CART.'/items')->assertOk()->assertJsonPath('data.dong', []);
        $this->assertDatabaseMissing('chi_tiet_gio_hang', ['ma_chi_tiet_gio_hang' => $ownerItem]);
        $this->assertDatabaseHas('chi_tiet_gio_hang', ['ma_chi_tiet_gio_hang' => $otherItem]);
        $this->assertDatabaseHas('gio_hang', ['ma_nguoi_dung' => $owner->getKey()]);
        $this->assertDatabaseHas('nguoi_dung', ['ma_nguoi_dung' => $owner->getKey()]);
        $this->assertDatabaseHas('san_pham', ['ma_san_pham' => $sku['ma_san_pham']]);
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong_ton' => 10]);
    }

    public function test_checkout_checks_all_issues_and_requires_confirmation_of_current_price(): void
    {
        $this->actingAsCustomer(User::factory()->create());
        $sku = $this->sku($this->category(), price: 100);
        $item = $this->addItem($sku['ma_bien_the'], 3);
        $selection = self::CART.'/items/'.$item.'/selection';
        $this->patchJson($selection, ['da_chon' => true])->assertOk();

        DB::table('bien_the_san_pham')->where('ma_bien_the', $sku['ma_bien_the'])->update(['gia_ban' => 125, 'so_luong_ton' => 2]);
        $this->postJson(self::CART.'/validate')
            ->assertConflict()
            ->assertJsonPath('code', 'GIO_HANG_KHONG_HOP_LE')
            ->assertJsonPath('data.co_the_thanh_toan', false)
            ->assertJsonPath('data.van_de.0.ma_loi', ['VUOT_TON_KHO', 'GIA_DA_DOI'])
            ->assertJsonPath('data.van_de.0.gia_luc_xac_nhan', 100)
            ->assertJsonPath('data.van_de.0.gia_ban', 125)
            ->assertJsonPath('data.gio_hang.tong_hop.tong_tien_da_chon', 375);

        $this->patchJson($selection, ['da_chon' => false])->assertOk();
        $this->patchJson($selection, ['da_chon' => true, 'gia_da_xem' => 125])->assertConflict()->assertJsonPath('code', 'VUOT_TON_KHO');
        $this->patchJson(self::CART.'/items/'.$item, ['so_luong' => 2])->assertOk();
        $this->patchJson($selection, ['da_chon' => true, 'gia_da_xem' => 100])->assertConflict()->assertJsonPath('code', 'GIA_DA_DOI');
        $this->assertDatabaseHas('chi_tiet_gio_hang', ['ma_chi_tiet_gio_hang' => $item, 'gia_luc_xac_nhan' => 100, 'da_chon' => false]);
        $this->patchJson($selection, ['da_chon' => true, 'gia_da_xem' => 125])->assertOk();
        $this->postJson(self::CART.'/validate')->assertOk()->assertJsonPath('co_the_thanh_toan', true);
        $this->assertDatabaseHas('chi_tiet_gio_hang', ['ma_chi_tiet_gio_hang' => $item, 'gia_luc_xac_nhan' => 125, 'da_chon' => true]);

        DB::table('san_pham')->where('ma_san_pham', $sku['ma_san_pham'])->update(['trang_thai_ban' => false]);
        DB::table('bien_the_san_pham')->where('ma_bien_the', $sku['ma_bien_the'])->update(['trang_thai_ban' => false, 'so_luong_ton' => 0]);
        $this->postJson(self::CART.'/validate')->assertConflict()
            ->assertJsonPath('data.van_de.0.ma_loi', ['SAN_PHAM_NGUNG_BAN', 'BIEN_THE_NGUNG_BAN', 'HET_HANG']);
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong_ton' => 0]);
    }

    public function test_handles_legacy_cart_lines_with_no_recorded_price(): void
    {
        $user = User::factory()->create();
        $sku = $this->sku($this->category());
        $cart = DB::table('gio_hang')->insertGetId(['ma_nguoi_dung' => $user->getKey()]);
        $item = DB::table('chi_tiet_gio_hang')->insertGetId(['ma_gio_hang' => $cart, 'ma_bien_the' => $sku['ma_bien_the']]);
        $this->actingAsCustomer($user)->getJson(self::CART)->assertOk()->assertJsonPath('data.dong.0.gia_luc_xac_nhan', null);
        $this->patchJson(self::CART.'/items/'.$item.'/selection', ['da_chon' => true])->assertConflict()->assertJsonPath('code', 'GIA_CHUA_XAC_NHAN');
        $this->patchJson(self::CART.'/items/'.$item.'/selection', ['da_chon' => true, 'gia_da_xem' => 6_400_000])->assertOk();
        $this->assertDatabaseHas('chi_tiet_gio_hang', ['ma_chi_tiet_gio_hang' => $item, 'gia_luc_xac_nhan' => 6_400_000]);
    }

    public function test_accepts_live_sanctum_tokens_with_cart_ability_only(): void
    {
        $user = User::factory()->create();
        $sku = $this->sku($this->category());
        $wrong = $user->createToken('profile', ['profile'])->plainTextToken;
        $expired = $user->createToken('expired', ['cart'], now()->subMinute())->plainTextToken;
        $valid = $user->createToken('cart', ['cart'])->plainTextToken;

        $this->withToken($wrong)->getJson(self::CART)->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->withToken($expired)->getJson(self::CART)->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken($valid)->postJson(self::CART.'/items', ['ma_bien_the' => $sku['ma_bien_the'], 'so_luong' => 1])->assertCreated();
        $this->assertDatabaseHas('gio_hang', ['ma_nguoi_dung' => $user->getKey()]);
    }

    public function test_rejects_inactive_users_and_staff(): void
    {
        $inactive = User::factory()->create(['trang_thai_hoat_dong' => false]);
        $staff = User::factory()->create(['vai_tro' => 'admin']);
        $this->actingAsCustomer($inactive)->getJson(self::CART)->assertForbidden()->assertJsonPath('code', 'TAI_KHOAN_BI_KHOA');
        $this->app['auth']->forgetGuards();
        $this->actingAsCustomer($staff)->getJson(self::CART)->assertForbidden();
    }

    public function test_unexpected_errors_never_return_debug_information(): void
    {
        config(['app.debug' => true]);
        Log::spy();
        $this->mock(CartService::class)->shouldReceive('get')->andThrow(new RuntimeException('private connection details'));

        $response = $this->actingAsCustomer(User::factory()->create())->getJson(self::CART)
            ->assertInternalServerError()
            ->assertJsonPath('code', 'LOI_HE_THONG')
            ->assertJsonStructure(['request_id'])
            ->assertJsonMissingPath('trace')
            ->assertDontSee('private connection details');

        Log::shouldHaveReceived('error')->once()->withArgs(
            fn (string $message, array $context) => $context['request_id'] === $response->json('request_id'),
        );
    }

    public function test_catalog_queries_do_not_grow_with_cart_line_count(): void
    {
        $categoryId = $this->category();
        $this->actingAsCustomer(User::factory()->create());
        $this->addItem($this->sku($categoryId)['ma_bien_the']);
        DB::enableQueryLog();
        $this->getJson(self::CART)->assertOk()->assertJsonCount(1, 'data.dong');
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->addItem($this->sku($categoryId)['ma_bien_the']);
        $this->addItem($this->sku($categoryId)['ma_bien_the']);
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(self::CART)->assertOk()->assertJsonCount(3, 'data.dong');
        $this->assertSame(6, $queries);
        $this->assertCount($queries, DB::getQueryLog());

        DB::flushQueryLog();
        $this->getJson(self::CART.'/summary')->assertOk();
        $this->assertCount(3, DB::getQueryLog());
        DB::disableQueryLog();
    }

    private function addItem(string $variant, int $quantity = 1): string
    {
        $lines = $this->postJson(self::CART.'/items', ['ma_bien_the' => $variant, 'so_luong' => $quantity])
            ->assertCreated()->json('data.dong');

        return collect($lines)->firstWhere('ma_bien_the', $variant)['ma_chi_tiet_gio_hang'];
    }

    private function actingAsCustomer(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs($user->refresh(), 'web');
    }

    private function image(array $sku, ?string $variant, string $path, bool $main = false): void
    {
        DB::table('hinh_anh_san_pham')->insert([
            'ma_san_pham' => $sku['ma_san_pham'],
            'ma_bien_the' => $variant,
            'duong_dan_anh' => $path,
            'la_anh_chinh' => $main,
        ]);
    }
}
