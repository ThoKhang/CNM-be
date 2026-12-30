<?php

namespace App\Services\Chat;

use InvalidArgumentException;

/** Giá so sánh luôn đến từ SKU vừa đọc lại trong chính phiên hiện tại. */
final class PriceReference
{
    private const POSITION = '/\b(?:(?:chiec|xe|model|con|cai|san pham)(?: xe)?(?: dap)? (?:thu |so )?|thu |so )([1-3]|dau(?: tien)?|nhat|mot|hai|ba|cuoi(?: cung)?)\b/';

    public static function requested(string $text): bool
    {
        return (bool) preg_match('/\b(?:re hon|gia mem hon|gia thap hon)\b(?!\s*(?:\d|(?:mot|hai|ba|bon|nam|sau|bay|tam|chin|muoi)\b))/', $text);
    }

    public static function positionOnly(string $text): bool
    {
        return preg_match(self::POSITION, $text) && trim(preg_replace(self::POSITION, '', $text), ' .,?!') === '';
    }

    public static function apply(string $text, array $cards, array $previous): array
    {
        $count = preg_match_all(self::POSITION, $text, $matches);
        if ($count > 1 || preg_match('/\b(?:kia|hoac|so sanh)\b/', $text)) {
            throw new InvalidArgumentException('Bạn muốn lấy chiếc nào làm mốc giá? Hãy chọn một chiếc theo thứ tự hiển thị.');
        }
        $position = match ($matches[1][0] ?? null) {
            'dau', 'dau tien', 'nhat', 'mot', '1' => 0,
            'hai', '2' => 1,
            'ba', '3' => 2,
            'cuoi', 'cuoi cung' => count($cards) - 1,
            default => null,
        };
        if (! $cards) {
            throw new InvalidArgumentException('Bạn cho mình tên xe hoặc mức giá làm mốc nhé. Chưa có gợi ý để so giá trong phiên này.');
        }
        if ($position === null && count($cards) > 1) {
            throw new InvalidArgumentException('Bạn muốn rẻ hơn chiếc nào trong các gợi ý vừa rồi? Ví dụ “xe thứ hai”.');
        }
        $card = $cards[$position ?? 0] ?? null;
        if (! $card || ! $card['con_hang']) {
            throw new InvalidArgumentException('Chiếc làm mốc không còn khả dụng. Bạn cho mình mức giá muốn tìm nhé.');
        }
        $price = $card['gia_ban'];
        if (preg_match('/\d|\b(?:trieu|nghin|cu|sku|tren|duoi|khoang|them|gia tu|tu dau|kem|gioi han|moi muc gia|bo gia|bo ngan sach)\b/', self::remaining($text))) {
            throw new InvalidArgumentException('Bạn muốn rẻ hơn chiếc đã chọn hay muốn đặt một khoảng giá mới?');
        }

        // Chỉ thay mốc trên nếu chặt hơn. Không nới ngân sách khi giá của xe vừa tăng.
        $ceiling = min($price, $previous['gia_den'] ?? $price);
        $inclusive = $ceiling < $price && ($previous['gom_gia_den'] ?? false);
        $floor = ($previous['gia_tu'] ?? 0) + (int) ! ($previous['gom_gia_tu'] ?? true);
        if ($floor >= $ceiling + (int) $inclusive) {
            throw new InvalidArgumentException('Mức giá mới xung đột với giá tối thiểu. Bạn muốn đổi khoảng giá nào?');
        }

        unset($previous['mau_xe'], $previous['gia_mong_muon']);
        $previous['gia_den'] = $ceiling;
        $previous['gom_gia_den'] = $inclusive;

        return [$previous, $price];
    }

    public static function remaining(string $text): string
    {
        return preg_replace(self::POSITION, '', $text);
    }
}
