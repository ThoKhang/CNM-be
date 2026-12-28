<?php

namespace App\Listeners;

use App\Events\ThongBaoThanhToanDaGhi;
use App\Models\ThongBaoThanhToan;
use App\Services\MailEventDispatcher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Nối outbox thanh toán với hàng đợi thư (BE-DQ-3, 4, 6 · H01-03, H01-08).
 *
 * Event chỉ phát sau khi backend đã chốt kết quả trong transaction nghiệp vụ, nên
 * trang quay về từ Stripe hay yêu cầu hoàn đang chờ không bao giờ tới đây.
 * Chỉ gửi xác nhận cho `da_thu` và `hoan_tien_thanh_cong`; hoàn thất bại do quản trị xử lý.
 *
 * Khóa thư là `<loai>:<ma_thong_bao>`: lệnh quét có thể phát lại cùng thông báo,
 * MailEventDispatcher trả false và không đẩy thêm job. Người nhận đọc lại từ đơn hàng
 * vì payload hoàn không có mã người dùng.
 */
class DangKyThuThanhToan
{
    /** Loại thông báo thanh toán được gửi thư cho chủ đơn. */
    public const LOAI_GUI_THU = [ThongBaoThanhToan::DA_THU, ThongBaoThanhToan::HOAN_THANH_CONG];

    public function __construct(private readonly MailEventDispatcher $dispatcher) {}

    public function handle(ThongBaoThanhToanDaGhi $event): void
    {
        $thongBao = $event->thongBao;
        $loai = (string) $thongBao->loai_thong_bao;
        if (! in_array($loai, self::LOAI_GUI_THU, true)) {
            return;
        }

        $maDonHang = (int) $thongBao->ma_don_hang;
        $maNguoiNhan = DB::table('don_hang')->where('ma_don_hang', $maDonHang)->value('ma_nguoi_dung');
        if ($maNguoiNhan === null) {
            Log::warning('Thông báo thanh toán không có chủ đơn để gửi thư.', [
                'ma_thong_bao' => (int) $thongBao->ma_thong_bao, 'loai' => $loai,
            ]);

            return;
        }

        $this->dispatcher->register(
            maSuKien: self::maSuKien($loai, (int) $thongBao->ma_thong_bao),
            loaiSuKien: $loai,
            maNguoiNhan: (int) $maNguoiNhan,
            duLieu: $this->duLieu($thongBao, $loai),
        );
    }

    public static function maSuKien(string $loai, int $maThongBao): string
    {
        return $loai.':'.$maThongBao;
    }

    /** Chỉ ID số nguyên và số tiền VND; safeData của dispatcher loại chuỗi số. */
    private function duLieu(ThongBaoThanhToan $thongBao, string $loai): array
    {
        $goc = (array) $thongBao->du_lieu;
        $duLieu = [
            'ma_thong_bao' => (int) $thongBao->ma_thong_bao,
            'ma_don_hang' => (int) $thongBao->ma_don_hang,
            'ma_thanh_toan' => (int) $thongBao->ma_thanh_toan,
            'so_tien' => (int) ($goc['so_tien'] ?? 0),
            'don_vi_tien_te' => $goc['don_vi_tien_te'] ?? null,
        ];
        if ($loai === ThongBaoThanhToan::HOAN_THANH_CONG) {
            // ma_tham_chieu của thông báo hoàn chính là ma_yeu_cau_hoan.
            $duLieu['ma_yeu_cau_hoan'] = (int) $thongBao->ma_tham_chieu;
        }

        return $duLieu;
    }
}
