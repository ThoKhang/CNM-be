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

[, $variantId, $quantity, $readyFile] = $argv;

DB::connection()->beforeExecuting(function (string $sql) use ($readyFile) {
    if (str_contains($sql, '`nguoi_dung`') && str_ends_with($sql, 'for update')) {
        touch($readyFile);
    }
});

$request = Request::create('/api/v1/cart/items', 'POST', server: [
    'HTTP_ACCEPT' => 'application/json',
    'HTTP_AUTHORIZATION' => 'Bearer '.getenv('CART_TEST_TOKEN'),
    'CONTENT_TYPE' => 'application/json',
], content: json_encode(['ma_bien_the' => $variantId, 'so_luong' => (int) $quantity], JSON_THROW_ON_ERROR));
$response = $kernel->handle($request);

echo json_encode([
    'status' => $response->getStatusCode(),
    'body' => json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR),
], JSON_THROW_ON_ERROR);
