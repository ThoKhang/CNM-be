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
