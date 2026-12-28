<?php

namespace App\Services;

use App\Models\DonHang;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductCatalog
{
    public function visible(): Builder
    {
        // Start at visible roots. Hidden ancestors and disconnected cycles cannot be reached.
        return Product::query()->where('trang_thai_ban', true)
            ->whereHas('brand', fn ($q) => $q->where('trang_thai_hien_thi', true))
            ->whereHas('category', fn (Builder $query) => $query->inVisibleTree())
            ->whereHas('variants', fn ($q) => $q->where('trang_thai_ban', true));
    }

    private function details(Builder $query, ?callable $match = null): Builder
    {
        $images = fn ($q) => $q->orderByDesc('la_anh_chinh')->orderBy('thu_tu_hien_thi')->orderBy('ma_hinh_anh');

        return $query->with(['category', 'brand', 'images' => $images,
            'variants' => $match
                ? fn ($q) => $match($q)->orderBy('gia_ban')->orderBy('ma_bien_the')
                : fn ($q) => $q->where('trang_thai_ban', true)->orderBy('ma_bien_the'),
            'variants.images' => $images]);
    }

    public function listing(array $filters): LengthAwarePaginator
    {
        $match = fn ($query) => $this->locBienThe($query, $filters);
        $query = $this->filterProducts($filters)->whereHas('variants', $match)
            ->withMin(['variants as gia_thap_nhat' => $match], 'gia_ban');

        match ($filters['sort'] ?? 'moi_nhat') {
            'gia_tang' => $query->orderBy('gia_thap_nhat'),
            'gia_giam' => $query->orderByDesc('gia_thap_nhat'),
            default => $query->orderByDesc('ngay_tao'),
        };

        return $this->details($query, $match)->orderBy('ma_san_pham')
            ->paginate((int) ($filters['per_page'] ?? 12), page: (int) ($filters['page'] ?? 1));
    }

    public function candidateVariants(array $filters): Builder
    {
        $query = ProductVariant::query()
            ->whereIn('ma_san_pham', $this->filterProducts($filters)->select('ma_san_pham'));
        $this->locBienThe($query, $filters);

        return $query;
    }

    private function filterProducts(array $filters): Builder
    {
        $query = $this->visible();
        if ($slugs = $filters['danh_muc'] ?? []) {
            $placeholders = implode(',', array_fill(0, count($slugs), '?'));
            $query->whereRaw("ma_danh_muc IN (
                WITH RECURSIVE selected_categories AS (
                    SELECT ma_danh_muc FROM danh_muc WHERE duong_dan_tinh IN ($placeholders)
                    UNION DISTINCT
                    SELECT c.ma_danh_muc FROM danh_muc c
                    JOIN selected_categories p ON c.ma_danh_muc_cha = p.ma_danh_muc
                ) SELECT ma_danh_muc FROM selected_categories
            )", $slugs);
        }
        if ($slugs = $filters['thuong_hieu'] ?? []) {
            $query->whereHas('brand', fn (Builder $brand) => $brand->whereIn('duong_dan_tinh', $slugs));
        }

        return $query;
    }

    private function locBienThe(Builder|HasMany $query, array $filters): Builder|HasMany
    {
        $query->where('trang_thai_ban', true);

        foreach (['mau' => 'mau_sac', 'khung' => 'kich_thuoc_khung', 'banh' => 'kich_thuoc_banh'] as $key => $column) {
            if ($values = $filters[$key] ?? []) {
                $query->whereIn($column, $values);
            }
        }
        foreach (['gia_tu' => '>=', 'gia_den' => '<='] as $key => $operator) {
            if (isset($filters[$key])) {
                $query->where('gia_ban', $operator, $filters[$key]);
            }
        }
        if ($filters['con_hang'] ?? false) {
            $query->where('so_luong_ton', '>', 0);
        }

        $term = trim($filters['q'] ?? '');
        if ($term !== '') {
            $pattern = '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn (Builder $match) => $match
                ->whereRaw("ma_sku LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereHas('product', fn (Builder $product) => $product
                    ->whereRaw("ten_san_pham LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('category', fn (Builder $category) => $category->whereRaw("ten_danh_muc LIKE ? ESCAPE '!'", [$pattern]))
                    ->orWhereHas('brand', fn (Builder $brand) => $brand->whereRaw("ten_thuong_hieu LIKE ? ESCAPE '!'", [$pattern]))));
        }

        return $query;
    }

    public function filterOptions(array $categories = []): array
    {
        $columns = ['mau' => 'mau_sac', 'khung' => 'kich_thuoc_khung', 'banh' => 'kich_thuoc_banh'];
        // Keep alternatives available when a colour or size is already selected.
        $products = $this->filterProducts(['danh_muc' => $categories])->select('ma_san_pham', 'ma_thuong_hieu');
        $variants = ProductVariant::query()->where('trang_thai_ban', true)
            ->joinSub($products, 'listed', 'listed.ma_san_pham', '=', 'bien_the_san_pham.ma_san_pham')
            ->distinct()->get([...array_values($columns), 'listed.ma_thuong_hieu']);

        return array_map(fn (string $column) => $variants->pluck($column)
            ->filter(fn ($value) => $value !== null && $value !== '' && $value !== 'khong_ap_dung')
            ->unique()->sort()->values()->all(), $columns) + [
                'ma_thuong_hieu' => $variants->pluck('ma_thuong_hieu')->unique()->map(fn ($id) => (string) $id)->values()->all(),
            ];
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

    public function homeBikes(): Builder
    {
        return $this->filterProducts(['danh_muc' => ['xe-dap']]);
    }

    public function homeProducts(string $group, ?string $category = null, array $exclude = []): Collection
    {
        $query = $this->homeBikes()->whereNotIn('san_pham.ma_san_pham', $exclude);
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
}
