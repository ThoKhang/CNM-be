<?php

namespace App\Services\Chat;

/** Hợp đồng cho bo_loc. Chỉ dữ kiện do bộ phân tích tạo ra được giữ qua lượt sau. */
final class ShoppingFilters
{
    public static function group(array $filters): string
    {
        return $filters['nhom'] ?? 'xe-dap';
    }

    public static function purposeLabel(array $purposes): string
    {
        $labels = [
            'di_hoc' => 'đi học', 'di_lam' => 'đi làm', 'di_tour' => 'đi tour',
            'the_thao' => 'tập thể thao', 'duong_mon' => 'đi đường mòn', 'toc_do' => 'đạp tốc độ',
        ];
        $parts = array_map(static fn ($key) => $labels[$key], $purposes);
        $last = array_pop($parts);

        return $last ? ' '.($parts ? implode(', ', $parts).' và ' : '').$last : '';
    }

    public static function valid(mixed $filters): bool
    {
        if (! is_array($filters)) {
            return false;
        }

        foreach ($filters as $key => $value) {
            $valid = match ($key) {
                'nhom' => in_array($value, ['xe-dap', 'phu-kien'], true),
                'danh_muc' => is_string($value) && isset(ShoppingNeeds::CATEGORIES[$value]),
                'muc_dich' => self::choices($value, array_keys(ShoppingNeeds::PURPOSES)),
                'boi_canh_di_xe' => self::group($filters) === 'xe-dap' && self::choices($value, array_keys(RidingContext::CUES)),
                'quang_duong_km' => self::group($filters) === 'xe-dap' && (is_int($value) || is_float($value))
                    && $value > 0 && $value < 1000 && round($value, 2) == $value,
                'phong_cach' => $value === 'the_thao' && self::group($filters) === 'xe-dap',
                'chieu_cao_cm' => (is_int($value) || is_float($value)) && $value >= 100 && $value < 300,
                'kich_thuoc_khung' => is_string($value) && preg_match('~^(?:XXS|XS|S|M|M/L|L|XL|XXL|[3-7]\d)$~D', $value),
                'kich_thuoc_banh' => in_array($value, ['26', '27.5', '29', '700C'], true),
                'gia_tu', 'gia_den', 'gia_mong_muon' => is_int($value) && $value > 0 && $value < 1_000_000_000_000,
                'gom_gia_tu', 'gom_gia_den' => is_bool($value),
                'gia_re_nhat', 'co_3d', 'uu_tien_3d' => $value === true,
                'mau_sac', 'uu_tien_mau_sac' => in_array($value, ShoppingPreferences::COLORS, true),
                'loai_tru_mau_sac' => self::choices($value, ShoppingPreferences::COLORS),
                'chat_lieu', 'uu_tien_chat_lieu' => in_array($value, ShoppingPreferences::MATERIALS, true),
                'loai_tru_chat_lieu' => self::choices($value, ShoppingPreferences::MATERIALS),
                'mau_xe', 'thuong_hieu', 'uu_tien_thuong_hieu', 'loai_tru_thuong_hieu' => is_array($value) && array_is_list($value)
                    && count($value) >= 1 && count($value) <= (in_array($key, ['mau_xe', 'thuong_hieu'], true) ? 2 : 32)
                    && array_all($value, fn ($item) => is_string($item) && strlen($item) <= 255 && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $item)),
                'vi_tri' => in_array($value, ['Đèn trước', 'Đèn sau'], true),
                'loai_bom' => in_array($value, ['Bơm tay', 'Bơm sàn'], true),
                default => false,
            };
            if (! $valid) {
                return false;
            }
        }

        if (isset($filters['gia_tu']) !== isset($filters['gom_gia_tu'])
            || isset($filters['gia_den']) !== isset($filters['gom_gia_den'])
            || (isset($filters['gia_mong_muon']) && (! isset($filters['gia_den'])
                || $filters['gia_mong_muon'] > $filters['gia_den'] - (int) ! $filters['gom_gia_den']
                || (isset($filters['gia_tu']) && $filters['gia_mong_muon'] < $filters['gia_tu'] + (int) ! $filters['gom_gia_tu'])))
            || isset($filters['co_3d'], $filters['uu_tien_3d'])) {
            return false;
        }

        return ! isset($filters['gia_tu'], $filters['gia_den'])
            || $filters['gia_tu'] + (int) ! $filters['gom_gia_tu'] <= $filters['gia_den'] - (int) ! $filters['gom_gia_den'];
    }

    private static function choices(mixed $values, array $options): bool
    {
        return is_array($values) && array_is_list($values) && $values !== [] && count($values) <= count($options)
            && array_all($values, fn ($value) => in_array($value, $options, true))
            && count(array_unique($values)) === count($values);
    }
}
