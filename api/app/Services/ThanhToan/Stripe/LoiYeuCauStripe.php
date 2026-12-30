<?php

namespace App\Services\ThanhToan\Stripe;

use RuntimeException;

/** Stripe từ chối rõ ràng (tham số sai, phiên đã đóng, không đủ quyền...). */
class LoiYeuCauStripe extends RuntimeException
{
    /** Sai khóa hoặc thiếu quyền: chỉ yêu cầu này không chạy, không nói gì về các lần gửi trước. */
    public const XAC_THUC = 'xac_thuc';

    /** Khóa chống lặp đã được dùng với tham số khác: chắc chắn có lần gửi trước, chưa biết kết quả. */
    public const TRUNG_KHOA = 'trung_khoa';

    public function __construct(string $message, public readonly ?string $maLoiStripe = null, public readonly ?string $loai = null)
    {
        parent::__construct($message);
    }
}
