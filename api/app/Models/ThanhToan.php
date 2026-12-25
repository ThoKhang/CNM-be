<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Một lần thử thanh toán Stripe của đơn. Hai cột sinh ma_don_hang_dang_mo, ma_don_hang_chot
 * do MySQL tính, không bao giờ ghi từ PHP.
 */
class ThanhToan extends Model
{
    public const CREATED_AT = 'ngay_tao';

    public const UPDATED_AT = 'ngay_cap_nhat';

    public const CHUA_THANH_TOAN = 'chua_thanh_toan';

    public const DANG_XU_LY = 'dang_xu_ly';

    public const DA_THANH_TOAN = 'da_thanh_toan';

    public const THAT_BAI = 'that_bai';

    public const HET_HAN = 'het_han';

    public const HOAN_TIEN = 'hoan_tien';

    public const TRANG_THAI = [
        self::CHUA_THANH_TOAN, self::DANG_XU_LY, self::DA_THANH_TOAN,
        self::THAT_BAI, self::HET_HAN, self::HOAN_TIEN,
    ];

    public const DANG_MO = [self::CHUA_THANH_TOAN, self::DANG_XU_LY];

    public const DOI_SOAT = ['chua_doi_soat', 'khop', 'lech', 'chua_ro'];

    /**
     * Các bước chuyển hợp lệ. Trạng thái đã chốt không lùi; tiền thật đến muộn
     * (sau thất bại hoặc hết hạn) vẫn được ghi nhận là đã thu để đưa vào đối soát.
     */
    private const CHUYEN_HOP_LE = [
        self::CHUA_THANH_TOAN => [self::DANG_XU_LY, self::DA_THANH_TOAN, self::THAT_BAI, self::HET_HAN],
        self::DANG_XU_LY => [self::DA_THANH_TOAN, self::THAT_BAI, self::HET_HAN],
        self::THAT_BAI => [self::DA_THANH_TOAN],
        self::HET_HAN => [self::DA_THANH_TOAN],
        self::DA_THANH_TOAN => [self::HOAN_TIEN],
        self::HOAN_TIEN => [self::DA_THANH_TOAN], // chỉ khi Stripe báo hoàn thất bại sau khi đã thành công
    ];

    protected $table = 'thanh_toan';

    protected $primaryKey = 'ma_thanh_toan';

    protected $guarded = ['ma_thanh_toan', 'ma_don_hang_dang_mo', 'ma_don_hang_chot', 'ngay_tao', 'ngay_cap_nhat'];

    protected function casts(): array
    {
        return [
            'so_tien' => 'integer',
            'la_giao_dich_chot' => 'boolean',
            'thoi_gian_thanh_toan' => 'datetime',
            'het_han_phien' => 'datetime',
            'ngay_doi_soat' => 'datetime',
            'ngay_tao' => 'datetime',
            'ngay_cap_nhat' => 'datetime',
        ];
    }

    public static function coTheChuyen(string $tu, string $den): bool
    {
        return in_array($den, self::CHUYEN_HOP_LE[$tu] ?? [], true);
    }

    public function dangMo(): bool
    {
        return in_array($this->trang_thai_thanh_toan, self::DANG_MO, true);
    }

    public function donHang(): BelongsTo
    {
        return $this->belongsTo(DonHang::class, 'ma_don_hang', 'ma_don_hang');
    }

    public function yeuCauHoan(): HasMany
    {
        return $this->hasMany(YeuCauHoanTien::class, 'ma_thanh_toan', 'ma_thanh_toan')->orderBy('ma_yeu_cau_hoan');
    }

    public function suKien(): HasMany
    {
        return $this->hasMany(SuKienWebhookStripe::class, 'ma_thanh_toan', 'ma_thanh_toan')->orderBy('ma_su_kien');
    }

    public function canhBao(): HasMany
    {
        return $this->hasMany(CanhBaoDoiSoat::class, 'ma_thanh_toan', 'ma_thanh_toan')->orderBy('ma_canh_bao');
    }
}
