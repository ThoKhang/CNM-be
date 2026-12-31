<?php

namespace App\Services\Chat;

use InvalidArgumentException;

/** Những điều khách muốn tránh là điều kiện loại. Sở thích chỉ dùng để xếp hạng. */
final class ShoppingPreferences
{
    public const COLORS = [
        // Đọc tên ghép trước màu đơn. fold() giữ riêng “đen” và “đỏ” thành black và red.
        'black phoi xanh duong' => 'Đen phối xanh dương', 'den phoi xanh duong' => 'Đen phối xanh dương',
        'black phoi red' => 'Đen phối đỏ', 'den phoi do' => 'Đen phối đỏ',
        'black phoi do' => 'Đen phối đỏ', 'den phoi red' => 'Đen phối đỏ',
        'black phoi bac' => 'Đen phối bạc', 'den phoi bac' => 'Đen phối bạc',
        'black phoi kem' => 'Đen phối kem', 'den phoi kem' => 'Đen phối kem',
        'black anh dong' => 'Đen ánh đồng', 'den anh dong' => 'Đen ánh đồng',
        'black carbon' => 'Đen carbon', 'den carbon' => 'Đen carbon',
        'red dat' => 'Đỏ đất', 'do dat' => 'Đỏ đất', 'hong phoi kem' => 'Hồng phối kem',
        'trang kem' => 'Trắng kem', 'trang nga' => 'Trắng ngà', 'vang cat' => 'Vàng cát',
        'xam than' => 'Xám than', 'xam dam' => 'Xám đậm', 'xam bac' => 'Xám bạc', 'xam xanh' => 'Xám xanh',
        'xanh reu nhat' => 'Xanh rêu nhạt', 'xanh co vit' => 'Xanh cổ vịt', 'xanh ngoc' => 'Xanh ngọc',
        'xanh da troi' => 'Xanh da trời', 'xanh bac ha' => 'Xanh bạc hà', 'xanh bac' => 'Xanh bạc',
        'tim man dam' => 'Tím mận đậm', 'be' => 'Be',
        'xanh duong' => 'Xanh dương', 'xanh la' => 'Xanh lá', 'xanh lam' => 'Xanh lam',
        'xanh dam' => 'Xanh đậm', 'xanh nhat' => 'Xanh nhạt', 'xanh reu' => 'Xanh rêu',
        'black' => 'Đen', 'den' => 'Đen', 'trang' => 'Trắng', 'white' => 'Trắng',
        'do' => 'Đỏ', 'red' => 'Đỏ', 'xam' => 'Xám', 'bac' => 'Bạc', 'vang' => 'Vàng',
        'hong' => 'Hồng', 'tim nhat' => 'Tím nhạt', 'cam' => 'Cam', 'nau' => 'Nâu',
    ];

    public const MATERIALS = ['carbon' => 'Carbon', 'nhom' => 'Nhôm', 'thep' => 'Thép', 'titan' => 'Titan'];

    public const EXCLUDE = 'khong(?: (?:lay|chon|thich|muon|dung|phai|mua))?|ngoai tru|loai tru|tru|dung lay|tranh|ghet';

    public const PREFER = 'uu tien|thich|nghieng ve';

    public static function cheapest(string $text): bool
    {
        return (bool) preg_match('/\b(?:re nhat|tiet kiem nhat|uu tien (?:gia )?re|cang re cang tot|gia thap nhat)\b/', $text);
    }

