<?php

namespace App\Services\Chat;

use App\Models\PhienChat;

/** Chỉ tư vấn trong danh sách của chính phiên này và đối chiếu lại từng biến thể. */
final readonly class BikeShortlist
{
    public function __construct(private ConversationMemoryService $memory, private CatalogSearch $search) {}

    public static function requested(string $text): bool
    {
        $item = '(?:chiec|chiec xe|xe|model|model xe|mau|mau xe|con|con xe)';
        $scope = '(?:trong (?:so )?(?:may|nhung|cac|hai|ba|2|3) '.$item.' (?:ay|do|nay|tren|vua roi|vua xem|vua goi y)|trong danh sach(?: nay| tren| vua roi)?)';
        $who = '(?:(?:theo )?(?:ban|shop|bot|minh|toi|em)(?: nghi| se| thay| nen)? )?';
        $choice = '(?:(?:nen )?(?:thich|chon|mua|lay|uu tien|goi y|de xuat) )?'.$item.' nao';
        $why = '(?: (?:la )?(?:nhat|hop(?: voi (?:toi|minh))? nhat|phu hop(?: voi (?:toi|minh))? nhat|phu hop nhat voi (?:minh|toi)|tot nhat|dang mua nhat|dang chon nhat|cho (?:toi|minh)))?';
        $text = trim(preg_replace('/[,?!.\s]+/', ' ', $text));

        return (bool) preg_match('~^(?:'.$scope.' )?(?:neu la ban )?'.$who.$choice.$why.'(?: (?:va )?(?:tai sao|vi sao))?(?: nhi| nhe| nha| vay)?$~D', $text)
            || (bool) preg_match('~^(?:ban )?(?:chon|goi y) (?:giup|ho) (?:minh|toi) (?:mot|1) '.$item.'(?: trong so nay| trong danh sach)?$~D', $text);
    }

    /** Chỉ những câu độc lập mới thay đổi độ dài của lượt trả lời này. */
    public static function detail(string $command): ?string
    {
        $command = preg_replace('~^(?:ban |shop )?(?:co the |hay )?| (?:duoc khong|thoi|nha|nhe|giup (?:minh|toi))$~', '', $command);
        $brief = '(?:noi |tra loi |viet |giai thich )?(?:ngan gon|ngan|gon|van tat)(?: hon)?';
        $recap = 'tom tat(?: lai)?(?: (?:goi y|lua chon|xe nay))?';
        $detail = '(?:giai thich|noi|tu van)(?: lai)? (?:ky|ki|chi tiet|ro|cu the|de hieu)(?: hon| them)?';
        $why = '(?:vi sao|tai sao|sao) (?:ban )?(?:lai )?(?:chon|goi y|de xuat) (?:chiec |con )?(?:xe|model|model xe) (?:nay|ay|do)';

        return match (true) {
            (bool) preg_match("~^(?:$brief|$recap)$~D", $command) => 'ngan',
            (bool) preg_match("~^(?:$detail|$why|giai thich (?:them|lai)|chua hieu(?: lam)?)$~D", $command) => 'ky',
            default => null,
        };
    }

    public function choose(PhienChat $chat, ?string $style = null): array
    {
        $filters = $chat->bo_loc ?? [];
        $keep = ['bo_loc' => $filters];
        $topic = $chat->ngu_canh['chu_de'] ?? null;
        if (! $filters || ShoppingFilters::group($filters) !== 'xe-dap'
            || ! in_array($topic, ['tu_van', 'so_sanh', 'tham_chieu', 'thu_xe'], true)) {
            if ($style !== null) {
                $message = match (true) {
                    $style === 'ngan' && in_array($topic, [null, 'nhu_cau'], true) => ShoppingSummary::describe($filters),
                    ShoppingFilters::group($filters) === 'phu-kien' => 'Bạn đang xem phụ kiện. Bạn cần mình kiểm tra giá hay thông số của món nào?',
                    default => 'Bạn muốn mình giải thích về mẫu xe nào? Hãy gửi tên xe hoặc nhắn “xem lại danh sách” nhé.',
                };

                return CatalogSearch::response('xa_giao', $message) + $keep;
            }
            $question = ! $filters ? BikeAdvice::question([]) : 'Bạn nhắn “xem lại danh sách” để mình kiểm tra xe theo nhu cầu hiện tại nhé.';

            return CatalogSearch::response('hoi_lai', $question) + $keep;
        }

        $original = $this->memory->referenceCards($chat, shoppingOnly: true);
        // “Giải thích thêm” giữ đúng xe đang xem, kể cả khi giá làm thay đổi thứ hạng.
        $focus = $style !== null ? ($chat->ngu_canh['vi_tri'] ?? 1) : null;
        if ($style !== null && ($topic === 'so_sanh' || isset($chat->ngu_canh['cho_hoi'])
            || ($topic === 'tham_chieu' && ! isset($chat->ngu_canh['vi_tri']) && count($original) > 1))) {
            return CatalogSearch::response('xa_giao', 'Bạn muốn mình giải thích về xe số mấy trong danh sách vừa xem?') + $keep;
        }
        $positions = [];
        foreach ($original as $index => $card) {
            if ($card && $card['con_hang']) {
                $positions[$card['ma_bien_the']] = $index + 1;
            }
        }
        $matches = $positions ? $this->search->search($filters, onlyVariants: array_keys($positions)) : null;
        if (empty($matches['san_pham'])) {
            if (($matches['che_do'] ?? '') === 'thieu_nguon') {
                return CatalogSearch::response('thieu_nguon', 'Mình chưa thể chọn một xe vừa với bạn trong danh sách này vì thiếu bảng cỡ đã xác minh. Bạn có thể thử xe trực tiếp hoặc tìm lại theo ngân sách mới.')
                    + $keep + ['tham_chieu' => ['vi_tri' => null, 'cho_hoi' => null]];
            }

            return CatalogSearch::response('hoi_lai', 'Mình chưa thấy xe còn hiệu lực và đáp ứng đủ điều kiện trong danh sách vừa xem. Bạn nhắn “xem lại danh sách” để mình tìm lại nhé.') + $keep;
        }

        $candidates = $matches['san_pham'];
        $best = $focus === null ? $candidates[0] : array_find($candidates, fn ($card) => $positions[$card['ma_bien_the']] === $focus);
        if (! $best) {
            return CatalogSearch::response('xa_giao', "Mình chưa xác nhận lại được xe số $focus theo các điều kiện hiện tại. Bạn nhắn “xem lại danh sách” để kiểm tra các xe còn phù hợp nhé.") + $keep;
        }

        $position = $positions[$best['ma_bien_the']];
        $other = array_find($candidates, fn ($card) => $card['ma_bien_the'] !== $best['ma_bien_the']);
        $explanation = self::explain($best, $position, $filters, $style, $other);
        $sources = array_values(array_filter($matches['nguon'], fn ($ref) => $ref['ma_nguon'] === ($best['ma_bang_co'] ?? null)));

        return CatalogSearch::response('tu_van', $explanation, [$best], $sources)
            + $keep + [
                'vi_tri_tham_chieu' => [$position],
                'tham_chieu' => ['vi_tri' => $position, 'cho_hoi' => null],
                'doi_chieu_danh_sach' => array_map(SizeGuidance::fingerprint(...), array_column($matches['san_pham'], null, 'ma_bien_the')),
            ];
    }

    private static function explain(array $bike, int $position, array $filters, ?string $style, ?array $other): string
    {
        $name = $bike['ten_san_pham'];
        $price = ShoppingSummary::price($bike['gia_ban']);
        $gap = '';
        if ($style === 'ky' && isset($filters['gia_den']) && $bike['gia_ban'] < $filters['gia_den']) {
            $gap = ', thấp hơn mức bạn đặt ra '.ShoppingSummary::price($filters['gia_den'] - $bike['gia_ban']);
        }
        $heading = match ($style) {
            'ngan' => "Xe số $position, $name, giá $price.",
            'ky' => "Xe số $position, $name, hiện có giá $price$gap.",
            default => "Mình nghiêng về xe số $position, $name ($price).",
        };
        if ($style !== 'ngan' && $other) {
            $diff = $bike['gia_ban'] - $other['gia_ban'];
            if ($diff) {
                $heading .= ' Xe này '.($diff < 0 ? 'rẻ hơn ' : 'đắt hơn ').$other['ten_san_pham'].' '.ShoppingSummary::price(abs($diff)).'.';
            } elseif ($bike['xep_hang']['diem'] === $other['xep_hang']['diem']) {
                $heading .= ' Hai mẫu cùng giá và cùng mức đáp ứng, bạn nên thử cả hai.';
            }
        }
        $lines = [$style === 'ngan' ? BikeAdvice::limits($bike, short: true) : BikeAdvice::reason($bike, $filters, detailed: true)];
        if ($bike['minh_hoa']) {
            $lines[] = 'Đây là xe minh họa.';
        }
        if (isset($filters['chieu_cao_cm'])) {
            $lines[] = count($bike['khung_tham_khao']) > 1 ? 'Bạn nằm giữa hai cỡ, nên thử cả hai trước khi chọn.' : 'Cỡ khung chỉ để tham khảo, bạn nên thử xe.';
        } elseif (! isset($filters['kich_thuoc_khung'])) {
            $lines[] = $style === 'ky' ? 'Nếu bạn cho mình biết chiều cao, mình có thể kiểm tra thêm bảng cỡ của mẫu này.' : 'Mình cần chiều cao để kiểm tra cỡ khung.';
        }
        if ($style === 'ky' || in_array('mang_xe', $filters['boi_canh_di_xe'] ?? [], true)) {
            $lines[] = BikeAdvice::context($filters);
        }

        return rtrim($heading.($style === 'ky' ? "\n\n" : ' ').implode(' ', array_filter($lines)));
    }
}
