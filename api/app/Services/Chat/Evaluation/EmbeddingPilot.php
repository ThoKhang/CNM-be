<?php

namespace App\Services\Chat\Evaluation;

use App\Contracts\EmbeddingProvider;
use App\Models\NguonTriThuc;
use App\Services\Rag\EmbeddingBudget;
use App\Services\Rag\EmbeddingException;
use App\Services\Rag\EmbeddingStore;
use App\Services\Rag\KnowledgeFile;
use App\Services\Rag\KnowledgeReader;
use App\Services\Rag\KnowledgeSearch;
use App\Services\Rag\LocalIndex;
use Illuminate\Support\Sleep;
use InvalidArgumentException;

/** Thí nghiệm 4C.2 chỉ dùng đề công khai cố định, tách khỏi luồng chat và chỉ mục tìm kiếm local. */
final class EmbeddingPilot
{
    public const FINGERPRINT = '7ec04e9d317667a5608eee70d569bfb13008070738633cb57af3df5c3d6e6f49';

    private const INTERVAL_SECONDS = 3;

    public function __construct(
        private readonly EmbeddingProvider $provider,
        private readonly EmbeddingBudget $budget,
        private readonly EmbeddingStore $store,
        private readonly KnowledgeReader $reader,
        private readonly KnowledgeSearch $search,
    ) {}

    public function run(bool $live, ?string $from = null): array
    {
        $profile = $this->provider->profile();
        if ($profile->provider !== 'gemini' || $profile->model !== 'gemini-embedding-2' || $profile->format !== 'qa-v1') {
            throw new InvalidArgumentException('Bộ 4C.2 yêu cầu Gemini Embedding 2 với định dạng qa-v1.');
        }
        if ($live && (! app()->environment(['local', 'testing']) || ! config('rag.enabled')
            || ! preg_match('/\A[!-~]+\z/', (string) config('rag.gemini_key')))) {
            throw new InvalidArgumentException('Kiểm tra môi trường local, RAG_ENABLED và cấu hình Gemini ở backend.');
        }
        $set = $this->dataset();
        $questions = $set['questions'];
        if ($from !== null) {
            $offset = array_search($from, array_column($questions, 'id'), true);
            if ($offset === false) {
                throw new InvalidArgumentException('Mã bắt đầu phải thuộc bộ 4C.2.');
            }
            $questions = array_slice($questions, $offset);
        }
        $snapshot = $this->snapshot($set['documents']);
        $semantic = $lexical = $documents = $results = [];
        foreach ($snapshot as $code => [$version, $id, $text]) {
            $lexical[$code] = LocalIndex::vector(LocalIndex::normalize($text));
            $semantic[$code] = $this->store->read($id);
            $documents[$code] = ['version' => $version, 'reused' => $semantic[$code] !== null];
        }
        $missing = count(array_filter($semantic, fn ($vector) => $vector === null));
        $budget = $this->budget->status();
        $interval = max(self::INTERVAL_SECONDS, (int) ceil(60 / $budget['limit_minute']));
        $report = [
            'budget_before' => $budget,
            'dataset' => '4c2', 'sha256' => self::FINGERPRINT,
            'profile' => $profile->attributes(), 'date_utc' => now('UTC')->toIso8601String(),
            'first_case' => $questions[0]['id'], 'question_count' => count($questions),
            'missing_vectors' => $missing, 'max_requests' => $missing + count($questions),
            'interval_seconds' => $interval, 'embed_cap_ms' => config('rag.embed_cap_ms'),
        ];
        if (! $live) {
            return $report + ['status' => 'preview', 'documents' => $documents, 'attempts' => 0];
        }
        if ($budget['blocked_by'] !== null) {
            throw new InvalidArgumentException('Hạn mức đang chặn yêu cầu. Xem rag:embedding-batch --json trước khi thử lại.');
        }

        $attempts = 0;
        try {
            foreach ($snapshot as $code => [, $id]) {
                if ($semantic[$code] !== null) {
                    continue;
                }
                $step = $code;
                self::pace($attempts, $interval);
                $state = $this->budget->status();
                if ($state['blocked_by']) {
                    throw new EmbeddingException('Tạm dừng trước khi lập chỉ mục.', retryAfterSeconds: $state['wait_seconds'], blockedBy: $state['blocked_by']);
                }
                $start = hrtime(true);
                $created = $this->store->index($id, $set['documents'][$code]);
                $attempts += (int) $created;
                $documents[$code]['index_ms'] = $created ? self::elapsed($start) : null;
                $documents[$code]['reused'] = ! $created;
                $semantic[$code] = $this->store->read($id);
                if ($semantic[$code] === null) {
                    throw new InvalidArgumentException("Không có vector hợp lệ cho $code. Kiểm tra nguồn và lượt xử lý khác.");
                }
            }

            foreach ($questions as $case) {
                $step = $case['id'];
                self::pace($attempts, $interval);
                $start = hrtime(true);
                $vector = $this->provider->embedQuery($case['question']);
                $attempts++;
                $embeddingMs = self::elapsed($start);
                $start = hrtime(true);
                $ranked = EmbeddingScores::rank($vector, $semantic, $case['code']);
                $rankingMs = self::elapsed($start);
                $local = LocalIndex::vector(LocalIndex::normalize($case['question']));
                $results[] = [
                    'id' => $step, 'group' => $case['group'], 'code' => $case['code'],
                    'gemini' => $ranked, 'local_cosine' => EmbeddingScores::rank($local, $lexical, $case['code']),
                    'published_first' => $this->search->search($case['question'])[0]['ma_nguon'] ?? null,
                    'embedding_ms' => $embeddingMs, 'ranking_ms' => $rankingMs,
                ];
            }
        } catch (EmbeddingException $e) {
            // Không tự thử lại hoặc chấm một phần như cả bộ. Không ghi nội dung HTTP hay vector.
            if ($e->blockedBy === null) {
                $attempts++;
            }
            $report['error'] = [
                'step' => $step, 'http_status' => $e->getCode() ?: null,
                'retryable' => $e->retryable(), 'retry_after_seconds' => $e->retryAfterSeconds,
            ];
            if ($e->blockedBy !== null) {
                $report['error']['blocked_by'] = $e->blockedBy;
            }
        }
        if ($snapshot !== $this->snapshot($set['documents']) || $profile != $this->provider->profile()) {
            throw new InvalidArgumentException('Nguồn hoặc cấu hình đã đổi trong lúc chạy. Hủy kết quả.');
        }
        foreach ($snapshot as $code => [, $id]) {
            if ($semantic[$code] !== null && $this->store->read($id) !== $semantic[$code]) {
                throw new InvalidArgumentException('Vector đã thay đổi trong lúc chạy. Hủy kết quả.');
            }
        }

        return $report + [
            'status' => isset($report['error']) ? 'interrupted' : (count($results) === count($set['questions']) ? 'complete' : 'partial'),
            'budget_after' => $this->budget->status(),
            'attempts' => $attempts, 'documents' => $documents,
            'summary' => EmbeddingScores::summary($results, $documents), 'results' => $results,
        ];
    }

