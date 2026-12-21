<?php

namespace App\Contracts;

use Carbon\CarbonInterface;

/**
 * Hợp đồng DQ → CH (xacNhanDaThu) trong docs/08-hop-dong-api.md.
 *
 * Được gọi bên trong transaction của DQ, sau khi DQ đã khóa dòng don_hang (FOR UPDATE)
 * rồi mới khóa thanh_toan. Thứ tự khóa chung: su_kien_webhook_stripe → don_hang → thanh_toan → yeu_cau_hoan_tien.
 * Bên triển khai không được gọi mạng hoặc mở transaction riêng.
 */
interface DonHangThanhToan
{
    /**
     * Chuyển đơn sang bước sau khi đã thu (mặc định cho_xac_nhan) và ghi lịch sử trạng thái.
     * Trả false nếu đơn không còn nhận tiền (đã hủy, hết hạn đã xử lý...). Khi đó DQ đưa khoản thu vào đối soát.
     */
    public function xacNhanDaThu(int $maDonHang, int $maThanhToan, int $soTien, string $tienTe, CarbonInterface $thoiDiem): bool;
}
