<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminInventoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource->only([
            'ma_bien_the', 'ma_san_pham', 'ma_sku', 'mau_sac', 'kich_thuoc_khung',
            'kich_thuoc_banh', 'so_luong_ton', 'trang_thai_ban',
        ]) + [
            'ten_san_pham' => $this->product->ten_san_pham,
            'anh_dai_dien' => $this->cover?->duong_dan_anh ?? $this->product->cover?->duong_dan_anh,
            'trang_thai_ban_san_pham' => $this->product->trang_thai_ban,
            'trang_thai_ton' => match (true) {
                $this->so_luong_ton === 0 => 'het_hang',
                $this->so_luong_ton <= config('inventory.low_stock_threshold') => 'sap_het',
                default => 'con_hang',
            },
        ];
    }
}
