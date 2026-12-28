<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class ProductImageSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'development', 'testing')) {
            throw new RuntimeException('Chỉ nạp ảnh mẫu trên môi trường phát triển hoặc kiểm thử.');
        }

        $catalog = require __DIR__.'/data/catalog.php';
        $paths = [];
        foreach (File::directories(public_path('catalog')) as $directory) {
            $slug = basename($directory);
            if (! isset($catalog[$slug]) || is_link($directory)) {
                throw new RuntimeException("Thư mục ảnh không hợp lệ: $slug");
            }

            $files = File::files($directory);
            natsort($files);
            foreach (array_values($files) as $index => $file) {
                $order = $index + 1;
                if ($file->isLink() || $file->getBasename('.'.$file->getExtension()) !== "{$slug}_img{$order}"
                    || ! in_array($file->getExtension(), ['jpg', 'png', 'webp', 'avif'], true)) {
                    throw new RuntimeException("Kiểm tra tên và thứ tự ảnh: $file");
                }
                $paths[$slug][$order] = "/catalog/$slug/".$file->getFilename();
            }
        }

        DB::transaction(function () use ($paths, $catalog) {
            foreach ($paths as $slug => $gallery) {
                $product = DB::table('san_pham')->where('duong_dan_tinh', $slug)->lockForUpdate()->first();
                if (! $product || $product->duong_dan_tinh !== $slug || $product->ten_san_pham !== $catalog[$slug]['ten']) {
                    throw new RuntimeException("Kiểm tra sản phẩm $slug và chạy ShopCatalogSeeder trước.");
                }

                // A08 có thể đã chuyển ảnh sang SKU hoặc đổi thứ tự và ảnh chính.
                $images = DB::table('hinh_anh_san_pham')->where('ma_san_pham', $product->ma_san_pham)
                    ->lockForUpdate()->get();
                $hasCover = $images->whereNull('ma_bien_the')->contains('la_anh_chinh', true);
                foreach ($gallery as $order => $path) {
                    $existing = $images->firstWhere('duong_dan_anh', $path);
                    $cover = $order === 1 && ! $hasCover;
                    if ($existing) {
                        if ($cover && $existing->ma_bien_the === null) {
                            DB::table('hinh_anh_san_pham')->where('ma_hinh_anh', $existing->ma_hinh_anh)
                                ->update(['la_anh_chinh' => true]);
                        }

                        continue;
                    }

                    DB::table('hinh_anh_san_pham')->insert([
                        'ma_san_pham' => $product->ma_san_pham,
                        'ma_bien_the' => null,
                        'duong_dan_anh' => $path,
                        'la_anh_chinh' => $cover,
                        'thu_tu_hien_thi' => $order,
                    ]);
                }
            }
        });
    }
}
