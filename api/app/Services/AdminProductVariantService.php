<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminProductVariantService
{
    public function save(Product $product, array $attributes, ?ProductVariant $variant = null): ProductVariant
    {
        try {
            return DB::transaction(function () use ($product, $attributes, $variant) {
                $row = $variant
                    ? $product->variants()->lockForUpdate()->findOrFail($variant->getKey())
                    : $product->variants()->make();

                // MySQL kiểm tra tổ hợp sau PATCH theo đúng collation, kể cả khi hai yêu cầu cùng ghi.
                $row->fill($attributes)->save();

                return $row->refresh();
            });
        } catch (QueryException $e) {
            $error = $e->errorInfo[1] ?? null;
            $detail = $e->errorInfo[2] ?? '';
            if ($error === 1452 && str_contains($detail, 'fk_bien_the_san_pham_1')) {
                abort(404);
            }
            if ($error === 1062) {
                if (str_ends_with($detail, "uq_bien_the_san_pham_ma_sku'")) {
                    throw ValidationException::withMessages(['ma_sku' => 'Mã SKU đã được sử dụng.']);
                }
                if (str_ends_with($detail, "uq_bien_the_san_pham_cap_2'")) {
                    throw ValidationException::withMessages([
                        'mau_sac' => 'Sản phẩm đã có biến thể cùng màu, kích thước khung và bánh xe.',
                    ]);
                }
            }
            throw $e;
        }
    }

    public function delete(Product $product, ProductVariant $variant): void
    {
        try {
            DB::transaction(function () use ($product, $variant) {
                $row = $product->variants()->lockForUpdate()->findOrFail($variant->getKey());
                abort_if($row->so_luong_ton > 0, 409, 'Biến thể còn tồn kho. Vui lòng chuyển sang ngừng bán.');

                // Bốn khóa ngoại RESTRICT giữ nguyên đơn, giỏ hàng, ảnh và lịch sử kho.
                $row->delete();
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) !== 1451) {
                throw $e;
            }
            abort(409, 'Biến thể đã có dữ liệu liên quan. Vui lòng chuyển sang ngừng bán.');
        }
    }
}
