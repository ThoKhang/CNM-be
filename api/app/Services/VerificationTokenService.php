<?php

namespace App\Services;

use App\Exceptions\AccountServiceUnavailable;
use App\Exceptions\VerificationTokenException;
use App\Models\User;
use App\Models\VerificationToken;
use Closure;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use SensitiveParameter;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class VerificationTokenService
{
    public const COOLDOWN_SECONDS = 60;

    public const EMAIL = 'xac_thuc_email';

    public const PASSWORD = 'dat_lai_mat_khau';

    public function __construct(
        private readonly MailEventDispatcher $dispatcher,
        private readonly AccountServiceConfiguration $configuration,
    ) {}

    public function sendEmailVerification(string $email): void
    {
        $this->issue($email, self::EMAIL, 60);
    }

    public function sendPasswordReset(string $email): void
    {
        $this->issue($email, self::PASSWORD, 15);
    }

    private function issue(string $email, string $purpose, int $minutes): void
    {
        // Kiểm tra trước khi tra email để phản hồi không tiết lộ tài khoản có tồn tại.
        if (! $this->configuration->canSend(accountMail: true)) {
            throw new AccountServiceUnavailable('CHUA_CAU_HINH_SMTP', 'Cấu hình gửi thư tài khoản chưa hợp lệ.');
        }

        DB::transaction(function () use ($email, $purpose, $minutes): void {
            $user = User::where('email', $email)->lockForUpdate()->first();
            if (! $user || ($purpose === self::EMAIL
                ? $user->thoi_gian_xac_thuc_email !== null
                : ! $user->trang_thai_hoat_dong)) {
                return;
            }

            $tokens = $user->verificationTokens()->where('loai_xac_thuc', $purpose);
            $latest = (clone $tokens)->latest('ngay_tao')->lockForUpdate()->first();
            $now = now();
            if ($latest) {
                $remaining = $latest->ngay_tao->timestamp + self::COOLDOWN_SECONDS - $now->timestamp;
                if ($remaining > 0) {
                    if ($purpose === self::PASSWORD) {
                        return;
                    }
                    throw new TooManyRequestsHttpException($remaining);
                }
            }

            // CHECK của MySQL cấm ghi thời gian sử dụng sau khi mã đã hết hạn.
            $tokens->whereNull('thoi_gian_su_dung')->delete();
            $token = new VerificationToken([
                'loai_xac_thuc' => $purpose,
                // Cột bắt buộc và duy nhất. Thay giá trị tạm ngay khi có ID tự tăng.
                'ma_token_bam' => hash('sha256', random_bytes(32)),
                'thoi_gian_het_han' => $now->copy()->addMinutes($minutes),
            ]);
            $token->ngay_tao = $now;
            $user->verificationTokens()->save($token);

            $token->ma_token_bam = hash('sha256', $this->deriveToken($token, $user->email));
            $token->save();

            if (! $this->dispatcher->register(
                maSuKien: $purpose.':'.$token->getKey(),
                loaiSuKien: $purpose,
                maNguoiNhan: $user->getKey(),
                duLieu: ['ma_ban_ghi' => $token->getKey()],
            )) {
                throw new RuntimeException('Sự kiện thư của lần cấp mã mới đã tồn tại.');
            }
        });
    }

    // API và worker dùng chung APP_KEY. Mỗi lần thử dựng lại đúng mã, không gia hạn.
    private function deriveToken(VerificationToken $token, string $email): string
    {
        $key = hash_hkdf('sha256', Crypt::getKey(), 32, 'velo7:verification-mail:v1');

        return hash_hmac('sha256', implode(':', [
            $token->getKey(), $token->ma_nguoi_dung, $token->loai_xac_thuc,
            $token->thoi_gian_het_han->timestamp, $email,
        ]), $key);
    }

    public function tokenForDelivery(User $user, string $purpose, int $id): ?string
    {
        if (! $user->trang_thai_hoat_dong || ($purpose === self::EMAIL && $user->thoi_gian_xac_thuc_email !== null)) {
            return null;
        }

        // Xét cả mã đã dùng để không gửi lại mã cũ khi có lần cấp mới hơn.
        $token = $user->verificationTokens()->useWritePdo()
            ->where('loai_xac_thuc', $purpose)->latest('ma_ban_ghi')->first();
        if (! $token || $token->getKey() !== $id || $token->thoi_gian_su_dung !== null
            || $token->thoi_gian_het_han->lte(now())) {
            return null;
        }

        $raw = $this->deriveToken($token, $user->email);

        return hash_equals($token->ma_token_bam, hash('sha256', $raw)) ? $raw : null;
    }

    public function verifyEmail(#[SensitiveParameter] string $rawToken): User
    {
        return $this->consume($rawToken, self::EMAIL, function (User $user): void {
            if ($user->thoi_gian_xac_thuc_email === null) {
                $user->thoi_gian_xac_thuc_email = now();
                $user->save();
            }
        });
    }

    public function resetPassword(#[SensitiveParameter] string $rawToken, #[SensitiveParameter] string $password): User
    {
        return $this->consume($rawToken, self::PASSWORD, function (User $user) use ($password): void {
            abort_unless($user->trang_thai_hoat_dong, 403);
            $user->mat_khau = $password;
            $user->save();
            $user->tokens()->delete();
        });
    }

    private function consume(#[SensitiveParameter] string $rawToken, string $purpose, Closure $action): User
    {
        return DB::transaction(function () use ($rawToken, $purpose, $action): User {
            $query = VerificationToken::where('ma_token_bam', hash('sha256', $rawToken))
                ->where('loai_xac_thuc', $purpose);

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

            $action($user);
            $token->thoi_gian_su_dung = $now;
            $token->save();

            return $user;
        });
    }
}
