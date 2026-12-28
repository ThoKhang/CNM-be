<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// DQ · Phục hồi sự kiện Stripe chờ và đối soát lần thanh toán/hoàn tiền chưa rõ. Cần `php artisan schedule:work` hoặc cron.
Schedule::command('thanh-toan:quet')->everyMinute()->withoutOverlapping();
Schedule::command('don-hang:het-han')->everyMinute()->withoutOverlapping();
Schedule::command('mail:recover-stuck')->everyMinute()->withoutOverlapping();

// Đối chiếu cả thay đổi từ SQL, danh mục cha và biến thể. Chạy trực tiếp, không cần worker hay khóa AI.
Schedule::command('rag:index --catalog --quiet')->everyFiveMinutes()->withoutOverlapping(15)
    ->onFailure(fn () => logger()->error('Đồng bộ kho RAG chưa hoàn tất. Chạy php artisan rag:audit --json để kiểm tra nguồn.'));
