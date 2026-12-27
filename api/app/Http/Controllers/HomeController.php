<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductResource;
use App\Models\Brand;
use App\Models\Category;
use App\Services\ProductCatalog;
use Illuminate\Http\JsonResponse;

class HomeController extends Controller
{
    public function __invoke(ProductCatalog $catalog): JsonResponse
    {
        $categories = Category::query()->inVisibleTree()
            ->orderBy('ten_danh_muc')->orderBy('ma_danh_muc')
            ->get(['ma_danh_muc', 'ma_danh_muc_cha', 'ten_danh_muc', 'duong_dan_tinh']);
        $categorySlugs = $categories->pluck('duong_dan_tinh')->all();
        $banners = array_values(array_filter(config('catalog.home_banners'), fn ($banner) => in_array($banner['danh_muc'], $categorySlugs, true)));
        $categoryGroups = Category::query()->whereIn('ma_danh_muc', $catalog->homeCategoryIds())
            ->orderBy('ten_danh_muc')->orderBy('ma_danh_muc')->limit(4)
            ->get(['ma_danh_muc', 'ma_danh_muc_cha', 'ten_danh_muc', 'duong_dan_tinh'])->map(fn (Category $category) => [
                'danh_muc' => $category,
                'san_pham' => ProductResource::collection($catalog->homeProducts('new', $category->getKey())),
            ]);

        return response()->json(['data' => [
            'banner' => $banners,
            'danh_muc' => $categories,
            'thuong_hieu' => Brand::query()->withCasts(['ma_thuong_hieu' => 'string'])
                ->where('trang_thai_hien_thi', true)->orderBy('ten_thuong_hieu')->orderBy('ma_thuong_hieu')
                ->get(['ma_thuong_hieu', 'ten_thuong_hieu', 'duong_dan_tinh', 'logo_url']),
            'moi' => ProductResource::collection($catalog->homeProducts('new')),
            'noi_bat' => ProductResource::collection($catalog->homeProducts('featured')),
            'ban_chay' => ProductResource::collection($catalog->homeProducts('best_sellers')),
            'theo_danh_muc' => $categoryGroups,
        ]]);
    }
}
