<?php

namespace App\Http\Resources;

use App\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminInventoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $publicUrl = fn (?ProductImage $image) => $image
            ? (new AdminProductImageResource($image))->toArray($request)['duong_dan_anh']
            : null;

        return $this->resource->only([
            'ma_bien_the', 'ma_san_pham', 'ma_sku', 'mau_sac', 'kich_thuoc_khung',
            'kich_thuoc_banh', 'so_luong_ton', 'trang_thai_ban',
        ]) + [
            'ten_san_pham' => $this->product->ten_san_pham,
            'anh_dai_dien' => $publicUrl($this->cover) ?? $publicUrl($this->product->cover),
            'trang_thai_ban_san_pham' => $this->product->trang_thai_ban,
            'trang_thai_ton' => match (true) {
                $this->so_luong_ton === 0 => 'het_hang',
                $this->so_luong_ton <= config('inventory.low_stock_threshold') => 'sap_het',
                default => 'con_hang',
            },
        ];
    }
}
