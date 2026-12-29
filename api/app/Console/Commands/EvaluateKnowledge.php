<?php

namespace App\Console\Commands;

use App\Models\NguonTriThuc;
use App\Services\ProductCatalog;
use App\Services\Rag\KnowledgeDocument;
use App\Services\Rag\KnowledgeEvaluationSet;
use App\Services\Rag\KnowledgeSearch;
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
        $stamps = NguonTriThuc::query()->whereIn('ma_nguon', array_column(
            array_filter($cases, fn ($case) => isset($case['dau_tu_lieu'])), 'code'
        ))->get(['ma_nguon', 'phien_ban', 'metadata'])
            ->mapWithKeys(fn ($row) => [$row->ma_nguon.'@'.$row->phien_ban => $row->metadata['dau_tu_lieu'] ?? null]);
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
                $target = $case['code'].'@'.($case['version'] ?? substr($case['dau_tu_lieu'], 0, 12));
                $correct = static fn (string $ref) => isset($case['dau_tu_lieu'])
                    ? str_starts_with($ref, $case['code'].'@') && $stamps->get($ref) === $case['dau_tu_lieu']
                    : $ref === $target;
                $ok = array_any($refs, $correct);
                $hit += (int) $ok;
                $firstCorrect = isset($refs[0]) && $correct($refs[0]);
                $first += (int) $firstCorrect;
                if ($this->option('top1') && $ok && ! $firstCorrect) {
                    $target .= ' · sai hạng 1';
                    $ok = false;
                }
                // Chỉ tính thuộc tính ở kết quả đầu, không lấy cỡ hoặc thông số từ một nguồn khác.
                foreach ($this->checks($case, $results[0] ?? []) as $metric => $matches) {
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

    /** Đáp án là dữ liệu do người biên tập chốt, không suy ngược từ bảng hiện hành. */
    private function checks(array $case, array $top): array
    {
        $checks = [];
        if (isset($case['thong_so'])) {
            $checks['thong_so'] = KnowledgeDocument::canonical($case['thong_so'])
                === KnowledgeDocument::canonical($top['thong_so_phu_hop'] ?? []);
        }
        if (isset($case['khung'])) {
            $expected = str_replace('M/L', 'ML', $case['khung']);
            $actual = str_replace('M/L', 'ML', array_column($top['khoang_phu_hop'] ?? [], 'khung'));
            sort($expected, SORT_STRING);
            sort($actual, SORT_STRING);
            $checks['khung'] = isset($top['khoang_phu_hop']) && $actual === $expected;
        }
        if (isset($case['khung_hoi'])) {
            $checks['khung_hoi'] = str_replace('M/L', 'ML', $top['khung_hoi'] ?? '') === str_replace('M/L', 'ML', $case['khung_hoi'])
                && ($top['ket_qua_khung_hoi'] ?? null) === $case['ket_qua_khung_hoi'];
        }

        return $checks;
    }
}
