<?php

namespace App\Console\Commands;

use App\Services\Chat\Evaluation\EmbeddingCorpus;
use App\Services\Chat\Evaluation\EmbeddingScores;
use App\Services\Rag\EmbeddingBudget;
use App\Services\Rag\HybridRanking;
use App\Services\Rag\KnowledgeFile;
use App\Services\Rag\SemanticEvidence;
use App\Services\Rag\SemanticSearch;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Sleep;
use InvalidArgumentException;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

/** Chạy đúng các câu công khai cố định. Không đưa đáp án vào SemanticSearch. */
abstract class EvaluateSearch extends Command
{
    public function handle(): int
    {
        try {
            $live = (bool) $this->option('live');
            $report = $live ? Cache::lock('rag:retrieval-evaluation', 3600)->get(fn () => $this->measure(true)) : $this->measure(false);
            if ($report === false) {
                throw new InvalidArgumentException('Một lượt đánh giá tìm kiếm đang chạy.');
            }
        } catch (Throwable $e) {
            $report = ['status' => 'invalid', 'reason' => $e instanceof InvalidArgumentException ? $e->getMessage() : 'Kiểm tra cấu hình, MySQL và bộ câu.'];
        }
        $this->output->writeln(json_encode($report, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), OutputInterface::OUTPUT_RAW);

        return match ($report['status']) {
            'preview','complete' => self::SUCCESS,
            'invalid' => self::INVALID,
            default => self::FAILURE,
        };
    }

