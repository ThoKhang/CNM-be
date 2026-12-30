<?php

namespace App\Services\Chat;

/** Tìm một phương án để so giá khi khách yêu cầu. Bộ lọc gốc của phiên giữ nguyên. */
final readonly class BudgetAlternative
{
    public function __construct(private CatalogSearch $search) {}

    public static function eligible(array $filters): bool
    {
        return isset($filters['gia_den'], $filters['gom_gia_den'])
            && ShoppingFilters::group($filters) === 'xe-dap'
            && ! isset($filters['ma_sku']) && count($filters['mau_xe'] ?? []) < 2;
    }

    public static function request(string $command): ?string
    {
        return match (true) {
            (bool) preg_match('~^(?:(?:cho (?:minh|toi) |thu )?(?:xem|tim|goi y)(?: them)? )?(?:xe|mau xe|model|lua chon|phuong an) (?:vuot|ngoai|tren|cao hon) (?:muc )?ngan sach(?: cu| ban dau)?$~', $command) => 'ngoai',
            (bool) preg_match('~^(?:giu (?:nguyen )?(?:muc )?ngan sach(?: cu| ban dau)?|khong (?:tang|vuot) ngan sach|chi xem xe trong ngan sach)$~', $command) => 'giu',
            default => null,
        };
    }

    public function show(array $filters): array
    {
        $keep = ['bo_loc' => $filters];
        if (! self::eligible($filters)) {
            return CatalogSearch::response('hoi_lai', 'Bạn cho mình một nhu cầu tìm xe và mức ngân sách tối đa để đối chiếu nhé.') + $keep;
        }

        $limit = $filters['gia_den'];
        $outside = $filters;
        // Nếu yêu cầu là “dưới 7 triệu”, xe đúng 7 triệu cũng nằm ngoài bộ lọc.
        $outside['gia_tu'] = $limit;
        $outside['gom_gia_tu'] = ! $filters['gom_gia_den'];
        $outside['gia_re_nhat'] = true;
        unset($outside['gia_den'], $outside['gom_gia_den'], $outside['gia_mong_muon']);
        $result = $this->search->search($outside);
        $card = $result['san_pham'][0] ?? null;
        if (! $card) {
            $reason = $result['che_do'] === 'thieu_nguon'
                ? 'Mình vẫn chưa xác minh được cỡ khung cho xe ngoài ngân sách.'
                : 'Mình chưa tìm được xe ngoài ngân sách đáp ứng các điều kiện còn lại.';

            return CatalogSearch::response($result['che_do'], $reason.' Mình giữ mức giá cũ. Bạn muốn đổi tiêu chí nào?') + $keep;
        }

        $delta = $card['gia_ban'] - $limit;
        $original = ($filters['gom_gia_den'] ? 'tối đa ' : 'dưới ').self::money($limit);
        $reason = $delta > 0
            ? 'vượt ngân sách '.self::money($delta)
            : 'bằng đúng mốc giá nên chưa đáp ứng điều kiện “dưới”';
        $message = $card['ten_san_pham'].' có giá '.self::money($card['gia_ban']).", $reason. Mình vẫn giữ ngân sách $original.";
        if (isset($filters['chieu_cao_cm'])) {
            $message .= ' Khung '.$card['kich_thuoc_khung'].' nằm trong khoảng tham khảo của bảng cỡ. Bạn nên thử xe trước khi chọn.';
        }
        if ($card['minh_hoa']) {
            $message .= ' Đây là xe minh họa.';
        }
        if (! empty($card['xep_hang']['uu_tien_chua_dat'])) {
            $message .= ' Sở thích chưa đáp ứng gồm '.implode(', ', $card['xep_hang']['uu_tien_chua_dat']).'.';
        }
        // Điểm ngân sách được tính trên truy vấn tạm, không thể dùng để giải thích cho khách.
        unset($card['xep_hang']);

        return CatalogSearch::response('tu_van', $message, [$card], array_slice($result['nguon'], 0, 1))
            + $keep + ['ngoai_ngan_sach' => ['moc_gia' => $limit, 'chenh_lech' => $delta]];
    }

    private static function money(int $value): string
    {
        return number_format($value, 0, ',', '.').' ₫';
    }
}
