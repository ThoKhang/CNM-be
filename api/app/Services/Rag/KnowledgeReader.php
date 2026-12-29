<?php

namespace App\Services\Rag;

use App\Models\NguonTriThuc;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

final class KnowledgeReader
{
    public function __construct(private readonly SourceLibrary $library) {}

    public function published(string $code, int $version): ?NguonTriThuc
    {
        if (! KnowledgeCode::valid($code) || $version < 1) {
            return null;
        }
        $sources = NguonTriThuc::published()->where('ma_nguon', $code)->where('phien_ban', $version)
            ->with('chunks')->get();

        return $this->confirmed($sources)->first();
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
    public function sizeRanges(string $productId, float $heightCm, bool $preview = false): ?array
    {
        if ($preview && ! app()->runningInConsole()) {
            throw new InvalidArgumentException('Chỉ xem trước bằng Artisan.');
        }
        if (! preg_match('/\A[1-9][0-9]{0,19}\z/', $productId) || ! is_finite($heightCm) || $heightCm <= 0) {
            return null;
        }
        $source = $this->productSource($productId, 'bang_co', $preview);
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

    /** Sau khi đổi slug, bản cũ trong DB có thể còn cùng ID sản phẩm với bản mới. */
    public function productSource(string $productId, string $type, bool $preview = false): ?NguonTriThuc
    {
        if ($preview && ! app()->runningInConsole()) {
            throw new InvalidArgumentException('Chỉ xem trước bằng Artisan.');
        }
        if (! in_array($type, ['san_pham', 'bang_co'], true)
            || ! preg_match('/\A[1-9][0-9]{0,19}\z/', $productId)) {
            return null;
        }
        $sources = NguonTriThuc::readable($preview)->where('loai', $type)->where('ma_san_pham', $productId)
            ->with('chunks')->latest('id')->get();

        return $this->confirmed($sources, $preview)->first(fn ($source) => ! $source->needsChartReference());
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

    /**
     * Eager loading đọc nguồn và đoạn bằng hai truy vấn. Đọc lại một lượt trên kết nối ghi
     * sau khi kiểm nội dung để loại bản vừa bị thu hồi, thay thế hoặc hết hạn.
     *
     * @param  Collection<int, NguonTriThuc>  $sources
     * @return Collection<int, NguonTriThuc>
     */
    public function confirmed(Collection $sources, bool $preview = false): Collection
    {
        $checked = $sources->filter(fn ($source) => $this->current($source, $preview));
        if ($checked->isEmpty()) {
            return $checked;
        }

        $rows = NguonTriThuc::query()->whereKey($checked->modelKeys())->readable($preview)
            ->sharedLock()->toBase()->get()->keyBy('id');

        return $checked->filter(function (NguonTriThuc $source) use ($rows) {
            $row = $rows->get($source->id);

            return $row !== null && $source->getRawOriginal() === (array) $row
                && $source->withinEvidenceWindow(now('UTC'));
        });
    }

    private function current(NguonTriThuc $source, bool $preview): bool
    {
        if (($source->dang_dung && $source->needsChartReference()) || $source->chunks->isEmpty()
            || $source->chunks->contains(fn ($chunk) => $chunk->mo_hinh !== LocalIndex::MODEL)) {
            return false;
        }
        // Bài đã duyệt phục vụ đến khi thay phiên bản. Chế độ thử phải khớp tệp đang biên tập.
        if (! $preview && $source->ma_san_pham === null) {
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
