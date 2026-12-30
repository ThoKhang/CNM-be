<?php

namespace App\Services\Chat\Evaluation;

use App\Services\Chat\CatalogAdvisor;
use App\Services\Chat\CatalogVocabulary;
use App\Services\Chat\PriceReference;
use App\Services\Rag\KnowledgeDocument;

final readonly class AdviceBenchmark
{
    public function __construct(private CatalogAdvisor $advisor) {}

    /** Mỗi kịch bản là một khách mới. Chỉ dùng kết quả thực của lượt trước, kể cả khi sai. */
    public function run(array $scenario, BenchmarkSnapshot $snapshot, bool $preview): array
    {
        $filters = $last = $rows = [];
        $waiting = false;
        foreach ($scenario['turns'] as $i => $turn) {
            $start = hrtime(true);
            $text = CatalogVocabulary::fold($turn['question']);
            $useCards = PriceReference::positionOnly($text) ? $waiting : PriceReference::requested($text);
            $answer = $this->advisor->advise($turn['question'], $filters, null, $preview, $useCards ? $last : []);
            $ms = round((hrtime(true) - $start) / 1e6, 3);
            $errors = self::check($turn, $answer, $snapshot);
            $rows[] = [
                'id' => $scenario['id'], 'turn' => $i + 1, 'ms' => $ms, 'errors' => $errors,
                'mode' => $answer['che_do'], 'skus' => array_column($answer['san_pham'], 'ma_sku'),
            ];

            $changed = ! isset($answer['bo_loc']['ma_sku']) && $answer['bo_loc'] != $filters;
            if ($changed) {
                $filters = $answer['bo_loc'];
            }
            // Giống ChatMessageService, chỉ giữ vị trí thẻ qua tối đa một lượt hỏi lại.
            $clarifying = $answer['cho_moc_gia'] ?? false;
            if (! $clarifying || $waiting || $changed) {
                $last = in_array($answer['che_do'], ['tu_van', 'so_sanh'], true) ? $answer['san_pham'] : [];
            }
            $waiting = $clarifying;
        }

        return $rows;
    }

    public static function check(array $turn, array $answer, BenchmarkSnapshot $snapshot): array
    {
        $errors = [];
        if ($turn['mode'] !== $answer['che_do']) {
            $errors[] = 'che_do';
        }
        if (($turn['anchor'] ?? false) !== ($answer['cho_moc_gia'] ?? false)) {
            $errors[] = 'moc_gia';
        }
        if (($turn['login'] ?? false) && ! str_contains($answer['noi_dung'], 'đăng nhập')) {
            $errors[] = 'dang_nhap';
        }
        $filters = $turn['filters'] ?? [];
        $observed = array_intersect_key($answer['bo_loc'], $filters);
        if (json_encode(KnowledgeDocument::canonical($filters)) !== json_encode(KnowledgeDocument::canonical($observed))
            || array_intersect(array_keys($answer['bo_loc']), $turn['absent'] ?? [])) {
            $errors[] = 'bo_loc';
        }
        $cards = $answer['san_pham'];
        $expected = array_column($turn['cards'], null, 'sku');
        $skus = array_column($cards, 'ma_sku');
        if ($skus !== array_column($turn['cards'], 'sku')) {
            $errors[] = count($expected) === count($skus) && ! array_diff(array_keys($expected), $skus)
                ? 'thu_tu' : 'sku';
        }
        foreach ($expected as $sku => $target) {
            $live = $snapshot->variants[$sku] ?? null;
            // Màu bắt buộc có thể đổi dù mã, giá và tồn vẫn giữ nguyên. Màu ưu tiên chỉ dùng xếp hạng.
            if (! $live || $live['gia_ban'] !== $target['price'] || $live['con_hang'] !== $target['stock']
                || (isset($filters['mau_sac']) && $live['mau_sac'] !== $filters['mau_sac'])
                || in_array($live['mau_sac'], (array) ($filters['loai_tru_mau_sac'] ?? []), true)) {
                $errors[] = 'du_lieu_mau';
            }
        }
        $charts = [];
        foreach ($cards as $card) {
            $sku = $card['ma_sku'];
            $live = $snapshot->variants[$sku] ?? null;
            if (! $live || ! array_all(array_keys($live), fn ($key) => array_key_exists($key, $card) && $live[$key] === $card[$key])) {
                $errors[] = 'the_khac_sql';
            }
            if (! $card['con_hang'] && $answer['che_do'] !== 'sku') {
                $errors[] = 'goi_y_het_hang';
            }
            $target = $expected[$sku] ?? null;
            if ($target) {
                if ($card['gia_ban'] !== $target['price']) {
                    $errors[] = 'gia';
                }
                if ($card['con_hang'] !== $target['stock']) {
                    $errors[] = 'ton';
                }
                if ($card['minh_hoa'] !== ($target['demo'] ?? false)) {
                    $errors[] = 'minh_hoa';
                }
                if (($card['ma_bang_co'] ?? null) !== ($target['chart'] ?? null)
                    || self::frames($card['khung_tham_khao'] ?? []) !== self::frames($target['frames'] ?? [])) {
                    $errors[] = 'bang_co';
                }
            }
            if (isset($card['ma_bang_co']) || isset($card['khung_tham_khao']) || isset($answer['bo_loc']['chieu_cao_cm'])) {
                $chart = $card['ma_bang_co'] ?? '';
                $charts[$chart] = $card['ma_san_pham'];
                if (! $chart || ! in_array(str_replace('M/L', 'ML', $card['kich_thuoc_khung'] ?? ''), self::frames($card['khung_tham_khao'] ?? []), true)) {
                    $errors[] = 'khung_sku';
                }
            }
        }
        foreach ($answer['nguon'] as $ref) {
            $chart = $ref['ma_nguon'];
            if (! isset($charts[$chart]) || ! $snapshot->cites($ref, $charts[$chart])) {
                $errors[] = 'trich_dan';
            }
            unset($charts[$chart]);
        }
        if ($charts) {
            $errors[] = 'thieu_trich_dan';
        }

        return array_values(array_unique($errors));
    }

    private static function frames(array $frames): array
    {
        $frames = str_replace('M/L', 'ML', $frames);
        sort($frames, SORT_STRING);

        return $frames;
    }
}