    private function measure(bool $live): array
    {
        $hybrid = static::DATASET === '4e';
        $auditSet = $hybrid && $this->option('audit');
        $holdout = $hybrid && $this->option('holdout');
        if ($auditSet && $holdout) {
            throw new InvalidArgumentException('Chỉ chọn một bộ đề.');
        }
        [$dataset, $hash] = match (true) {
            $auditSet => ['4e-audit', EvaluateHybridSearch::AUDIT_FINGERPRINT],
            $holdout => ['4e-holdout', EvaluateHybridSearch::HOLDOUT_FINGERPRINT],
            default => [static::DATASET, static::FINGERPRINT],
        };
        $bytes = str_replace("\r\n", "\n", (string) @file_get_contents(resource_path('evaluation/'.$dataset.'.json'), length: KnowledgeFile::MAX_BYTES + 1));
        if (! hash_equals($hash, hash('sha256', $bytes))) {
            throw new InvalidArgumentException('Đề đánh giá đã thay đổi.');
        }
        $cases = KnowledgeFile::decode($bytes, $dataset.'.json', true);
        // Giữ nguyên đề H để so sánh thứ hạng giữa các lần đo. Chỉ dùng tiêu chí khi chấm.
        if ($dataset === '4e') {
            $cases = EvaluateHybridSearch::withCriteria($cases);
        }
        $method = $hybrid ? 'hybrid' : 'semantic';
        foreach ($cases as $case) {
            $query = SemanticSearch::publicQuestion($case['question']);
            if (((bool) SemanticEvidence::blockReason($query) || ($hybrid && HybridRanking::multipleModels($query))) !== $case['local_stop']) {
                throw new InvalidArgumentException('Phạm vi gọi API của bộ đề đã thay đổi.');
            }
        }
        $subset = $hybrid ? $this->option('cases') : null;
        if ($subset !== null) {
            $ids = explode(',', $subset);
            $cases = array_values(array_filter($cases, fn ($row) => in_array($row['id'], $ids, true)));
            if (! $cases || count($ids) !== count($cases)) {
                throw new InvalidArgumentException('Danh sách mã câu trống, trùng hoặc ngoài bộ đề.');
            }
        }
        $count = count(array_filter($cases, fn ($case) => ! $case['local_stop']));
        $corpus = app(EmbeddingCorpus::class);
        $documents = $corpus->dataset()['documents'];
        [$audit] = $corpus->load($documents);
        $budget = app(EmbeddingBudget::class);
        $before = $budget->status();
        $report = ['dataset' => $dataset, 'sha256' => $hash, 'audit' => $audit, 'date_utc' => now('UTC')->toIso8601String(),
            'cases' => count($cases), 'max_requests' => $count, 'embed_cap_ms' => config('rag.embed_cap_ms'), 'budget_before' => $before];
        if ($hybrid) {
            if ($dataset === '4e') {
                $report['criteria_sha256'] = EvaluateHybridSearch::CRITERIA_FINGERPRINT;
            }
            $report['budget_ready_at_utc'] = $budget->earliestStart($count);
            $report['scope'] = $subset === null ? 'full' : 'subset';
            $report['case_ids'] = array_column($cases, 'id');
        }
        if (! $audit['valid']) {
            return ['status' => 'incomplete_corpus'] + $report;
        }
        if (! $live) {
            return ['status' => 'preview'] + $report;
        }
        if (! app()->environment(['local', 'testing']) || ($count > 0 && (! config('rag.enabled') || config('rag.embed_provider') !== 'gemini'
            || ! config('rag.gemini_key') || $before['blocked_by'] || $before['remaining_day'] < $count))) {
            throw new InvalidArgumentException('Kiểm tra môi trường, khóa và hạn mức trước khi chạy toàn bộ.');
        }
        $search = app(SemanticSearch::class);
        $report['results'] = [];
        $times = [];
        $outcomes = ['correct' => 0, 'wrong' => 0, 'missed' => 0, 'rejected' => 0, 'false_accept' => 0];
        if ($hybrid) {
            $outcomes += ['wrong_fields' => 0, 'wrong_action' => 0];
        }
        foreach ($cases as $case) {
            if (! $case['local_stop'] && $times) {
                Sleep::for((int) ceil(60 / $before['limit_minute']))->seconds();
            }
            $start = hrtime(true);
            $ranks = [];
            $result = $hybrid
                ? $search->hybrid($case['question'], observe: static function ($orders) use (&$ranks) {
                    $ranks = $orders;
                })
                : $search->search($case['question']);
            $ms = round((hrtime(true) - $start) / 1_000_000, 3);
            if ($result['method'] !== ($case['local_stop'] ? 'none' : $method)) {
                return ['status' => 'interrupted', 'step' => $case['id'], 'reason' => $result['reason'],
                    'elapsed_ms' => $ms, 'fallback_method' => $result['method'], 'fallback_action' => $result['action'],
                    'budget_after' => $budget->status()] + $report;
            }
            if (! $case['local_stop']) {
                $times[] = $ms;
            }
            $selected = $result['citation']['ma_nguon'] ?? null;
            // Chỉ tính ca dừng tại máy khi đúng lý do, tránh tính lỗi kỹ thuật thành kết quả đúng.
            if ($case['local_stop']) {
                $expectedReason = SemanticEvidence::blockReason($case['question']) ?? 'can_tach_mau';
                if ($result['reason'] !== $expectedReason) {
                    return ['status' => 'interrupted', 'step' => $case['id'], 'reason' => $result['reason'], 'budget_after' => $budget->status()] + $report;
                }
            }
            $outcome = match (true) {
                $hybrid && $selected === $case['expected'] && $case['action'] !== $result['action'] => 'wrong_action',
                $hybrid && $selected === $case['expected'] && (count($case['fields']) !== count($result['fields'])
                    || array_diff($case['fields'], $result['fields'])
                    || array_diff($result['fields'], $case['fields'])) => 'wrong_fields',
                $case['expected'] === null => $selected === null ? 'rejected' : 'false_accept',
                $selected === null => 'missed',
                $selected === $case['expected'] => 'correct',
                default => 'wrong',
            };
            $outcomes[$outcome]++;
            $report['results'][] = ['id' => $case['id'], 'expected' => $case['expected'], 'selected' => $selected, 'outcome' => $outcome,
                'method' => $result['method'], 'action' => $result['action'], 'reason' => $result['reason'], 'elapsed_ms' => $ms] + ($hybrid ? [
                    'orders' => $ranks, 'cosine' => $result['score'], 'ranking' => $result['ranking'] ?? null,
                    'fields' => $result['fields'],
                ] : []);
        }
        if ($corpus->load($documents)[0] !== $audit) {
            throw new InvalidArgumentException('Kho đã thay đổi. Bỏ kết quả lượt này.');
        }

        if ($hybrid) {
            $report['retrieval'] = self::retrieval($report['results']);
        }

        return ['status' => 'complete', 'budget_after' => $budget->status(), 'summary' => $outcomes, $method.'_ms' => EmbeddingScores::latency($times)] + $report;
    }

    /** Đo cùng câu có đáp án cho ba cách xếp hạng trước khi kiểm chứng. */
    private static function retrieval(array $results): array
    {
        $positives = array_filter($results, fn ($r) => $r['expected'] !== null);
        $stats = [];
        foreach (['keyword', 'semantic', 'hybrid'] as $method) {
            $hits = ['n' => count($positives), 'hit1' => 0, 'hit3' => 0, 'hit8' => 0, 'mrr8' => 0.0];
            foreach ($positives as $row) {
                $offset = array_search($row['expected'], $row['orders'][$method], true);
                if ($offset === false || $offset >= 8) {
                    continue;
                }
                $hits['hit1'] += (int) ($offset === 0);
                $hits['hit3'] += (int) ($offset < 3);
                $hits['hit8']++;
                $hits['mrr8'] += 1 / (1 + $offset);
            }
            $hits['mrr8'] = round($hits['mrr8'] / max(1, count($positives)), 6);
            $stats[$method] = $hits;
        }

        return $stats;
    }
}
