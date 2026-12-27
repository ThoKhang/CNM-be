<?php

namespace App\Services;

use App\Contracts\MailSendResult;
use App\Jobs\SendMailEvent;
use App\Models\MailEvent;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use SensitiveParameter;

final class MailEventDispatcher
{
    private const MAX_ATTEMPTS = 3;

    /** Chỉ nhận khóa nghiệp vụ nội bộ. Mỗi lần cấp mã xác thực mới có một ID riêng. */
    public function register(
        string $maSuKien,
        string $loaiSuKien,
        int $maNguoiNhan,
        #[SensitiveParameter] array $duLieu = [],
    ): bool {
        if (! preg_match('/\A[a-z][a-z0-9_]{0,49}\z/', $loaiSuKien)
            || ! preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_.:-]{0,190}\z/', $maSuKien)) {
            throw new InvalidArgumentException('Mã hoặc loại sự kiện thư không hợp lệ.');
        }

        $safe = $this->safeData($duLieu);

        return DB::transaction(function () use ($maSuKien, $loaiSuKien, $maNguoiNhan, $safe): bool {
            // Khóa chính phân xử cả khi hai giao dịch cùng đăng ký một mã chưa tồn tại.
            try {
                MailEvent::create([
                    'ma_su_kien' => $maSuKien,
                    'loai_su_kien' => $loaiSuKien,
                    'ma_nguoi_nhan' => $maNguoiNhan,
                    'du_lieu_an_toan' => $safe,
                ]);
            } catch (UniqueConstraintViolationException) {
                return false;
            }

            DB::afterCommit(fn () => SendMailEvent::dispatch($maSuKien, 1));

            return true;
        });
    }

    public function claim(string $maSuKien, int $lanThu = 1): ?MailEvent
    {
        return DB::transaction(function () use ($maSuKien, $lanThu): ?MailEvent {
            $event = MailEvent::lockForUpdate()->find($maSuKien);
            $expected = $lanThu === 1 ? MailEvent::CHO_XU_LY : MailEvent::CHO_THU_LAI;
            if (! $event || $event->trang_thai !== $expected
                || $lanThu !== $event->so_lan_thu + 1 || $lanThu > self::MAX_ATTEMPTS) {
                return null;
            }

            if ($event->ma_nguoi_nhan === null) {
                $event->trang_thai = MailEvent::THAT_BAI_VINH_VIEN;
                $event->loi_cuoi = 'Người nhận không còn tồn tại.';
                $event->save();

                return null;
            }

            $event->trang_thai = MailEvent::DANG_GUI;
            $event->so_lan_thu = $lanThu;
            $event->lan_gui_cuoi_luc = now();
            $event->save();

            return $event;
        }, 3);
    }

    public function finish(string $maSuKien, int $lanThu, MailSendResult $result): void
    {
        DB::transaction(function () use ($maSuKien, $lanThu, $result): void {
            $event = MailEvent::lockForUpdate()->findOrFail($maSuKien);
            if ($event->trang_thai !== MailEvent::DANG_GUI || $event->so_lan_thu !== $lanThu) {
                return;
            }

            // Không lưu thông báo từ SMTP, kể cả khi mất phản hồi.
            [$event->trang_thai, $event->loi_cuoi] = match ($result) {
                MailSendResult::Success => [MailEvent::THANH_CONG, null],
                MailSendResult::Unknown => [MailEvent::CAN_KIEM_TRA, 'Chưa rõ kết quả gửi thư.'],
                MailSendResult::PermanentFailure => [MailEvent::THAT_BAI_VINH_VIEN, 'Không thể gửi thư.'],
                MailSendResult::TemporaryFailure => $lanThu < self::MAX_ATTEMPTS
                    ? [MailEvent::CHO_THU_LAI, 'Lỗi gửi thư tạm thời.']
                    : [MailEvent::THAT_BAI_VINH_VIEN, 'Đã hết lượt gửi thư.'],
            };
            $event->save();

            if ($event->trang_thai === MailEvent::CHO_THU_LAI) {
                DB::afterCommit(fn () => SendMailEvent::dispatch($maSuKien, $lanThu + 1)->delay(now()->addMinute()));
            }
        }, 3);
    }

    private function safeData(array $data): array
    {
        // ID tham chiếu và số tiền VND. Không chép chuỗi tự do, URL, mảng lồng hoặc nội dung thư.
        $allowed = ['ma_don_hang', 'ma_yeu_cau', 'ma_yeu_cau_hoan', 'ma_thanh_toan', 'ma_thong_bao', 'ma_ban_ghi', 'so_tien'];
        $safe = array_filter(
            array_intersect_key($data, array_flip($allowed)),
            static fn ($value) => is_int($value) && $value >= 0,
        );
        if (($data['don_vi_tien_te'] ?? null) === 'VND') {
            $safe['don_vi_tien_te'] = 'VND';
        }

        return $safe;
    }
}
