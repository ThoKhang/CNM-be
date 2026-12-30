<?php

namespace App\Services\Chat;

use App\Models\ProductVariant;

/** Chỉ chấm biến thể đã vượt qua mọi điều kiện bắt buộc và kiểm tra bảng cỡ. */
final class CatalogRanking
{
    private const WEIGHTS = ['muc_dich' => 35, 'kich_thuoc' => 25, 'ngan_sach' => 20, 'so_thich' => 10, 'ky_thuat' => 10];

    public static function score(ProductVariant $sku, array $filters): array
    {
        $specs = (array) $sku->product->thong_so_ky_thuat;
        $scores = $reasons = $unmet = [];
        $basis = null;
        if (isset($filters['muc_dich'])) {
            $declared = isset($specs['muc_dich']);
            $basis = $declared ? 'san_pham' : 'danh_muc';
            $scores['muc_dich'] = $declared ? 1 : 0.8;
            $reasons[] = $declared ? 'Khớp mục đích do cửa hàng khai báo' : 'Gợi ý mục đích theo danh mục';
        }
        if (isset($filters['chieu_cao_cm']) || isset($filters['kich_thuoc_khung'])) {
            // Khoảng chồng lấn không cho phép khẳng định cỡ nào vừa hơn.
            $scores['kich_thuoc'] = 1;
            $reasons[] = isset($filters['chieu_cao_cm']) ? 'Khung nằm trong bảng cỡ của mẫu' : 'Đúng cỡ khung đã chọn';
        }
        if (isset($filters['gia_den']) || isset($filters['gia_tu'])) {
            $scores['ngan_sach'] = 1;
            $reasons[] = 'Trong ngân sách';
            if (isset($filters['gia_mong_muon']) && empty($filters['gia_re_nhat'])) {
                $scores['ngan_sach'] = max(0, 1 - abs($sku->gia_ban - $filters['gia_mong_muon']) / $filters['gia_mong_muon']);
            }
        }
        $preferences = $technical = [];
        if (isset($filters['mau_sac'])) {
            $preferences['Đúng màu yêu cầu'] = true;
        }
        if (isset($filters['thuong_hieu'])) {
            $preferences['Đúng hãng yêu cầu'] = true;
        }
        foreach (['chat_lieu' => 'Đúng chất liệu', 'co_3d' => 'Có mô hình 3D', 'kich_thuoc_banh' => 'Đúng cỡ bánh',
            'vi_tri' => 'Đúng vị trí đèn', 'loai_bom' => 'Đúng loại bơm'] as $key => $label) {
            if (isset($filters[$key])) {
                $technical[$label] = true;
            }
        }
        if (isset($filters['uu_tien_mau_sac'])) {
            $preferences['Màu '.$filters['uu_tien_mau_sac']] = $sku->mau_sac === $filters['uu_tien_mau_sac'];
        }
        if (isset($filters['uu_tien_thuong_hieu'])) {
            $preferences['Hãng ưu tiên'] = in_array($sku->product->brand?->duong_dan_tinh, $filters['uu_tien_thuong_hieu'], true);
        }
        if (isset($filters['uu_tien_chat_lieu'])) {
            $material = $filters['uu_tien_chat_lieu'];
            $technical['Chất liệu '.$material] = str_starts_with(mb_strtolower($specs['Chất liệu'] ?? ''), mb_strtolower($material));
        }
        if (isset($filters['uu_tien_3d'])) {
            $technical['Có mô hình 3D'] = (bool) $sku->co_3d;
        }
        foreach (['so_thich' => $preferences, 'ky_thuat' => $technical] as $key => $choices) {
            if ($choices) {
                $scores[$key] = count(array_filter($choices)) / count($choices);
                foreach ($choices as $label => $matched) {
                    if ($matched) {
                        $reasons[] = $label;
                    } else {
                        $unmet[] = $label;
                    }
                }
            }
        }
        $parts = [];
        foreach ($scores as $key => $ratio) {
            $parts[$key] = round($ratio * self::WEIGHTS[$key], 4);
        }

        // Điểm thô chỉ so được trong cùng lượt. Không có tiêu chí chấm thì dùng giá và ID.
        return [
            'can_cu_muc_dich' => $basis,
            'diem' => round(array_sum($parts), 4),
            'diem_toi_da' => array_sum(array_intersect_key(self::WEIGHTS, $parts)),
            'chi_tiet' => $parts, 'ly_do' => $reasons, 'uu_tien_chua_dat' => $unmet,
        ];
    }

    public static function key(ProductVariant $sku, array $score, array $filters): array
    {
        $value = -$score['diem'];
        $price = $sku->gia_ban;
        $id = (string) $sku->getKey();
        // So ID BIGINT theo độ dài và chữ số, không ép kiểu qua số thực.
        $order = RidingContext::economical($filters) ? [$price, $value] : [$value, $price];

        return [...$order, strlen($id), 'id-'.$id];
    }
}
