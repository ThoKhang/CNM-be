<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = $this->resource->only([
            'ma_san_pham', 'ten_san_pham', 'duong_dan_tinh', 'gia_co_ban',
            'ma_danh_muc', 'ma_thuong_hieu', 'trang_thai_ban', 'noi_bat',
        ]) + [
            'danh_muc' => ['ma_danh_muc' => $this->ma_danh_muc, 'ten_danh_muc' => $this->category->ten_danh_muc],
            'thuong_hieu' => ['ma_thuong_hieu' => $this->ma_thuong_hieu, 'ten_thuong_hieu' => $this->brand->ten_thuong_hieu],
            'anh_dai_dien' => $this->cover?->duong_dan_anh,
            'so_bien_the' => (int) $this->variants_count,
        ];

        if ($request->routeIs('admin.products.index')) {
            return $data;
        }

        return $data + [
            'mo_ta_chi_tiet' => $this->mo_ta_chi_tiet,
            'thong_so_ky_thuat' => $this->thong_so_ky_thuat,
            'ngay_tao' => $this->ngay_tao->toISOString(),
            'ngay_cap_nhat' => $this->ngay_cap_nhat->toISOString(),
        ];
    }
}
