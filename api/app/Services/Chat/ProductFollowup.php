<?php

namespace App\Services\Chat;

use App\Models\PhienChat;
use App\Services\Rag\RiderSize;
use InvalidArgumentException;

/** Chạy dưới khóa phiên. Không lấy danh sách thẻ hoặc vị trí từ dữ liệu do client khai báo. */
final readonly class ProductFollowup
{
    public function __construct(
        private ConversationMemoryService $memory,
        private ProductFacts $facts,
    ) {}

    public function answer(PhienChat $chat, string $input): ?array
    {
        $pointer = $chat->ngu_canh;
        if (($pointer['chu_de'] ?? null) === 'cho_moc_gia' && PriceReference::positionOnly(CatalogVocabulary::fold($input))) {
            return null;
        }
        $reference = ProductReference::parse($input);
        $height = $reference?->height;
        $fromSource = ($pointer['chu_de'] ?? null) === 'kien_thuc';
        if (! $reference && ($pointer['cho_hoi'] ?? null) === 'vua' && (isset($pointer['vi_tri']) || $fromSource)) {
            // Chỉ nhận một số đo độc lập cho câu hỏi về độ vừa còn dang dở.
            try {
                $remainder = CatalogVocabulary::fold(RiderSize::spokenHeight($input));
            } catch (InvalidArgumentException) {
                return null;
            }
            $height = RiderSize::extractHeight($remainder);
            if (! $height || ! preg_match('/^(?:(?:toi|minh|em) )?(?:cao)?$/D', trim($remainder, ' .,?!'))) {
                return null;
            }
        } elseif (! $reference) {
            return null;
        }

        $keep = ['bo_loc' => $chat->bo_loc ?? []];
        $intent = $reference?->intent ?? 'vua';
        $purposes = $chat->bo_loc['muc_dich'] ?? [];
        if ($intent === 'nhu_cau' && ! $purposes) {
            return CatalogSearch::response('hoi_lai', 'Bạn muốn dùng xe để đi học, đi làm, tập luyện hay đi đường mòn?') + $keep;
        }
        if ($fromSource && (! $reference || $reference->positions === ['dang_xem'])) {
            if ($product = $this->memory->referencedProduct($chat)) {
                return $this->facts->fromProduct($product, $intent, $purposes, $height ?? $chat->bo_loc['chieu_cao_cm'] ?? null) + $keep;
            }

            return CatalogSearch::response('hoi_lai', 'Mình chưa xác định được một mẫu cụ thể từ nguồn trước. Bạn gửi tên xe hoặc mã SKU nhé.') + $keep;
        }
        $cards = $this->memory->referenceCards($chat);
        if (! $cards || ! array_filter($cards)) {
            return CatalogSearch::response('hoi_lai', 'Mình chưa có danh sách còn hiệu lực trong phiên này. Bạn gửi tên mẫu hoặc nhờ mình tìm lại nhé.') + $keep;
        }

        $positions = $reference?->positions ?? [$pointer['vi_tri']];
        if ($intent === 'tiep_noi') {
            $intent = $pointer['tiep_noi'] ?? $pointer['cho_hoi'] ?? 'xem';
        }
        if ($intent === 'xem' && count($positions) === 1 && isset($pointer['cho_hoi'])) {
            $intent = $pointer['cho_hoi'];
        }
        if ($intent === 'khong_ro' || count($positions) > 2) {
            return $this->ask('Bạn muốn hỏi đặc điểm nào của xe? Ví dụ “xe thứ hai dùng phanh gì?” hoặc “so sánh xe đầu tiên với xe thứ ba”.') + $keep;
        }

        $chosen = [];
        foreach ($positions as $position) {
            $index = match ($position) {
                'cuoi' => count($cards),
                'dang_xem' => $pointer['vi_tri'] ?? (count($cards) === 1 ? 1 : null),
                default => $position,
            };
            if ($index === null || ! isset($cards[$index - 1])) {
                $available = implode(', ', array_map(fn ($key) => $key + 1, array_keys(array_filter($cards))));
                $reason = match (true) {
                    $index === null => 'Có nhiều sản phẩm được gợi ý.',
                    $index === 0 || $index > count($cards) => 'Vị trí này nằm ngoài danh sách vừa gợi ý.',
                    default => 'Thẻ bạn hỏi không còn khả dụng.',
                };

                $hint = $height !== null
                    ? " Bạn ghi lại vị trí xe ($available) cùng chiều cao muốn kiểm tra nhé."
                    : " Bạn chọn vị trí nào trong danh sách hiện có ($available)?";

                return $this->ask($reason.$hint,
                    pending: $height === null && count($positions) === 1 && ProductReference::canWait($intent) ? $intent : null) + $keep;
            }
            if (isset($chosen[$index])) {
                return $this->ask('Bạn chọn hai vị trí khác nhau để mình so sánh nhé.') + $keep;
            }
            $chosen[$index] = $cards[$index - 1];
        }

        $focus = count($chosen) === 1 ? array_key_first($chosen) : null;
        if (in_array($intent, ['vua', 'co_khung'], true) && $this->facts->hasAccessory($chosen)) {
            return CatalogSearch::response('hoi_lai', 'Bảng cỡ khung xe không áp dụng cho phụ kiện. Bạn muốn kiểm tra thông số nào của phụ kiện?') + $keep;
        }
        if ($intent === 'vua') {
            $height ??= $chat->bo_loc['chieu_cao_cm'] ?? null;
            if (! $height && $focus === null) {
                return $this->ask('Bạn cho biết chiều cao và hai vị trí xe cần đối chiếu bảng cỡ nhé.') + $keep;
            }
            if (! $height) {
                return $this->ask('Người đi xe cao bao nhiêu? Bạn có thể ghi 1m72 hoặc 172 cm để mình đối chiếu bảng cỡ.', $focus, 'vua') + $keep;
            }
        }
        $answer = $this->facts->describe($chosen, $intent, $height, $purposes);
        $next = ['vi_tri' => $focus, 'cho_hoi' => null];
        if (KnowledgeIntent::valid($intent) && $answer['nguon']) {
            $next['tiep_noi'] = $intent;
        }

        return $answer + $keep + [
            'vi_tri_tham_chieu' => array_keys($chosen),
            'tham_chieu' => $next,
        ];
    }

    private function ask(string $question, ?int $focus = null, ?string $pending = null): array
    {
        return CatalogSearch::response('hoi_lai', $question)
            + ['tham_chieu' => ['vi_tri' => $focus, 'cho_hoi' => $pending]];
    }
}
