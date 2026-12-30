<?php

namespace App\Services\Chat\Evaluation;

use App\Contracts\EmbeddingProvider;
use App\Services\Rag\EmbeddingBudget;
use App\Services\Rag\EmbeddingException;
use App\Services\Rag\LocalIndex;
use Illuminate\Support\Sleep;
use InvalidArgumentException;

/** Chỉ đo truy hồi trên kho cố định. Không nhận câu hỏi người dùng hoặc sinh câu trả lời. */
final class EmbeddingEvaluation
{
    public function __construct(
        private readonly EmbeddingProvider $provider,
        private readonly EmbeddingCorpus $corpus,
        private readonly EmbeddingBudget $budget,
    ) {}

    public function run(bool $live, string $from, string $limit, string $suite = '4c4'): array
    {
        $profile = $this->provider->profile();
        if ($profile->provider !== 'gemini' || $profile->model !== 'gemini-embedding-2' || $profile->format !== 'qa-v1') {
            throw new InvalidArgumentException('Cần Gemini Embedding 2, định dạng qa-v1.');
        }
        if ($live && (! app()->environment(['local', 'testing']) || ! config('rag.enabled')
            || ! preg_match('/\A[!-~]+\z/', (string) config('rag.gemini_key')))) {
            throw new InvalidArgumentException('Kiểm tra môi trường local và cấu hình Gemini ở backend.');
        }
        $set = $this->corpus->dataset($suite);
        $start = array_search($from, array_column($set['questions'], 'id'), true);
        if ($start === false) {
            throw new InvalidArgumentException('Mã câu phải thuộc bộ đã chọn.');
        }
        $size = EmbeddingBudget::limit($limit, 150, 'Số câu');
        $cases = array_slice($set['questions'], $start, $size);
        [$audit, $semantic, $lexical, $types] = $this->corpus->load($set['documents'], $live);
        $budget = $this->budget->status();
        $interval = max(1, (int) ceil(60 / $budget['limit_minute']));
        $report = [
            'dataset' => $suite, 'sha256' => $set['sha256'],
            'profile' => $profile->attributes(), 'audit' => $audit, 'date_utc' => now('UTC')->toIso8601String(),
            'first_case' => $from, 'last_case' => $cases[count($cases) - 1]['id'],
            'question_count' => count($cases), 'interval_seconds' => $interval,
            'embed_cap_ms' => config('rag.embed_cap_ms'), 'budget_before' => $budget,
            'max_requests' => ! $audit['valid'] || $budget['blocked_by'] ? 0 : min(count($cases), $budget['remaining_day']),
            'attempts' => 0,
        ];
        if (! $audit['valid'] || ! $live) {
            return ['status' => $audit['valid'] ? 'preview' : 'incomplete_corpus'] + $report;
        }

        $results = [];
        foreach ($cases as $index => $case) {
            if ($index > 0) {
                Sleep::for($interval)->seconds();
            }
            $startNs = hrtime(true);
            try {
                $query = $this->provider->embedQuery($case['question']);
            } catch (EmbeddingException $e) {
                $report['attempts'] += (int) ($e->blockedBy === null);
                $report['error'] = [
                    'step' => $case['id'], 'http_status' => $e->getCode() ?: null,
                    'blocked_by' => $e->blockedBy, 'retryable' => $e->retryable(),
                    'retry_after_seconds' => $e->retryAfterSeconds,
                ];
                break;
            }
            $report['attempts']++;
            $embeddingMs = self::elapsed($startNs);
            $startNs = hrtime(true);
            $rank = EmbeddingScores::rank($query, $semantic, $case['code']);
            $rankingMs = self::elapsed($startNs);
            $local = LocalIndex::vector(LocalIndex::normalize($case['question']));
            $results[] = [
                'id' => $case['id'], 'group' => $case['group'], 'code' => $case['code'],
                'type' => $types[$case['code']] ?? 'ngoai_pham_vi',
                'gemini' => $rank, 'local_cosine' => EmbeddingScores::rank($local, $lexical, $case['code']),
                'embedding_ms' => $embeddingMs, 'ranking_ms' => $rankingMs,
            ];
        }
        if ($audit !== $this->corpus->load($set['documents'])[0] || $profile != $this->provider->profile()) {
            throw new InvalidArgumentException('Kho, vector hoặc cấu hình thay đổi khi đo. Hủy kết quả.');
        }

        $report['status'] = isset($report['error']) ? 'interrupted'
            : (count($results) === count($set['questions']) ? 'complete' : 'partial');

        return $report + [
            'budget_after' => $this->budget->status(), 'summary' => self::summary($results), 'results' => $results,
        ];
    }

    public static function summary(array $rows): array
    {
        $summary = EmbeddingScores::summary($rows, []);
        unset($summary['document_index_ms'], $summary['published_search_hit1']);
        $summary['by_type'] = [];
        // Hai mốc khảo sát cố định trước phép đo. Không dùng các mốc này để trả lời khách hàng.
        $probe = ['min_cosine' => 0.70, 'min_gap' => 0.02, 'correct' => 0, 'wrong' => 0, 'outside_accepted' => 0, 'outside_rejected' => 0, 'positive_rejected' => 0];
        foreach ($rows as $row) {
            $type = $row['type'];
            $rank = $row['gemini'];
            $accepted = max($rank['top3']) >= $probe['min_cosine'] && $rank['gap'] >= $probe['min_gap'];
            if ($row['code'] === null) {
                $probe[$accepted ? 'outside_accepted' : 'outside_rejected']++;

                continue;
            }
            $probe[$accepted ? ($rank['rank'] === 1 ? 'correct' : 'wrong') : 'positive_rejected']++;
            $summary['by_type'][$type] ??= ['total' => 0, 'hit1' => 0, 'hit3' => 0, 'local_hit1' => 0];
            $summary['by_type'][$type]['total']++;
            $summary['by_type'][$type]['hit1'] += (int) ($rank['rank'] === 1);
            $summary['by_type'][$type]['hit3'] += (int) ($rank['rank'] !== null && $rank['rank'] <= 3);
            $summary['by_type'][$type]['local_hit1'] += (int) ($row['local_cosine']['rank'] === 1);
        }
        $summary['probe'] = $probe;

        return $summary;
    }

    private static function elapsed(int $start): float
    {
        return round((hrtime(true) - $start) / 1_000_000, 3);
    }
}
