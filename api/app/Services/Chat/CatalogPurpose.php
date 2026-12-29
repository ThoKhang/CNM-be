<?php

namespace App\Services\Chat;

/** Mã nhóm chỉ là gợi ý khi sản phẩm chưa có danh sách mục đích riêng. */
final class CatalogPurpose
{
    private const GROUPS = [
        'di_hoc' => ['do-thi'], 'di_lam' => ['do-thi'], 'duong_mon' => ['dia-hinh'],
        'di_tour' => ['gravel'], 'toc_do' => ['duong-truong'],
        'the_thao' => ['duong-truong', 'dia-hinh', 'gravel', 'do-thi'],
    ];

    public static function groups(string $purpose, array $requested): array
    {
        $groups = self::GROUPS[$purpose] ?? [];
        if (in_array('di_tour', $requested, true) && in_array($purpose, ['di_hoc', 'di_lam'], true)) {
            $groups[] = 'gravel';
        }

        return $groups;
    }

    private static function valid(mixed $values): bool
    {
        return is_array($values) && array_is_list($values) && $values !== []
            && count($values) <= count(self::GROUPS)
            && array_all($values, fn ($value) => is_string($value) && isset(self::GROUPS[$value]))
            && count(array_unique($values)) === count($values);
    }

    public static function basis(mixed $specs): string
    {
        if ($specs === null || (is_object($specs) && ! property_exists($specs, 'muc_dich'))) {
            return 'danh_muc';
        }

        return self::valid($specs->muc_dich ?? null) ? 'san_pham' : 'khong_hop_le';
    }

    /** JSON_CONTAINS có thể khớp cả chuỗi đơn hoặc mảng lồng sai hợp đồng. */
    public static function matches(mixed $specs, array $requested): bool
    {
        return ! $requested || match (self::basis($specs)) {
            'danh_muc' => true, // SQL đã kiểm nhóm tương ứng cho từng mục đích.
            'san_pham' => ! array_diff($requested, $specs->muc_dich),
            default => false,
        };
    }
}
