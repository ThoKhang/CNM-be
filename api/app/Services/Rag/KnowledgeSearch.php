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
        // Chiều cao là điều kiện số. Từ "1m65" không có trong các khoảng như 160–170 cm.
        if ($productId !== null && $type !== 'san_pham'
            && preg_match('/\d\s*(?:cm\b|m(?:\d|\b))/iu', $query)) {
            return $this->byHeight($query, $productId, $preview);
        }
        $text = LocalIndex::normalize($query);
        $terms = array_unique(LocalIndex::terms($text));
        if (! $terms) {
            return [];
        }
        // Tách riêng các cụm dễ nhầm như “đổi trả” và “đổi giá”.
        preg_match_all('/\b(?:bao hanh|doi tra|tra hang|doi hang|phi giao hang|phi van chuyen|phi ship|thoi gian giao hang|tra gop|hoan tien|huy don|dia chi|danh gia|khung|kich thuoc khung|di hoc|di lam)\b/', $text, $phrases);
        $scope = static function (Builder $sources) use ($preview, $type, $types, $productId) {
            $sources->whereIn('loai', $type ? [$type] : $types)->where('ma_san_pham', $productId)->readable($preview);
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
        // Giữ toàn bộ tối đa 32 ứng viên đến khi kiểm nguồn và loại trùng. Một tài liệu
        // dài có thể chiếm cả tám vị trí đầu nhưng chỉ được trả tối đa hai đoạn.
        $top = array_keys($scores);
        if (! $top) {
            return [];
        }
        $byId = $matches->keyBy('id');
        // Đọc lại sau khi xếp hạng để loại nguồn vừa bị thu hồi.
        $candidates = NguonTriThuc::query()->whereIn('id', $matches->whereIn('id', $top)->pluck('nguon_id')->unique())
            ->where($scope)->with('chunks')->get();
        $sources = $this->reader->confirmed($candidates, $preview)->keyBy('id');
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

    /** Chỉ nhận một chiều cao có đơn vị rõ ràng trong câu đã được xác định là hỏi cỡ. */
    private function byHeight(string $query, string $productId, bool $preview): array
    {
        $text = mb_strtolower($query);
        $pattern = '/(?<![\pL\d.,+\-])(?:[12]\d{2}(?:[.,]\d)?\s*cm|[12]m\d{2}|[12][.,]\d{2}\s*m)(?![\pL\d])/u';
        if (preg_match_all($pattern, $text, $parts, PREG_OFFSET_CAPTURE) !== 1) {
            return [];
        }
        [$value, $offset] = $parts[0][0];
        $rest = substr_replace($text, ' ', $offset, strlen($value));
        $intent = LocalIndex::normalize($rest);
        if (! preg_match('/\b(?:cao|khung|co xe|co nao|chon co|size|kich thuoc)\b/', $intent)
            || preg_match('/\b(?:can nang|banh|vong dau|yen|chieu dai|chieu rong|chan trong)\b/', $intent)) {
            return [];
        }
        $height = str_ends_with($value, 'cm')
            ? (float) str_replace(',', '.', $value)
            : (float) preg_replace('/\D/', '', $value);
        $match = $this->reader->sizeRanges($productId, $height, $preview);
        if (! $match) {
            return [];
        }
        if (! self::matchesEdition($intent, $match['nguon']['metadata'])) {
            return [];
        }

        return [$match['nguon'] + ['khoang_phu_hop' => $match['khoang_phu_hop']]];
    }

    /** Chỉ tra một mẫu. Nếu còn tên khác, đời khác hoặc tiêu chí ngoài câu hỏi cỡ, cần hỏi lại. */
    private static function matchesEdition(string $intent, array $metadata): bool
    {
        $name = LocalIndex::normalize($metadata['ten_san_pham']);
        $brand = LocalIndex::normalize($metadata['thuong_hieu']);
        $model = str_starts_with($name, $brand.' ') ? substr($name, strlen($brand) + 1) : $name;
        $edition = $metadata['tai_lieu'];
        $rest = str_replace([" $name ", " $model "], ' ', " $intent ");
        $rest = str_replace([' '.$edition['nam_mau'].' ', ' '.strtolower($edition['thi_truong']).' '], ' ', $rest);
        $sizing = ['cao', 'chieu', 'chon', 'mua', 'khung', 'size', 'kich', 'thuoc', 'vua', 'mac', 'di',
            'dung', 'lay', 'nao', 'co', 'doi', 'phien', 'mau', 'dong', 'nam', 'voi', 'thi', 'xe', 'dap',
            'em', 'anh', 'chi', 'nguoi', 'duoc', 'hop', 'nhat', 'khoang', 'la', 'bao', 'nhieu', 'cm'];

        return array_diff(LocalIndex::terms($rest), $sizing) === [];
    }
}
