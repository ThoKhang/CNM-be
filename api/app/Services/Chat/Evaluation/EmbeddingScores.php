<?php

namespace App\Services\Chat\Evaluation;

use App\Services\Rag\EmbeddingVector;

final class EmbeddingScores
{
    /** Chấm trên cùng tập ứng viên. Đáp án chỉ dùng sau khi đã xếp hạng. */
    public static function rank(#[\SensitiveParameter] array $query, #[\SensitiveParameter] array $documents, ?string $target): array
    {
        $scores = [];
        foreach ($documents as $code => $vector) {
            $scores[$code] = EmbeddingVector::cosine($query, $vector);
        }
        ksort($scores, SORT_STRING);
        arsort($scores, SORT_NUMERIC);
        $top = array_slice($scores, 0, 3, preserve_keys: true);
        $values = array_values($top);
        $position = array_search($target, array_keys($scores), true);

        return [
            'rank' => $position === false ? null : $position + 1,
            'top3' => array_map(static fn ($value) => round($value, 6), $top),
            'gap' => round($values[0] - $values[1], 6),
        ];
    }

    public static function summary(array $results, array $documents): array
    {
        $positive = array_filter($results, fn ($row) => $row['code'] !== null);
        $summary = [
            'questions' => count($results), 'positive' => count($positive),
            'outside_sample' => count($results) - count($positive),
            'document_index_ms' => self::latency(array_column($documents, 'index_ms')),
            'query_embedding_ms' => self::latency(array_column($results, 'embedding_ms')),
            'semantic_ranking_ms' => self::latency(array_column($results, 'ranking_ms')),
        ];
        foreach (['gemini', 'local_cosine'] as $method) {
            $rows = array_column($positive, $method);
            $ranks = array_column($rows, 'rank');
            $summary[$method] = [
                'hit1' => count(array_filter($ranks, fn ($rank) => $rank === 1)),
                'hit3' => count(array_filter($ranks, fn ($rank) => $rank !== null && $rank <= 3)),
                'mrr' => $ranks ? round(array_sum(array_map(fn ($rank) => $rank ? 1 / $rank : 0, $ranks)) / count($ranks), 4) : null,
            ];
        }
        if (! $results || array_key_exists('published_first', $results[0])) {
            $summary['published_search_hit1'] = count(array_filter($positive, fn ($r) => $r['published_first'] === $r['code']));
        }
        foreach ($results as $row) {
            if ($row['code'] === null) {
                continue;
            }
            $group = $row['group'];
            $summary['groups'][$group] ??= ['total' => 0, 'gemini_hit1' => 0, 'local_cosine_hit1' => 0];
            $summary['groups'][$group]['total']++;
            foreach (['gemini', 'local_cosine'] as $method) {
                $summary['groups'][$group][$method.'_hit1'] += (int) ($row[$method]['rank'] === 1);
            }
        }

        return $summary;
    }

    public static function latency(array $times): array
    {
        $times = array_values(array_filter($times, fn ($value) => $value !== null));
        sort($times, SORT_NUMERIC);
        $n = count($times);

        return [
            'n' => $n,
            'p50' => $n ? $times[(int) ceil($n * 0.5) - 1] : null,
            'p95' => $n ? $times[(int) ceil($n * 0.95) - 1] : null,
            'max' => $n ? $times[$n - 1] : null,
        ];
    }
}