    public static function extract(string $text, array &$filters, array &$previous): void
    {
        $text = preg_replace('/\b(?:den xe|den truoc|den sau|den truong|toc do|do thi|muc do|ly do|den muc|do dai|do cao|do ben)\b/', ' ', $text);
        self::readChoice($text, 'mau_sac', 'mau', self::COLORS, $filters, $previous);
        if (preg_match('/\bxanh\b/', $text)) {
            throw new InvalidArgumentException('Bạn muốn màu xanh nào, ví dụ xanh dương, xanh lá hay xanh rêu?');
        }

        self::readChoice($text, 'chat_lieu', 'khung|chat lieu|khung bang', self::MATERIALS, $filters, $previous);

        if (preg_match('/\bmau khac\b/', $text)) {
            if (! isset($filters['loai_tru_mau_sac'])) {
                $last = $previous['mau_sac'] ?? $previous['uu_tien_mau_sac'] ?? null;
                if (! $last) {
                    throw new InvalidArgumentException('Bạn muốn bỏ qua màu nào để mình tìm màu khác?');
                }
                $filters['loai_tru_mau_sac'] = array_values(array_unique([...($previous['loai_tru_mau_sac'] ?? []), $last]));
                unset($previous['mau_sac'], $previous['uu_tien_mau_sac']);
            }
            $text = str_replace('mau khac', ' ', $text);
        }
        if (preg_match('/\bmau (?!xe\b|nao\b|gi\b|san pham\b)/', $text)) {
            throw new InvalidArgumentException('Bạn muốn màu nào? Hãy ghi rõ tên màu trên cửa hàng.');
        }
        if (preg_match('/\b(?:khong (?:lay|chon|thich|muon|mau|can|phai|di|dung|hang|xe|mua|co 3d)|ngoai tru|tru mau|khac mau|dung lay|loai tru|tranh mau|ghet)\b/', $text)) {
            throw new InvalidArgumentException('Mình chưa rõ điều kiện loại trừ. Bạn muốn giữ màu, hãng hoặc mẫu cụ thể nào?');
        }
        if (self::cheapest($text)) {
            $filters['gia_re_nhat'] = true;
        }
    }

    private static function readChoice(string &$text, string $key, string $qualifier, array $values, array &$filters, array &$previous): void
    {
        $negative = self::EXCLUDE;
        $prefix = '(?:'.$negative.'|'.self::PREFER.'|chi (?:thich|chon|lay|muon)|bat buoc(?: la)?)';
        $pattern = '~\b(?:('.$prefix.')\s+)?(?:(?:'.$qualifier.')\s+)?('.implode('|', array_keys($values)).')\b~';
        $requested = $excluded = [];
        $lastEnd = null;
        $reject = false;
        preg_match_all($pattern, $text, $parts, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        foreach ($parts as $match) {
            [$token, $start] = $match[0];
            $modifier = $match[1][0];
            $choice = $values[$match[2][0]];
            $join = $lastEnd === null ? '' : trim(substr($text, $lastEnd, $start - $lastEnd));
            $reject = preg_match('~^(?:'.$negative.')$~', $modifier)
                || ($reject && $modifier === '' && in_array($join, ['va', 'hay', 'hoac', ',', '/', 'lan', 'voi', 'cung nhu'], true));
            $lastEnd = $start + strlen($token);
            if ($reject) {
                $excluded[] = $choice;
            } else {
                $requested[$choice] = preg_match('~^(?:'.self::PREFER.')$~', $modifier) === 1;
            }
        }
        $text = preg_replace($pattern, ' ', $text);
        $soft = 'uu_tien_'.$key;
        $avoid = 'loai_tru_'.$key;
        if (count($requested) > 1 || array_intersect(array_keys($requested), $excluded)) {
            throw new InvalidArgumentException('Bạn chọn một màu hoặc chất liệu cụ thể, và ghi riêng những lựa chọn cần tránh nhé.');
        }
        if ($excluded) {
            $filters[$avoid] = array_values(array_unique([...($previous[$avoid] ?? []), ...$excluded]));
            foreach ([$key, $soft] as $field) {
                if (in_array($previous[$field] ?? null, $excluded, true)) {
                    unset($previous[$field]);
                }
            }
        }
        if ($requested) {
            $choice = array_key_first($requested);
            $filters[$requested[$choice] ? $soft : $key] = $choice;
            unset($previous[$key], $previous[$soft]);
            $remaining = array_values(array_diff($filters[$avoid] ?? $previous[$avoid] ?? [], [$choice]));
            unset($previous[$avoid], $filters[$avoid]);
            if ($remaining) {
                $filters[$avoid] = $remaining;
            }
        }
    }
}
