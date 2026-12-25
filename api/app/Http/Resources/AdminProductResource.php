<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource->only([
            'ma_san_pham', 'ten_san_pham', 'duong_dan_tinh', 'ma_danh_muc', 'ma_thuong_hieu',
            'gia_co_ban', 'trang_thai_ban', 'noi_bat',
        ]) + [
            'danh_muc' => ['ma_danh_muc' => $this->ma_danh_muc] + $this->category->only(['ten_danh_muc', 'duong_dan_tinh']),
            'thuong_hieu' => ['ma_thuong_hieu' => $this->ma_thuong_hieu] + $this->brand->only(['ten_thuong_hieu', 'duong_dan_tinh']),
            'so_bien_the' => $this->variants_count,
            'mo_ta_chi_tiet' => $this->whenHas('mo_ta_chi_tiet'),
            'thong_so_ky_thuat' => $this->whenHas('thong_so_ky_thuat', fn () => json_decode($this->getRawOriginal('thong_so_ky_thuat') ?? 'null')),
            'ngay_tao' => $this->ngay_tao->toISOString(),
            'ngay_cap_nhat' => $this->ngay_cap_nhat->toISOString(),
        ];
    }
}
