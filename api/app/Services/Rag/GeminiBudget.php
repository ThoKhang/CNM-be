<?php

namespace App\Services\Rag;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Một sổ lượt riêng cho từng tác vụ Gemini dùng chung MySQL. */
abstract class GeminiBudget
{
    abstract protected function scope(): string;

    abstract protected function limits(): array;

    private const ZONE = 'America/Los_Angeles';

    private const MAX_FAILURES = 3;

    public function status(): array
    {
        return $this->inspect($this->row()->first(), now()->timestamp);
    }

    /** Mốc dự kiến nếu không có thêm lượt. Chỉ đọc, không đặt chỗ cho cả bộ. */
    public function earliestStart(int $requests): ?string
    {
        $at = now('UTC');
        if ($requests === 0) {
            return $at->toIso8601String();
        }
        $row = $this->row()->first();
        $status = $this->inspect($row, $at->timestamp);
        if ($requests < 0 || $status['paused'] || $requests > $status['limit_day']) {
            return null;
        }
        $wait = $status['wait_seconds'];
        if ($requests > $status['remaining_day']) {
            $wait = max($wait, $status['reset_in_seconds']);
        }

        return $at->addSeconds($wait)->toIso8601String();
    }

    /** Đặt chỗ trước khi ra mạng. Không hoàn lại nếu mất kết nối, phản hồi lỗi hoặc tiến trình chết. */
    public function request(callable $send, ?int $deadlineNs = null): array
    {
        $previous = $this->locked(function (object $row, int $now) use ($deadlineNs) {
            $times = $this->recent($row, $now);
            $status = $this->inspect($row, $now, $times);
            if ($status['blocked_by'] !== null) {
                throw new EmbeddingException('Tác vụ Gemini đang tạm dừng.',
                    retryAfterSeconds: $status['wait_seconds'] ?: null, blockedBy: $status['blocked_by']);
            }
            // Loại yêu cầu đã hết thời gian trong khi chờ khóa MySQL.
            if ($deadlineNs !== null && $deadlineNs - hrtime(true) < 500_000_000) {
                throw new EmbeddingException('Không đủ thời gian gửi yêu cầu.', blockedBy: 'deadline');
            }
            $times[] = $now;
            $this->row()->update(['luot_goi' => json_encode($times, JSON_THROW_ON_ERROR)]);

            return (int) $row->loi_lien_tiep;
        });

        try {
            $result = $send();
        } catch (EmbeddingException $error) {
            if ($error->blockedBy === null) {
                $this->failure($error);
            }
            throw $error;
        }

        // Kết quả đến muộn không được xóa thời gian chờ do tiến trình khác vừa đặt.
        if ($previous > 0) {
            $this->row()->where('loi_lien_tiep', $previous)->where('can_kiem_tra', false)
                ->where('tam_dung_den', '<=', now()->timestamp)
                ->update(['loi_lien_tiep' => 0, 'ma_loi' => null, 'tam_dung_den' => 0]);
        }

        return $result;
    }

    /** Thao tác thủ công không thể cấp thêm lượt hay rút ngắn Retry-After. */
    public function pause(bool $paused): void
    {
        $this->locked(function (object $row, int $now) use ($paused) {
            if ($paused) {
                $this->row()->update(['can_kiem_tra' => true, 'ma_loi' => 'manual']);
            } elseif ($row->can_kiem_tra && $row->tam_dung_den <= $now) {
                $this->row()->update(['can_kiem_tra' => false, 'ma_loi' => null, 'loi_lien_tiep' => 0]);
            }
        });
    }

    private function failure(EmbeddingException $error): void
    {
        $this->locked(function (object $row, int $now) use ($error) {
            // Nhiều phản hồi lỗi của cùng một đợt đồng thời chỉ tăng bộ đếm một lần.
            $duringWait = $row->tam_dung_den > $now;
            $count = min(self::MAX_FAILURES, $row->loi_lien_tiep + ($duringWait ? 0 : 1));
            $base = $error->getCode() === 429 ? 60 : 30;
            $wait = $error->retryable() ? max($error->retryAfterSeconds ?? 0, $base * (2 ** max(0, $count - 1))) : 0;
            $this->row()->update([
                'loi_lien_tiep' => $count,
                'tam_dung_den' => max($row->tam_dung_den, $now + $wait),
                'can_kiem_tra' => $row->can_kiem_tra || ! $error->retryable() || $count >= self::MAX_FAILURES,
                'ma_loi' => $row->can_kiem_tra ? $row->ma_loi : $error->failureCode(),
            ]);
        });
    }

