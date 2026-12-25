<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bản tối thiểu để phần thanh toán đọc đơn. Nghiệp vụ đặt, hủy, chuyển trạng thái do CH phụ trách.
 * Khi nhánh của CH được merge, giữ nguyên tên bảng, khóa và quan hệ thanhToan().
 */
class DonHang extends Model
{
    public const CREATED_AT = 'ngay_dat';

    public const UPDATED_AT = 'ngay_cap_nhat';

    public const CHO_THANH_TOAN = 'cho_thanh_toan';

    public const CHO_XAC_NHAN = 'cho_xac_nhan';

    public const DA_HUY = 'da_huy';

    protected $table = 'don_hang';

    protected $primaryKey = 'ma_don_hang';

    protected $guarded = ['ma_don_hang'];

    protected function casts(): array
    {
        return [
            'tam_tinh' => 'integer',
            'phi_van_chuyen' => 'integer',
            'tong_tien' => 'integer',
            'ngay_dat' => 'datetime',
            'han_thanh_toan' => 'datetime',
            'ngay_huy' => 'datetime',
        ];
    }

    public function thanhToan(): HasMany
    {
        return $this->hasMany(ThanhToan::class, 'ma_don_hang', 'ma_don_hang')->orderBy('ma_thanh_toan');
    }
}
