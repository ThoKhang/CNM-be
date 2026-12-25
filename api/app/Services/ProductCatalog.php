<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ProductCatalog
{
    private function visible(): Builder
    {
        // Start at visible roots. Hidden ancestors and disconnected cycles cannot be reached.
        return Product::query()->where('trang_thai_ban', true)
            ->whereHas('brand', fn ($q) => $q->where('trang_thai_hien_thi', true))
            ->whereRaw('ma_danh_muc IN (
                WITH RECURSIVE visible_categories AS (
                    SELECT ma_danh_muc FROM danh_muc
                    WHERE ma_danh_muc_cha IS NULL AND trang_thai_hien_thi = 1
                    UNION ALL
                    SELECT c.ma_danh_muc FROM danh_muc c
                    JOIN visible_categories p ON c.ma_danh_muc_cha = p.ma_danh_muc
                    WHERE c.trang_thai_hien_thi = 1
                ) SELECT ma_danh_muc FROM visible_categories
            )')
            ->whereHas('variants', fn ($q) => $q->where('trang_thai_ban', true));
    }

    private function details(Builder $query): Builder
    {
        $images = fn ($q) => $q->orderByDesc('la_anh_chinh')->orderBy('thu_tu_hien_thi')->orderBy('ma_hinh_anh');

        return $query->with(['category', 'brand', 'images' => $images,
            'variants' => fn ($q) => $q->where('trang_thai_ban', true)->orderBy('ma_bien_the'),
            'variants.images' => $images]);
    }

    public function find(string $slug, bool $withDetails = true): Product
    {
        $query = $this->visible()->where('duong_dan_tinh', $slug);
        $product = ($withDetails ? $this->details($query) : $query)->first();
        abort_unless($product && $product->duong_dan_tinh === $slug, 404, 'Không tìm thấy sản phẩm.');

        return $product;
    }

    public function related(string $slug): Collection
    {
        $product = $this->find($slug, false);

        return $this->details($this->visible())
            ->where('ma_danh_muc', $product->ma_danh_muc)
            ->whereKeyNot($product->getKey())
            ->orderByDesc('noi_bat')->orderBy('ma_san_pham')->limit(4)->get();
    }
}
