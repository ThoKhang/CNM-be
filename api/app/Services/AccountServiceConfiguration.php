<?php

namespace App\Services;

use App\Exceptions\AccountServiceUnavailable;
use Illuminate\Support\ConfigurationUrlParser;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Throwable;

final class AccountServiceConfiguration
{
    public function ensureOAuth(string $provider): void
    {
        $settings = config("services.$provider");
        $callback = $settings['redirect'] ?? null;
        $url = is_string($callback) && filter_var($callback, FILTER_VALIDATE_URL) ? parse_url($callback) : null;
        if (! is_string($settings['client_id'] ?? null) || blank($settings['client_id'])
            || ! is_string($settings['client_secret'] ?? null) || blank($settings['client_secret'])
            || ! in_array($url['scheme'] ?? null, ['http', 'https'], true)
            || ! str_ends_with($url['path'] ?? '', "/oauth/$provider/callback")
            || isset($url['user']) || isset($url['query']) || isset($url['fragment'])) {
            throw AccountServiceUnavailable::oauth();
        }
    }

    public function canSend(bool $accountMail): bool
    {
        $name = config('mail.default');
        $mailer = is_string($name) ? config('mail.mailers.'.$name) : null;
        $transport = $mailer['transport'] ?? null;
        if (! is_string($transport) || blank($transport)) {
            return false;
        }
        if ($transport !== 'smtp') {
            return ! $accountMail || ($transport === 'array' && app()->runningUnitTests() && ! isset($mailer['url']));
        }

        // Kiểm tra transport Laravel thực sự tạo sau khi áp dụng MAIL_URL, trước khi dựng mã.
        try {
            if (isset($mailer['url'])) {
                $url = parse_url($mailer['url']);
                if (($url['scheme'] ?? null) !== 'smtp' || empty($url['host'])) {
                    return false;
                }
                $mailer = (new ConfigurationUrlParser)->parseConfiguration($mailer);
                if (($mailer['driver'] ?? null) !== 'smtp') {
                    return false;
                }
            }
            $port = filter_var($mailer['port'] ?? null, FILTER_VALIDATE_INT);
            if ($port < 1 || $port > 65535 || ($accountMail && (isset($mailer['to']) || config('mail.to')))) {
                return false;
            }
            $smtp = Mail::mailer()->getSymfonyTransport();
        } catch (Throwable) {
            // Chưa kết nối SMTP. Ngoại lệ cấu hình có thể chứa URL hoặc thông tin đăng nhập.
            return false;
        }
        if (! $smtp instanceof EsmtpTransport) {
            return false;
        }

        $host = $smtp->getStream()->getHost();
        if (blank($host) || preg_match('~[\s/@]~', $host)
            || ! filter_var($mailer['from']['address'] ?? config('mail.from.address'), FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        // Máy nhận SMTP cục bộ có thể cho gửi ẩn danh. Mailtrap cần đủ cặp thông tin đăng nhập.
        if (blank($smtp->getUsername()) && blank($smtp->getPassword())) {
            return ! str_ends_with(strtolower($host), '.mailtrap.io');
        }

        return filled($smtp->getUsername()) && filled($smtp->getPassword());
    }
}
