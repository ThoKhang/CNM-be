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

    public static function context(array $filters, string $text): string
    {
        // Chỉ diễn giải tín hiệu khách vừa nêu. Lượt sau vẫn dùng bối cảnh để chọn câu hỏi.
        $context = array_filter($filters['boi_canh_di_xe'] ?? [],
            static fn ($key) => preg_match('~\b(?:'.RidingContext::CUES[$key].')\b~', $text));
        $lines = [];
        if (isset($filters['quang_duong_km']) && preg_match('/\d\s*km\b/', $text)) {
            $km = str_replace('.', ',', (string) $filters['quang_duong_km']);
            $lines[] = "Với quãng đường khoảng $km km, bạn nên chú ý tư thế ngồi khi thử xe.";
        }
        if (in_array('moi_tap', $context, true)) {
            $lines[] = 'Khi mới tập, bạn nên thử xem mình có dễ lên xuống xe và với tới tay phanh không.';
        }
        if (in_array('tiet_kiem', $context, true) && ! isset($filters['gia_den'])) {
            $lines[] = 'Mình sẽ ưu tiên các mẫu có giá thấp hơn.';
        }
        if (in_array('doc', $context, true)) {
            $lines[] = 'Với đường dốc, bạn nên kiểm tra cấp số nhẹ nhất khi thử xe.';
        }
        if (in_array('go_ghe', $context, true)) {
            $lines[] = 'Với đường gồ ghề, mình cần đối chiếu thêm thông số lốp của từng mẫu.';
        }
        if (in_array('mang_xe', $context, true)) {
            $lines[] = 'Bạn nên thử nhấc xe vì mình chưa có khối lượng hoàn chỉnh đã xác minh để so sánh.';
        }

        return implode(' ', $lines);
    }

    public static function reason(array $card, array $filters, ?int $position = null): string
    {
        $score = $card['xep_hang'];
        $name = $card['ten_san_pham'];
        $price = number_format($card['gia_ban'], 0, ',', '.').' ₫';
        $intro = $position ? "Trong danh sách vừa xem, mình nghiêng về xe số $position, $name" : "Mình gợi ý bạn xem $name trước";
        $facts = [];
        if ($score['can_cu_muc_dich'] === 'san_pham') {
            $facts[] = 'cửa hàng ghi nhận xe dùng để'.ShoppingFilters::purposeLabel($filters['muc_dich']);
        }
        if (isset($filters['chieu_cao_cm'])) {
            $facts[] = 'khung '.$card['kich_thuoc_khung'].' nằm trong bảng cỡ tham khảo cho '.$filters['chieu_cao_cm'].' cm';
        }
        if (isset($filters['gia_den'])) {
            $facts[] = 'giá nằm trong ngân sách';
        }
        if (isset($filters['mau_sac']) || isset($filters['uu_tien_mau_sac']) && $filters['uu_tien_mau_sac'] === $card['mau_sac']) {
            $facts[] = 'đúng màu '.mb_strtolower($card['mau_sac']).' bạn chọn';
        }
        if (isset($filters['co_3d']) || isset($filters['uu_tien_3d']) && $card['co_3d']) {
            $facts[] = 'có thể xem 3D';
        }
        if (in_array('Hãng ưu tiên', $score['ly_do'], true)) {
            $facts[] = 'đúng hãng bạn ưu tiên';
        }
        if (isset($filters['chat_lieu']) || isset($filters['uu_tien_chat_lieu']) && in_array('Chất liệu '.$filters['uu_tien_chat_lieu'], $score['ly_do'], true)) {
            $facts[] = 'đúng chất liệu '.mb_strtolower($filters['chat_lieu'] ?? $filters['uu_tien_chat_lieu']);
        }
        $line = $intro." ($price)".($facts ? ' vì '.implode(', ', $facts) : '').'.';
        if ($score['can_cu_muc_dich'] === 'danh_muc') {
            $line .= ' Mình đang gợi ý theo dòng xe vì mẫu này chưa ghi rõ mục đích sử dụng.';
        }
        if ($score['uu_tien_chua_dat']) {
            $line .= ' Mẫu này chưa đáp ứng ưu tiên về '.mb_strtolower(implode(', ', $score['uu_tien_chua_dat'])).'.';
        }

        return $line;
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
