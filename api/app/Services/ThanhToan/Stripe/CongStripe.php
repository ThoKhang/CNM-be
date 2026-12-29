<?php

namespace App\Services\ThanhToan\Stripe;

/**
 * Lớp mỏng quanh Stripe API. Mọi kết quả trả về là mảng thuần để tầng nghiệp vụ và test
 * không phụ thuộc kiểu StripeObject.
 *
 * - LoiKetNoiStripe: chưa biết kết quả (mất mạng, timeout, 5xx, 429, 409 trùng khóa đang xử lý). Gửi lại với cùng khóa chống lặp.
 * - LoiYeuCauStripe: Stripe từ chối rõ ràng (4xx còn lại). Không gửi lại cùng nội dung.
 */
interface CongStripe
{
    /** Chỉ kiểm tra cấu hình cục bộ, không gọi mạng khi đang khóa đơn. */
    public function daCauHinh(): bool;

    /** POST /v1/checkout/sessions với Idempotency-Key. */
    public function taoPhien(array $thamSo, string $khoaChongLap): array;

    /** GET /v1/checkout/sessions/{id}, mở rộng payment_intent.latest_charge. */
    public function layPhien(string $maPhien): array;

    /** POST /v1/checkout/sessions/{id}/expire. */
    public function hetHanPhien(string $maPhien): array;

    /** POST /v1/refunds với Idempotency-Key. */
    public function taoHoan(array $thamSo, string $khoaChongLap): array;

    /** GET /v1/refunds/{id}. */
    public function layHoan(string $maHoan): array;

    /** GET /v1/refunds?payment_intent=... */
    public function dsHoanTheoPaymentIntent(string $maPaymentIntent): array;
}
