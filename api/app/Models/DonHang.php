<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DonHang extends Model
{
    public const CREATED_AT = 'ngay_dat';

    public const UPDATED_AT = 'ngay_cap_nhat';

    public const CHO_THANH_TOAN = 'cho_thanh_toan';

    public const CHO_XAC_NHAN = 'cho_xac_nhan';

    public const DA_XAC_NHAN = 'da_xac_nhan';

    public const DANG_GIAO = 'dang_giao';

    public const DA_GIAO = 'da_giao';

    public const DA_HUY = 'da_huy';

    public const TRANG_THAI = [
        self::CHO_THANH_TOAN, self::CHO_XAC_NHAN, self::DA_XAC_NHAN,
        self::DANG_GIAO, self::DA_GIAO, self::DA_HUY,
    ];

    protected $table = 'don_hang';

    protected $primaryKey = 'ma_don_hang';

    protected $guarded = ['ma_don_hang'];

    protected $hidden = ['khoa_yeu_cau_dat_hang', 'dau_noi_dung_dat_hang'];

    protected function casts(): array
    {
        return [
            'tam_tinh' => 'integer',
            'phi_van_chuyen' => 'integer',
            'tong_tien' => 'integer',
            'ngay_dat' => 'datetime',
            'han_thanh_toan' => 'datetime',
            'ngay_xac_nhan' => 'datetime',
            'ngay_giao_hang' => 'datetime',
            'ngay_huy' => 'datetime',
        ];
    }

    public function thanhToan(): HasMany
    {
        return $this->hasMany(ThanhToan::class, 'ma_don_hang', 'ma_don_hang')->orderBy('ma_thanh_toan');
    }
}
