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
    || DB::scalar('SELECT DATABASE()') !== 'shop_xe_dap_test'
    || ! str_starts_with(DB::scalar('SELECT CURRENT_USER()'), 'shop_test@')) {
    exit(1);
}

[, $sku, $delta] = $argv;
$request = Request::create("/api/v1/admin/inventory/$sku/movements", 'POST', server: [
    'HTTP_ACCEPT' => 'application/json',
    'HTTP_AUTHORIZATION' => 'Bearer '.getenv('INVENTORY_TEST_TOKEN'),
    'CONTENT_TYPE' => 'application/json',
], content: json_encode([
    'loai_bien_dong' => $delta > 0 ? 'nhap_hang' : 'dieu_chinh',
    'so_luong_thay_doi' => (int) $delta,
    'ghi_chu' => 'Kiểm thử đồng thời',
], JSON_THROW_ON_ERROR));

echo $kernel->handle($request)->getStatusCode();
