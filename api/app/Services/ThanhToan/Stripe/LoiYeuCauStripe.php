<?php

namespace App\Services\ThanhToan\Stripe;

use RuntimeException;

/** Stripe từ chối rõ ràng (tham số sai, phiên đã đóng, không đủ quyền...). */
class LoiYeuCauStripe extends RuntimeException
{
    public function __construct(string $message, public readonly ?string $maLoiStripe = null)
    {
        parent::__construct($message);
    }
}
