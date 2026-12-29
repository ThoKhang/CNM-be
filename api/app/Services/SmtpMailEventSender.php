<?php

namespace App\Services;

use App\Contracts\MailEventSender;
use App\Contracts\MailSendResult;
use App\Mail\EventNotification;
use App\Mail\ResetPasswordMail;
use App\Mail\VerifyEmail;
use App\Models\DonHang;
use App\Models\MailEvent;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use SensitiveParameter;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mime\Exception\RfcComplianceException;
use Throwable;

final class SmtpMailEventSender implements MailEventSender
{
    private const UNKNOWN = 'Chưa rõ kết quả gửi thư. Cần đối soát trước khi gửi lại.';

    public function __construct(private readonly VerificationTokenService $tokens) {}

    public function guiMotLan(MailEvent $event, ?int $lanThu = null): MailSendResult
    {
        $lanThu ??= $event->so_lan_thu;
        if ($event->trang_thai !== MailEvent::DANG_GUI || $lanThu !== $event->so_lan_thu) {
            return MailSendResult::chuaRo();
        }

        $user = $event->ma_nguoi_nhan === null
            ? null
            : User::onWriteConnection()->find($event->ma_nguoi_nhan, [
                'ma_nguoi_dung', 'email', 'trang_thai_hoat_dong', 'thoi_gian_xac_thuc_email',
            ]);
        $email = filter_var($user?->email ?? '', FILTER_VALIDATE_EMAIL);
        $data = $event->du_lieu_an_toan;
        $orderId = $data['ma_don_hang'] ?? null;
        $order = $orderId === null ? null : DonHang::find($orderId, ['ma_don_hang', 'ma_nguoi_dung']);
        $type = $event->loai_su_kien;
        $accountMail = in_array($type, [VerificationTokenService::EMAIL, VerificationTokenService::PASSWORD], true);
        $mail = $accountMail ? null : new EventNotification($type, $data);

        // Giữ chỗ bằng khóa duy nhất trước SMTP. Nếu worker dừng, chưa thể xác nhận thành công.
        $key = ['ma_su_kien' => $event->ma_su_kien, 'lan_thu' => $lanThu];
        try {
            DB::table('lich_su_gui_mail')->insert($key + [
                'ma_nguoi_dung' => $user?->getKey(),
                'ma_don_hang' => $order?->getKey(),
                // CHECK bắt buộc đúng dạng email. Địa chỉ .invalid chỉ dùng cho lịch sử.
                'email_nguoi_nhan' => $email ?: 'khong-xac-dinh@example.invalid',
                'loai_mau_mail' => $event->loai_su_kien,
                'tieu_de' => $mail?->envelope()->subject
                    ?? ($type === VerificationTokenService::EMAIL ? VerifyEmail::SUBJECT : ResetPasswordMail::SUBJECT),
                'trang_thai_gui' => 'that_bai',
                'thong_bao_loi' => self::UNKNOWN,
                'thoi_gian_gui' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            $status = DB::table('lich_su_gui_mail')->where($key)->value('trang_thai_gui');

            return $status === 'thanh_cong' ? MailSendResult::thanhCong() : MailSendResult::chuaRo();
        }

        if (! $email) {
            $result = MailSendResult::loiVinhVien();
            $error = $user ? 'Địa chỉ email không hợp lệ.' : 'Người nhận không còn tồn tại.';
        } elseif ($order && $order->ma_nguoi_dung !== $user->getKey()) {
            $result = MailSendResult::loiVinhVien();
            $error = 'Đơn hàng không thuộc người nhận.';
        } elseif ($accountMail && ! $this->canSendAccountMail()) {
            $result = MailSendResult::loiVinhVien();
            $error = 'Cấu hình gửi thư tài khoản không phù hợp.';
        } elseif ($accountMail && ! ($mail = $this->accountNotification($event, $user))) {
            $result = MailSendResult::loiVinhVien();
            $error = 'Mã xác thực không còn hợp lệ.';
        } else {
            $result = $this->send($email, $mail);
            // Chỉ lưu thông báo cố định. Nội dung ngoại lệ và hội thoại SMTP có thể chứa bí mật.
            $error = match ($result) {
                MailSendResult::Success => null,
                MailSendResult::TemporaryFailure => 'Lỗi gửi thư tạm thời.',
                MailSendResult::PermanentFailure => 'Địa chỉ hoặc dữ liệu thư bị từ chối.',
                MailSendResult::Unknown => self::UNKNOWN,
            };
        }

        DB::table('lich_su_gui_mail')->where($key)->update([
            'trang_thai_gui' => $result === MailSendResult::Success ? 'thanh_cong' : 'that_bai',
            'thong_bao_loi' => $error,
        ]);

        return $result;
    }

    private function canSendAccountMail(): bool
    {
        // MAIL_URL có thể đổi transport. Không cho phép log hoặc failover ghi thư chứa mã.
        $mailer = config('mail.mailers.'.config('mail.default'));
        if (! empty($mailer['url'])) {
            return in_array(parse_url($mailer['url'], PHP_URL_SCHEME), ['smtp', 'smtps'], true);
        }

        $transport = $mailer['transport'] ?? null;

        return $transport === 'smtp' || ($transport === 'array' && app()->runningUnitTests());
    }

    private function accountNotification(MailEvent $event, User $user): ?Mailable
    {
        $type = $event->loai_su_kien;
        $id = $event->du_lieu_an_toan['ma_ban_ghi'] ?? null;
        if (! is_int($id) || $id <= 0 || $event->ma_su_kien !== $type.':'.$id) {
            return null;
        }

        $token = $this->tokens->tokenForDelivery($user, $type, $id);
        if ($token === null) {
            return null;
        }

        return $type === VerificationTokenService::EMAIL ? new VerifyEmail($token) : new ResetPasswordMail($token);
    }

    private function send(string $email, #[SensitiveParameter] Mailable $mail): MailSendResult
    {
        try {
            Mail::to($email)->send($mail);

            return MailSendResult::thanhCong();
        } catch (RfcComplianceException) {
            return MailSendResult::loiVinhVien();
        } catch (TransportExceptionInterface $error) {
            return $this->classifyTransportError($error);
        } catch (Throwable) {
            return MailSendResult::chuaRo();
        }
    }

    private function classifyTransportError(TransportExceptionInterface $error): MailSendResult
    {
        $code = $error->getCode();
        $message = $error->getMessage();
        if (! $code && preg_match('/(?:^|got code "|SMTP[: ]+)([45]\d{2})\b/i', $message, $match)) {
            $code = (int) $match[1];
        }

        if ($code >= 500 && $code < 600) {
            return MailSendResult::loiVinhVien();
        }
        if ($code >= 400 && $code < 500) {
            return MailSendResult::loiTamThoi();
        }

        // Sau 354 hoặc dấu chấm kết thúc DATA, mất phản hồi có thể xảy ra khi máy chủ đã nhận thư.
        if (preg_match('/(?:^|\s)(?:< 354\b|> \.\r?$)/m', $error->getDebug())) {
            return MailSendResult::chuaRo();
        }
        if (preg_match('/connection|timed? out|timeout|unable to write bytes|network is unreachable/i', $message)) {
            return MailSendResult::loiTamThoi();
        }

        return MailSendResult::chuaRo();
    }
}
