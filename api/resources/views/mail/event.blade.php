Chào bạn,

{{ $messageText }}

@if (is_int($orderId))
Mã đơn hàng #{{ $orderId }}
@endif
@if (is_int($refundId))
Mã yêu cầu hoàn tiền #{{ $refundId }}
@endif
@if (is_int($amount))
Số tiền {{ number_format($amount, 0, ',', '.') }} VND
@endif

Trân trọng,
Đội ngũ VELO7
