<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use SensitiveParameter;

class VerifyEmail extends Mailable
{
    public const SUBJECT = '[VELO7] Xác thực email';

    public function __construct(#[SensitiveParameter] public readonly string $token) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: self::SUBJECT);
    }

    public function content(): Content
    {
        return new Content(text: 'mail.verify-email', with: [
            'url' => rtrim(config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:5173')), '/')
                .'/xac-minh-email?token='.urlencode($this->token),
        ]);
    }
}
