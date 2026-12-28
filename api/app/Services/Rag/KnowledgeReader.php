<?php

namespace App\Services\Rag;

use App\Models\NguonTriThuc;
use InvalidArgumentException;

final class KnowledgeReader
{
    public function __construct(private readonly SourceLibrary $library) {}

    public function published(string $code, int $version): ?NguonTriThuc
    {
        if (! KnowledgeCode::valid($code) || $version < 1) {
            return null;
        }
        $source = NguonTriThuc::published()->where('ma_nguon', $code)->where('phien_ban', $version)
            ->with('chunks')->first();

        return $source && $this->current($source) ? $source : null;
    }

    /** Kiểm lại mã đoạn, mẫu, hạn và phiên bản khi trích dẫn sau một tác vụ dài. */
    public function resolve(string $code, int $version, string $chunkId): ?array
    {
        if (! preg_match('/\A[1-9][0-9]{0,19}\z/', $chunkId)) {
            return null;
        }
        $source = $this->published($code, $version);
        $chunk = $source?->chunks->first(fn ($chunk) => (string) $chunk->id === $chunkId);
        if (! $chunk) {
            return null;
        }

        return self::citation($source, $chunk->id, $chunk->noi_dung);
    }

    /** Không suy ra khung từ văn bản. Nếu có hai khoảng giao nhau, giữ cả hai để hỏi thêm. */
    public function sizeRanges(string $productId, float $heightCm): ?array
    {
        if (! preg_match('/\A[1-9][0-9]{0,19}\z/', $productId) || ! is_finite($heightCm) || $heightCm <= 0) {
            return null;
        }
        // Sau khi đổi slug, bản cũ trong DB có thể còn cùng ID sản phẩm với bảng mới.
        $source = NguonTriThuc::published()->where('loai', 'bang_co')->where('ma_san_pham', $productId)
            ->with('chunks')->latest('id')->get()->first($this->current(...));
        if (! $source) {
            return null;
        }
        $ranges = array_filter($source->du_lieu_co['khoang'],
            fn ($range) => $heightCm >= $range['tu'] && $heightCm <= $range['den']);
        $chunk = $source->chunks->sole();

        return [
            'khoang_phu_hop' => array_values($ranges),
            'nguon' => self::citation($source, $chunk->id, $chunk->noi_dung),
        ];
    }

    public static function citation(NguonTriThuc $source, int $id, string $body): array
    {
        return [
            'ma_nguon' => $source->ma_nguon, 'phien_ban' => $source->phien_ban,
            'ma_doan' => (string) $id, 'loai' => $source->loai,
            'ma_san_pham' => $source->ma_san_pham === null ? null : (string) $source->ma_san_pham,
            'tieu_de' => $source->tieu_de, 'duong_dan' => $source->duong_dan,
            'noi_dung' => $body, 'du_lieu_co' => $source->du_lieu_co,
            'metadata' => $source->publicMetadata(),
        ];
    }

    public function current(NguonTriThuc $source): bool
    {
        if (($source->dang_dung && $source->needsChartReference()) || $source->chunks->isEmpty()
            || $source->chunks->contains(fn ($chunk) => $chunk->mo_hinh !== LocalIndex::MODEL)) {
            return false;
        }
        if ($source->ma_san_pham === null) {
            return KnowledgeDocument::intactArticle($source);
        }

        // Kiểm tra lại toàn bộ điều kiện hiển thị của danh mục, kể cả danh mục cha.
        try {
            return $this->library->get($source->ma_nguon)->matches($source);
        } catch (InvalidArgumentException) {
            return false;
        }
    }
}
