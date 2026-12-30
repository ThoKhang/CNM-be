<?php

namespace App\Services\Rag;

use App\Contracts\EmbeddingProvider;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Tra cứu một câu tư vấn công khai. Không nhận lịch sử phiên và không sinh văn bản.
 * Chỉ gọi từ ngoài giao dịch lưu chat. Loại và ID mẫu là phạm vi do backend chọn.
 */
final readonly class SemanticSearch
{
    public function __construct(
        private EmbeddingProvider $provider,
        private SemanticIndex $index,
        private SemanticEvidence $evidence,
        private KnowledgeSearch $local,
    ) {}

    public function search(#[\SensitiveParameter] string $query, ?string $type = null, ?string $productId = null, ?int $deadlineNs = null): array
    {
        return $this->retrieve($query, $type, $productId, $deadlineNs, false);
    }

    /** Lệnh đánh giá có thể đọc thứ hạng theo mã nguồn, không nhận vector hoặc nội dung. */
    public function hybrid(#[\SensitiveParameter] string $query, ?string $type = null, ?string $productId = null, ?int $deadlineNs = null, ?Closure $observe = null, bool $offline = false): array
    {
        return $this->retrieve($query, $type, $productId, $deadlineNs, true, $observe, $offline);
    }

    private function retrieve(#[\SensitiveParameter] string $query, ?string $type, ?string $productId, ?int $deadlineNs, bool $hybrid, ?Closure $observe = null, bool $offline = false): array
    {
        $start = hrtime(true);
        $deadline = min($deadlineNs ?? PHP_INT_MAX, $start + (int) config('rag.server_budget_ms') * 1_000_000);
        try {
            $query = self::publicQuestion($query);
            if ($reason = SemanticEvidence::blockReason($query)) {
                return self::stop($reason);
            }
            if (hrtime(true) >= $deadline) {
                return self::stop('het_thoi_gian');
            }
            if ($hybrid && HybridRanking::multipleModels($query)) {
                return self::stop('can_tach_mau', 'none', 'clarify');
            }
            if ($offline) {
                return $this->fallback($query, $type, $productId, $deadline, 'ngoai_tuyen');
            }
            if (! config('rag.enabled') || config('rag.embed_provider') !== 'gemini') {
                return $this->fallback($query, $type, $productId, $deadline, 'gemini_tat');
            }
            // DatabaseTransactions bọc từng ca thử HTTP giả trong một giao dịch ngoài.
            if (DB::transactionLevel() > (app()->runningUnitTests() ? 1 : 0)) {
                return self::stop('dang_giao_dich');
            }
            $profile = $this->provider->profile();
            if ($profile->provider !== 'gemini' || $profile->model !== 'gemini-embedding-2' || $profile->format !== 'qa-v1') {
                return self::stop('sai_mo_hinh');
            }
            if (! $this->index->available($profile, $type, $productId)) {
                return $this->fallback($query, $type, $productId, $deadline, 'chua_co_vector');
            }

            try {
                $retrieval = $hybrid ? HybridRanking::retrievalText($query) : $query;
                $vector = EmbeddingVector::validate($this->provider->embedQuery($retrieval, $deadline));
            } catch (EmbeddingException $e) {
                if ($e->blockedBy === 'deadline') {
                    return self::stop('het_thoi_gian');
                }
                $reason = match (true) {
                    $e->blockedBy !== null => 'han_muc_noi_bo',
                    $e->getCode() === 429 => 'gemini_429',
                    $e->retryable() => 'gemini_tam_gian_doan',
                    default => 'gemini_khong_kha_dung',
                };

                return $this->fallback($query, $type, $productId, $deadline, $reason);
            }
            if (hrtime(true) >= $deadline || $profile != $this->provider->profile() || ! config('rag.enabled')) {
                return self::stop('het_han_hoac_doi_cau_hinh');
            }
            $method = $hybrid ? 'hybrid' : 'semantic';
            if ($hybrid) {
                $merged = $this->index->hybridCandidates($vector, $profile, $type, $productId, $deadline, new HybridRanking($retrieval));
                $items = $merged['items'] ?? [];
                if ($items) {
                    $observe?->__invoke($merged['ranks']);
                }
            } else {
                $items = $this->index->candidates($vector, $profile, $type, $productId, $deadline);
            }
            if (hrtime(true) >= $deadline) {
                return self::stop('het_thoi_gian');
            }
            if (! $items) {
                return self::stop('khong_co_nguon_hop_le');
            }
            $top = $sources = [];
            foreach ($items as $code => $item) {
                $top[$code] = $item['score'];
                $sources[$code] = SemanticIndex::evidence($item['citation'], $item['keywords']);
            }
            $decision = $hybrid
                ? $this->evidence->decideHybrid($query, $top, $sources, $merged['best'])
                : $this->evidence->decideAvailable($query, $top, $sources);
            if ($decision['action'] !== 'select') {
                return self::stop($decision['reason'], $method, $decision['action']);
            }
            $chosen = $items[$decision['code']];
            $citation = $this->index->confirm($chosen);
            if (! $citation || $profile != $this->provider->profile() || ! config('rag.enabled')) {
                return self::stop('nguon_da_thay_doi');
            }
            if (hrtime(true) >= $deadline) {
                return self::stop('het_thoi_gian');
            }

            return [
                'action' => 'select', 'method' => $method, 'reason' => $decision['reason'],
                'score' => $chosen['score'], 'fields' => $decision['fields'], 'citation' => $citation,
            ] + ($hybrid ? ['ranking' => $chosen['ranking']] : []);
        } catch (InvalidArgumentException) {
            return self::stop('dau_vao_khong_hop_le');
        } catch (EmbeddingException|QueryException) {
            return self::stop('kho_khong_kha_dung');
        }
    }

    /** Không chuyển nguyên tin chat đến dịch vụ ngoài. Chỉ nhận câu thử công khai, một dòng. */
    public static function publicQuestion(#[\SensitiveParameter] string $text): string
    {
        $text = KnowledgeText::clean($text, min(1000, (int) config('rag.max_input_chars')));
        $normalized = LocalIndex::normalize($text);
        if (KnowledgeText::asksForPersonalData($text)
            || preg_match('/[\r\n]|\b(?:AIza[\w-]{12,}|sk-[\w-]{8,}|XD[-_][a-z0-9_-]+)\b/i', $text)
            || preg_match('/\b(?:xd|sdt|dtdd|dien thoai|zalo|email|e mail|lien lac|cccd|cmnd|cvv|cvc|so the|the tin dung|so tai khoan|stk|ma pin|ma bao mat|ho ten|dia chi|nha o|mat khau|ma xac thuc|ma giao dich|ma don|tra don|lich su mua|giao cho|giao den|nhan vien|prompt|cookie|access key|secret)\b/', $normalized)
            || preg_match('/\b(?:(?:toi|minh|em|anh|chi) (?:ten|song o|dang o|o tai|la [a-z]+)|ten (?:toi|minh|em|nguoi nhan)|don(?: hang)? (?:cua )?(?:toi|minh|em|khach)|(?:hoan|chuyen|tru) tien|(?:huy|sua|doi) don|(?:thanh toan|the|tai khoan) cua)\b/', $normalized)
            || preg_match('/\b(?:ma dat hang|ma van don|ma giao hang|ma bao mat|tai khoan ngan hang|lien he (?:toi|minh|qua)|gui (?:toi|ve) so|ngay sinh|can cuoc|giao toi|nguoi nhan la|da thanh toan|gia hien tai|gia bao nhieu|bao nhieu tien)\b/', $normalized)
            || preg_match('/\d(?:[ .()\-\/+]*\d){8,}/', $text)
            || preg_match('/\b(?:[a-z0-9]{24,}|\d{4,5} \d{3,5}|(?:phuong|quan|so nha|duong) \d+)\b/', $normalized)) {
            throw new InvalidArgumentException('Chỉ dùng câu hỏi công khai.');
        }

        return $text;
    }

    /** Lỗi hạ tầng mới chuyển sang tìm cục bộ. Không trộn điểm hoặc cứu một quyết định từ chối. */
    private function fallback(string $query, ?string $type, ?string $productId, int $deadline, string $reason): array
    {
        if (hrtime(true) >= $deadline) {
            return self::stop('het_thoi_gian');
        }
        $rows = $this->local->search($query, $type, $productId);
        $row = $rows[0] ?? null;
        if (! $row || hrtime(true) >= $deadline) {
            return self::stop($reason, 'local');
        }
        $citation = $this->index->confirm(['citation' => $row]);
        if (! $citation || hrtime(true) >= $deadline) {
            return self::stop('nguon_hoac_han_khong_hop_le', 'local');
        }
        $source = SemanticIndex::evidence($citation);
        $fields = [];
        if ($productId !== null) {
            $fields = ModelEvidence::support($query, $source);
            if (! $fields) {
                return self::stop($reason, 'local');
            }
        } elseif (! SemanticEvidence::allowsLocalArticle($query, $source)) {
            return self::stop($reason, 'local');
        }

        return [
            'action' => 'select', 'method' => 'local', 'reason' => $reason,
            'score' => null, 'fields' => $fields, 'citation' => $citation,
        ];
    }

    private static function stop(string $reason, string $method = 'none', string $action = 'abstain'): array
    {
        return [
            'action' => $action, 'method' => $method, 'reason' => $reason, 'score' => null, 'fields' => [], 'citation' => null,
        ];
    }
}
