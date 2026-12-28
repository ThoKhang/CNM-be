<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProductImageSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'development', 'testing')) {
            throw new RuntimeException('Local hoặc testing .');
        }
        $catalog = require __DIR__.'/data/catalog.php';
        $legacy = file(__DIR__.'/data/legacy-images.txt', FILE_IGNORE_NEW_LINES);
        $gallery = [];
        $csv = fopen(base_path('database/seeders/data/images.csv'), 'r');
        fgetcsv($csv, escape: '');
        while (($row = fgetcsv($csv, escape: '')) !== false) {
            [$slug,$number,,$hash,$old] = $row;
            $path = "/catalog/$slug/{$slug}_img$number.jpg";
            $file = public_path($path);
            if (! isset($catalog[$slug]) || (string) (count($gallery[$slug] ?? []) + 1) !== $number || ! preg_match('~^/catalog/([a-z0-9-]+)/\1_img[1-9][0-9]*\.jpg$~D', $path) || ! is_file($file) || hash_file('sha256', $file) !== $hash || getimagesize($file)[2] !== IMAGETYPE_JPEG) {
                throw new RuntimeException("Ảnh không hợp lệ: $path");
            }
            $gallery[$slug][(int) $number] = [$path, $old ? "/catalog/$slug/$old" : null];
        }
        fclose($csv);
        if (count($gallery) !== count($catalog)) {
            throw new RuntimeException('Thiếu bộ ảnh.');
        }
        DB::transaction(function () use ($gallery, $catalog, $legacy) {
            foreach ($gallery as $slug => $photos) {
                $product = DB::table('san_pham')->where('duong_dan_tinh', $slug)->lockForUpdate()->first();
                if (! $product || $product->duong_dan_tinh !== $slug || $product->ten_san_pham !== $catalog[$slug]['ten']) {
                    throw new RuntimeException("Kiểm tra $slug");
                }
                $table = DB::table('hinh_anh_san_pham')->where('ma_san_pham', $product->ma_san_pham);
                $images = (clone $table)->lockForUpdate()->get()->groupBy('duong_dan_anh');

                $cover = $images->flatten()->whereNull('ma_bien_the')->firstWhere('la_anh_chinh', true);
                $pending = [];
                foreach ($photos as $n => [$path,$old]) {
                    $current = $images->get($path, collect());
                    $previous = $old && $old !== $path ? $images->get($old, collect()) : collect();
                    if ($current->count() > 1 || $previous->count() > 1) {
                        throw new RuntimeException("Trùng ảnh $path");
                    }
                    if ($current->isNotEmpty()) {
                        continue;
                    }
                    $data = ['duong_dan_anh' => $path, 'thu_tu_hien_thi' => $n];
                    if ($previous->isNotEmpty()) {
                        $image = $previous->first();
                        if ($image->ma_bien_the !== null || $image->thu_tu_hien_thi !== (int) explode('_img', $old)[1]) {
                            unset($data['thu_tu_hien_thi']);
                        }
                        (clone $table)->where('ma_hinh_anh', $image->ma_hinh_anh)->update($data);
                        $images->forget($old);
                    } else {
                        $pending[] = $data + ['ma_san_pham' => $product->ma_san_pham, 'ma_bien_the' => null, 'la_anh_chinh' => false];
                    }
                }
                foreach ($images as $path => $group) {
                    if (! str_starts_with($path, "/catalog/$slug/") || ! in_array($path, $legacy, true) || in_array($path, array_column($photos, 0), true)) {
                        continue;
                    }
                    if ($group->count() > 1 || $group->first()->ma_bien_the !== null) {
                        throw new RuntimeException("Cần đối chiếu SKU: $path");
                    }
                    (clone $table)->where('ma_hinh_anh', $group->first()->ma_hinh_anh)->delete();
                }
                if ($cover && in_array($cover->duong_dan_anh, $legacy, true) && str_contains($cover->duong_dan_anh, '_img1.') && $cover->thu_tu_hien_thi === 1 && $cover->duong_dan_anh !== $photos[1][0] && ! isset($images[$photos[1][0]]) && ! $photos[1][1]) {
                    (clone $table)->where('ma_hinh_anh', $cover->ma_hinh_anh)->update(['la_anh_chinh' => false]);
                }
                if ($pending) {
                    (clone $table)->insert($pending);
                }
                $shared = (clone $table)->whereNull('ma_bien_the');
                if (! (clone $shared)->where('la_anh_chinh', true)->exists()) {
                    $shared->where('duong_dan_anh', $photos[1][0])->update(['la_anh_chinh' => true]);
                }
            }
        });
    }
}
