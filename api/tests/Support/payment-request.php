<?php

use App\Services\ThanhToan\Stripe\CongStripe;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\Support\StripeGiaLap;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

if (! $app->environment('testing') || getenv('CART_MYSQL_TESTS') !== '1'
    || DB::connection()->getDriverName() !== 'mysql'
    || DB::connection()->getDatabaseName() !== 'shop_xe_dap_test'
    || DB::scalar('SELECT DATABASE()') !== 'shop_xe_dap_test'
    || ! str_starts_with(DB::scalar('SELECT CURRENT_USER()'), 'shop_test@')) {
    exit(1);
}

[, $readyFile, $goFile, $order, $key] = $argv;
$app->instance(CongStripe::class, new StripeGiaLap);

// Dừng ngay trước khi ghi lần thu, giữ nguyên các khóa đã lấy, tới khi tiến trình kia cũng tới đây.
DB::connection()->beforeExecuting(function (string $sql) use ($readyFile, $goFile) {
    if (! str_starts_with($sql, 'insert into `thanh_toan`')) {
        return;
    }
    touch($readyFile);
    $deadline = microtime(true) + 10;
    while (! is_file($goFile) && microtime(true) < $deadline) {
        usleep(5_000);
        clearstatcache(true, $goFile);
    }
});

$request = Request::create('/api/v1/orders/'.$order.'/checkout-session', 'POST', server: [
    'HTTP_ACCEPT' => 'application/json',
    'HTTP_AUTHORIZATION' => 'Bearer '.getenv('PAYMENT_TEST_TOKEN'),
    'CONTENT_TYPE' => 'application/json',
], content: json_encode(['khoa_yeu_cau' => $key], JSON_THROW_ON_ERROR));
$response = $kernel->handle($request);

echo json_encode([
    'status' => $response->getStatusCode(),
    'body' => json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR),
], JSON_THROW_ON_ERROR);
