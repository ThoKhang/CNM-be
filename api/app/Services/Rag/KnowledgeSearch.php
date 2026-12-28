<?php

namespace App\Services\Rag;

use App\Models\DoanTriThuc;
use App\Models\NguonTriThuc;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

final class KnowledgeSearch
{
    public function __construct(private readonly KnowledgeReader $reader) {}

    /** Truy hồi công khai. Phần tra SKU phải cung cấp ID mẫu trước khi tìm mô tả hoặc bảng cỡ. */
    public function search(string $query, ?string $type = null, ?string $productId = null): array
    {
        return $this->rank($query, $type, $productId, false);
    }

    /** Chỉ gọi từ lệnh nội bộ để kiểm tra dữ liệu trước khi duyệt. */
    public function preview(string $query, ?string $type = null, ?string $productId = null): array
    {
        if (! app()->runningInConsole()) {
            throw new InvalidArgumentException('Chỉ xem trước bằng Artisan.');
        }

        return $this->rank($query, $type, $productId, true);
    }

    private function rank(string $query, ?string $type, ?string $productId, bool $preview): array
    {
        if (mb_strlen($query) > 1000 || ($productId !== null && ! preg_match('/\A[1-9][0-9]{0,19}\z/', $productId))) {
            throw new InvalidArgumentException('Câu hỏi hoặc mã sản phẩm không hợp lệ.');
        }
        $types = $productId === null ? ['faq', 'huong_dan'] : ['san_pham', 'bang_co'];
        if ($type !== null && ! in_array($type, $types, true)) {
            return [];
        }
        $text = LocalIndex::normalize($query);
        $terms = array_unique(LocalIndex::terms($text));
        if (! $terms) {
            return [];
        }
        // Tách riêng các cụm dễ nhầm như “đổi trả” và “đổi giá”.
        preg_match_all('/\b(?:bao hanh|doi tra|tra hang|doi hang|phi giao hang|phi van chuyen|phi ship|thoi gian giao hang|tra gop|hoan tien|huy don|dia chi|danh gia|khung|kich thuoc khung|di hoc|di lam)\b/', $text, $phrases);
        $scope = static function (Builder $sources) use ($preview, $type, $types, $productId) {
            $sources->whereIn('loai', $type ? [$type] : $types)->where('ma_san_pham', $productId);
            if (! $preview) {
                $sources->published();

                return;
            }
            $sources->whereIn('id', NguonTriThuc::selectRaw('MAX(id)')->groupBy('ma_nguon'))
                ->where(fn ($q) => $q->whereNull('ngay_duyet')->orWhere(fn ($active) => $active->published()))
                ->where(fn ($q) => $q->whereNull('het_hieu_luc')->orWhere('het_hieu_luc', '>', now()));
        };

        // FULLTEXT giới hạn số vector cần đọc. Đối chiếu từ nguyên vẹn để loại va chạm của feature hashing.
        $matches = DoanTriThuc::query()->whereHas('source', $scope)
            ->where('mo_hinh', LocalIndex::MODEL)->select('doan_tri_thuc.*')
            ->selectRaw('MATCH(van_ban_tim) AGAINST (? IN NATURAL LANGUAGE MODE) AS score', [implode(' ', $terms)])
            ->orderByDesc('score')->orderBy('id')->limit(32)->get();

        $vector = LocalIndex::vector($text);
        $scores = [];
        foreach ($matches as $chunk) {
            $overlap = count(array_intersect($terms, explode(' ', $chunk->van_ban_tim)));
            if ($overlap < min(2, count($terms)) || $overlap / count($terms) < 0.6
                || array_any($phrases[0], fn ($phrase) => ! str_contains(' '.$chunk->van_ban_tim.' ', ' '.$phrase.' '))) {
                continue;
            }
            $cosine = 0;
            foreach ($chunk->vec as $i => $weight) {
                if (! is_int($weight) && ! is_float($weight)) {
                    continue 2;
                }
                if ($weight) {
                    $cosine += $weight * $vector[$i];
                }
            }
            if ($cosine > 0 && is_finite($cosine)) {
                $scores[$chunk->id] = $cosine;
            }
        }
        $lexical = array_flip(array_keys($scores));
        arsort($scores);
        $cosineRank = array_flip(array_keys($scores));
        foreach ($scores as $id => $value) {
            $scores[$id] = 1 / (61 + $lexical[$id]) + 1 / (61 + $cosineRank[$id]);
        }
        arsort($scores);
        $top = array_slice(array_keys($scores), 0, 8);
        if (! $top) {
            return [];
        }
        $byId = $matches->keyBy('id');
        // Đọc lại sau khi xếp hạng để loại nguồn vừa bị thu hồi.
        $sources = NguonTriThuc::query()->whereIn('id', $matches->whereIn('id', $top)->pluck('nguon_id'))
            ->where($scope)->with('chunks')->get()->filter($this->reader->current(...))->keyBy('id');
        $seen = $counts = $results = [];
        foreach ($top as $id) {
            $chunk = $byId[$id];
            $source = $sources->get($chunk->nguon_id);
            if (! $source || ($counts[$source->id] ?? 0) >= 2 || isset($seen[$chunk->noi_dung])
                || $source->chunks->find($id)?->noi_dung !== $chunk->noi_dung) {
                continue;
            }
            $seen[$chunk->noi_dung] = true;
            $counts[$source->id] = ($counts[$source->id] ?? 0) + 1;
            $results[] = KnowledgeReader::citation($source, $id, $chunk->noi_dung);
            if (count($results) >= min(4, max(1, config('rag.top_k')))) {
                break;
            }
        }

        return $results;
    }
}
