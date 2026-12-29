<?php

namespace App\Services\Chat\Evaluation;

use App\Services\ProductCatalog;
use App\Services\Rag\KnowledgeReader;
use App\Services\Rag\KnowledgeSearch;
use App\Services\Rag\LocalIndex;
use App\Services\Rag\RetrievalScore;
use RuntimeException;

final readonly class ChatBenchmark
{
    public function __construct(
        private KnowledgeSearch $search,
        private KnowledgeReader $reader,
        private ProductCatalog $catalog,
        private AdviceBenchmark $advice,
    ) {}

    public function run(BenchmarkSet $set, bool $preview): array
    {
        $snapshot = new BenchmarkSnapshot($this->catalog, $this->reader, $preview);
        $retrieval = $turns = $failed = [];
        foreach ($set->retrieval as $case) {
            $retrieval[] = $this->retrieve($case, $snapshot, $preview);
        }
        foreach ($set->advice as $scenario) {
            foreach ($this->advice->run($scenario, $snapshot, $preview) as $row) {
                if ($row['errors']) {
                    $failed[$row['id']] = true;
                }
                $turns[] = $row;
            }
        }
        if ($snapshot->fingerprint !== (new BenchmarkSnapshot($this->catalog, $this->reader, $preview))->fingerprint) {
            throw new RuntimeException('Dữ liệu thay đổi trong khi đo. Hãy chạy lại trên dữ liệu ổn định.');
        }
        $errors = [];
        foreach ([...$retrieval, ...$turns] as $row) {
            foreach ($row['errors'] as $error) {
                $errors[$error] = ($errors[$error] ?? 0) + 1;
            }
        }

        return [
            'scope' => $preview ? 'preview' : 'public',
            'index' => LocalIndex::MODEL, 'top_k' => min(4, max(1, config('rag.top_k'))),
            'snapshot_sha256' => $snapshot->fingerprint,
            'sources' => count($snapshot->sources), 'products' => count($snapshot->products), 'variants' => count($snapshot->variants),
            'retrieval' => self::summarize($retrieval),
            'advice' => [
                'passed' => count($set->advice) - count($failed), 'total' => count($set->advice),
                'turns' => self::stats($turns),
                'multi_turn' => self::multiTurn($set->advice, $failed),
            ],
            'errors' => $errors, 'results' => [...$retrieval, ...$turns],
        ];
    }

    private function retrieve(array $case, BenchmarkSnapshot $snapshot, bool $preview): array
    {
        $negative = $case['code'] === null;
        $slug = $case['slug'] ?? null;
        $id = $slug === null ? null : ($snapshot->products[$slug] ?? null);
        $available = $negative ? null : $snapshot->score->rank($case, array_keys($snapshot->sources)) !== null;
        $errors = [];
        $hits = [];
        $ms = null;
        if ($slug !== null && $id === null) {
            $errors[] = 'thieu_san_pham';
        } else {
            $args = [$case['question'], $case['type'] ?? null, $id];
            $start = hrtime(true);
            $hits = $preview ? $this->search->preview(...$args) : $this->search->search(...$args);
            $ms = round((hrtime(true) - $start) / 1e6, 3);
            $hits = array_slice($hits, 0, 4);
        }
        $refs = [];
        foreach ($hits as $hit) {
            if (! $snapshot->cites($hit, $id)) {
                $errors[] = 'trich_dan';
            }
            $refs[] = $hit['ma_nguon'].'@'.$hit['phien_ban'];
        }
        $rank = $available ? $snapshot->score->rank($case, $refs) : null;
        if ($negative && $refs) {
            $errors[] = 'du_nguon';
        } elseif ($available === false) {
            $errors[] = 'nguon_chua_san_sang';
        } elseif ($available && $rank !== 1) {
            $errors[] = ! $refs ? 'khong_tim_thay' : ($rank ? 'sai_hang_dau' : 'sai_nguon');
        }
        $checks = RetrievalScore::checks($case, $hits[0] ?? []);
        foreach ($checks as $key => $correct) {
            $checks[$key] = $rank === 1 && $correct;
            if ($rank === 1 && ! $correct) {
                $errors[] = $key;
            }
        }

        return [
            'id' => $case['id'], 'group' => $negative ? 'negative' : explode('-', $case['code'])[0],
            'available' => $available, 'rank' => $rank, 'checks' => $checks, 'ms' => $ms,
            'errors' => array_values(array_unique($errors)),
            'refs' => array_map(fn ($hit) => $hit['ma_nguon'].'@'.$hit['phien_ban'].'#'.$hit['ma_doan'], $hits),
        ];
    }

    private static function summarize(array $rows): array
    {
        $positives = $hits = $first = $ready = 0;
        $reciprocal = 0.0;
        $groups = $checks = [];
        foreach ($rows as $row) {
            $groups[$row['group']][] = $row;
            if ($row['group'] === 'negative') {
                continue;
            }
            $positives++;
            $ready += (int) $row['available'];
            if ($row['rank']) {
                $hits++;
                $first += (int) ($row['rank'] === 1);
                $reciprocal += 1 / $row['rank'];
            }
            foreach ($row['checks'] as $key => $passed) {
                $checks[$key] ??= ['passed' => 0, 'total' => 0];
                $checks[$key]['total']++;
                $checks[$key]['passed'] += (int) $passed;
            }
        }

        return self::stats($rows) + [
            'positives' => $positives, 'available' => $ready, 'hit1' => $first, 'hit4' => $hits,
            'mrr4' => $positives ? round($reciprocal / $positives, 5) : null,
            'groups' => array_map(self::stats(...), $groups), 'checks' => $checks,
        ];
    }

    private static function multiTurn(array $cases, array $failed): array
    {
        $multi = array_filter($cases, fn ($scenario) => count($scenario['turns']) > 1);

        return ['passed' => count(array_filter($multi, fn ($s) => ! isset($failed[$s['id']]))), 'total' => count($multi)];
    }

    private static function stats(array $rows): array
    {
        $ms = array_filter(array_column($rows, 'ms'), fn ($time) => $time !== null);
        sort($ms, SORT_NUMERIC);

        return [
            'passed' => count(array_filter($rows, fn ($r) => ! $r['errors'])), 'total' => count($rows),
            'timed' => count($ms),
            'p50_ms' => $ms ? $ms[(int) ceil(count($ms) * 0.50) - 1] : null,
            'p95_ms' => $ms ? $ms[(int) ceil(count($ms) * 0.95) - 1] : null,
        ];
    }
}
