<?php

use App\Models\User;
use App\Services\Chat\ChatConflict;
use App\Services\Chat\ChatMessageService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('testing') || getenv('CART_MYSQL_TESTS') !== '1'
    || DB::connection()->getDriverName() !== 'mysql' || DB::scalar('SELECT DATABASE()') !== 'shop_xe_dap_test'
    || ! str_starts_with(DB::scalar('SELECT CURRENT_USER()'), 'shop_test@')) {
    exit(1);
}

[, $group, $index, $userId, $id, $requestId, $version] = $argv;
if (! preg_match('/^[a-f0-9]{32}$/D', $group) || ! in_array($index, ['0', '1'], true)
    || ! ctype_digit($id) || ! ctype_digit($userId) || ! Str::isUuid($requestId) || ! in_array($version, ['0', '1'], true)) {
    exit(2);
}
Http::preventStrayRequests();
$user = User::findOrFail($userId);
Auth::setUser($user);
$service = app(ChatMessageService::class);
$prefix = sys_get_temp_dir().'/memory-'.$group;
touch("$prefix-$index");
$until = hrtime(true) + 8_000_000_000;
while (count(glob("$prefix-*")) !== 2) {
    if (hrtime(true) >= $until) {
        throw new RuntimeException('Thiếu tiến trình gửi tin cùng phiên.');
    }
    usleep(5000);
}

try {
    $message = $service->store($id, $requestId, $version === '0' ? 'Xin chào' : 'Đi học dưới 10 triệu',
        0, $user, contextVersion: (int) $version);
    echo $message->getKey();
} catch (ChatConflict $error) {
    echo $error->errorCode;
}
