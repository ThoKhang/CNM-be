<?php

namespace App\Services\Rag;

use App\Models\NguonTriThuc;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Quét kho công khai một lần cho cosine và tùy chọn xếp hạng theo từ khóa. */
final class SemanticIndex
{
    public function __construct(private readonly EmbeddingStore $store) {}

    private function eligible(EmbeddingProfile $profile, KnowledgeChecklist $checklist, ?string $type, ?string $productId): Builder
    {
        $types = $productId === null ? ['faq', 'huong_dan', 'san_pham', 'bang_co'] : ['san_pham', 'bang_co'];
        if (($type !== null && ! in_array($type, $types, true))
            || ($productId !== null && ! preg_match('/\A[1-9][0-9]{0,19}\z/', $productId))) {
            throw new InvalidArgumentException('Phạm vi nguồn không hợp lệ.');
        }
        $query = NguonTriThuc::published()->toBase()->useWritePdo()
            ->join('doan_tri_thuc as d', 'd.nguon_id', '=', 'nguon_tri_thuc.id')
            ->join('embedding_tri_thuc as e', 'e.doan_tri_thuc_id', '=', 'd.id')
            ->where('d.mo_hinh', LocalIndex::MODEL)->where('e.trang_thai', 'san_sang')
            ->whereIn('loai', $type ? [$type] : $types)
            ->whereIn('ma_nguon', $checklist->recommendedCodes());
        foreach ($profile->attributes() as $key => $value) {
            $query->where("e.$key", $value);
        }
        if ($productId !== null) {
            $query->where('ma_san_pham', $productId);
        }

        return $query;
    }

    public function available(EmbeddingProfile $profile, ?string $type, ?string $productId): bool
    {
        return $this->eligible($profile, new KnowledgeChecklist, $type, $productId)->exists();
    }

    /** Một lượt đọc MySQL cho cả hai thứ hạng, không giữ vector sau khi tính điểm. */
    private function scored(#[\SensitiveParameter] array $vector, EmbeddingProfile $profile, ?string $type, ?string $productId, int $deadlineNs, KnowledgeChecklist $checklist, ?HybridRanking $hybrid = null): array
    {
        $query = $this->eligible($profile, $checklist, $type, $productId)
            ->select(['e.id as eid', 'd.id as chunk', 'ma_nguon', 'phien_ban', 'loai', 'ma_san_pham', 'e.vec']);
        if ($hybrid) {
            $query->addSelect(['d.van_ban_tim', 'nguon_tri_thuc.tieu_de'])
                ->selectRaw('MATCH(d.van_ban_tim) AGAINST (? IN NATURAL LANGUAGE MODE) AS keyword_score', [$hybrid->keywords()]);
        }
        $ranked = [];
        foreach ($query->lazyById(48, 'e.id', 'eid') as $row) {
            if (hrtime(true) >= $deadlineNs) {
                return [];
            }
            try {
                $stored = json_decode((string) $row->vec, true, 3);
                if (! is_array($stored)) {
                    continue;
                }
                $score = EmbeddingVector::cosine($vector, $stored);
            } catch (EmbeddingException) {
                continue;
            }
            $ranked[] = [
                'score' => $score, 'code' => $row->ma_nguon, 'part' => (int) $row->chunk,
                'version' => (int) $row->phien_ban, 'type' => $row->loai, 'product' => (string) $row->ma_san_pham,
                'hash' => hash('sha256', $row->vec),
                'lexical' => $hybrid?->lexical($row->van_ban_tim, $row->tieu_de, (float) $row->keyword_score),
                'index_hash' => $hybrid ? hash('sha256', $row->tieu_de."\0".$row->van_ban_tim) : null,
            ];
        }

        return $ranked;
    }

    private function verified(array $match, ?array $item): ?array
    {
        $citation = $item['citation'] ?? null;
        if (! $citation || $citation['ma_nguon'] !== $match['code'] || (int) $citation['phien_ban'] !== $match['version']
            || $citation['loai'] !== $match['type'] || (string) $citation['ma_san_pham'] !== $match['product']) {
            return null;
        }

        return ['score' => round($match['score'], 6), 'hash' => $match['hash']] + $item;
    }

    public function hybridCandidates(#[\SensitiveParameter] array $vector, EmbeddingProfile $profile, ?string $type, ?string $productId, int $deadlineNs, HybridRanking $hybrid): array
    {
        $checklist = new KnowledgeChecklist;
        $ranked = $this->scored($vector, $profile, $type, $productId, $deadlineNs, $checklist, $hybrid);

        return HybridRanking::combine($ranked, function ($rows) use ($checklist, $deadlineNs) {
            $verified = $this->store->verifiedBatch($rows, $checklist, $deadlineNs);
            foreach ($verified as $id => $item) {
                $verified[$id] = $this->verified($rows[$id], $item);
            }

            return array_filter($verified);
        }, $deadlineNs);
    }

    /**
     * Chỉ giữ mã, điểm và dấu kiểm tra trong bộ nhớ sau mỗi lô. Kiểm chứng
     * những đoạn xếp cao trước khi đưa vào Top 3. Mỗi nguồn chỉ chiếm một vị trí.
     */
    public function candidates(#[\SensitiveParameter] array $vector, EmbeddingProfile $profile, ?string $type, ?string $productId, int $deadlineNs): array
    {
        $checklist = new KnowledgeChecklist;
        $ranked = $this->scored($vector, $profile, $type, $productId, $deadlineNs, $checklist);
        usort($ranked, static fn ($a, $b) => $b['score'] <=> $a['score']
            ?: strcmp($a['code'], $b['code']) ?: $a['part'] <=> $b['part']);
        $top = [];
        foreach ($ranked as $match) {
            if (hrtime(true) >= $deadlineNs) {
                return [];
            }
            if (isset($top[$match['code']])) {
                continue;
            }
            $score = round($match['score'], 6);
            if ($top && ! SemanticEvidence::withinRange(reset($top)['score'], $score)) {
                break;
            }
            $row = $this->store->verifiedCandidate($match['part'], $checklist, $match['hash']);
            if (! $item = $this->verified($match, $row)) {
                continue;
            }
            $top[$match['code']] = $item;
            if (count($top) === 3) {
                break;
            }
        }

        return $top;
    }

    /** Đọc lại cả phiếu sau quyết định để loại nguồn vừa bị thu hồi. */
    public function confirm(array $candidate): ?array
    {
        $previous = $candidate['citation'];
        $item = DB::transaction(fn () => $this->store->verifiedCandidate(
            (int) $previous['ma_doan'], new KnowledgeChecklist, $candidate['hash'] ?? null
        ));
        $fresh = $item['citation'] ?? null;

        return $fresh && $fresh === array_intersect_key($previous, $fresh) ? $fresh : null;
    }

    public static function evidence(array $citation, string $keywords = ''): array
    {
        return [
            'type' => $citation['loai'], 'title' => $citation['tieu_de'], 'body' => $citation['noi_dung'],
            'metadata' => ['tu_khoa' => $keywords] + ($citation['metadata'] ?? []),
            'sizes' => $citation['du_lieu_co']['khoang'] ?? null,
        ];
    }
}
