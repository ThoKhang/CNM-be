<?php

namespace App\Console\Commands;

use App\Services\MailEventDispatcher;
use Illuminate\Console\Command;

class RecoverStuckMailEvents extends Command
{
    protected $signature = 'mail:recover-stuck';

    protected $description = 'Khôi phục sự kiện chờ gửi và chuyển thư quá hạn đang gửi sang đối soát';

    public function handle(MailEventDispatcher $dispatcher): int
    {
        $count = $dispatcher->recoverStuckEvents();
        $this->info("Đã khôi phục {$count} sự kiện gửi thư.");

        return self::SUCCESS;
    }
}
