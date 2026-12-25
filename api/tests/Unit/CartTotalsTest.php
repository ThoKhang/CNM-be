<?php

namespace Tests\Unit;

use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Services\Cart\CartTotals;
use Brick\Math\BigInteger;
use PHPUnit\Framework\TestCase;

class CartTotalsTest extends TestCase
{
    public function test_totals_use_whole_vnd_and_filter_selected_items(): void
    {
        $this->assertSame([
            'so_dong' => 2,
            'tong_so_luong' => 5,
            'tong_tien' => 269,
            'so_dong_da_chon' => 1,
            'so_luong_da_chon' => 3,
            'tong_tien_da_chon' => 69,
        ], CartTotals::summarize([$this->line(100, 2, false), $this->line(23, 3, true)]));
    }

    public function test_beyond_safe_json_integer_is_an_exact_string(): void
    {
        $this->assertSame(9_007_199_254_740_991, CartTotals::amount(BigInteger::of('9007199254740991')));
        $this->assertSame('9007199254740992', CartTotals::amount(BigInteger::of('9007199254740992')));

        $line = $this->line(99_999_999_999_999, 2_147_483_647, true);
        $this->assertSame('214748364699997852516353', (string) CartTotals::subtotal($line));
        $summary = CartTotals::summarize([$line, $line]);
        $this->assertSame('429496729399995705032706', $summary['tong_tien']);
        $this->assertSame($summary['tong_tien'], $summary['tong_tien_da_chon']);
    }

    private function line(int $price, int $quantity, bool $selected): CartItem
    {
        $variant = new ProductVariant;
        $variant->gia_ban = $price;

        $line = new CartItem;
        $line->so_luong = $quantity;
        $line->da_chon = $selected;
        $line->setRelation('variant', $variant);

        return $line;
    }
}
