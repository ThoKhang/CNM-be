<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

[, $readyFile, $key] = $argv;

DB::connection()->beforeExecuting(function (string $sql) use ($readyFile) {
    if (str_contains($sql, '`bien_the_san_pham`') && str_ends_with($sql, 'for update')) {
        touch($readyFile);
    }
});

$request = Request::create('/api/v1/orders', 'POST', server: [
    'HTTP_ACCEPT' => 'application/json',
    'HTTP_AUTHORIZATION' => 'Bearer '.getenv('ORDER_TEST_TOKEN'),
    'HTTP_IDEMPOTENCY_KEY' => $key,
    'CONTENT_TYPE' => 'application/json',
], content: getenv('ORDER_TEST_INPUT'));
$response = $kernel->handle($request);

echo json_encode([
    'status' => $response->getStatusCode(),
    'body' => json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR),
], JSON_THROW_ON_ERROR);
