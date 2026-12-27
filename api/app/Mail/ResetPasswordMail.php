<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ResetPasswordMail extends Mailable
{
    public function __construct(public readonly string $token) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[VELO7] Đặt lại mật khẩu');
    }

    public function content(): Content
    {
        return new Content(text: 'mail.reset-password', with: [
            'url' => rtrim(config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:5173')), '/')
                .'/dat-lai-mat-khau?token='.urlencode($this->token),
        ]);
    }
}
