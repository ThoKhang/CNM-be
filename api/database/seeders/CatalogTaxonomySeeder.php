<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CatalogTaxonomySeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $categories = [
                'xe-dap' => [
                    'name' => 'Xe đạp',
                    'children' => [
                        'duong-truong' => 'Đường trường',
                        'dia-hinh' => 'Địa hình',
                        'do-thi' => 'Đường phố',
                        'gravel' => 'Gravel',
                    ],
                ],
                'phu-kien' => [
                    'name' => 'Phụ kiện',
                    'children' => [
                        'mu-bao-hiem' => 'Mũ bảo hiểm',
                    ],
                ],
            ];

            foreach ($categories as $slug => $entry) {
                $category = Category::firstOrCreate(
                    ['duong_dan_tinh' => $slug, 'ma_danh_muc_cha' => null],
                    ['ten_danh_muc' => $entry['name'], 'trang_thai_hien_thi' => true],
                );

                foreach ($entry['children'] as $childSlug => $name) {
                    $category->children()->firstOrCreate(
                        ['duong_dan_tinh' => $childSlug],
                        ['ten_danh_muc' => $name, 'trang_thai_hien_thi' => true],
                    );
                }
            }

            $brands = [
                'velo7' => 'VELO7',
                'city' => 'City',
                'ridge' => 'Ridge',
                'aero' => 'Aero',
                'terra' => 'Terra',
            ];

            foreach ($brands as $slug => $name) {
                Brand::firstOrCreate(
                    ['duong_dan_tinh' => $slug],
                    ['ten_thuong_hieu' => $name, 'trang_thai_hien_thi' => true],
                );
            }

            Brand::firstOrCreate(
                ['duong_dan_tinh' => 'velo7-thu-nghiem'],
                ['ten_thuong_hieu' => 'VELO7 Thử nghiệm', 'trang_thai_hien_thi' => false],
            );
        });
    }
}
