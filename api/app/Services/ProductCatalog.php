<?php

namespace App\Services;

use App\Models\DonHang;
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
            ->whereHas('category', fn (Builder $query) => $query->inVisibleTree())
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

    public function homeProducts(string $group, ?string $category = null): Collection
    {
        $query = $this->visible();
        if ($category !== null) {
            $query->where('ma_danh_muc', $category);
        }
        if ($group === 'featured') {
            $query->where('noi_bat', true);
        }
        if ($group === 'best_sellers') {
            $sold = DonHang::query()
                ->join('chi_tiet_don_hang as item', 'don_hang.ma_don_hang', '=', 'item.ma_don_hang')
                ->join('bien_the_san_pham as sku', 'sku.ma_bien_the', '=', 'item.ma_bien_the')
                ->where('don_hang.trang_thai_don_hang', DonHang::DA_GIAO)
                ->where('sku.trang_thai_ban', true)
                ->groupBy('sku.ma_san_pham')
                ->selectRaw('sku.ma_san_pham, SUM(item.so_luong) AS sold');
            $query->joinSub($sold, 'sales', 'sales.ma_san_pham', '=', 'san_pham.ma_san_pham')
                ->select('san_pham.*')->orderByDesc('sales.sold');
        } else {
            $query->orderByDesc('san_pham.ngay_tao');
        }

        return $this->details($query)->with([
            'variants' => fn ($variants) => $variants->where('trang_thai_ban', true)
                ->orderBy('gia_ban')->orderBy('ma_bien_the'),
        ])->orderBy('san_pham.ma_san_pham')->limit(4)->get();
    }

    public function homeCategoryIds(): Builder
    {
        return $this->visible()->select('ma_danh_muc');
    }
}
