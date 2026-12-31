<?php

namespace App\Services\Chat;

use App\Services\Rag\AnswerEvidence;
use App\Services\Rag\KnowledgeReader;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

final readonly class ChatReplyReader
{
    public function __construct(
        private CatalogSearch $catalog,
        private KnowledgeReader $sources,
    ) {}

    public function currentReference(array $ref): ?array
    {
        $source = $this->sources->resolve($ref['ma_nguon'], $ref['phien_ban'], $ref['ma_doan']);

        return $source ? AnswerEvidence::reference($source) : null;
    }

    public function refreshCards(Collection $messages): void
    {
        $bots = $messages->filter(fn ($message) => $message->nguoi_gui === 'bot' && $message->thong_tin_tu_van);
        $ids = $bots->flatMap(fn ($message) => [
            ...$message->thong_tin_tu_van['ma_bien_the'],
            ...array_keys($message->thong_tin_tu_van['doi_chieu_khung'] ?? []),
            ...array_keys($message->thong_tin_tu_van['doi_chieu_danh_sach'] ?? []),
        ])->unique()->values()->all();
        $current = $this->catalog->currentCards($ids);
        $resolved = [];
        foreach ($bots as $bot) {
            $meta = $bot->thong_tin_tu_van;
            $cards = $refs = $extra = [];
            if (isset($meta['cho_xem_them'])) {
                $extra['cho_xem_them'] = true;
            }
            $examplesValid = true;
            foreach ($meta['doi_chieu_khung'] ?? [] as $id => $fingerprint) {
                if (! isset($current[$id]) || $fingerprint !== SizeGuidance::fingerprint($current[$id])) {
                    $bot->noi_dung = 'Lúc bạn hỏi, mình chưa đủ dữ liệu để xác nhận cỡ khung. Danh mục đã thay đổi, bạn hãy tìm lại xe để kiểm tra nhé.';
                    $examplesValid = false;
                    break;
                }
            }
            if ($examplesValid && ! empty($meta['ma_tham_khao'])) {
                foreach ($meta['ma_tham_khao'] as $id) {
                    if (! isset($meta['doi_chieu_khung'][$id], $current[$id])) {
                        unset($extra['mau_tham_khao']);
                        break;
                    }
                    $extra['mau_tham_khao'][] = $current[$id];
                }
            }
            if (($meta['rag'] ?? $meta['tham_chieu_nguon'] ?? false) && $meta['che_do'] === 'tu_van') {
                $ref = $bot->nguon_trich_dan[0] ?? null;
                if (isset($ref['ma_nguon'], $ref['phien_ban'], $ref['ma_doan'])) {
                    $key = implode('|', [$ref['ma_nguon'], $ref['phien_ban'], $ref['ma_doan']]);
                    $fresh = $resolved[$key] ??= $this->currentReference($ref) ?? false;
                    if ($fresh) {
                        $refs[] = $fresh;
                    }
                }
                if (! $refs) {
                    $meta['che_do'] = 'thieu_nguon';
                    $bot->noi_dung = 'Nguồn của câu trả lời này không còn hiệu lực. Hãy đặt lại câu hỏi để kiểm tra thông tin mới.';
                }
            }
            foreach ($meta['ma_bien_the'] as $position => $id) {
                $card = $current[$id] ?? null;
                if (! $card || $card['ma_san_pham'] !== ($bot->du_lieu_goi_y[$position] ?? null)) {
                    continue;
                }
                if ($bot->nguon_trich_dan) {
                    $ref = $bot->nguon_trich_dan[$position] ?? null;
                    if (! isset($ref['ma_nguon'], $ref['phien_ban'], $ref['ma_doan'])) {
                        continue;
                    }
                    $key = implode('|', ['sku', $ref['ma_nguon'], $ref['phien_ban'], $ref['ma_doan']]);
                    $source = $resolved[$key] ??= $this->sources->resolve($ref['ma_nguon'], $ref['phien_ban'], $ref['ma_doan']) ?? false;
                    if (! $source || (string) $source['ma_san_pham'] !== $card['ma_san_pham']) {
                        continue;
                    }
                    $refs[] = Arr::only($source, ['ma_nguon', 'phien_ban', 'ma_doan', 'ma_san_pham', 'tieu_de', 'duong_dan']);
                }
                $cards[] = $card;
            }
            $skuWithSource = $meta['che_do'] === 'sku' && $bot->nguon_trich_dan;
            if (isset($meta['vi_tri_tham_chieu']) || $skuWithSource) {
                // Một cặp không còn đủ hai thẻ không thể dùng để so sánh hay gán lại thứ tự.
                if (count($cards) !== count($meta['ma_bien_the'])) {
                    $cards = $refs = [];
                    $meta['che_do'] = 'thieu_nguon';
                }
                foreach (array_keys($refs) as $index) {
                    $refs[$index]['nhan'] = 'S'.($index + 1);
                }
            }
            $unchanged = isset($meta['doi_chieu_the']) && $cards && count($cards) === count($meta['ma_bien_the'])
                && $meta['doi_chieu_the'] === array_map(SizeGuidance::fingerprint(...), $cards);
            if (isset($meta['doi_chieu_danh_sach'])) {
                // Lý do chọn một xe có thể phụ thuộc cả giá hoặc tồn của xe thứ hai.
                $unchanged = count($cards) === 1;
                foreach ($meta['doi_chieu_danh_sach'] as $id => $fingerprint) {
                    if (! isset($current[$id]) || $fingerprint !== SizeGuidance::fingerprint($current[$id])) {
                        $unchanged = false;
                        break;
                    }
                }
                if (! $unchanged) {
                    $cards = $refs = [];
                    $meta['che_do'] = 'thieu_nguon';
                }
            }
            if (isset($meta['ngoai_ngan_sach'])) {
                if ($unchanged) {
                    $extra['ngoai_ngan_sach'] = $meta['ngoai_ngan_sach'];
                } else {
                    $cards = $refs = [];
                    $meta['che_do'] = 'thieu_nguon';
                    $extra['cho_xem_them'] = true;
                }
            }
            $bot->tuVan = Arr::only($meta, ['che_do', 'kiem_tra_luc', 'phien_ban_bo_loc', 'phien_ban_ngu_canh', 'vi_tri_tham_chieu']) + $extra + [
                'san_pham' => $cards, 'nguon' => $refs, 'da_cap_nhat' => true, 'cap_nhat_luc' => now('UTC')->toISOString(),
            ];
            // Giữ câu trả lời có nguồn khi vừa xác nhận lại đủ phiên bản. Giá và tồn luôn ở thẻ mới.
            $verified = (isset($meta['vi_tri_tham_chieu']) || $skuWithSource) && $refs && count($refs) === count($cards);
            if ($meta['ma_bien_the'] && ! $verified && ! $unchanged) {
                $bot->noi_dung = count($cards) === count($meta['ma_bien_the'])
                    ? 'Bạn có thể xem giá và tình trạng hiện tại của từng lựa chọn bên dưới.'
                    : 'Có gợi ý hoặc nguồn không còn khả dụng. Hãy hỏi lại để được tư vấn mới.';
            }
        }
    }
}
