<?php

namespace App\Services\Rag;

use App\Contracts\EmbeddingProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Sleep;
use InvalidArgumentException;

final class EmbeddingBatch
{
    private const TYPES = ['huong_dan', 'faq', 'san_pham', 'bang_co'];

    private const PENDING = ['loi', 'can_tao_lai', 'chua_tao'];

    public function __construct(
        private readonly EmbeddingProvider $provider,
        private readonly EmbeddingStore $store,
        private readonly EmbeddingBudget $budget,
    ) {}

    public function run(string $scope, ?string $limit, bool $live): array
    {
        $profile = $this->provider->profile();
        if ($profile->provider !== 'gemini') {
            throw new InvalidArgumentException('Lệnh tạo theo lô chỉ hỗ trợ Gemini.');
        }
        $types = match ($scope) {
            'articles' => ['huong_dan', 'faq'],
            'all' => self::TYPES,
            default => in_array($scope, self::TYPES, true) ? [$scope] : throw new InvalidArgumentException('Phạm vi nguồn không hợp lệ.'),
        };
        $size = EmbeddingBudget::limit($limit ?? config('rag.embedding_batch'), 10, 'Số đoạn mỗi lô');
        if ($live && (! config('rag.enabled') || ! preg_match('/\A[!-~]+\z/', (string) config('rag.gemini_key')))) {
            throw new InvalidArgumentException('Kiểm tra RAG_ENABLED và cấu hình Gemini ở backend.');
        }
        $lock = $live ? Cache::lock('rag:embedding-batch:gemini', 1200) : null;
        if ($lock && ! $lock->get()) {
            return ['status' => 'busy', 'created' => 0, 'budget' => $this->budget->status()];
        }
        try {
            $items = $this->store->inventory($types);
            $counts = array_count_values(array_column($items, 'state'));
            $pending = array_values(array_filter($items, fn ($item) => in_array($item['state'], self::PENDING, true)));
            // Ưu tiên lỗi đang chờ phục hồi, sau đó đến bài hướng dẫn, FAQ, sản phẩm và bảng cỡ.
            $order = static fn ($item) => [array_search($item['state'], self::PENDING, true),
                array_search($item['type'], self::TYPES, true), $item['code'], $item['part']];
            usort($pending, fn ($a, $b) => $order($a) <=> $order($b));
            $before = $this->budget->status();
            $selected = array_slice($pending, 0, $size);
            $interval = max(1, (int) ceil(60 / $before['limit_minute']));
            $report = [
                'profile' => $profile->attributes(), 'scope' => $scope, 'batch_size' => $size,
                'interval_seconds' => $interval, 'inventory_before' => $counts,
                'pending_before' => count($pending), 'budget' => $before,
                'max_requests' => $before['blocked_by'] ? 0 : min(count($selected), $before['remaining_day']),
                'plan' => array_map(fn ($item) => array_diff_key($item, ['id' => 1, 'digest' => 1]), $selected),
                'created' => 0, 'results' => [],
            ];
            if (! $live) {
                return ['status' => 'preview'] + $report;
            }
            if (! $selected) {
                return ['status' => isset($counts['khong_khop_phieu']) || isset($counts['dang_xu_ly']) ? 'waiting' : 'up_to_date'] + $report;
            }
            if ($before['blocked_by']) {
                return ['status' => 'blocked'] + $report;
            }
            $report['status'] = 'batch_done';
            foreach ($selected as $index => $item) {
                if ($index > 0) {
                    Sleep::for($interval)->seconds();
                }
                if ($this->budget->status()['blocked_by']) {
                    $report['status'] = 'blocked';
                    break;
                }
                $step = ['code' => $item['code'], 'part' => $item['part']];
                $start = hrtime(true);
                try {
                    $saved = $this->store->index($item['id'], $item['digest']);
                } catch (EmbeddingException $error) {
                    $report['status'] = $error->blockedBy ? 'blocked' : 'interrupted';
                    $report['error'] = $step + [
                        'http_status' => $error->getCode() ?: null, 'retryable' => $error->retryable(),
                        'retry_after_seconds' => $error->retryAfterSeconds, 'blocked_by' => $error->blockedBy,
                    ];
                    break;
                } catch (InvalidArgumentException) {
                    $report['status'] = 'interrupted';
                    $report['error'] = $step + ['reason' => 'review_required'];
                    break;
                }
                $report['results'][] = $step + [
                    'saved' => $saved, 'elapsed_ms' => round((hrtime(true) - $start) / 1_000_000, 2),
                ];
                if (! $saved) {
                    // Nguồn thay đổi hoặc có tác vụ khác nhận đoạn. Xem trước lại trước lô kế tiếp.
                    $report['status'] = 'changed';
                    break;
                }
                $report['created']++;
                if ($report['created'] >= $report['max_requests']) {
                    if ($report['created'] < count($selected)) {
                        $report['status'] = 'blocked';
                    }
                    break;
                }
            }
            $report['budget'] = $this->budget->status();

            return $report;
        } finally {
            $lock?->release();
        }
    }
}
