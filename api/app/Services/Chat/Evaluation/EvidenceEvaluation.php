<?php

namespace App\Services\Chat\Evaluation;

use App\Contracts\EmbeddingProvider;
use App\Services\Rag\SemanticEvidence;
use InvalidArgumentException;

/** Phát lại điểm Top 3 đã lưu. Không gửi văn bản, không tạo hoặc cập nhật vector. */
final class EvidenceEvaluation
{
    public function __construct(
        private readonly EmbeddingCorpus $corpus,
        private readonly EmbeddingProvider $provider,
        private readonly SemanticEvidence $selector,
    ) {}

    public function assess(string $suite, array $record): array
    {
        $set = $this->corpus->dataset($suite);
        $profile = $this->provider->profile()->attributes();
        $rows = $record['results'] ?? null;
        if (($record['dataset'] ?? null) !== $suite || ($record['sha256'] ?? null) !== $set['sha256']
            || ($record['profile'] ?? null) !== $profile || $profile['nha_cung_cap'] !== 'gemini'
            || ! in_array($record['status'] ?? '', ['complete', 'complete_after_resume'], true)
            || ! is_array($rows) || ! array_is_list($rows) || count($rows) !== count($set['questions'])) {
            throw new InvalidArgumentException('Cần báo cáo đầy đủ đúng phiên bản, mô hình và bộ câu.');
        }

        [$audit,,, $types, $evidence] = $this->corpus->load($set['documents'], withEvidence: true);
        if (! $audit['valid'] || ($record['audit'] ?? null) !== $audit) {
            throw new InvalidArgumentException('Báo cáo khác kho đã kiểm tra. Không so chéo hai phiên bản.');
        }
        $results = $latency = $elapsed = [];
        $groups = [];
        $totals = self::counters();
        foreach ($set['questions'] as $i => $question) {
            $row = $rows[$i];
            self::verify($row, $question, $types);
            $start = hrtime(true);
            $decision = $this->selector->decide($question['question'], $row['gemini']['top3'], $evidence);
            $ms = round((hrtime(true) - $start) / 1_000_000, 3);
            $latency[] = $ms;
            $elapsed[] = round($ms + $row['embedding_ms'] + $row['ranking_ms'], 3);

            // Chỉ chấm sau khi chọn. Mẫu thiếu căn cứ không được tính vào Top 1.
            $expected = $question['code'];
            $selected = $decision['code'];
            $outcome = match (true) {
                $expected === null => $selected === null ? 'negative_stopped' : 'negative_accepted',
                $selected === null => 'positive_stopped',
                $expected === $selected => 'positive_correct',
                default => 'positive_wrong',
            };
            $group = $question['group'];
            $groups[$group] ??= self::counters();
            $groups[$group][$outcome]++;
            $totals[$outcome]++;
            $results[] = ['id' => $question['id'], 'expected' => $expected, 'first' => array_key_first($row['gemini']['top3']),
                'outcome' => $outcome, 'decision_ms' => $ms] + $decision;
        }
        if ($this->corpus->load($set['documents'])[0] !== $audit) {
            throw new InvalidArgumentException('Kho thay đổi khi kiểm tra bằng chứng.');
        }

        return [
            'dataset' => $suite, 'sha256' => $set['sha256'], 'corpus_sha256' => $audit['corpus_sha256'],
            'baseline' => EmbeddingEvaluation::summary($rows), 'decisions' => $totals, 'groups' => $groups,
            'decision_ms' => EmbeddingScores::latency($latency), 'estimated_retrieval_ms' => EmbeddingScores::latency($elapsed),
            'results' => $results,
        ];
    }

    private static function counters(): array
    {
        return ['positive_correct' => 0, 'positive_wrong' => 0, 'positive_stopped' => 0, 'negative_stopped' => 0, 'negative_accepted' => 0];
    }

    private static function verify(array $row, array $question, array $types): void
    {
        foreach (['id', 'code', 'group'] as $key) {
            if (! array_key_exists($key, $row) || $row[$key] !== $question[$key]) {
                throw new InvalidArgumentException('Thiếu, trùng hoặc sai thứ tự và đáp án của bộ câu.');
            }
        }
        if (($row['type'] ?? null) !== ($types[$question['code']] ?? 'ngoai_pham_vi')
            || ! self::number($row['embedding_ms'] ?? null, 0, 60000) || ! self::number($row['ranking_ms'] ?? null, 0, 60000)) {
            throw new InvalidArgumentException('Sai loại nguồn hoặc thời gian đo.');
        }
        foreach (['gemini', 'local_cosine'] as $method) {
            $result = $row[$method] ?? [];
            $top = $result['top3'] ?? null;
            $rank = $result['rank'] ?? null;
            if (! is_array($top) || count($top) !== 3 || array_diff_key($top, $types) || ! array_key_exists('rank', $result)
                || ! self::number($result['gap'] ?? null, 0, 2)) {
                throw new InvalidArgumentException('Thiếu điểm hoặc sai mã nguồn.');
            }
            $last = 1;
            foreach ($top as $value) {
                if (! self::number($value, -1, $last)) {
                    throw new InvalidArgumentException('Sai thứ tự điểm tương đồng.');
                }
                $last = $value;
            }
            [$a,$b] = array_values($top);
            $key = array_search($question['code'], array_keys($top), true);
            $validRank = $question['code'] === null ? $rank === null
                : is_int($rank) && $rank >= 1 && $rank <= count($types)
                    && ($rank <= 3 ? $key === $rank - 1 : $key === false);
            if (! $validRank || abs($a - $b - $result['gap']) > 0.0000011) {
                throw new InvalidArgumentException('Hạng hoặc khoảng cách không khớp điểm.');
            }
        }
    }

    private static function number(mixed $value, float $min, float $max): bool
    {
        return (is_float($value) || is_int($value)) && is_finite($value) && $value >= $min && $value <= $max;
    }
}
