<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class TestMailtrap extends Command
{
    protected $signature = 'mail:test-smtp {to : Email nhận thử nghiệm trong Mailtrap Sandbox}';

    protected $description = 'Gửi một email văn bản thuần để kiểm tra kết nối SMTP (ví dụ Mailtrap) trước hạn 22/12.';

    public function handle(): int
    {
        $to = trim((string) $this->argument('to'));

        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->error('Địa chỉ email nhận không hợp lệ.');

            return self::FAILURE;
        }

        $mailer = (string) config('mail.default');
        $host = (string) config('mail.mailers.smtp.host');
        $port = (string) config('mail.mailers.smtp.port');

        $this->line("Đang thử gửi bằng mailer [{$mailer}] (host: {$host}, port: {$port})...");

        try {
            Mail::raw(
                'Email kiểm tra kết nối SMTP Mailtrap cho dự án Shop xe đạp (BE-NC-1).',
                static function ($message) use ($to): void {
                    $message->to($to)
                        ->subject('[VELO7] Kiểm tra SMTP Mailtrap');
                }
            );
        } catch (Throwable $e) {
            $this->error('Gửi email thất bại: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Đã gửi yêu cầu email thành công. Hãy kiểm tra hộp thư Sandbox trên Mailtrap.');

        return self::SUCCESS;
    }
}
