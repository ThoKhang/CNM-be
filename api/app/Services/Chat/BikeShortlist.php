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

    public function choose(PhienChat $chat): array
    {
        $filters = $chat->bo_loc ?? [];
        $keep = ['bo_loc' => $filters];
        $topic = $chat->ngu_canh['chu_de'] ?? null;
        if (! $filters || ShoppingFilters::group($filters) !== 'xe-dap'
            || ! in_array($topic, ['tu_van', 'so_sanh', 'tham_chieu', 'thu_xe'], true)) {
            $question = ! $filters ? BikeAdvice::question([]) : 'Bạn nhắn “xem lại danh sách” để mình kiểm tra xe theo nhu cầu hiện tại nhé.';

            return CatalogSearch::response('hoi_lai', $question) + $keep;
        }

        $original = $this->memory->referenceCards($chat, shoppingOnly: true);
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

        $best = $matches['san_pham'][0];
        $position = $positions[$best['ma_bien_the']];
        $explanation = BikeAdvice::reason($best, $filters, $position);
        if (isset($matches['san_pham'][1])) {
            $next = $matches['san_pham'][1];
            if ($best['gia_ban'] < $next['gia_ban']) {
                $saving = number_format($next['gia_ban'] - $best['gia_ban'], 0, ',', '.');
                $explanation .= " Mẫu này rẻ hơn lựa chọn xếp sau $saving ₫.";
            } elseif ($best['gia_ban'] === $next['gia_ban'] && $best['xep_hang']['diem'] === $next['xep_hang']['diem']) {
                $explanation .= ' Có lựa chọn cùng giá và cùng mức đáp ứng, bạn nên thử cả hai.';
            }
        }
        if ($best['minh_hoa']) {
            $explanation .= ' Đây là xe minh họa.';
        }
        if (isset($filters['chieu_cao_cm'])) {
            $explanation .= ' Bạn nên thử xe để kiểm tra độ vừa.';
        } elseif (! isset($filters['kich_thuoc_khung'])) {
            $explanation .= ' Mình cần biết chiều cao của bạn để kiểm tra cỡ khung.';
        }
        if (in_array('mang_xe', $filters['boi_canh_di_xe'] ?? [], true)) {
            $explanation .= ' Mình chưa có khối lượng cả xe để kết luận mẫu nào nhẹ hơn.';
        }

        return CatalogSearch::response('tu_van', $explanation, [$best], array_slice($matches['nguon'], 0, 1))
            + $keep + [
                'vi_tri_tham_chieu' => [$position],
                'tham_chieu' => ['vi_tri' => $position, 'cho_hoi' => null],
                'doi_chieu_danh_sach' => array_map(SizeGuidance::fingerprint(...), array_column($matches['san_pham'], null, 'ma_bien_the')),
            ];
    }
}
