<?php

namespace App\Services;

use App\Exceptions\VerificationTokenException;
use App\Mail\VerifyEmail;
use App\Models\User;
use App\Models\VerificationToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

use function Illuminate\Support\defer;

class VerificationTokenService
{
    public const COOLDOWN_SECONDS = 60;

    private const EMAIL = 'xac_thuc_email';

    public function sendEmailVerification(string $email): void
    {
        DB::transaction(function () use ($email): void {
            $user = User::where('email', $email)->lockForUpdate()->first();
            if (! $user || $user->thoi_gian_xac_thuc_email !== null) {
                return;
            }

            $tokens = $user->verificationTokens()->where('loai_xac_thuc', self::EMAIL);
            $latest = (clone $tokens)->latest('ngay_tao')->lockForUpdate()->first();
            $now = now();
            if ($latest) {
                $remaining = $latest->ngay_tao->timestamp + self::COOLDOWN_SECONDS - $now->timestamp;
                if ($remaining > 0) {
                    throw new TooManyRequestsHttpException($remaining);
                }
            }

            // CHECK của MySQL cấm ghi thời gian sử dụng sau khi mã đã hết hạn.
            $tokens->whereNull('thoi_gian_su_dung')->delete();
            $rawToken = Str::random(64);
            $token = new VerificationToken([
                'loai_xac_thuc' => self::EMAIL,
                'ma_token_bam' => hash('sha256', $rawToken),
                'thoi_gian_het_han' => $now->copy()->addMinutes(60),
            ]);
            $token->ngay_tao = $now;
            $user->verificationTokens()->save($token);

            // Để thời gian chờ SMTP không tiết lộ địa chỉ nào có tài khoản.
            DB::afterCommit(fn () => defer(fn () => $this->sendMail($user, $rawToken)));
        });
    }

    private function sendMail(User $user, string $rawToken): void
    {
        try {
            Mail::to($user->email)->send(new VerifyEmail($rawToken));
        } catch (Throwable $error) {
            // Nội dung lỗi SMTP có thể chứa mã.
            Log::error('Không gửi được email xác thực.', [
                'ma_nguoi_dung' => $user->getKey(),
                'exception_class' => $error::class,
            ]);
        }
    }

    public function verifyEmail(string $rawToken): User
    {
        return DB::transaction(function () use ($rawToken): User {
            $query = VerificationToken::where('ma_token_bam', hash('sha256', $rawToken))
                ->where('loai_xac_thuc', self::EMAIL);

            // Khóa theo cùng thứ tự với gửi lại, rồi đọc lại mã sau khi đã khóa tài khoản.
            $userId = (clone $query)->value('ma_nguoi_dung');
            $user = $userId ? User::lockForUpdate()->find($userId) : null;
            $token = $user ? $query->where('ma_nguoi_dung', $userId)->lockForUpdate()->first() : null;
            if (! $token || $token->thoi_gian_su_dung !== null) {
                throw new VerificationTokenException(
                    'TOKEN_KHONG_HOP_LE_HOAC_DA_DUNG', 'Mã xác thực không hợp lệ hoặc đã được sử dụng.'
                );
            }

            $now = now();
            if ($token->thoi_gian_het_han->lte($now)) {
                throw new VerificationTokenException('TOKEN_DA_HET_HAN', 'Mã xác thực đã hết hạn. Vui lòng yêu cầu mã mới.');
            }

            $token->thoi_gian_su_dung = $now;
            $token->save();
            if ($user->thoi_gian_xac_thuc_email === null) {
                $user->thoi_gian_xac_thuc_email = $now;
                $user->save();
            }

            return $user;
        });
    }
}
