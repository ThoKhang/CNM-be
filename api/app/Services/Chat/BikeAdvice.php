<?php

namespace App\Services\Chat;

/** Câu tư vấn chỉ dùng tiêu chí của phiên và những gì truy vấn vừa kiểm tra. */
final class BikeAdvice
{
    public static function needsDetails(array $filters): bool
    {
        return ShoppingFilters::group($filters) === 'xe-dap'
            && ! array_diff_key($filters, array_flip(['nhom', 'phong_cach', 'boi_canh_di_xe', 'quang_duong_km', 'chieu_cao_cm']))
            && (isset($filters['boi_canh_di_xe']) || isset($filters['quang_duong_km']) || isset($filters['phong_cach']));
    }

    public static function question(array $filters): string
    {
        if (ShoppingFilters::group($filters) === 'phu-kien') {
            return 'Bạn muốn tìm phụ kiện nào hoặc thay đổi điều kiện nào?';
        }
        $context = $filters['boi_canh_di_xe'] ?? [];
        $road = array_intersect($context, ['nhua', 'go_ghe']);
        $purpose = isset($filters['muc_dich']);
        $budget = isset($filters['gia_den']);
        $model = isset($filters['mau_xe']);
        $knownSize = isset($filters['chieu_cao_cm']) || isset($filters['kich_thuoc_khung']);

        return match (true) {
            $model => '',
            ! $road && (isset($filters['quang_duong_km']) || in_array('doc', $context, true)) => 'Bạn chủ yếu đi đường nhựa hay đường gồ ghề?',
            ! $budget && in_array('tiet_kiem', $context, true) => 'Bạn muốn chi tối đa bao nhiêu cho chiếc xe?',
            ! $purpose && ! isset($filters['danh_muc']) && ! $budget => 'Bạn chủ yếu đạp xe đi học, đi làm hay tập thể thao? Nếu đã có ngân sách, bạn cho mình biết khoảng giá nhé.',
            ! $purpose && ! isset($filters['danh_muc']) => 'Bạn chủ yếu dùng xe để đi học, đi làm hay tập thể thao?',
            ! $budget => 'Bạn dự định chi tối đa bao nhiêu cho xe?',
            ! $knownSize => 'Bạn cao khoảng bao nhiêu? Mình sẽ đối chiếu bảng cỡ từng mẫu.',
            default => '',
        };
    }

    public static function context(array $filters, ?string $text = null): string
    {
        // Chỉ nhắc lại bối cảnh cũ khi khách yêu cầu giải thích thêm.
        $context = $filters['boi_canh_di_xe'] ?? [];
        if ($text !== null) {
            $context = array_filter($context, static fn ($key) => preg_match('~\b(?:'.RidingContext::CUES[$key].')\b~', $text));
        }
        $distance = isset($filters['quang_duong_km']) && ($text === null || preg_match('/\d\s*km\b/', $text))
            ? str_replace('.', ',', (string) $filters['quang_duong_km']).' km' : '';
        $tip = match (true) {
            in_array('mang_xe', $context, true) => 'Bạn nên thử nhấc xe xem có dễ mang không. Mình chưa có khối lượng cả xe để so sánh.',
            in_array('doc', $context, true) => 'Bạn thử lên dốc ở cấp số nhẹ nhất để xem có vừa sức không nhé.',
            in_array('moi_tap', $context, true) => 'Khi mới tập, bạn nên thử lên xuống xe và xem tay mình có với tới tay phanh thoải mái không.',
            in_array('go_ghe', $context, true) => 'Đường gồ ghề thì nên kiểm tra thêm loại lốp của từng mẫu trước khi chọn.',
            $distance !== '' => 'Bạn nên thử ngồi và đạp một đoạn để xem lưng và cổ tay có thoải mái không.',
            in_array('tiet_kiem', $context, true) && ! isset($filters['gia_den']) => 'Mình sẽ ưu tiên các mẫu có giá thấp hơn.',
            default => '',
        };

        return $distance && $tip ? "Với quãng đường $distance, ".mb_lcfirst($tip) : $tip;
    }

