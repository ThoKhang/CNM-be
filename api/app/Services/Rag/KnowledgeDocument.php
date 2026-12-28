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
        $this->digest = self::fingerprint($code, $type, $this->title, $productId, $productPath, $sizes, $expires, $chunks);
    }

    private static function fingerprint(string $code, string $type, string $title, ?string $productId,
        ?string $path, ?array $sizes, ?string $expires, array $chunks): string
    {
        return hash('sha256', json_encode([
            'split-v1', $code, $type, $title, $productId, $path, $sizes, $expires, $chunks,
        ], JSON_THROW_ON_ERROR));
    }

    /** FAQ và hướng dẫn đã duyệt giữ nguyên trong lúc biên tập bản kế tiếp. */
    public static function intactArticle(NguonTriThuc $source): bool
    {
        if (! in_array($source->loai, ['faq', 'huong_dan'], true) || $source->du_lieu_co !== null
            || $source->duong_dan !== "/api/v1/chat/knowledge/{$source->ma_nguon}/{$source->phien_ban}") {
            return false;
        }
        $chunks = $source->chunks->map(fn ($chunk) => $chunk->only(['thu_tu', 'noi_dung', 'van_ban_tim', 'mo_hinh']));
        $digest = self::fingerprint($source->ma_nguon, $source->loai, $source->tieu_de, null, null, null,
            $source->het_hieu_luc?->toDateTimeString(), $chunks->all());

        return hash_equals($source->dau_noi_dung, $digest);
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
        $attrs = $this->attributes($source->phien_ban);
        if ($source->dau_noi_dung !== $this->digest || $source->loai !== $this->type
            || $source->tieu_de !== $this->title || $source->duong_dan !== $attrs['duong_dan']
            || (string) $source->ma_san_pham !== (string) $this->productId
            || $source->het_hieu_luc?->toDateTimeString() !== $this->expires
            || $source->du_lieu_co != $attrs['du_lieu_co']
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
