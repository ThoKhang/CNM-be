<?php

namespace App\Http\Resources;

use App\Models\DiaChiNguoiDung;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DiaChiNguoiDung
 */
class DiaChiNguoiDungResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'ma_dia_chi' => (string) $this->ma_dia_chi,
            'ma_nguoi_dung' => (string) $this->ma_nguoi_dung,
            'ten_nguoi_nhan' => $this->ten_nguoi_nhan,
            'so_dien_thoai_nhan' => $this->so_dien_thoai_nhan,
            'tinh_thanh' => $this->tinh_thanh,
            'quan_huyen' => $this->quan_huyen,
            'phuong_xa' => $this->phuong_xa,
            'dia_chi_chi_tiet' => $this->dia_chi_chi_tiet,
            'la_dia_chi_mac_dinh' => (bool) $this->la_dia_chi_mac_dinh,
            'ngay_tao' => $this->ngay_tao?->toIso8601String(),
        ];
    }
}
