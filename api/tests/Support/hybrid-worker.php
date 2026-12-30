<?php

use App\Services\Rag\GroundedAnswer;
use App\Services\Rag\SemanticSearch;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('testing') || getenv('CART_MYSQL_TESTS') !== '1'
    || DB::connection()->getDriverName() !== 'mysql' || DB::scalar('SELECT DATABASE()') !== 'shop_xe_dap_test'
    || ! str_starts_with(DB::scalar('SELECT CURRENT_USER()'), 'shop_test@')) {
    exit(1);
}

[, $group, $index, $scenario] = $argv;
if (! preg_match('/^[a-f0-9]{32}$/D', $group) || ! in_array($scenario, ['quota', 'outage', 'generation'], true)
    || ! preg_match('/^[0-5]$/D', $index)) {
    exit(2);
}

Carbon::setTestNow(Carbon::parse('2026-12-29 12:00:00 UTC'));
config(['rag.enabled' => true, 'rag.gemini_key' => 'mock-only', 'rag.embedding_rpm' => 30,
    'rag.generation_enabled' => true, 'rag.generation_rpd' => 2, 'rag.generation_rpm' => 10,
    'rag.embedding_rpd' => $scenario === 'quota' ? 4 : 100]);

$prefix = sys_get_temp_dir().'/rag-'.$group;
$barrier = static function (string $name, int $count) use ($prefix, $index): void {
    touch("$prefix-$name-$index");
    $limit = hrtime(true) + 8_000_000_000;
    while (count(glob("$prefix-$name-*")) < $count) {
        if (hrtime(true) > $limit) {
            throw new RuntimeException("Thiếu tiến trình ở bước $name.");
        }
        usleep(5000);
    }
};

$calls = $generations = 0;
Http::preventStrayRequests();
Http::fake(function (Request $request) use (&$calls, &$generations, $scenario, $index, $barrier) {
    if ($scenario === 'generation' && str_ends_with($request->url(), ':generateContent')) {
        if (DB::transactionLevel() !== 0) {
            throw new RuntimeException('Gọi Gemini khi còn giao dịch SQL.');
        }
        $generations++;
        $barrier('generating', 2);
        $source = json_decode($request['contents'][0]['parts'][0]['text'], true)['S1'];
        $text = json_encode(['che_do' => 'tu_van', 'nguon' => ['S1'], 'noi_dung' => [$source[0].' [S1]']]);

        return Http::response(['candidates' => [['finishReason' => 'STOP',
            'content' => ['role' => 'model', 'parts' => [['text' => $text]]]]]]);
    }
    $calls++;
    // Buộc tất cả yêu cầu được cấp lượt cùng ở trong HTTP trước khi trả lời.
    $barrier('sending', $scenario === 'quota' ? 3 : 6);
    if ($scenario === 'outage') {
        return Http::response([], $index === '0' ? 429 : 503, ['Retry-After' => $index === '0' ? '120' : '40']);
    }

    return Http::response(['embedding' => ['values' => [1, ...array_fill(0, 1535, 0)]]]);
});

$service = app(SemanticSearch::class);
$barrier('ready', 6);
if ($scenario === 'generation') {
    $answer = app(GroundedAnswer::class)->answer('Chọn xe gravel cho đường hỗn hợp', true);
    echo json_encode(['calls' => $calls, 'generations' => $generations,
        'method' => $answer['trace']['generation'], 'action' => $answer['reply']['che_do'] === 'tu_van' ? 'select' : 'stop',
        'reason' => $answer['trace']['reason'], 'source' => $answer['reply']['nguon'][0]['ma_nguon'] ?? null], JSON_THROW_ON_ERROR);
    exit;
}
$result = $service->hybrid('Chọn xe gravel cho đường hỗn hợp');
echo json_encode(['calls' => $calls, 'method' => $result['method'], 'action' => $result['action'],
    'reason' => $result['reason'], 'source' => $result['citation']['ma_nguon'] ?? null], JSON_THROW_ON_ERROR);
