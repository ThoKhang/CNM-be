<?php

namespace App\Services\Orders;

use App\Contracts\DonHangThanhToan;
use App\Events\OrderStatusChanged;
use App\Models\DonHang;
use App\Services\MailEventDispatcher;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class OrderHistory implements DonHangThanhToan
{
    private const MAIL_STATUSES = [DonHang::DA_XAC_NHAN, DonHang::DANG_GIAO, DonHang::DA_GIAO, DonHang::DA_HUY];

    public function __construct(private readonly MailEventDispatcher $mail) {}

    public function record(DonHang $order, ?string $previous, ?int $actor, ?string $note = null): void
    {
        $id = DB::table('lich_su_trang_thai_don_hang')->insertGetId([
            'ma_don_hang' => $order->getKey(),
            'ma_nguoi_thuc_hien' => $actor,
            'trang_thai_cu' => $previous,
            'trang_thai_moi' => $order->trang_thai_don_hang,
            'ghi_chu' => $note,
            'ngay_tao' => now(),
        ], 'ma_lich_su');

        $status = $order->trang_thai_don_hang;
        if (in_array($status, self::MAIL_STATUSES, true)) {
            $this->mail->register('don-hang:'.$id, $status, (int) $order->ma_nguoi_dung, [
                'ma_don_hang' => (int) $order->getKey(),
            ]);
        }

        OrderStatusChanged::dispatch((string) $id, (string) $order->getKey(), (string) $order->ma_nguoi_dung, $order->trang_thai_don_hang);
    }

    public function xacNhanDaThu(int $maDonHang, int $maThanhToan, int $soTien, string $tienTe, CarbonInterface $thoiDiem): bool
    {
        // DQ holds the order and payment locks and commits the payment and history together.
        $order = DonHang::query()->findOrFail($maDonHang);
        if ($order->trang_thai_don_hang !== DonHang::CHO_THANH_TOAN
            || $order->tong_tien !== $soTien || $order->don_vi_tien_te !== strtoupper($tienTe)) {
            return false;
        }

        $order->trang_thai_don_hang = DonHang::CHO_XAC_NHAN;
        $order->save();
        $this->record($order, DonHang::CHO_THANH_TOAN, null, 'Stripe xác nhận đã thu, lần thanh toán #'.$maThanhToan);

        return true;
    }
}
