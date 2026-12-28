<?php

namespace App\Models;

use App\Events\ThongBaoThanhToanDaGhi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Outbox: ghi trong cùng transaction với thay đổi nghiệp vụ, phát event sau commit.
 * UNIQUE (loai_thong_bao, ma_tham_chieu) nên mỗi lần chốt chỉ có một thông báo dù sự kiện lặp.
 */
class ThongBaoThanhToan extends Model
{
    public const CREATED_AT = 'ngay_tao';

    public const UPDATED_AT = null;

    public const DA_THU = 'da_thu';

    public const HOAN_THANH_CONG = 'hoan_tien_thanh_cong';

    public const HOAN_THAT_BAI = 'hoan_tien_that_bai';

    protected $table = 'thong_bao_thanh_toan';

    protected $primaryKey = 'ma_thong_bao';

    protected $guarded = ['ma_thong_bao'];

    protected function casts(): array
    {
        return [
            'du_lieu' => 'array',
            'so_lan_phat' => 'integer',
            'ngay_tao' => 'datetime',
            'ngay_phat' => 'datetime',
        ];
    }

    /** Gọi bên trong transaction nghiệp vụ. Trả true nếu đây là lần ghi đầu tiên. */
    public static function ghiMotLan(string $loai, int $maThamChieu, int $maDonHang, int $maThanhToan, array $duLieu): bool
    {
        $moi = DB::table('thong_bao_thanh_toan')->insertOrIgnore([
            'loai_thong_bao' => $loai,
            'ma_tham_chieu' => $maThamChieu,
            'ma_don_hang' => $maDonHang,
            'ma_thanh_toan' => $maThanhToan,
            'du_lieu' => json_encode($duLieu, JSON_UNESCAPED_UNICODE),
        ]) === 1;

        if ($moi) {
            DB::afterCommit(function () use ($loai, $maThamChieu): void {
                // Nghiệp vụ đã commit. Lỗi ở người nhận (ví dụ đăng ký thư) không được làm hỏng
                // phản hồi webhook hay hoàn tiền: thông báo giữ cho_phat để lệnh quét phát lại.
                try {
                    self::phat($loai, $maThamChieu);
                } catch (Throwable $e) {
                    report($e);
                }
            });
        }

        return $moi;
    }

    /** Phát event cho người nhận (NC gửi mail, NH thống kê). Người nhận chống lặp theo ma_thong_bao. */
    public static function phat(string $loai, int $maThamChieu): void
    {
        $thongBao = self::query()->where('loai_thong_bao', $loai)->where('ma_tham_chieu', $maThamChieu)->first();
        if (! $thongBao) {
            return;
        }

        event(new ThongBaoThanhToanDaGhi($thongBao));

        self::query()->whereKey($thongBao->getKey())->update([
            'trang_thai_phat' => 'da_phat',
            'so_lan_phat' => DB::raw('so_lan_phat + 1'),
            'ngay_phat' => now(),
        ]);
    }
}