    private function inspect(?object $row, int $now, ?array $times = null): array
    {
        [$rpm, $day] = $this->limits();
        $start = Carbon::createFromTimestamp($now, self::ZONE)->startOfDay();
        // Một ngày địa phương có thể dài 23 hoặc 25 giờ.
        $reset = $start->copy()->addDay();
        $midnight = $start->timestamp;
        $times ??= $this->recent($row, $now);
        $n = count(array_filter($times, static fn (int $at) => $at >= $midnight));
        $minute = count(array_filter($times, fn (int $at) => $at > $now - 60));
        // Nếu giảm trần trong khi đã dùng nhiều lượt, chờ đủ số lượt ra khỏi từng cửa sổ.
        $delays = [
            'cooldown' => ($row->tam_dung_den ?? 0) - $now,
            'daily' => $n >= $day ? $reset->timestamp - $now : 0,
            'rpm' => $minute >= $rpm ? $times[count($times) - $rpm] + 60 - $now : 0,
        ];
        $wait = max(0, ...array_values($delays));
        $paused = (bool) ($row->can_kiem_tra ?? false);

        return [
            'limit_minute' => $rpm, 'limit_day' => $day, 'used_minute' => $minute, 'used_day' => $n,
            'remaining_minute' => max(0, $rpm - $minute), 'remaining_day' => max(0, $day - $n),
            'day_timezone' => self::ZONE, 'reset_in_seconds' => $reset->timestamp - $now,
            'reset_at_utc' => $reset->copy()->utc()->toIso8601String(),
            'reset_at_vn' => $reset->copy()->setTimezone('Asia/Ho_Chi_Minh')->toIso8601String(),
            'wait_seconds' => $wait, 'paused' => $paused,
            'blocked_by' => $paused ? 'paused' : ($wait > 0 ? array_search($wait, $delays, true) : null),
            'consecutive_failures' => (int) ($row->loi_lien_tiep ?? 0), 'last_error' => $row->ma_loi ?? null,
        ];
    }

    public static function limit(mixed $value, int $max, string $name): int
    {
        if ((! is_string($value) && ! is_int($value)) || ! preg_match('/\A[1-9][0-9]*\z/', (string) $value) || $value > $max) {
            throw new InvalidArgumentException("$name phải là số nguyên từ 1 đến $max.");
        }

        return (int) $value;
    }

    private function recent(?object $row, int $now): array
    {
        $times = json_decode($row->luot_goi ?? '[]', true, flags: JSON_THROW_ON_ERROR);
        // Giữ cả phần phút đi qua nửa đêm, kể cả khi đã qua ngày tính RPD mới.
        $cutoff = min(Carbon::createFromTimestamp($now, self::ZONE)->startOfDay()->timestamp, $now - 59);
        $times = array_values(array_filter($times, static fn (int $at) => $at >= $cutoff));
        sort($times, SORT_NUMERIC);

        return $times;
    }

    private function row(): Builder
    {
        return DB::table('han_muc_embedding')->where('nha_cung_cap', $this->scope());
    }

    private function locked(callable $work): mixed
    {
        return DB::transaction(function () use ($work) {
            // MySQL lấy khóa ghi ngay cả khi hàng đã tồn tại. Không ghi đè lịch sử.
            DB::table('han_muc_embedding')->upsert(
                [['nha_cung_cap' => $this->scope(), 'luot_goi' => '[]']], ['nha_cung_cap'], ['nha_cung_cap']
            );

            return $work($this->row()->lockForUpdate()->sole(), now()->timestamp);
        }, 3);
    }
}
