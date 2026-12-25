<?php

namespace App\Events;

use App\Models\ThongBaoThanhToan;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Phát sau commit cho NC (thư đã thu, hoàn tiền) và các bên khác.
 * Listener nên dùng ma_thong_bao làm khóa chống lặp vì lệnh quét có thể phát lại khi chưa ghi da_phat.
 */
class ThongBaoThanhToanDaGhi
{
    use Dispatchable;

    public function __construct(public readonly ThongBaoThanhToan $thongBao) {}
}
