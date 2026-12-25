<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'ten_nguoi_nhan',
    'so_dien_thoai_nhan',
    'tinh_thanh',
    'quan_huyen',
    'phuong_xa',
    'dia_chi_chi_tiet',
    'la_dia_chi_mac_dinh',
])]
#[Hidden(['ma_nguoi_dung_mac_dinh'])]
class DiaChiNguoiDung extends Model
{
    public const CREATED_AT = 'ngay_tao';

    public const UPDATED_AT = null;

    protected $table = 'dia_chi_nguoi_dung';

    protected $primaryKey = 'ma_dia_chi';

    protected function casts(): array
    {
        return [
            'la_dia_chi_mac_dinh' => 'boolean',
            'ngay_tao' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function nguoiDung(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ma_nguoi_dung', 'ma_nguoi_dung');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeCuaNguoiDung(Builder $query, int|string $maNguoiDung): Builder
    {
        return $query->where('ma_nguoi_dung', $maNguoiDung);
    }
}
