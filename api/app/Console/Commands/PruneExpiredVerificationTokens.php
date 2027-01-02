<?php

namespace App\Console\Commands;

use App\Models\VerificationToken;
use Illuminate\Console\Command;

class PruneExpiredVerificationTokens extends Command
{
    protected $signature = 'auth:prune-expired-verification-tokens {--dry-run : Chỉ đếm mã hết hạn, không xóa}';

    protected $description = 'Dọn mã xác thực email và đặt lại mật khẩu đã hết hạn';

    public function handle(): int
    {
        $expired = VerificationToken::query()->where('thoi_gian_het_han', '<=', now());
        $count = $this->option('dry-run') ? $expired->count() : $expired->delete();

        $this->line((string) $count);

        return self::SUCCESS;
    }
}
