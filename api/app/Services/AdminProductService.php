<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class AdminProductService
{
    public function listing(array $filters): LengthAwarePaginator
    {
        $query = Product::query()->select([
            'ma_san_pham', 'ten_san_pham', 'duong_dan_tinh', 'ma_danh_muc', 'ma_thuong_hieu',
            'gia_co_ban', 'trang_thai_ban', 'noi_bat', 'ngay_tao', 'ngay_cap_nhat',
        ])->with(['category', 'brand'])->withCount('variants');

        if (isset($filters['q'])) {
            $term = '%'.strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->whereRaw("(ten_san_pham LIKE ? ESCAPE '!' OR duong_dan_tinh LIKE ? ESCAPE '!')", [$term, $term]);
        }
        foreach (['danh_muc' => 'ma_danh_muc', 'thuong_hieu' => 'ma_thuong_hieu',
            'trang_thai_ban' => 'trang_thai_ban', 'noi_bat' => 'noi_bat'] as $key => $column) {
            if (isset($filters[$key])) {
                $query->where($column, $filters[$key]);
            }
        }

        [$field, $direction] = match ($filters['sort'] ?? 'moi_nhat') {
            'gia_tang' => ['gia_co_ban', 'asc'],
            'gia_giam' => ['gia_co_ban', 'desc'],
            'ten_tang' => ['ten_san_pham', 'asc'],
            default => ['ngay_tao', 'desc'],
        };

        return $query->orderBy($field, $direction)->orderBy('ma_san_pham', $direction)
            ->paginate((int) ($filters['per_page'] ?? 12), page: (int) ($filters['page'] ?? 1));
    }

    public function find(string $id): Product
    {
        return Product::with(['category', 'brand'])->withCount('variants')->findOrFail($id);
    }

    public function save(array $attributes, ?string $id = null): Product
    {
        return DB::transaction(function () use ($attributes, $id) {
            $product = $id === null ? new Product : Product::lockForUpdate()->findOrFail($id);
            $product->fill($attributes)->save();

            return $this->find($product->getKey());
        }, 3);
    }

    public function delete(string $id): void
    {
        DB::transaction(function () use ($id) {
            $product = Product::lockForUpdate()->findOrFail($id);
            // The parent lock prevents new FK references between this check and deletion.
            $inUse = $product->variants()->exists()
                || DB::table('hinh_anh_san_pham')->where('ma_san_pham', $id)->exists()
                || DB::table('nguon_tri_thuc')->where('ma_san_pham', $id)->exists();
            abort_if($inUse, 409);
            $product->delete();
        }, 3);
    }
}
