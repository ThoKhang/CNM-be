<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminProductVariantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource->only([
            'ma_bien_the', 'ma_san_pham', 'ma_sku', 'mau_sac',
            'kich_thuoc_khung', 'kich_thuoc_banh', 'gia_ban',
            'so_luong_ton', 'trang_thai_ban',
        ]);
    }
}
