<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminProductService
{
    public const SORTS = [
        'moi_nhat' => ['ngay_tao', 'desc'],
        'gia_tang' => ['gia_co_ban', 'asc'],
        'gia_giam' => ['gia_co_ban', 'desc'],
        'ten_tang' => ['ten_san_pham', 'asc'],
    ];

    private const RELATIONS = ['brand', 'category', 'cover'];

    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = Product::query()->select([
            'ma_san_pham', 'ma_danh_muc', 'ma_thuong_hieu', 'ten_san_pham',
            'duong_dan_tinh', 'gia_co_ban', 'trang_thai_ban', 'noi_bat',
        ])->with(self::RELATIONS)->withCount('variants');

        if (isset($filters['q'])) {
            $term = '%'.strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->whereRaw("(ten_san_pham LIKE ? ESCAPE '!' OR duong_dan_tinh LIKE ? ESCAPE '!')", [$term, $term]);
        }
        foreach (['ma_danh_muc', 'ma_thuong_hieu', 'trang_thai_ban', 'noi_bat'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        [$column, $direction] = self::SORTS[$filters['sort'] ?? 'moi_nhat'];

        return $query->orderBy($column, $direction)->orderBy('ma_san_pham', $direction)
            ->paginate($filters['per_page'] ?? 12, page: $filters['page'] ?? 1);
    }

    public function details(Product $product): Product
    {
        return $product->load(self::RELATIONS)->loadCount('variants');
    }

    public function save(Product $product, array $attributes): Product
    {
        try {
            return DB::transaction(function () use ($product, $attributes) {
                if ($product->exists) {
                    $product = Product::query()->lockForUpdate()->findOrFail($product->getKey());
                }
                $product->fill($attributes)->save();

                return $this->details($product->refresh());
            });
        } catch (QueryException $e) {
            // Slug hoặc liên kết có thể thay đổi sau khi FormRequest kiểm tra.
            $message = $e->errorInfo[2] ?? '';
            if (($e->errorInfo[1] ?? null) === 1062 && str_contains($message, 'uq_san_pham_duong_dan_tinh')) {
                throw ValidationException::withMessages(['duong_dan_tinh' => 'Đường dẫn đã được sử dụng.']);
            }
            if (($e->errorInfo[1] ?? null) === 1452) {
                foreach (['fk_san_pham_1' => 'ma_danh_muc', 'fk_san_pham_2' => 'ma_thuong_hieu'] as $key => $field) {
                    if (str_contains($message, $key)) {
                        throw ValidationException::withMessages([$field => 'Dữ liệu liên kết không còn tồn tại.']);
                    }
                }
            }
            throw $e;
        }
    }

    public function delete(Product $product): void
    {
        try {
            // Một DELETE nguyên tử để InnoDB kiểm tra cả SKU, ảnh và nguồn tri thức.
            abort_unless(Product::whereKey($product->getKey())->delete(), 404);
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) !== 1451) {
                throw $e;
            }
            abort(409, 'Sản phẩm đã có dữ liệu liên quan. Vui lòng chuyển sang ngừng bán.');
        }
    }
}
