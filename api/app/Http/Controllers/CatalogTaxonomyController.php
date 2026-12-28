<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\Http\JsonResponse;

class CatalogTaxonomyController extends Controller
{
    public function categories(): JsonResponse
    {
        return response()->json(['data' => Category::query()->inVisibleTree()
            ->orderBy('ten_danh_muc')->orderBy('ma_danh_muc')->get()
            ->map(fn (Category $category) => [
                'ma_danh_muc' => (string) $category->getKey(),
                'ma_danh_muc_cha' => $category->ma_danh_muc_cha === null ? null : (string) $category->ma_danh_muc_cha,
                ...$category->only(['ten_danh_muc', 'duong_dan_tinh', 'trang_thai_hien_thi']),
            ])]);
    }

    public function brands(): JsonResponse
    {
        return response()->json(['data' => Brand::query()->where('trang_thai_hien_thi', true)
            ->orderBy('ten_thuong_hieu')->orderBy('ma_thuong_hieu')->get()
            ->map(fn (Brand $brand) => [
                'ma_thuong_hieu' => (string) $brand->getKey(),
                ...$brand->only(['ten_thuong_hieu', 'duong_dan_tinh', 'logo_url', 'trang_thai_hien_thi']),
            ])]);
    }
}
