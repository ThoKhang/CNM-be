<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminInventoryMovementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource->only([
            'ma_lich_su_ton_kho', 'ma_bien_the', 'loai_bien_dong', 'so_luong_truoc',
            'so_luong_thay_doi', 'so_luong_sau', 'ghi_chu', 'ma_don_hang', 'ma_nguoi_thuc_hien',
        ]) + [
            'ma_sku' => $this->variant->ma_sku,
            'ten_san_pham' => $this->variant->product?->ten_san_pham,
            'ma_hien_thi_don_hang' => $this->order?->ma_hien_thi_don_hang,
            'trang_thai_don_hang' => $this->order?->trang_thai_don_hang,
            'ten_nguoi_thuc_hien' => $this->actor?->vai_tro === 'admin' ? $this->actor->ho_ten : null,
            'ngay_tao' => $this->ngay_tao->toISOString(),
        ];
    }
}
