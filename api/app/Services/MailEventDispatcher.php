<?php

namespace App\Services;

use App\Contracts\MailSendResult;
use App\Jobs\SendMailEvent;
use App\Models\MailEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Queue\DatabaseQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use InvalidArgumentException;
use SensitiveParameter;

final class MailEventDispatcher
{
    private const MAX_ATTEMPTS = 3;

    private const SENDING_TIMEOUT_SECONDS = 180;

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
                || $lanThu !== $event->so_lan_thu + 1 || $lanThu > self::MAX_ATTEMPTS
                || $event->thu_lai_luc?->isFuture()) {
                return null;
            }

            $event->thu_lai_luc = null;
            $event->dispatch_lai_sau = null;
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
            $retryAt = $event->trang_thai === MailEvent::CHO_THU_LAI ? now()->addMinute() : null;
            $event->thu_lai_luc = $retryAt;
            $event->dispatch_lai_sau = null;
            $event->save();

            if ($retryAt !== null) {
                DB::afterCommit(fn () => SendMailEvent::dispatch($maSuKien, $lanThu + 1)->delay($retryAt));
            }
        }, 3);
    }

    public function recoverStuckEvents(): int
    {
        $count = 0;
        $candidates = $this->recoveryCandidates()->select('ma_su_kien')->lazyById(100, 'ma_su_kien');
        foreach ($candidates as $candidate) {
            if ($this->recoverOne($candidate->ma_su_kien)) {
                $count++;
            }
        }

        return $count;
    }

    /** Dùng cùng điều kiện khi quét và khi đọc lại dưới khóa dòng. */
    private function recoveryCandidates(): Builder
    {
        $now = now()->toImmutable();
        $stale = $now->subSeconds(self::SENDING_TIMEOUT_SECONDS);
        $waiting = $now->subMinute();

        $canDispatch = fn (Builder $q) => $q->whereNull('dispatch_lai_sau')->orWhere('dispatch_lai_sau', '<=', $now);

        $sending = fn (Builder $q) => $q->where('trang_thai', MailEvent::DANG_GUI)
            ->where(fn (Builder $time) => $time->where('lan_gui_cuoi_luc', '<=', $stale)
                ->orWhere(fn (Builder $legacy) => $legacy->whereNull('lan_gui_cuoi_luc')->where('ngay_tao', '<=', $stale)));

        $pending = fn (Builder $q) => $q->where('trang_thai', MailEvent::CHO_XU_LY)
            ->where('so_lan_thu', 0)
            ->whereNull('lan_gui_cuoi_luc')
            ->where('ngay_tao', '<=', $waiting)
            ->where($canDispatch);

        $retry = fn (Builder $q) => $q->where('trang_thai', MailEvent::CHO_THU_LAI)
            ->where(fn (Builder $time) => $time->where('thu_lai_luc', '<=', $now)
                ->orWhere(fn (Builder $legacy) => $legacy->whereNull('thu_lai_luc')->where('lan_gui_cuoi_luc', '<=', $waiting)))
            ->where($canDispatch);

        return MailEvent::query()->where(fn (Builder $q) => $q->where($sending)->orWhere($pending)->orWhere($retry));
    }

    private function recoverOne(string $maSuKien): bool
    {
        return DB::transaction(function () use ($maSuKien): bool {
            $event = $this->recoveryCandidates()->lockForUpdate()->find($maSuKien);
            if (! $event) {
                return false;
            }

            if ($event->trang_thai === MailEvent::DANG_GUI) {
                // SMTP có thể đã nhận thư trước khi worker dừng.
                $event->trang_thai = MailEvent::CAN_KIEM_TRA;
                $event->loi_cuoi = 'Tiến trình gửi dừng đột ngột khi đang xử lý, cần đối soát trước khi gửi lại.';
            } elseif ($event->so_lan_thu >= self::MAX_ATTEMPTS) {
                $event->trang_thai = MailEvent::THAT_BAI_VINH_VIEN;
                $event->loi_cuoi = 'Đã hết lượt gửi thư.';
            } else {
                $next = $event->so_lan_thu + 1;
                if ($this->hasQueuedAttempt($maSuKien, $next)) {
                    return false;
                }

                $event->dispatch_lai_sau = now()->addMinute();
                $event->save();
                DB::afterCommit(fn () => SendMailEvent::dispatch($maSuKien, $next));

                return true;
            }

            $event->thu_lai_luc = null;
            $event->dispatch_lai_sau = null;
            $event->save();

            return true;
        }, 3);
    }

    private function hasQueuedAttempt(string $maSuKien, int $lanThu): bool
    {
        $queue = Queue::connection();
        if (! $queue instanceof DatabaseQueue) {
            return false;
        }

        // Laravel lưu data.command dưới dạng PHP serialize. So khớp từng thuộc tính
        // theo byte, kể cả job cũ có delay, không giải tuần tự hóa payload.
        $command = "CAST(JSON_UNQUOTE(JSON_EXTRACT(payload, '$.data.command')) AS BINARY)";

        // Job đang chờ, hẹn giờ hoặc đã được worker giữ đều còn trong bảng.
        return $queue->getDatabase()->table($queue->getConfig()['table'])->useWritePdo()
            ->where('queue', $queue->getQueue(null))
            ->where('payload->data->commandName', SendMailEvent::class)
            ->whereRaw("LOCATE(?, $command) > 0", [serialize('maSuKien').serialize($maSuKien)])
            ->whereRaw("LOCATE(?, $command) > 0", [serialize('lanThu').serialize($lanThu)])
            ->exists();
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
