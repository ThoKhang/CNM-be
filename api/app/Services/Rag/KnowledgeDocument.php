<?php

namespace App\Services\Rag;

use App\Models\NguonTriThuc;

final readonly class KnowledgeDocument
{
    public string $title;

    public array $chunks;

    public string $digest;

    public function __construct(
        public string $code,
        public string $type,
        string $title,
        string $body,
        string $keywords,
        public ?string $productId = null,
        public ?string $productPath = null,
        public ?array $sizes = null,
        public ?string $expires = null,
        public array $metadata = [],
    ) {
        $this->title = KnowledgeText::clean($title, 255);
        $text = KnowledgeText::clean($body, 16000);
        $keywords = KnowledgeText::clean($keywords, 255);
        $limit = 1000 - mb_strlen($this->title) - 1;
        $parts = KnowledgeText::split($text, $limit, in_array($type, ['faq', 'bang_co'], true));
        $chunks = [];
        foreach ($parts as $i => $part) {
            $chunks[] = [
                'thu_tu' => $i + 1,
                'noi_dung' => $part,
                'van_ban_tim' => LocalIndex::normalize($this->title.' '.$keywords.' '.$part),
                'mo_hinh' => LocalIndex::MODEL,
            ];
        }
        $this->chunks = $chunks;
        $this->digest = self::fingerprint($code, $type, $this->title, $productId, $productPath, $sizes, $expires, $chunks, $metadata);
    }

    /** MySQL JSON sắp xếp khóa đối tượng, nhưng thứ tự phần tử danh sách vẫn có ý nghĩa. */
    public static function canonical(array $values): array
    {
        if (! array_is_list($values)) {
            ksort($values);
        }
        foreach ($values as $key => $value) {
            if (is_array($value)) {
                $values[$key] = self::canonical($value);
            }
        }

        return $values;
    }

    private static function fingerprint(string $code, string $type, string $title, ?string $productId,
        ?string $path, ?array $sizes, ?string $expires, array $chunks, ?array $metadata): string
    {
        $values = [
            'split-v1', $code, $type, $title, $productId, $path, $sizes, $expires, $chunks,
        ];
        if ($metadata !== null) {
            $values[] = self::canonical($metadata);
        }

        return hash('sha256', json_encode($values, JSON_THROW_ON_ERROR));
    }

    /** FAQ và hướng dẫn đã duyệt giữ nguyên trong lúc biên tập bản kế tiếp. */
    public static function intactArticle(NguonTriThuc $source): bool
    {
        if (! in_array($source->loai, ['faq', 'huong_dan'], true) || $source->du_lieu_co !== null
            || ($source->metadata !== null && ! is_array($source->metadata))
            || $source->duong_dan !== "/api/v1/chat/knowledge/{$source->ma_nguon}/{$source->phien_ban}") {
            return false;
        }
        $chunks = $source->chunks->map(fn ($chunk) => $chunk->only(['thu_tu', 'noi_dung', 'van_ban_tim', 'mo_hinh']));
        $digest = self::fingerprint($source->ma_nguon, $source->loai, $source->tieu_de, null, null, null,
            $source->het_hieu_luc?->toDateTimeString(), $chunks->all(), $source->metadata);

        return hash_equals($source->dau_noi_dung, $digest)
            && $source->chunks->every(fn ($chunk) => LocalIndex::matches($chunk->vec, $chunk->van_ban_tim));
    }

    public function attributes(int $version): array
    {
        return [
            'ma_nguon' => $this->code,
            'phien_ban' => $version,
            'loai' => $this->type,
            'ma_san_pham' => $this->productId,
            'tieu_de' => $this->title,
            'duong_dan' => $this->productPath ?? "/api/v1/chat/knowledge/{$this->code}/$version",
            'dau_noi_dung' => $this->digest,
            'metadata' => $this->metadata,
            'du_lieu_co' => $this->sizes === null ? null : [
                'ma_san_pham' => $this->productId,
                'ma_nguon' => $this->code,
                'phien_ban' => $version,
                'don_vi' => 'cm',
                'quy_uoc' => 'bao_gom_hai_dau',
                'khoang' => $this->sizes,
            ],
            'het_hieu_luc' => $this->expires,
        ];
    }

    /** Kiểm cả số đoạn, nội dung và vector trước khi duyệt hoặc bỏ qua một lần nạp. */
    public function matches(NguonTriThuc $source): bool
    {
        return is_array($source->metadata) && self::canonical($source->metadata) === self::canonical($this->metadata)
            && $this->matchesContent($source, $this->digest);
    }

    /** Chỉ bổ sung tại chỗ cho bản nháp cũ khớp trọn vẹn, chưa từng công bố. */
    public function canUpgrade(NguonTriThuc $source): bool
    {
        if ($source->metadata !== null || $source->ngay_duyet || $source->nguoi_duyet || $source->dang_dung || $source->cong_khai) {
            return false;
        }
        $old = self::fingerprint($this->code, $this->type, $this->title, $this->productId,
            $this->productPath, $this->sizes, $this->expires, $this->chunks, null);

        return $this->matchesContent($source, $old);
    }

    private function matchesContent(NguonTriThuc $source, string $digest): bool
    {
        $attrs = $this->attributes($source->phien_ban);
        if ($source->ma_nguon !== $this->code || $source->dau_noi_dung !== $digest || $source->loai !== $this->type
            || $source->tieu_de !== $this->title || $source->duong_dan !== $attrs['duong_dan']
            || (string) $source->ma_san_pham !== (string) $this->productId
            || $source->het_hieu_luc?->toDateTimeString() !== $this->expires
            || ($source->du_lieu_co === null ? null : self::canonical($source->du_lieu_co))
                !== ($attrs['du_lieu_co'] === null ? null : self::canonical($attrs['du_lieu_co']))
            || $source->chunks->count() !== count($this->chunks)) {
            return false;
        }
        foreach ($source->chunks as $i => $chunk) {
            $expected = $this->chunks[$i];
            if ($chunk->only(array_keys($expected)) !== $expected
                || ! LocalIndex::matches($chunk->vec, $expected['van_ban_tim'])) {
                return false;
            }
        }

        return true;
    }
}
