<?php

namespace App\Listeners;

use App\Events\ThongBaoThanhToanDaGhi;
use App\Models\MailEvent;
use App\Models\ThongBaoThanhToan;
use App\Models\YeuCauHoanTien;
use App\Services\MailEventDispatcher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Nối outbox thanh toán với hàng đợi thư (BE-DQ-3, 4, 6 · H01-03, H01-08).
 *
 * Event chỉ phát sau khi backend đã chốt kết quả trong transaction nghiệp vụ, nên
 * trang quay về từ Stripe hay yêu cầu hoàn đang chờ không bao giờ tới đây.
 * Hoàn thất bại do quản trị xử lý. Chỉ báo khách khi trước đó đã đăng ký thư hoàn thành công
 * cho cùng yêu cầu (Stripe chuyển succeeded → failed), để thư cũ không còn sai.
 *
 * Khóa thư là `<loai>:<ma_thong_bao>`: lệnh quét có thể phát lại cùng thông báo,
 * MailEventDispatcher trả false và không đẩy thêm job. Người nhận đọc lại từ đơn hàng
 * vì payload hoàn không có mã người dùng.
 */
class DangKyThuThanhToan
{
    /** Loại thông báo thanh toán được gửi thư cho chủ đơn. */
    public const LOAI_GUI_THU = [ThongBaoThanhToan::DA_THU, ThongBaoThanhToan::HOAN_THANH_CONG, ThongBaoThanhToan::HOAN_THAT_BAI];

    public function __construct(private readonly MailEventDispatcher $dispatcher) {}

    public function handle(ThongBaoThanhToanDaGhi $event): void
    {
        $thongBao = $event->thongBao;
        $loai = (string) $thongBao->loai_thong_bao;
        if (! in_array($loai, self::LOAI_GUI_THU, true)) {
            return;
        }

        if ($loai === ThongBaoThanhToan::DA_THU) {
            $this->dangKy($thongBao, $loai);

            return;
        }

        // Khóa yêu cầu hoàn để thư thành công và thư đính chính không bỏ sót nhau khi hai kết quả đến sát nhau.
        DB::transaction(function () use ($thongBao, $loai): void {
            $trangThai = YeuCauHoanTien::query()->whereKey($thongBao->ma_tham_chieu)->lockForUpdate()->value('trang_thai_hoan');
            $canGui = $loai === ThongBaoThanhToan::HOAN_THANH_CONG
                ? $trangThai === YeuCauHoanTien::THANH_CONG
                : $this->daBaoHoanThanhCong((int) $thongBao->ma_tham_chieu);
            if ($canGui) {
                $this->dangKy($thongBao, $loai);
            }
        });
    }

    private function daBaoHoanThanhCong(int $maYeuCauHoan): bool
    {
        $maThongBao = ThongBaoThanhToan::query()->where('loai_thong_bao', ThongBaoThanhToan::HOAN_THANH_CONG)
            ->where('ma_tham_chieu', $maYeuCauHoan)->value('ma_thong_bao');

        return $maThongBao !== null
            && MailEvent::query()->whereKey(self::maSuKien(ThongBaoThanhToan::HOAN_THANH_CONG, (int) $maThongBao))->exists();
    }

    private function dangKy(ThongBaoThanhToan $thongBao, string $loai): void
    {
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
        if ($loai !== ThongBaoThanhToan::DA_THU) {
            // ma_tham_chieu của thông báo hoàn chính là ma_yeu_cau_hoan.
            $duLieu['ma_yeu_cau_hoan'] = (int) $thongBao->ma_tham_chieu;
        }

        return $duLieu;
    }
}
