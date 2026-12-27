<?php

use App\Services\Inventory\InventoryMovementService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('testing') || DB::connection()->getDriverName() !== 'mysql'
    || DB::scalar('SELECT DATABASE()') !== 'shop_xe_dap_test'
    || ! str_starts_with(DB::scalar('SELECT CURRENT_USER()'), 'shop_test@')) {
    exit(1);
}

[, $sku, $order] = $argv;
$result = DB::transaction(function () use ($sku, $order) {
    // Tạo snapshot trước khi kết nối đầu commit.
    DB::table('lich_su_ton_kho')->where('ma_don_hang', $order)->get();
    echo DB::scalar('SELECT CONNECTION_ID()')."\n";
    flush();

    return app(InventoryMovementService::class)->ghiBienDong($sku, 'giu_hang', 1, -1, 0, $order);
});
echo $result->getKey();