    public static function listing(array $cards, array $filters, array $previous): string
    {
        $best = $cards[0];
        $budget = ShoppingSummary::budget($filters);
        $purpose = ShoppingFilters::purposeLabel($filters['muc_dich'] ?? []);
        $change = $previous && ShoppingFilters::group($previous) === 'xe-dap';
        $newPrice = $change && $budget !== '' && ShoppingSummary::budget($previous) !== ''
            && $budget !== ShoppingSummary::budget($previous);
        $newColor = $change && isset($filters['mau_sac']) && ($previous['mau_sac'] ?? null) !== $filters['mau_sac'];
        $newPreference = $change && isset($filters['uu_tien_mau_sac']) && ($previous['uu_tien_mau_sac'] ?? null) !== $filters['uu_tien_mau_sac']
            && $best['mau_sac'] === $filters['uu_tien_mau_sac'];
        $start = match (true) {
            $newPrice => "Với mức mới $budget, ",
            $newColor, $newPreference => 'Nếu chọn màu '.mb_strtolower($best['mau_sac']).', ',
            $purpose !== '' => 'Để'.$purpose.($budget ? " với ngân sách $budget" : '').', ',
            $budget !== '' => "Với ngân sách $budget, ",
            default => '',
        };
        $heading = $start.($start ? 'bạn thử xem ' : 'Bạn thử xem ').$best['ten_san_pham'].' ('.ShoppingSummary::price($best['gia_ban']).').';
        if (RidingContext::economical($filters)) {
            $heading .= ' Mình ưu tiên giá thấp nhất.';
        } elseif (isset($filters['gia_mong_muon']) && $filters['gia_mong_muon'] < $filters['gia_den']) {
            $heading .= ' Mình ưu tiên xe gần mức '.ShoppingSummary::price($filters['gia_mong_muon']).'.';
        }

        $reason = self::reason($best, $filters, skipColor: ($newColor || $newPreference) && ! $newPrice);

        return trim($heading.' '.$reason);
    }

    public static function reason(array $card, array $filters, bool $detailed = false, bool $skipColor = false): string
    {
        $score = $card['xep_hang'];
        $facts = [];
        if ($detailed && $score['can_cu_muc_dich'] === 'san_pham') {
            $facts[] = 'Cửa hàng ghi rõ mẫu này dùng để'.ShoppingFilters::purposeLabel($filters['muc_dich']).'.';
        }
        if (isset($filters['chieu_cao_cm'])) {
            $facts[] = 'Theo bảng cỡ, người cao '.$filters['chieu_cao_cm'].' cm có thể thử khung '.$card['kich_thuoc_khung'].'.';
        } elseif (isset($filters['kich_thuoc_khung'])) {
            $facts[] = 'Xe có đúng cỡ khung '.$card['kich_thuoc_khung'].' bạn chọn.';
        }
        $matches = [];
        if (! $skipColor && (isset($filters['mau_sac']) || isset($filters['uu_tien_mau_sac']) && $filters['uu_tien_mau_sac'] === $card['mau_sac'])) {
            $matches[] = 'có màu '.mb_strtolower($card['mau_sac']);
        }
        if (isset($filters['co_3d']) || isset($filters['uu_tien_3d']) && $card['co_3d']) {
            $matches[] = 'có thể xem 3D';
        }
        if (isset($filters['thuong_hieu']) || in_array('Hãng ưu tiên', $score['ly_do'], true)) {
            $matches[] = 'đúng hãng bạn thích';
        }
        if (isset($filters['chat_lieu']) || isset($filters['uu_tien_chat_lieu']) && in_array('Chất liệu '.$filters['uu_tien_chat_lieu'], $score['ly_do'], true)) {
            $matches[] = 'đúng chất liệu '.mb_strtolower($filters['chat_lieu'] ?? $filters['uu_tien_chat_lieu']);
        }
        if ($matches) {
            $facts[] = 'Bản này '.implode(', ', $matches).'.';
        }

        return trim(implode(' ', $facts).' '.self::limits($card));
    }

    public static function limits(array $card, bool $short = false): string
    {
        $score = $card['xep_hang'];
        $notes = [];
        if ($score['can_cu_muc_dich'] === 'danh_muc') {
            $notes[] = $short ? 'Gợi ý theo dòng xe.' : 'Mình tư vấn theo dòng xe vì mẫu này chưa ghi rõ mục đích sử dụng.';
        }
        if ($score['uu_tien_chua_dat']) {
            $missing = array_map(static fn ($label) => match ($label) {
                'Có mô hình 3D' => 'mô hình 3D', 'Hãng ưu tiên' => 'hãng bạn thích',
                default => mb_strtolower($label),
            }, $score['uu_tien_chua_dat']);
            $notes[] = 'Bản này chưa khớp với ưu tiên về '.implode(', ', $missing).'.';
        }

        return implode(' ', $notes);
    }

    public static function alternative(array $filters): string
    {
        $remove = match (true) {
            isset($filters['mau_sac']) => 'màu',
            isset($filters['thuong_hieu']) => 'hãng',
            isset($filters['co_3d']) => '3D',
            isset($filters['chat_lieu']) => 'chất liệu',
            default => '',
        };
        $budget = BudgetAlternative::eligible($filters);
        if ($remove) {
            return "Bạn muốn thử bỏ lọc $remove".($budget ? ' hay xem xe ngoài ngân sách?' : '?');
        }

        return $budget ? 'Bạn muốn giữ mức giá này để đổi tiêu chí khác hay xem xe ngoài ngân sách?' : 'Bạn muốn thay đổi tiêu chí nào?';
    }
}
