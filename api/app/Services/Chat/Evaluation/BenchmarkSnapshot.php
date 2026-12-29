<?php

namespace App\Services\Chat\Evaluation;

use App\Models\NguonTriThuc;
use App\Services\ProductCatalog;
use App\Services\Rag\KnowledgeReader;
use App\Services\Rag\RetrievalScore;

/** Đối chiếu thẻ với SKU thật và trích dẫn với đoạn còn hiệu lực, không cấp đáp án cho bộ tìm. */
final readonly class BenchmarkSnapshot
{
    public RetrievalScore $score;

    public array $sources;

    public array $products;

    public array $variants;

    public string $fingerprint;

    public function __construct(ProductCatalog $catalog, KnowledgeReader $reader, bool $preview)
    {
        $rows = NguonTriThuc::readable($preview)->with('chunks')->orderBy('ma_nguon')->get();
        $confirmed = $reader->confirmed($rows, $preview)->reject(fn ($row) => $row->needsChartReference());
        $this->score = new RetrievalScore($confirmed);
        $sources = [];
        foreach ($confirmed as $row) {
            $sources[$row->ma_nguon.'@'.$row->phien_ban] = [
                'product' => $row->ma_san_pham === null ? null : (string) $row->ma_san_pham,
                'chunks' => array_map('strval', $row->chunks->modelKeys()),
                'hash' => $row->dau_noi_dung,
            ];
        }

        $products = $variants = [];
        $items = $catalog->visible()->with(['variants' => fn ($q) => $q->where('trang_thai_ban', true)
            ->orderBy('ma_sku')])->orderBy('duong_dan_tinh')->get();
        foreach ($items as $item) {
            $products[$item->duong_dan_tinh] = (string) $item->getKey();
            foreach ($item->variants as $variant) {
                $variants[$variant->ma_sku] = [
                    'ma_bien_the' => (string) $variant->getKey(),
                    'ma_san_pham' => (string) $item->getKey(),
                    'duong_dan_tinh' => $item->duong_dan_tinh,
                    'gia_ban' => $variant->gia_ban,
                    'con_hang' => $variant->so_luong_ton > 0,
                    'kich_thuoc_khung' => $variant->kich_thuoc_khung,
                    'kich_thuoc_banh' => $variant->kich_thuoc_banh,
                    'mau_sac' => $variant->mau_sac,
                ];
            }
        }
        $this->sources = $sources;
        $this->products = $products;
        $this->variants = $variants;
        $this->fingerprint = hash('sha256', json_encode([$sources, $variants], JSON_THROW_ON_ERROR));
    }

    public function cites(array $ref, ?string $productId): bool
    {
        $source = $this->sources[$ref['ma_nguon'].'@'.$ref['phien_ban']] ?? null;

        return $source && $source['product'] === $productId && $ref['ma_san_pham'] === $productId
            && in_array($ref['ma_doan'], $source['chunks'], true);
    }
}
