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
        $csv = fopen(database_path('seeders/data/images.csv'), 'r');
        fgetcsv($csv, escape: '');
        while (($row = fgetcsv($csv, escape: '')) !== false) {
            if (count($row) !== 5) {
                throw new RuntimeException('Dòng images.csv không đủ hoặc thừa cột.');
            }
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
        $mapping = require __DIR__.'/data/product-image-variants.php';
        if (array_diff_key($mapping, $gallery)) {
            throw new RuntimeException('Ánh xạ chứa sản phẩm ngoài catalog.');
        }
        DB::transaction(function () use ($gallery, $catalog, $legacy, $mapping) {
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
                    if ($current->groupBy('ma_bien_the')->contains(fn ($scope) => $scope->count() > 1)) {
                        throw new RuntimeException("Trùng ảnh $path");
                    }
                    if ($current->isNotEmpty()) {
                        continue;
                    }
                    $data = ['duong_dan_anh' => $path, 'thu_tu_hien_thi' => $n];
                    // Không lấy đường dẫn vẫn dùng trong manifest làm ảnh cũ cho tệp khác.
                    if (in_array($old, array_column($photos, 0), true)) {
                        $previous = collect();
                    }
                    if ($previous->count() > 1) {
                        throw new RuntimeException("Trùng ảnh cũ $old");
                    }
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
                // SKU có thể vẫn tham chiếu img1 sau khi liên kết bìa chung bị xóa.
                $first = $images->get($photos[1][0]);
                if (isset($mapping[$slug]) && $first && ! $cover && $first->whereNull('ma_bien_the')->isEmpty()) {
                    $pending[] = [
                        'ma_san_pham' => $product->ma_san_pham, 'ma_bien_the' => null,
                        'duong_dan_anh' => $photos[1][0], 'thu_tu_hien_thi' => 1, 'la_anh_chinh' => false,
                    ];
                }
                if ($pending) {
                    (clone $table)->insert($pending);
                }
                $shared = (clone $table)->whereNull('ma_bien_the');
                if (! (clone $shared)->where('la_anh_chinh', true)->exists()) {
                    $shared->where('duong_dan_anh', $photos[1][0])->update(['la_anh_chinh' => true]);
                }
                $this->linkVariants($product->ma_san_pham, $slug, $catalog[$slug]['bien_the'], $photos, $mapping[$slug] ?? []);
            }
        });
    }

    // Chạy sau khi chuẩn hóa đường dẫn cũ, trong cùng giao dịch và khóa sản phẩm.
    private function linkVariants(int $productId, string $slug, array $variants, array $photos, array $groups): void
    {
        $expected = [];
        foreach ($variants as $variant) {
            if (empty($variant['ngung_ban'])) {
                $expected[$variant[0]] = $variant[1];
            }
        }
        if (! $groups && count(array_unique($expected)) === 1) {
            return;
        }

        $numbers = [];
        foreach ($groups as $color => $list) {
            if (! $list || ! in_array($color, $expected, true)) {
                throw new RuntimeException("Màu không hợp lệ: $slug / $color");
            }
            foreach ($list as $n) {
                if (! isset($photos[$n]) || isset($numbers[$n])) {
                    throw new RuntimeException("Ảnh thiếu hoặc trùng: $slug / $n");
                }
                $numbers[$n] = $color;
            }
        }
        if (array_diff_key($photos, $numbers)) {
            throw new RuntimeException("Chưa phân loại hết ảnh: $slug");
        }

        $skus = DB::table('bien_the_san_pham')->where('ma_san_pham', $productId)
            ->lockForUpdate()->get()->keyBy('ma_sku');
        $targets = [];
        foreach ($expected as $code => $color) {
            $sku = $skus->get($code);
            if (! $sku || $sku->mau_sac !== $color || ! isset($groups[$color])) {
                throw new RuntimeException("Kiểm tra sản phẩm và màu SKU: $slug / $code / $color");
            }
            if ($sku->trang_thai_ban) {
                $targets[$color][] = $sku->ma_bien_the;
            }
        }

        $table = DB::table('hinh_anh_san_pham')->where('ma_san_pham', $productId);
        $rows = (clone $table)->lockForUpdate()->get();
        $covers = $rows->where('la_anh_chinh', true)->keyBy('ma_bien_the');
        $paths = $rows->groupBy('duong_dan_anh');
        foreach ($numbers as $n => $color) {
            $path = $photos[$n][0];
            $links = $paths->get($path, collect())->keyBy('ma_bien_the');
            $ids = $targets[$color] ?? [];
            foreach ($links as $link) {
                if ($link->ma_bien_the !== null && ! in_array($link->ma_bien_the, $ids, true)) {
                    $owner = $skus->firstWhere('ma_bien_the', $link->ma_bien_the);
                    if (! $owner || $owner->trang_thai_ban) {
                        throw new RuntimeException("Liên kết SKU khác màu: $path / $link->ma_bien_the");
                    }
                }
            }
            // Giữ bìa chung và mọi bìa do quản trị chọn. Tận dụng ID ảnh mẫu khi nâng cấp.
            $shared = $links->get('');
            $move = $shared && $n !== 1 && ! $shared->la_anh_chinh;
            if ($move && ($shared->thu_tu_hien_thi !== $n || $links->count() > 1 || ! $ids)) {
                throw new RuntimeException("Cần đối chiếu ảnh chung trước khi gán SKU: $path");
            }
            foreach ($ids as $id) {
                if ($links->has($id)) {
                    continue;
                }
                $data = [
                    'ma_bien_the' => $id,
                    'la_anh_chinh' => $n === $groups[$color][0] && ! $covers->has($id),
                ];
                if ($move) {
                    (clone $table)->where('ma_hinh_anh', $shared->ma_hinh_anh)->update($data);
                    $move = false;
                } else {
                    $table->insert($data + [
                        'ma_san_pham' => $productId, 'duong_dan_anh' => $path, 'thu_tu_hien_thi' => $n,
                    ]);
                }
            }
        }
    }
}
