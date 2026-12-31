<?php

namespace App\Services\Chat;

/** Chỉ đọc tiêu chí của nhóm đang xem. Không suy ra danh tính từ lịch sử chat. */
final class ShoppingSummary
{
    public static function requested(string $command): bool
    {
        $recap = '(?:ban )?(?:tom tat(?: lai)?|nhac lai|doc lai|xem lai) (?:giup (?:minh|toi) )?(?:cac )?(?:nhu cau|yeu cau|tieu chi|bo loc)(?: hien tai| dang loc| cua (?:minh|toi))?';
        $remember = 'ban (?:con )?nho (?:nhu cau cua (?:minh|toi)|(?:minh|toi) (?:dang )?(?:can|tim|muon mua) (?:xe )?gi)(?: khong)?';
        $active = 'dang (?:loc|tim) (?:theo )?(?:nhung )?tieu chi (?:gi|nao)';

        return (bool) preg_match("~^(?:$recap|$remember|$active)$~D", $command);
    }

    public static function price(int $amount): string
    {
        return number_format($amount, 0, ',', '.').' ₫';
    }

    public static function budget(array $filters): string
    {
        $bounds = [];
        if (isset($filters['gia_tu'])) {
            $bounds[] = ($filters['gom_gia_tu'] ? 'từ ' : 'trên ').self::price($filters['gia_tu']);
        }
        if (isset($filters['gia_den'])) {
            $bounds[] = ($filters['gom_gia_den'] ? 'tối đa ' : 'dưới ').self::price($filters['gia_den']);
        }

        return implode(' và ', $bounds);
    }

    public static function subject(array $filters): string
    {
        $group = ShoppingFilters::group($filters) === 'xe-dap' ? 'xe đạp' : 'phụ kiện';
        $category = match ($filters['danh_muc'] ?? null) {
            'mu-bao-hiem' => 'mũ bảo hiểm', 'binh-nuoc' => 'bình nước',
            'bom-xe' => 'bơm xe', 'den-xe' => 'đèn xe',
            'dia-hinh' => 'xe địa hình', 'duong-truong' => 'xe đường trường',
            'do-thi' => 'xe đô thị', 'gravel' => 'xe gravel',
            default => $group,
        };

        return isset($filters['vi_tri']) || isset($filters['loai_bom'])
            ? mb_strtolower($filters['vi_tri'] ?? $filters['loai_bom']) : $category;
    }

    public static function describe(array $filters): string
    {
        if (! $filters || ! ShoppingFilters::valid($filters)) {
            return 'Mình chưa có tiêu chí nào trong cuộc trò chuyện này. Bạn muốn tìm xe hay phụ kiện?';
        }

        $subject = self::subject($filters).ShoppingFilters::purposeLabel($filters['muc_dich'] ?? []);
        $budget = self::budget($filters);
        $lines = ['Bạn đang tìm '.$subject.($budget ? ', giá '.$budget : '').'.'];
        $details = [];
        foreach (['chieu_cao_cm' => 'chiều cao', 'kich_thuoc_khung' => 'khung', 'kich_thuoc_banh' => 'bánh', 'quang_duong_km' => 'quãng đường'] as $key => $label) {
            if (isset($filters[$key])) {
                $unit = match ($key) {
                    'chieu_cao_cm' => ' cm', 'quang_duong_km' => ' km',
                    default => '',
                };
                $details[] = $label.' '.str_replace('.', ',', (string) $filters[$key]).$unit;
            }
        }
        foreach ($filters['boi_canh_di_xe'] ?? [] as $cue) {
            $details[] = match ($cue) {
                'moi_tap' => 'mới tập đạp xe', 'mang_xe' => 'cần xe dễ mang',
                'nhua' => 'đường nhựa hoặc bê tông', 'go_ghe' => 'đường gồ ghề',
                'doc' => 'có dốc', 'bang' => 'đường bằng', 'tiet_kiem' => 'muốn tiết kiệm',
            };
        }
        if (isset($filters['phong_cach'])) {
            $details[] = 'thích dáng thể thao';
        }
        if ($details) {
            $lines[] = 'Mình đã ghi nhận '.implode(', ', $details).'.';
        }

        foreach (['' => 'Mình đang lọc theo ', 'uu_tien_' => 'Bạn ưu tiên ', 'loai_tru_' => 'Bạn muốn loại trừ '] as $prefix => $intro) {
            $parts = [];
            foreach (['mau_xe' => 'mẫu', 'thuong_hieu' => 'hãng', 'mau_sac' => 'màu', 'chat_lieu' => 'chất liệu'] as $key => $label) {
                if (isset($filters[$prefix.$key])) {
                    $value = $filters[$prefix.$key];
                    $names = array_map(static fn ($item) => in_array($key, ['mau_xe', 'thuong_hieu'], true)
                        ? ucwords(str_replace('-', ' ', $item)) : mb_strtolower($item), (array) $value);
                    $parts[] = $label.' '.implode(', ', $names);
                }
            }
            if (isset($filters[$prefix === '' ? 'co_3d' : $prefix.'3d'])) {
                $parts[] = 'mẫu có 3D';
            }
            if ($prefix === 'uu_tien_') {
                if (RidingContext::economical($filters)) {
                    $parts[] = 'giá thấp nhất';
                } elseif (isset($filters['gia_mong_muon'])) {
                    $parts[] = $filters['gia_mong_muon'] === $filters['gia_den']
                        ? 'giá gần mức tối đa' : 'giá gần '.self::price($filters['gia_mong_muon']);
                }
            }
            if ($parts) {
                $lines[] = $intro.implode(', ', $parts).'.';
            }
        }

        return implode("\n", $lines);
    }
}
