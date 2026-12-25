<?php

namespace App\Services\ThanhToan;

use App\Contracts\DonHangThanhToan;
use App\Models\DonHang;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Bản mặc định để chạy độc lập trước khi có module đơn hàng của CH.
 * CH thay bằng lớp của mình qua binding trong AppServiceProvider.
 */
class DonHangThanhToanMacDinh implements DonHangThanhToan
{
    public function xacNhanDaThu(int $maDonHang, int $maThanhToan, int $soTien, string $tienTe, CarbonInterface $thoiDiem): bool
    {
        $doi = DB::table('don_hang')
            ->where('ma_don_hang', $maDonHang)
            ->where('trang_thai_don_hang', DonHang::CHO_THANH_TOAN)
            ->update(['trang_thai_don_hang' => DonHang::CHO_XAC_NHAN]);

        if ($doi !== 1) {
            return false;
        }

        DB::table('lich_su_trang_thai_don_hang')->insert([
            'ma_don_hang' => $maDonHang,
            'ma_nguoi_thuc_hien' => null,
            'trang_thai_cu' => DonHang::CHO_THANH_TOAN,
            'trang_thai_moi' => DonHang::CHO_XAC_NHAN,
            'ghi_chu' => 'Stripe xác nhận đã thu, lần thanh toán #'.$maThanhToan,
        ]);

        return true;
    }
}
