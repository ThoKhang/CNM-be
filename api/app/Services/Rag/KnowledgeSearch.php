<?php

namespace App\Services\Rag;

use App\Models\DoanTriThuc;
use App\Models\NguonTriThuc;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

final class KnowledgeSearch
{
    // Trùng từ trong thân bài chưa đủ. Cần thêm bằng chứng từ tiêu đề, từ khóa hoặc cụm liền nhau.
    private const MIN_ARTICLE_RELEVANCE = 2.0;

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
        if (($type !== null && ! in_array($type, $types, true)) || KnowledgeText::asksForPersonalData($query)) {
            return [];
        }
        $question = null;
        if ($productId !== null) {
            $question = ProductQuestion::parse($query, $type);
            if (! $question) {
                return [];
            }
            $type = $question->type;
            // Có khóa cấu trúc thì tra trực tiếp, kể cả khi câu chỉ có một từ ngắn như “líp”.
            if ($type === 'bang_co' || $question->fields !== []) {
                return $this->structured($question, $productId, $preview);
            }
        }
        $text = LocalIndex::normalize($query);
        $article = null;
        if ($productId === null) {
            $article = ArticleQuestion::parse($text);
            if (! $article) {
                return [];
            }
            $text = $article->text;
        }
        $terms = array_unique(LocalIndex::terms($text));
        if (! $terms) {
            return [];
        }
        // Với câu không gắn mẫu, ArticleQuestion kiểm tra các cụm dễ nhầm.
        $phrases = [];
        if ($productId !== null) {
            preg_match_all('/\b(?:bao hanh|doi tra|tra hang|doi hang|phi giao hang|phi van chuyen|phi ship|thoi gian giao hang|tra gop|hoan tien|huy don|dia chi|danh gia|khung|kich thuoc khung|di hoc|di lam)\b/', $text, $found);
            $phrases = $found[0];
        }
        $scope = static function (Builder $sources) use ($preview, $type, $types, $productId) {
            $sources->whereIn('loai', $type ? [$type] : $types)->where('ma_san_pham', $productId)->readable($preview);
        };

        // FULLTEXT giới hạn số vector cần đọc. Đối chiếu từ nguyên vẹn để loại va chạm của feature hashing.
        $candidates = DoanTriThuc::query()->whereHas('source', $scope)
            ->where('mo_hinh', LocalIndex::MODEL)->select('doan_tri_thuc.*')
            ->selectRaw('MATCH(van_ban_tim) AGAINST (? IN NATURAL LANGUAGE MODE) AS score', [implode(' ', $terms)])
            ->orderByDesc('score');
        if ($article) {
            // Từ ngắn hoặc bản vừa nhập trong giao dịch có thể cùng điểm FULLTEXT bằng 0.
            // Phân hạng theo số từ khớp trước khi lấy 32 vector, tránh chỉ đọc 32 bài cũ nhất.
            $words = array_slice($terms, 0, 16);
            $match = "LOCATE(?, CONCAT(' ', van_ban_tim, ' ')) > 0";
            $sum = implode(' + ', array_fill(0, count($words), "($match)"));
            $candidates->orderByRaw("($sum) DESC", array_map(fn ($word) => " $word ", $words));
        }
        $matches = $candidates->orderBy('id')->limit(32)->get();

        $vector = LocalIndex::vector($text);
        $scores = $relevance = [];
        foreach ($matches as $chunk) {
            $overlap = count(array_intersect($terms, explode(' ', $chunk->van_ban_tim)));
            if ($overlap < min(2, count($terms)) || $overlap / count($terms) < 0.6
                || ($article && ! $article->accepts($chunk->van_ban_tim, $chunk->noi_dung))
                || array_any($phrases, fn ($phrase) => ! str_contains(' '.$chunk->van_ban_tim.' ', ' '.$phrase.' '))) {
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
                if ($article) {
                    $relevance[$chunk->id] = $article->relevance($chunk->van_ban_tim, $chunk->noi_dung, $terms, $overlap);
                    // Cụm tra cứu ngắn, nguyên văn ("đường nhựa", "gravel") có thể chỉ nằm trong thân bài.
                    $exactPhrase = count($terms) <= 2 && str_contains(' '.$chunk->van_ban_tim.' ', ' '.$text.' ');
                    if (! $exactPhrase && $relevance[$chunk->id] < self::MIN_ARTICLE_RELEVANCE) {
                        continue;
                    }
                }
                $scores[$chunk->id] = $cosine;
            }
        }
        $lexical = array_flip(array_keys($scores));
        arsort($scores);
        $cosineRank = array_flip(array_keys($scores));
        foreach ($scores as $id => $value) {
            $scores[$id] = 1 / (61 + $lexical[$id]) + 1 / (61 + $cosineRank[$id]) + ($relevance[$id] ?? 0) / 61;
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
                || $source->chunks->find($id)?->noi_dung !== $chunk->noi_dung
                || ($question && ! $question->accepts($source->metadata, $chunk->noi_dung))) {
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

    private function structured(ProductQuestion $question, string $productId, bool $preview): array
    {
        if ($measurement = $question->measurement) {
            $match = $this->reader->sizeRanges($productId, $measurement->height, $preview);

            return $match && $question->accepts($match['nguon']['metadata'])
                ? [$measurement->describe($match)] : [];
        }
        $source = $this->reader->productSource($productId, $question->type, $preview);
        if (! $source) {
            return [];
        }
        if ($question->type === 'bang_co') {
            $chunk = $source->chunks->sole();

            return $question->accepts($source->metadata)
                ? [KnowledgeReader::citation($source, $chunk->id, $chunk->noi_dung)] : [];
        }
        foreach ($source->chunks as $chunk) {
            if ($details = $question->details($source->metadata, $chunk->noi_dung)) {
                return [KnowledgeReader::citation($source, $chunk->id, $chunk->noi_dung)
                    + ['thong_so_phu_hop' => $details]];
            }
        }

        return [];
    }
}
