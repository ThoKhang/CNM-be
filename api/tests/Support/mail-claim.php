<?php

use App\Jobs\SendMailEvent;
use App\Services\MailEventDispatcher;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('testing') || DB::scalar('SELECT DATABASE()') !== 'shop_xe_dap_test'
    || ! str_starts_with(DB::scalar('SELECT CURRENT_USER()'), 'shop_test@')) {
    exit(1);
}

echo DB::scalar('SELECT CONNECTION_ID()')."\n";
flush();
if (($argv[2] ?? null) === 'recover') {
    Queue::fake();
    $count = app(MailEventDispatcher::class)->recoverStuckEvents();
    echo "recovered=$count jobs=".Queue::pushed(SendMailEvent::class)->count();
    exit;
}

echo app(MailEventDispatcher::class)->claim($argv[1]) ? 'claimed' : 'skipped';
