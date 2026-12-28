<?php

namespace App\Http\Resources;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'ma_nguoi_dung' => (string) $this->ma_nguoi_dung,
            'ho_ten' => $this->ho_ten,
            'ten_dang_nhap' => $this->ten_dang_nhap,
            'email' => $this->email,
            'co_mat_khau' => $this->mat_khau !== null,
            'so_dien_thoai' => $this->so_dien_thoai,
            'anh_dai_dien' => $this->anh_dai_dien,
            'vai_tro' => $this->vai_tro,
            'trang_thai_hoat_dong' => $this->trang_thai_hoat_dong,
            'thoi_gian_xac_thuc_email' => $this->thoi_gian_xac_thuc_email?->toIso8601String(),
            'ngay_tao' => $this->ngay_tao?->toIso8601String(),
            'ngay_cap_nhat' => $this->ngay_cap_nhat?->toIso8601String(),
            'so_don_hang' => $this->whenCounted('orders'),
            'nha_cung_cap_da_lien_ket' => $this->whenLoaded('socialAccounts', fn () => $this->socialAccounts->pluck('nha_cung_cap')),
            'socialAccounts' => $this->whenLoaded('socialAccounts', fn () => $this->socialAccounts->map(
                fn (SocialAccount $account) => [
                    'ma_tai_khoan_mxh' => (string) $account->getKey(),
                    'nha_cung_cap' => $account->nha_cung_cap,
                    'ngay_lien_ket' => $account->ngay_lien_ket?->toIso8601String(),
                ]
            )),
        ];
    }
}
