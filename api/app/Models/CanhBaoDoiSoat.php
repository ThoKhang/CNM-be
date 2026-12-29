<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CanhBaoDoiSoat extends Model
{
    public const CREATED_AT = 'ngay_tao';

    public const UPDATED_AT = null;

    /** Khoản tiền đã về nhưng không chốt được cho đơn. Được khép khi hoàn đủ, mở lại nếu lần hoàn đó thất bại. */
    public const THU_LECH = ['tien_den_muon', 'thu_trung', 'lech_so_tien', 'lech_tien_te', 'lech_don_hang'];

    protected $table = 'canh_bao_doi_soat';

    protected $primaryKey = 'ma_canh_bao';

    protected $guarded = ['ma_canh_bao'];

    protected function casts(): array
    {
        return [
            'du_lieu' => 'array',
            'da_xu_ly' => 'boolean',
            'ngay_tao' => 'datetime',
            'ngay_xu_ly' => 'datetime',
        ];
    }

    /**
     * Ghi một cảnh báo, bỏ qua nếu cùng khóa đã có. Khóa gồm loại và đối tượng nên
     * phát lại sự kiện không sinh cảnh báo trùng.
     */
    public static function ghi(string $loai, string $khoa, string $noiDung, array $thamChieu = [], array $duLieu = []): void
    {
        DB::table('canh_bao_doi_soat')->insertOrIgnore([
            'khoa_canh_bao' => $loai.':'.$khoa,
            'loai_canh_bao' => $loai,
            'ma_thanh_toan' => $thamChieu['ma_thanh_toan'] ?? null,
            'ma_don_hang' => $thamChieu['ma_don_hang'] ?? null,
            'ma_su_kien' => $thamChieu['ma_su_kien'] ?? null,
            'noi_dung' => mb_substr($noiDung, 0, 500),
            'du_lieu' => $duLieu === [] ? null : json_encode($duLieu, JSON_UNESCAPED_UNICODE),
        ]);
    }

    /** Khép cảnh báo thu lệch và hoàn thất bại trước đó khi khoản thu đã hoàn đủ. */
    public static function dongSauHoan(int $maThanhToan, ?int $maNguoiXuLy): void
    {
        self::query()->where('ma_thanh_toan', $maThanhToan)
            ->whereIn('loai_canh_bao', [...self::THU_LECH, 'hoan_that_bai'])
            ->where('da_xu_ly', false)
            ->update(['da_xu_ly' => true, 'ngay_xu_ly' => now(), 'ma_nguoi_xu_ly' => $maNguoiXuLy]);
    }

    /** Stripe báo lần hoàn đã thành công lại thất bại: tiền vẫn ở cửa hàng nên khoản thu lệch cần xử lý tiếp. */
    public static function moLaiThuLech(int $maThanhToan): void
    {
        self::query()->where('ma_thanh_toan', $maThanhToan)
            ->whereIn('loai_canh_bao', self::THU_LECH)
            ->where('da_xu_ly', true)
            ->update(['da_xu_ly' => false, 'ngay_xu_ly' => null, 'ma_nguoi_xu_ly' => null]);
    }
}
