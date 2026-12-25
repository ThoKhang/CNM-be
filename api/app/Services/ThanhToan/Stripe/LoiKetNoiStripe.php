<?php

namespace App\Services\ThanhToan\Stripe;

use RuntimeException;

/** Chưa biết Stripe đã thực hiện hay chưa. Đối soát hoặc gửi lại bằng cùng khóa chống lặp. */
class LoiKetNoiStripe extends RuntimeException {}
