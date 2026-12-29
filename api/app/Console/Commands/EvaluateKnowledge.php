<?php

namespace App\Console\Commands;

use App\Models\NguonTriThuc;
use App\Services\ProductCatalog;
use App\Services\Rag\KnowledgeEvaluationSet;
use App\Services\Rag\KnowledgeSearch;
use App\Services\Rag\RetrievalScore;
use Illuminate\Console\Command;
use InvalidArgumentException;

final class EvaluateKnowledge extends Command
{
    protected $signature = 'rag:evaluate {--preview : Gồm cả bản nháp mới nhất}
        {--top1 : Yêu cầu đúng nguồn đầu tiên cho mọi câu có đáp án}';

    protected $description = 'Kiểm tra truy hồi trên bộ câu hỏi phát triển, không đo sinh câu trả lời.';

    public function handle(KnowledgeSearch $search, ProductCatalog $catalog, KnowledgeEvaluationSet $set): int
    {
        try {
            $cases = $set->cases();
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $preview = $this->option('preview');
        // Cùng tài liệu có thể là v1 trên máy mới và v2 khi nâng cấp. Chỉ so dấu
        // của đúng phiên bản được truy hồi, không lấy phiên bản mới nhất làm đáp án.
        $score = new RetrievalScore(NguonTriThuc::query()->whereIn('ma_nguon', array_filter(array_column($cases, 'code')))
            ->get(['ma_nguon', 'phien_ban', 'loai', 'dau_noi_dung', 'metadata']));
        $this->info($preview ? 'Tập phát triển · gồm bản nháp' : 'Tập phát triển · chỉ nguồn đã duyệt');
        $positives = $hit = $first = $empty = 0;
        $times = [];
        $totals = $passed = ['thong_so' => 0, 'khung' => 0, 'khung_hoi' => 0];
        foreach ($cases as $case) {
            $slug = $case['slug'] ?? null;
            $productId = $slug !== null ? $catalog->visible()->where('duong_dan_tinh', $slug)->value('ma_san_pham') : null;
            if ($slug !== null && ! $productId) {
                $this->error("Thiếu sản phẩm thử $slug. Kiểm tra ShopCatalogSeeder.");

                return self::FAILURE;
            }
            $args = [$case['question'], $case['type'] ?? null, $productId];
            $start = hrtime(true);
            $results = $preview ? $search->preview(...$args) : $search->search(...$args);
            $times[] = (hrtime(true) - $start) / 1e6;
            $results = array_slice($results, 0, 4);
            $refs = array_map(fn ($r) => $r['ma_nguon'].'@'.$r['phien_ban'], $results);
            if ($case['code'] !== null) {
                $positives++;
                $stamp = $case['dau_tu_lieu'] ?? $case['dau_bai'] ?? null;
                $target = $case['code'].'@'.($case['version'] ?? substr($stamp, 0, 12));
                $rank = $score->rank($case, $refs);
                $ok = $rank !== null;
                $hit += (int) $ok;
                $firstCorrect = $rank === 1;
                $first += (int) $firstCorrect;
                if ($this->option('top1') && $ok && ! $firstCorrect) {
                    $target .= ' · sai hạng 1';
                    $ok = false;
                }
                // Chỉ tính thuộc tính ở kết quả đầu, không lấy cỡ hoặc thông số từ một nguồn khác.
                foreach (RetrievalScore::checks($case, $results[0] ?? []) as $metric => $matches) {
                    $totals[$metric]++;
                    if ($firstCorrect && $matches) {
                        $passed[$metric]++;
                    } else {
                        $target .= ' · sai '.$metric;
                        $ok = false;
                    }
                }
            } else {
                $target = '∅';
                $ok = $refs === [];
                $empty += (int) $ok;
            }
            $this->line($case['id'].($ok ? ' OK ' : ' LỆCH ').$target.' → '.(implode(', ', $refs) ?: '∅'));
        }
        sort($times);
        $negative = count($cases) - $positives;
        $p95 = $times[(int) ceil(count($times) * 0.95) - 1];
        $this->info(sprintf('Đúng hạng 1 %d/%d · Hit@4 %d/%d · Trả rỗng đúng %d/%d · p95 truy hồi %.2f ms',
            $first, $positives, $hit, $positives, $empty, $negative, $p95));

        foreach (['thong_so' => 'Thông số', 'khung' => 'Tập cỡ khung', 'khung_hoi' => 'Cỡ được hỏi'] as $metric => $label) {
            if ($totals[$metric]) {
                $this->info("$label đúng ở hạng 1 · {$passed[$metric]}/{$totals[$metric]}");
            }
        }

        $ranked = $this->option('top1') ? $first : $hit;

        return $ranked === $positives && $empty === $negative && $passed === $totals ? self::SUCCESS : self::FAILURE;
    }
}
