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
            ->whereHas('parent', fn ($parent) => $parent->where('duong_dan_tinh', 'xe-dap'))
            ->whereIn('duong_dan_tinh', ['duong-truong', 'dia-hinh', 'do-thi', 'gravel'])
            ->whereIn('ma_danh_muc', $catalog->visible()->select('ma_danh_muc'))
            ->orderBy('ten_danh_muc')->orderBy('ma_danh_muc')
            ->get(['ma_danh_muc', 'ma_danh_muc_cha', 'ten_danh_muc', 'duong_dan_tinh']);
        $categorySlugs = $categories->pluck('duong_dan_tinh')->all();
        $banners = array_values(array_filter(config('catalog.home_banners'), fn ($banner) => in_array($banner['danh_muc'], $categorySlugs, true)));
        $categoryGroups = $categories->map(fn (Category $category) => [
            'danh_muc' => $category,
            'san_pham' => ProductResource::collection($catalog->homeProducts('new', $category->getKey())),
        ]);
        $featured = $catalog->homeProducts('featured');

        return response()->json(['data' => [
            'banner' => $banners,
            'danh_muc' => $categories,
            'thuong_hieu' => Brand::query()->withCasts(['ma_thuong_hieu' => 'string'])
                ->whereIn('ma_thuong_hieu', $catalog->homeBikes()->select('ma_thuong_hieu'))
                ->where('trang_thai_hien_thi', true)->orderBy('ten_thuong_hieu')->orderBy('ma_thuong_hieu')
                ->get(['ma_thuong_hieu', 'ten_thuong_hieu', 'duong_dan_tinh', 'logo_url']),
            'moi' => ProductResource::collection($catalog->homeProducts('new', exclude: $featured->modelKeys())),
            'noi_bat' => ProductResource::collection($featured),
            'ban_chay' => ProductResource::collection($catalog->homeProducts('best_sellers')),
            'theo_danh_muc' => $categoryGroups,
        ]]);
    }
}
