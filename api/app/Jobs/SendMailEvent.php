<?php

namespace App\Jobs;

use App\Contracts\MailEventSender;
use App\Contracts\MailSendResult;
use App\Services\MailEventDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendMailEvent implements ShouldQueue
{
    use Queueable;

    // Chỉ dispatcher được cấp lượt tiếp theo.
    public int $tries = 1;

    public function __construct(public readonly string $maSuKien, public readonly int $lanThu) {}

    public function handle(MailEventDispatcher $dispatcher, MailEventSender $sender): void
    {
        $event = $dispatcher->claim($this->maSuKien, $this->lanThu);
        if (! $event) {
            return;
        }

        // Gọi nhà cung cấp ngoài transaction. Mất phản hồi không có nghĩa là thư chưa gửi.
        try {
            $result = $sender->guiMotLan($event, $this->lanThu);
        } catch (Throwable) {
            $result = MailSendResult::Unknown;
        }

        $dispatcher->finish($this->maSuKien, $this->lanThu, $result);
    }
}
