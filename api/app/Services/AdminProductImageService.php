<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductImage;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class AdminProductImageService
{
    public function update(Product $product, string $id, array $data): ProductImage
    {
        return $this->withLockedProduct($product, $data['ma_bien_the'] ?? null, function (Product $parent) use ($id, $data) {
            $image = ProductImage::query()->whereBelongsTo($parent)->lockForUpdate()->findOrFail($id);
            if (array_key_exists('ma_bien_the', $data)) {
                $image->ma_bien_the = $data['ma_bien_the'];
            }

            $scope = $this->scope($parent, $image->ma_bien_the);
            if ($image->isDirty('ma_bien_the') && (clone $scope)
                ->where('duong_dan_anh', $image->getRawOriginal('duong_dan_anh'))->lockForUpdate()->first()) {
                throw ValidationException::withMessages(['ma_bien_the' => 'Ảnh đã có trong phạm vi đích.']);
            }
            if (isset($data['la_anh_chinh'])) {
                if ($data['la_anh_chinh']) {
                    $this->clearCover($scope->whereKeyNot($id));
                }
                $image->la_anh_chinh = $data['la_anh_chinh'];
            } elseif ($image->isDirty('ma_bien_the') && $image->la_anh_chinh) {
                // Chỉ mang cờ chính sang phạm vi chưa có ảnh chính.
                $image->la_anh_chinh = ! $scope->where('la_anh_chinh', true)->lockForUpdate()->first();
            }

            if (isset($data['thu_tu_hien_thi'])) {
                $image->thu_tu_hien_thi = $data['thu_tu_hien_thi'];
            }
            if ($image->isDirty() && ! $image->save()) {
                throw new RuntimeException('Không thể cập nhật thông tin ảnh.');
            }

            return $image;
        });
    }

    public function delete(Product $product, string $id): void
    {
        $this->withLockedProduct($product, null, function (Product $parent) use ($id) {
            $image = ProductImage::query()->whereBelongsTo($parent)->lockForUpdate()->findOrFail($id);
            $path = $image->getRawOriginal('duong_dan_anh');

            // Không đổi cờ của ảnh khác, kể cả khi xóa ảnh chính cuối cùng.
            if (! $image->delete()) {
                throw new RuntimeException('Không thể xóa thông tin ảnh.');
            }

            // Chỉ nhận đúng định dạng do upload() sinh cho sản phẩm này.
            $prefix = '/storage/products/'.$parent->getKey().'/';
            if (str_starts_with($path, $prefix)
                && preg_match('/^[a-f0-9]{8}-(?:[a-f0-9]{4}-){3}[a-f0-9]{12}\.(?:jpg|png|webp)$/D', substr($path, strlen($prefix)))) {
                $file = substr($path, strlen('/storage/'));
                DB::afterCommit(fn () => $this->removeUnreferencedFile($file, $id));
            }
        });
    }

    private function removeUnreferencedFile(string $file, string $id): void
    {
        try {
            // Kiểm tra toàn bảng, kể cả URL tuyệt đối và ảnh dùng chung giữa các SKU.
            if (ProductImage::query()->useWritePdo()->where('duong_dan_anh', 'like', '%'.basename($file).'%')->exists()) {
                return;
            }

            $disk = Storage::disk('public');
            if (is_link($disk->path('products')) || is_link($disk->path(dirname($file))) || is_link($disk->path($file))) {
                throw new RuntimeException('Không dọn ảnh qua liên kết tượng trưng.');
            }
            if (! $disk->delete($file)) {
                throw new RuntimeException('Storage không xóa được ảnh.');
            }
        } catch (Throwable $error) {
            // Metadata đã commit. Ghi đủ thông tin để đối soát và dọn lại.
            try {
                Log::warning('Không thể dọn tệp ảnh sau khi xóa bản ghi.', [
                    'ma_hinh_anh' => $id, 'disk' => 'public', 'file' => $file, 'exception' => $error,
                ]);
            } catch (Throwable) {
                // Laravel có thể mất quyền ghi log cùng lúc với thư mục upload.
                error_log("A08: cleanup failed for image $id on public disk: $file");
            }
        }
    }

    private function withLockedProduct(Product $product, ?string $sku, Closure $write): array|ProductImage|null
    {
        try {
            return DB::transaction(function () use ($product, $sku, $write) {
                // Các thao tác ghi cùng khóa sản phẩm trước, kể cả khi chưa có ảnh chính.
                $parent = Product::query()->lockForUpdate()->findOrFail($product->getKey());
                if ($sku !== null && ! $parent->variants()->lockForUpdate()->find($sku)) {
                    throw ValidationException::withMessages(['ma_bien_the' => 'Biến thể không thuộc sản phẩm.']);
                }

                return $write($parent);
            }, 3);
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) === 1062
                && str_ends_with($e->errorInfo[2] ?? '', "uq_hinh_anh_san_pham_khoa_anh_chinh'")) {
                abort(409, 'Xung đột ảnh chính.');
            }

            throw $e;
        }
    }

    private function scope(Product $product, ?string $sku): Builder
    {
        return ProductImage::query()->whereBelongsTo($product)->where('ma_bien_the', $sku);
    }

    private function clearCover(Builder $scope): void
    {
        $scope->where('la_anh_chinh', true)->update(['la_anh_chinh' => false]);
    }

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

            $sku = $data['ma_bien_the'] ?? null;

            return $this->withLockedProduct($product, $sku, function (Product $parent) use ($data, $paths, $sku) {
                $scope = $this->scope($parent, $sku);
                $start = $data['thu_tu_hien_thi'] ?? (($scope->max('thu_tu_hien_thi') ?? -1) + 1);
                if ($start + count($paths) - 1 > 2147483647) {
                    throw ValidationException::withMessages(['thu_tu_hien_thi' => 'Thứ tự cuối vượt giới hạn.']);
                }

                $primary = (bool) ($data['la_anh_chinh'] ?? false);
                if ($primary) {
                    $this->clearCover($scope);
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
            });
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
