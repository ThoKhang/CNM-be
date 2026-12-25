<?php

namespace App\Http\Resources;

use App\Models\CartItem;
use App\Services\Cart\CartTotals;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CartItem */
class CartItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $variant = $this->variant;
        $product = $variant->product;

        return [
            'ma_chi_tiet_gio_hang' => $this->getKey(),
            'ma_san_pham' => $product->getKey(),
            'ma_bien_the' => $variant->getKey(),
            'ten_san_pham' => $product->ten_san_pham,
            'duong_dan_anh' => $variant->cover?->duong_dan_anh ?? $product->cover?->duong_dan_anh,
            'ma_sku' => $variant->ma_sku,
            'mau_sac' => $variant->mau_sac,
            'kich_thuoc_khung' => $variant->kich_thuoc_khung,
            'kich_thuoc_banh' => $variant->kich_thuoc_banh,
            'gia_ban' => $variant->gia_ban,
            'gia_luc_xac_nhan' => $this->gia_luc_xac_nhan,
            'so_luong' => $this->so_luong,
            'thanh_tien' => CartTotals::amount(CartTotals::subtotal($this->resource)),
            'so_luong_ton' => $variant->so_luong_ton,
            'con_hang' => $variant->so_luong_ton > 0,
            'du_ton_kho' => $variant->so_luong_ton >= $this->so_luong,
            'trang_thai_ban_san_pham' => $product->trang_thai_ban,
            'trang_thai_ban_bien_the' => $variant->trang_thai_ban,
            'da_chon' => $this->da_chon,
        ];
    }
}
