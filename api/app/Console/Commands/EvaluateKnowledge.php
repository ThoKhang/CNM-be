<?php

namespace App\Console\Commands;

use App\Services\ProductCatalog;
use App\Services\Rag\KnowledgeEvaluationSet;
use App\Services\Rag\KnowledgeSearch;
use Illuminate\Console\Command;
use InvalidArgumentException;

final class EvaluateKnowledge extends Command
{
    protected $signature = 'rag:evaluate {--preview : Gồm cả bản nháp mới nhất}';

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
        $this->info($preview ? 'Tập phát triển · gồm bản nháp' : 'Tập phát triển · chỉ nguồn đã duyệt');
        $positives = $hit = $first = $empty = 0;
        $times = [];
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
            $refs = array_map(fn ($r) => $r['ma_nguon'].'@'.$r['phien_ban'], $results);
            if ($case['code'] !== null) {
                $positives++;
                $target = $case['code'].'@'.$case['version'];
                $ok = in_array($target, $refs, true);
                $hit += (int) $ok;
                $first += (int) (($refs[0] ?? null) === $target);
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

        return $hit === $positives && $empty === $negative ? self::SUCCESS : self::FAILURE;
    }
}
