<?php

namespace App\Http\Resources;

use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $image = fn (ProductImage $i) => $i->only(['ma_hinh_anh', 'ma_bien_the', 'duong_dan_anh', 'la_anh_chinh', 'thu_tu_hien_thi']);

        return $this->resource->only(['ma_san_pham', 'ten_san_pham', 'duong_dan_tinh', 'mo_ta_chi_tiet', 'thong_so_ky_thuat', 'gia_co_ban', 'noi_bat']) + [
            'thuong_hieu' => ['ma_thuong_hieu' => $this->ma_thuong_hieu] + $this->brand->only(['ten_thuong_hieu', 'duong_dan_tinh']),
            'danh_muc' => ['ma_danh_muc' => $this->ma_danh_muc] + $this->category->only(['ten_danh_muc', 'duong_dan_tinh']),
            'hinh_anh' => $this->images->map($image),
            'bien_the' => $this->variants->map(fn (ProductVariant $v) => $v->only(['ma_bien_the', 'ma_sku', 'mau_sac', 'kich_thuoc_khung', 'kich_thuoc_banh', 'gia_ban', 'so_luong_ton', 'trang_thai_ban']) + ['hinh_anh' => $v->images->map($image)]),
        ];
    }
}
