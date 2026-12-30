<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DanhGia extends Model
{
    public const CREATED_AT = 'ngay_tao';

    public const UPDATED_AT = null;

    protected $table = 'danh_gia';

    protected $primaryKey = 'ma_danh_gia';

    protected $fillable = [
        'ma_chi_tiet_don_hang',
        'so_sao',
        'noi_dung_danh_gia',
    ];

    protected function casts(): array
    {
        return [
            'ma_danh_gia' => 'string',
            'ma_chi_tiet_don_hang' => 'string',
            'so_sao' => 'integer',
            'ngay_tao' => 'datetime',
        ];
    }
}
