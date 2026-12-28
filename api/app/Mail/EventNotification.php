<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class EventNotification extends Mailable
{
    private readonly string $title;

    private readonly string $messageText;

    public function __construct(string $type, private readonly array $data)
    {
        [$this->title, $this->messageText] = match ($type) {
            'da_thu' => ['Thanh toán thành công', 'VELO7 đã nhận được khoản thanh toán của bạn.'],
            'hoan_tien', 'hoan_tien_thanh_cong' => ['Hoàn tiền thành công', 'VELO7 đã hoàn tiền về phương thức thanh toán ban đầu của bạn.'],
            'xac_nhan_don', 'da_xac_nhan' => ['Xác nhận đơn hàng', 'VELO7 đã xác nhận đơn hàng và đang chuẩn bị hàng cho bạn.'],
            'dang_giao' => ['Đơn hàng đang được giao', 'Đơn hàng của bạn đã được bàn giao cho đơn vị vận chuyển.'],
            'da_giao' => ['Giao hàng thành công', 'Đơn hàng của bạn đã được giao. Cảm ơn bạn đã mua sắm tại VELO7.'],
            'huy_don', 'da_huy' => ['Đơn hàng đã hủy', 'Đơn hàng của bạn đã được hủy. Bạn có thể xem chi tiết trong mục Đơn hàng.'],
            // Liên kết dùng một lần do VerificationTokenService gửi riêng.
            'xac_thuc_email' => ['Xác thực email', 'Hãy mở liên kết trong thư xác thực mới nhất của VELO7. Nếu liên kết hết hạn, hãy yêu cầu gửi lại mã xác thực.'],
            'dat_lai_mat_khau' => ['Yêu cầu đặt lại mật khẩu', 'Hãy dùng liên kết đặt lại mật khẩu mới nhất của VELO7. Nếu bạn không yêu cầu, hãy bỏ qua thư này.'],
            default => ['Thông báo từ VELO7', 'Bạn có cập nhật mới. Hãy đăng nhập vào VELO7 để xem chi tiết.'],
        };
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[VELO7] '.$this->title);
    }

    public function content(): Content
    {
        return new Content(text: 'mail.event', with: [
            'messageText' => $this->messageText,
            'orderId' => $this->data['ma_don_hang'] ?? null,
            'amount' => $this->data['so_tien'] ?? null,
            'refundId' => $this->data['ma_yeu_cau_hoan'] ?? null,
        ]);
    }
}
