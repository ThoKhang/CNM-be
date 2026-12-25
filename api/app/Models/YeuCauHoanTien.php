<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class YeuCauHoanTien extends Model
{
    public const CREATED_AT = 'ngay_tao';

    public const UPDATED_AT = 'ngay_cap_nhat';

    public const CHO_GUI = 'cho_gui';

    public const DANG_XU_LY = 'dang_xu_ly';

    public const CAN_KIEM_TRA = 'can_kiem_tra';

    public const THANH_CONG = 'thanh_cong';

    public const THAT_BAI = 'that_bai';

    /** Yêu cầu còn chiếm chỗ: chặn tạo yêu cầu hoàn thứ hai cho cùng lần thu. */
    public const HIEU_LUC = [self::CHO_GUI, self::DANG_XU_LY, self::CAN_KIEM_TRA, self::THANH_CONG];

    /**
     * Thứ bậc chỉ tăng. Stripe có thể chuyển hoàn từ succeeded sang failed nhưng không bao giờ ngược lại,
     * nên áp dụng sự kiện theo thứ tự nào thì kết quả cuối vẫn như nhau.
     */
    public const THU_BAC = [
        self::CHO_GUI => 0,
        self::CAN_KIEM_TRA => 1,
        self::DANG_XU_LY => 1,
        self::THANH_CONG => 2,
        self::THAT_BAI => 3,
    ];

    protected $table = 'yeu_cau_hoan_tien';

    protected $primaryKey = 'ma_yeu_cau_hoan';

    protected $guarded = ['ma_yeu_cau_hoan', 'ma_thanh_toan_hieu_luc', 'ngay_tao', 'ngay_cap_nhat'];

    protected function casts(): array
    {
        return [
            'so_tien' => 'integer',
            'so_lan_gui' => 'integer',
            'ngay_tao' => 'datetime',
            'ngay_cap_nhat' => 'datetime',
            'ngay_hoan_tat' => 'datetime',
        ];
    }

    public static function trangThaiTuStripe(?string $status): ?string
    {
        return match ($status) {
            'succeeded' => self::THANH_CONG,
            'pending', 'requires_action' => self::DANG_XU_LY,
            'failed', 'canceled' => self::THAT_BAI,
            default => null,
        };
    }

    public function thanhToan(): BelongsTo
    {
        return $this->belongsTo(ThanhToan::class, 'ma_thanh_toan', 'ma_thanh_toan');
    }
}
