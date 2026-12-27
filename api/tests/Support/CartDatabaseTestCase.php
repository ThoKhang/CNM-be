<?php

namespace Tests\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

abstract class CartDatabaseTestCase extends TestCase
{
    protected const CART = '/api/v1/cart';

    protected function setUp(): void
    {
        parent::setUp();

        if (getenv('CART_MYSQL_TESTS') !== '1') {
            $this->markTestSkipped('Run the cart integration tests with compose.cart-test.yaml.');
        }

        $this->assertSame('testing', app()->environment());
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('shop_xe_dap_test', DB::connection()->getDatabaseName());
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
        $this->assertStringStartsWith('shop_test@', DB::scalar('SELECT CURRENT_USER()'));
    }

    protected function category(string $name = 'Xe đạp'): int
    {
        $suffix = strtolower(Str::random(12));

        return DB::table('danh_muc')->insertGetId([
            'ten_danh_muc' => $name.' '.$suffix,
            'duong_dan_tinh' => Str::slug($name).'-'.$suffix,
        ]);
    }

    protected function shippingAddress(User $user): string
    {
        return (string) DB::table('dia_chi_nguoi_dung')->insertGetId([
            'ma_nguoi_dung' => $user->getKey(),
            'ten_nguoi_nhan' => 'Khách thử',
            'so_dien_thoai_nhan' => '0900000000',
            'tinh_thanh' => 'Hồ Chí Minh',
            'phuong_xa' => 'Phường thử',
            'dia_chi_chi_tiet' => 'Địa chỉ thử',
        ], 'ma_dia_chi');
    }

    /** @return array{ma_bien_the: string, ma_san_pham: int, ma_danh_muc: int, ma_thuong_hieu: int} */
    protected function sku(int $categoryId, int $stock = 10, int $price = 6_400_000): array
    {
        $suffix = strtolower(Str::random(12));
        $brand = DB::table('thuong_hieu')->insertGetId([
            'ten_thuong_hieu' => 'Velo '.$suffix,
            'duong_dan_tinh' => 'velo-'.$suffix,
        ]);
        $product = DB::table('san_pham')->insertGetId([
            'ma_thuong_hieu' => $brand,
            'ma_danh_muc' => $categoryId,
            'ten_san_pham' => 'Đi Học 01',
            'duong_dan_tinh' => 'di-hoc-01-'.$suffix,
            'gia_co_ban' => 5_000_000,
        ]);
        $variant = DB::table('bien_the_san_pham')->insertGetId([
            'ma_san_pham' => $product,
            'ma_sku' => 'DH01-DEN-M-275-'.$suffix,
            'mau_sac' => 'Đen',
            'kich_thuoc_khung' => 'M',
            'kich_thuoc_banh' => '27.5',
            'gia_ban' => $price,
            'so_luong_ton' => $stock,
        ]);

        return [
            'ma_bien_the' => (string) $variant,
            'ma_san_pham' => $product,
            'ma_danh_muc' => $categoryId,
            'ma_thuong_hieu' => $brand,
        ];
    }
}
