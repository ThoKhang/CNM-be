<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminTaxonomy
{
    public function query(string $kind): Builder
    {
        return $kind === 'categories' ? Category::query() : Brand::query();
    }

    public function fields(Category|Brand $record): array
    {
        $fields = $record->only(['duong_dan_tinh', 'trang_thai_hien_thi', 'products_count']);

        if ($record instanceof Category) {
            return $fields + [
                'ma_danh_muc' => $record->getKey(),
                'ma_danh_muc_cha' => $record->ma_danh_muc_cha === null ? null : (string) $record->ma_danh_muc_cha,
                ...$record->only(['ten_danh_muc', 'mo_ta', 'children_count']),
            ];
        }

        return $fields + $record->only(['ma_thuong_hieu', 'ten_thuong_hieu', 'quoc_gia', 'logo_url']);
    }

    public function save(string $kind, array $values, ?string $id): Category|Brand
    {
        try {
            return DB::transaction(function () use ($kind, $values, $id) {
                $query = $this->query($kind);
                $record = $id === null ? $query->getModel() : $query->findOrFail($id);

                if ($record instanceof Category) {
                    // Serialize changes to the tree before checking whether the new parent is a descendant.
                    $tree = Category::query()->orderBy('ma_danh_muc')->lockForUpdate()->get()->keyBy('ma_danh_muc');
                    if ($id !== null) {
                        $record = $tree->get($id);
                        abort_if($record === null, 404);
                    }
                    if (array_key_exists('ma_danh_muc_cha', $values)) {
                        $parent = $values['ma_danh_muc_cha'];
                        $visited = [];
                        while ($parent !== null) {
                            $key = (string) $parent;
                            if ($key === $id || isset($visited[$key])) {
                                throw ValidationException::withMessages(['ma_danh_muc_cha' => 'Danh mục cha tạo vòng lặp.']);
                            }
                            $ancestor = $tree->get($key);
                            if ($ancestor === null) {
                                throw ValidationException::withMessages(['ma_danh_muc_cha' => 'Danh mục cha không tồn tại.']);
                            }
                            $visited[$key] = true;
                            $parent = $ancestor->ma_danh_muc_cha;
                        }
                    }
                }

                $record->fill($values)->save();

                return $record->refresh();
            }, 3);
        } catch (QueryException $exception) {
            if (($exception->errorInfo[1] ?? null) !== 1062) {
                throw $exception;
            }

            $slugConflict = str_contains($exception->errorInfo[2], 'duong_dan_tinh');
            $field = $slugConflict ? 'duong_dan_tinh' : ($kind === 'categories' ? 'ten_danh_muc' : 'ten_thuong_hieu');
            $message = $slugConflict ? 'Slug đã được sử dụng.' : 'Tên đã tồn tại trong nhóm này.';
            throw ValidationException::withMessages([$field => $message]);
        }
    }

    public function delete(string $kind, string $id): Category|Brand
    {
        try {
            return DB::transaction(function () use ($kind, $id) {
                $record = $this->query($kind)->lockForUpdate()->findOrFail($id);
                $record->delete();

                return $record;
            }, 3);
        } catch (QueryException $exception) {
            if (($exception->errorInfo[1] ?? null) !== 1451) {
                throw $exception;
            }

            abort(409, $kind === 'categories'
                ? 'Danh mục còn danh mục con hoặc sản phẩm liên kết.'
                : 'Thương hiệu còn sản phẩm liên kết.');
        }
    }
}
