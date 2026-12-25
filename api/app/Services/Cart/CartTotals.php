<?php

namespace App\Services\Cart;

use App\Models\CartItem;
use Brick\Math\BigInteger;

class CartTotals
{
    private const MAX_SAFE_JSON_INTEGER = 9_007_199_254_740_991;

    public static function subtotal(CartItem $item): BigInteger
    {
        return BigInteger::of($item->variant->gia_ban)->multipliedBy($item->so_luong);
    }

    public static function amount(BigInteger $amount): int|string
    {
        return $amount->isLessThanOrEqualTo(self::MAX_SAFE_JSON_INTEGER)
            ? $amount->toInt()
            : (string) $amount;
    }

    /** @param iterable<CartItem> $items */
    public static function summarize(iterable $items): array
    {
        $lines = $quantity = $selectedLines = $selectedQuantity = 0;
        $total = $selectedTotal = BigInteger::zero();

        foreach ($items as $item) {
            $lines++;
            $quantity += $item->so_luong;
            $subtotal = self::subtotal($item);
            $total = $total->plus($subtotal);

            if ($item->da_chon) {
                $selectedLines++;
                $selectedQuantity += $item->so_luong;
                $selectedTotal = $selectedTotal->plus($subtotal);
            }
        }

        return [
            'so_dong' => $lines,
            'tong_so_luong' => $quantity,
            'tong_tien' => self::amount($total),
            'so_dong_da_chon' => $selectedLines,
            'so_luong_da_chon' => $selectedQuantity,
            'tong_tien_da_chon' => self::amount($selectedTotal),
        ];
    }
}
