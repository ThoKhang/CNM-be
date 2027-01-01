<?php

namespace Tests\Feature;

use App\Models\DonHang;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminUserReadTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/admin/users';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
    }

    private function login(string $role = 'admin', bool $active = true, array $abilities = []): void
    {
        Sanctum::actingAs(User::factory()->create(['vai_tro' => $role, 'trang_thai_hoat_dong' => $active]), $abilities);
    }

    public static function permissions(): iterable
    {
        foreach (['index', 'show', 'orders'] as $action) {
            yield "$action guest" => [$action, null, true, 401];
            yield "$action customer" => [$action, 'user', true, 403];
            yield "$action locked admin" => [$action, 'admin', false, 403];
            yield "$action active admin" => [$action, 'admin', true, 200];
        }
    }

    #[DataProvider('permissions')]
    public function test_access(string $action, ?string $role, bool $active, int $status): void
    {
        if ($role !== null) {
            $this->login($role, $active, $action === 'orders' ? ['orders:admin'] : []);
        }
        $url = self::URL;
        if ($action !== 'index') {
            $url .= '/'.User::factory()->create()->getKey();
        }
        if ($action === 'orders') {
            $url .= '/orders';
        }
        $response = $this->getJson($url)->assertStatus($status);
        if ($status !== 200) {
            $this->assertTrue(Str::isUuid($response->json('request_id')));
            $response->assertHeader('X-Request-Id', $response->json('request_id'))
                ->assertExactJsonStructure(['message', 'code', 'errors', 'request_id'])
                ->assertJsonPath('code', match (true) {
                    $status === 401 => 'CHUA_DANG_NHAP',
                    ! $active => 'TAI_KHOAN_BI_KHOA',
                    default => 'KHONG_CO_QUYEN',
                })
                ->assertJsonMissingPath('data');
        }
    }

    public function test_search_matches_name_username_or_email_and_treats_like_wildcards_literally(): void
    {
        $this->login();
        $match = User::factory()->create([
            'ho_ten' => 'Minh Huy 100%!',
            'ten_dang_nhap' => 'mh_read_2026',
            'email' => 'hopthu-mh@example.test',
        ]);
        User::factory()->create(['ho_ten' => 'Minh Huy 1000!', 'ten_dang_nhap' => 'mhXreadX2026']);
        foreach (['  Minh   Huy 100%!  ', '100%', 'mh_read', 'hopthu-mh@'] as $q) {
            $this->getJson(self::URL.'?'.http_build_query(['q' => $q]))->assertOk()
                ->assertJsonPath('meta.total', 1)
                ->assertJsonPath('data.0.ma_nguoi_dung', (string) $match->getKey());
        }
    }

    public function test_status_and_role_filters_combine_with_the_whole_search_expression(): void
    {
        $this->login();
        foreach (['user', 'admin'] as $role) {
            foreach ([true, false] as $active) {
                User::factory()->create([
                    'ho_ten' => 'NhomLocMH', 'vai_tro' => $role, 'trang_thai_hoat_dong' => $active,
                ]);
            }
        }
        foreach (['user', 'admin'] as $role) {
            foreach (['1', 'true', '0', 'false'] as $value) {
                $this->getJson(self::URL."?q=NhomLocMH&vai_tro=$role&trang_thai_hoat_dong=$value")
                    ->assertOk()->assertJsonPath('meta.total', 1)
                    ->assertJsonPath('data.0.vai_tro', $role)
                    ->assertJsonPath('data.0.trang_thai_hoat_dong', in_array($value, ['1', 'true'], true));
            }
        }
    }

    public static function invalidFilters(): array
    {
        return [
            ['vai_tro', 'staff'], ['vai_tro', ''], ['trang_thai_hoat_dong', 'yes'],
            ['trang_thai_hoat_dong', '2'], ['trang_thai_hoat_dong', ''],
            ['page', '0'], ['page', '1.5'], ['per_page', '0'], ['per_page', '51'], ['q', ['bad']],
        ];
    }

    #[DataProvider('invalidFilters')]
    public function test_bad_filters_return_validation_errors(string $field, mixed $value): void
    {
        $this->login();
        $this->getJson(self::URL.'?'.http_build_query([$field => $value]))
            ->assertUnprocessable()->assertJsonPath('code', 'DU_LIEU_KHONG_HOP_LE')
            ->assertJsonValidationErrors($field)->assertJsonStructure(['message', 'request_id']);
    }

    public function test_pagination_uses_descending_id_to_break_creation_time_ties(): void
    {
        $this->login();
        $users = User::factory()->count(13)->create(['ho_ten' => 'NhomTrangMH', 'ngay_tao' => now()->subHour()]);
        $ids = $users->reverse()->map(fn (User $user) => (string) $user->getKey())->values()->all();
        $url = self::URL.'?q=NhomTrangMH';
        $first = $this->getJson($url)->assertOk()->assertJsonCount(2)
            ->assertJsonPath('meta', ['page' => 1, 'per_page' => 12, 'total' => 13, 'last_page' => 2]);
        $second = $this->getJson($url.'&page=2')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.page', 2);
        $this->assertSame($ids, array_column([...$first->json('data'), ...$second->json('data')], 'ma_nguoi_dung'));
        $this->getJson($url.'&per_page=50')->assertOk()->assertJsonPath('meta.per_page', 50)
            ->assertJsonCount(13, 'data')->assertJsonPath('meta.last_page', 1);
        $this->getJson($url.'&per_page=1')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.last_page', 13);
    }

    private function order(User $user): DonHang
    {
        return $user->orders()->create([
            'ma_hien_thi_don_hang' => (string) Str::uuid(), 'khoa_yeu_cau_dat_hang' => (string) Str::uuid(),
            'ten_nguoi_nhan' => 'Người nhận', 'so_dien_thoai_nhan' => '0900000000',
            'dia_chi_giao_hang' => 'Địa chỉ riêng', 'tam_tinh' => 150000, 'tong_tien' => 150000,
            'han_thanh_toan' => now()->addHour(),
        ]);
    }

    public function test_profiles_hide_credentials_and_only_summarize_the_selected_users_orders(): void
    {
        $this->login();
        $this->freezeSecond();
        $user = User::factory()->create(['ten_dang_nhap' => 'mh_read_target']);
        $other = User::factory()->create(['mat_khau' => null]);
        $token = $user->createToken('test');
        $user->socialAccounts()->create(['nha_cung_cap' => 'google', 'ma_nguoi_dung_nha_cung_cap' => 'private-provider-id']);
        foreach ([$user, $user, $other] as $owner) {
            $owner->diaChis()->create([
                'ten_nguoi_nhan' => 'Khách', 'so_dien_thoai_nhan' => '0900000000',
                'tinh_thanh' => 'Hà Nội', 'phuong_xa' => 'Phường thử', 'dia_chi_chi_tiet' => 'Địa chỉ riêng',
            ]);
        }
        $orders = collect(range(1, 6))->map(fn () => $this->order($user));
        $foreign = $this->order($other);
        $id = (string) $user->getKey();
        $list = $this->getJson(self::URL.'?q=mh_read_target')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonMissingPath('data.0.don_hang_gan_day');
        $detail = $this->getJson(self::URL.'/'.$id.'?ma_nguoi_dung='.$other->getKey())->assertOk()
            ->assertJsonPath('data.so_dia_chi', 2)->assertJsonCount(5, 'data.don_hang_gan_day')
            ->assertDontSee($foreign->ma_hien_thi_don_hang)->assertDontSee('khoa_yeu_cau_dat_hang')
            ->assertDontSee('dia_chi_giao_hang');
        $this->assertSame($orders->reverse()->take(5)->pluck('ma_hien_thi_don_hang')->all(),
            array_column($detail->json('data.don_hang_gan_day'), 'ma_hien_thi_don_hang'));
        foreach (['data.0' => $list, 'data' => $detail] as $path => $response) {
            $response->assertJsonPath("$path.ma_nguoi_dung", $id)->assertJsonPath("$path.co_mat_khau", true)
                ->assertJsonPath("$path.nha_cung_cap_da_lien_ket", ['google'])->assertJsonPath("$path.so_don_hang", 6)
                ->assertJsonMissingPath("$path.mat_khau")->assertDontSee($user->mat_khau)
                ->assertDontSee('private-provider-id')->assertDontSee('token')
                ->assertDontSee($token->plainTextToken)->assertDontSee($token->accessToken->token);
        }
        $this->getJson(self::URL.'/'.$other->getKey())->assertOk()
            ->assertJsonPath('data.co_mat_khau', false)->assertJsonPath('data.nha_cung_cap_da_lien_ket', [])
            ->assertJsonPath('data.so_don_hang', 1)->assertJsonPath('data.so_dia_chi', 1);
    }

    public function test_order_history_follows_the_profile_link_and_paginates_only_the_selected_users_orders(): void
    {
        $this->login(abilities: ['orders:admin']);
        $this->freezeSecond();
        $user = User::factory()->create();
        $other = User::factory()->create();
        $orders = collect(range(1, 6))->map(fn () => $this->order($user))->reverse()->values();
        $oldest = $this->order($user);
        $oldest->update(['ngay_dat' => now()->subDay()]);
        $orders->push($oldest);
        $this->order($other);
        $orders->first()->thanhToan()->create([
            'so_tien' => 150000, 'trang_thai_thanh_toan' => 'dang_xu_ly', 'khoa_yeu_cau' => (string) Str::uuid(),
        ]);

        $url = self::URL.'/'.$user->getKey();
        $detail = $this->getJson($url)->assertOk()->assertJsonPath('data.so_don_hang', 7)
            ->assertJsonCount(5, 'data.don_hang_gan_day')->assertJsonPath('data.don_hang_url', $url.'/orders');
        $history = $detail->json('data.don_hang_url');
        $rows = [];
        foreach ([1 => 3, 2 => 3, 3 => 1] as $page => $count) {
            $response = $this->getJson($history."?page=$page&per_page=3&ma_nguoi_dung=".$other->getKey())
                ->assertOk()->assertJsonCount($count, 'data')
                ->assertJsonPath('meta', ['page' => $page, 'per_page' => 3, 'total' => 7, 'last_page' => 3])
                ->assertDontSee('mat_khau')->assertDontSee('token')->assertDontSee('khoa_yeu_cau')
                ->assertDontSee('dia_chi_giao_hang')->assertDontSee('so_dien_thoai_nhan');
            $rows = [...$rows, ...$response->json('data')];
        }

        $this->assertSame($orders->map(fn (DonHang $order) => (string) $order->getKey())->all(), array_column($rows, 'ma_don_hang'));
        $this->assertSame($detail->json('data.don_hang_gan_day'), array_slice($rows, 0, 5));
        $this->assertSame([(string) $user->getKey()], array_unique(array_column($rows, 'ma_nguoi_dung')));
        $this->assertSame($orders->first()->ma_hien_thi_don_hang, $rows[0]['ma_hien_thi_don_hang']);
        $this->assertSame('cho_thanh_toan', $rows[0]['trang_thai_don_hang']);
        $this->assertSame('dang_xu_ly', $rows[0]['trang_thai_thanh_toan']);
        $this->assertSame(150000, $rows[0]['tong_tien']);
        $this->assertSame($orders->first()->ngay_dat->toISOString(), $rows[0]['ngay_dat']);
    }

    public function test_order_history_requires_admin_order_ability_before_user_lookup(): void
    {
        $this->login(abilities: ['orders']);
        $this->getJson(self::URL.'/999999999999999999/orders')->assertForbidden()
            ->assertJsonPath('code', 'KHONG_CO_QUYEN')->assertJsonMissingPath('data');
    }

    public function test_empty_order_history_and_pagination_limits(): void
    {
        $this->login(abilities: ['orders:admin']);
        $url = self::URL.'/'.User::factory()->create()->getKey().'/orders';
        $this->getJson($url)->assertOk()->assertExactJson([
            'data' => [], 'meta' => ['page' => 1, 'per_page' => 12, 'total' => 0, 'last_page' => 1],
        ]);
        $this->getJson($url.'?per_page=50')->assertOk()->assertJsonPath('meta.per_page', 50);
        $this->getJson($url.'?page=0&per_page=51')->assertUnprocessable()
            ->assertJsonPath('code', 'DU_LIEU_KHONG_HOP_LE')->assertJsonValidationErrors(['page', 'per_page']);
    }

    public function test_missing_or_invalid_id_returns_the_standard_json_error(): void
    {
        $this->login(abilities: ['orders:admin']);
        foreach (['999999999999999999', 'no-user', '0', '1e2'] as $id) {
            foreach (['', '/orders'] as $suffix) {
                $this->getJson(self::URL.'/'.$id.$suffix)->assertNotFound()
                    ->assertJsonPath('code', 'KHONG_TIM_THAY')
                    ->assertJsonStructure(['message', 'errors', 'request_id'])->assertJsonMissingPath('data');
            }
        }
    }
}