    private function dataset(): array
    {
        $bytes = @file_get_contents(resource_path('evaluation/4c2.json'), length: KnowledgeFile::MAX_BYTES + 1);
        $bytes = str_replace("\r\n", "\n", (string) $bytes);
        if (! hash_equals(self::FINGERPRINT, hash('sha256', $bytes))) {
            throw new InvalidArgumentException('Bộ đề 4C.2 bị thiếu hoặc khác bản đã khóa.');
        }

        return KnowledgeFile::decode($bytes, '4c2.json', false);
    }

    private function snapshot(array $pinned): array
    {
        $rows = NguonTriThuc::published()->whereIn('ma_nguon', array_keys($pinned))->with('chunks')->get();
        $sources = $this->reader->confirmed($rows)->keyBy('ma_nguon');
        $snapshot = [];
        foreach ($pinned as $code => $digest) {
            $source = $sources->get($code);
            if (! $source || $source->loai !== 'huong_dan' || $source->chunks->count() !== 1
                || ! hash_equals($digest, $source->dau_noi_dung)) {
                throw new InvalidArgumentException("Thiếu bản đã duyệt còn hạn khớp đề 4C.2 của $code.");
            }
            $chunk = $source->chunks->sole();
            $snapshot[$code] = [$source->phien_ban, $chunk->id, $source->tieu_de.' '.$chunk->noi_dung];
        }

        return $snapshot;
    }

    private static function pace(int $previous, int $interval): void
    {
        if ($previous > 0) {
            Sleep::for($interval)->seconds();
        }
    }

    private static function elapsed(int $start): float
    {
        return round((hrtime(true) - $start) / 1_000_000, 3);
    }
}
