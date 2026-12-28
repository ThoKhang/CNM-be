<?php

namespace App\Contracts;

use App\Models\MailEvent;

interface MailEventSender
{
    /** NC gửi và ghi lịch sử đúng một lượt, không tự thử lại. */
    public function guiMotLan(MailEvent $event, ?int $lanThu = null): MailSendResult;
}
