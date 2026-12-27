<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class AdminProductImageService
{
    public function upload(Product $product, array $data): array
    {
        $disk = Storage::disk('public');
        $directory = 'products/'.$product->getKey();
        $paths = [];

        try {
            foreach ($data['hinh_anh'] as $file) {
                $name = Str::uuid().'.'.$file->extension();
                $path = $directory.'/'.$name;
                if ($disk->exists($path)) {
                    throw new RuntimeException('Tên ảnh đã tồn tại.');
                }

                // Ghi nhận trước khi ghi để dọn cả file được ghi dở.
                $paths[] = $path;
                if ($disk->putFileAs($directory, $file, $name) === false) {
                    throw new RuntimeException('Không thể lưu ảnh sản phẩm.');
                }
            }

            return DB::transaction(function () use ($product, $data, $paths) {
                // Khóa theo sản phẩm trước khi đọc thứ tự và đổi ảnh chính.
                $parent = Product::query()->lockForUpdate()->findOrFail($product->getKey());
                $sku = $data['ma_bien_the'] ?? null;
                if ($sku !== null && ! $parent->variants()->lockForUpdate()->find($sku)) {
                    throw ValidationException::withMessages(['ma_bien_the' => 'Biến thể không thuộc sản phẩm.']);
                }

                $scope = ProductImage::query()->whereBelongsTo($parent)->where('ma_bien_the', $sku);
                $start = $data['thu_tu_hien_thi'] ?? (($scope->max('thu_tu_hien_thi') ?? -1) + 1);
                if ($start + count($paths) - 1 > 2147483647) {
                    throw ValidationException::withMessages(['thu_tu_hien_thi' => 'Thứ tự cuối vượt giới hạn.']);
                }

                $primary = (bool) ($data['la_anh_chinh'] ?? false);
                if ($primary) {
                    $scope->where('la_anh_chinh', true)->update(['la_anh_chinh' => false]);
                }

                $images = [];
                foreach ($paths as $i => $path) {
                    $image = new ProductImage;
                    $image->ma_san_pham = $parent->getKey();
                    $image->ma_bien_the = $sku;
                    $image->duong_dan_anh = '/storage/'.$path;
                    $image->thu_tu_hien_thi = $start + $i;
                    $image->la_anh_chinh = $primary && $i === 0;
                    if (! $image->save()) {
                        throw new RuntimeException('Không thể lưu thông tin ảnh.');
                    }
                    $images[] = $image;
                }

                return $images;
            }, 3);
        } catch (Throwable $error) {
            foreach ($paths as $path) {
                try {
                    if (! $disk->delete($path)) {
                        report(new RuntimeException('Không thể dọn ảnh '.$path));
                    }
                } catch (Throwable $cleanupError) {
                    report($cleanupError);
                }
            }

            throw $error;
        }
    }
}
