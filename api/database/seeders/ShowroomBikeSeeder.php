<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class ShowroomBikeSeeder extends ShopCatalogSeeder
{
    public function run(): void
    {
        $bikes = json_decode(file_get_contents(resource_path('showroom.json')), true, 512, JSON_THROW_ON_ERROR);
        $brands = array_column($bikes, 'ten_hang', 'hang');
        $categories = array_intersect_key(self::CATEGORIES, array_flip(['xe-dap', ...array_column($bikes, 'nhom')]));
        $paths = [];
        foreach ($bikes as $slug => $bike) {
            $paths[$slug] = $this->modelPath($slug);
        }

        DB::transaction(function () use ($bikes, $brands, $categories, $paths): void {
            $products = $this->seedCatalog($bikes, $brands, $categories);
            foreach ($products as $slug => $id) {
                // Tôn trọng ảnh, mô hình và trạng thái hiển thị đã chỉnh trên máy thành viên.
                $scope = ['ma_san_pham' => $id, 'ma_bien_the' => null];
                $images = DB::table('hinh_anh_san_pham');
                if (! $images->where($scope)->exists()) {
                    $images->insert($scope + [
                        'duong_dan_anh' => $bikes[$slug]['anh'],
                        'la_anh_chinh' => true,
                        'thu_tu_hien_thi' => 1,
                    ]);
                }

                $models = DB::table('mo_hinh_3d_san_pham');
                if (! $models->where($scope)->exists()) {
                    $models->insert($scope + [
                        'duong_dan_glb' => $paths[$slug],
                        'trang_thai_hien_thi' => true,
                    ]);
                }
            }
        });
    }

    private function modelPath(string $slug): string
    {
        if (! preg_match('/^[a-z0-9-]+$/D', $slug)) {
            throw new RuntimeException("Mã xe 3D không hợp lệ: $slug");
        }

        $path = "models/showroom/$slug.glb";
        $file = public_path($path);
        if (! is_file($file) || file_get_contents($file, false, null, 0, 12) !== 'glTF'.pack('V2', 2, filesize($file))) {
            throw new RuntimeException("Thiếu hoặc sai tệp GLB 2.0: $path");
        }

        return $path;
    }
}
