<?php

/**
 * Đo riêng Laravel và MySQL trên kho đã duyệt. Không gửi HTTP hoặc in vector.
 * Dùng lại vector của nguồn đích để buộc cả bước xác nhận trích dẫn chạy.
 * Kết quả chỉ đo tải, không được dùng để chấm độ chính xác.
 */

use App\Contracts\EmbeddingProvider;
use App\Services\Chat\Evaluation\EmbeddingCorpus;
use App\Services\Chat\Evaluation\EmbeddingScores;
use App\Services\Rag\EmbeddingBudget;
use App\Services\Rag\EmbeddingProfile;
use App\Services\Rag\SemanticSearch;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\Process;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (PHP_SAPI !== 'cli' || ! $app->environment(['local', 'testing'])) {
    exit(1);
}
Http::preventStrayRequests();
config(['rag.enabled' => true, 'rag.embed_provider' => 'gemini', 'rag.gemini_key' => '', 'rag.key' => '']);
const ROUNDS = 4;
$levels = [1, 3, 6];
$corpus = app(EmbeddingCorpus::class);

if ($argc === 4) {
    [, $group, $count, $id] = $argv;
    if (! preg_match('/^[a-f0-9]{32}$/D', $group) || ! in_array((int) $count, $levels, true)
        || ! ctype_digit($id) || (int) $id >= (int) $count) {
        exit(2);
    }
    $provider = new class implements EmbeddingProvider
    {
        public array $vector;

        public function profile(): EmbeddingProfile
        {
            return new EmbeddingProfile('gemini', 'gemini-embedding-2', 'qa-v1');
        }

        public function embedQuery(#[SensitiveParameter] string $query, ?int $deadlineNs = null): array
        {
            return $this->vector;
        }

        public function embedDocument(#[SensitiveParameter] string $title, #[SensitiveParameter] string $body, ?int $deadlineNs = null): array
        {
            throw new LogicException('Chỉ đo truy vấn.');
        }
    };
    $app->instance(EmbeddingProvider::class, $provider);
    $search = app(SemanticSearch::class);
    [$audit, $vectors] = $corpus->load($corpus->dataset()['documents'], rank: true);
    if (! $audit['valid']) {
        exit(3);
    }
    $questions = json_decode(file_get_contents(resource_path('evaluation/4e.json')), true, flags: JSON_THROW_ON_ERROR);
    $times = [];
    for ($i = 0; $i < ROUNDS; $i++) {
        $case = $questions[($i + (int) $id) % 6];
        $provider->vector = $vectors[$case['expected']];
        $prefix = sys_get_temp_dir()."/rag-load-$group-$i-";
        touch($prefix.$id);
        $until = hrtime(true) + 20_000_000_000;
        while (count(glob($prefix.'*')) < (int) $count) {
            if (hrtime(true) > $until) {
                exit(4);
            }
            usleep(5000);
        }
        $start = hrtime(true);
        $result = $search->hybrid($case['question']);
        $times[] = round((hrtime(true) - $start) / 1e6, 3);
        if ($result['method'] !== 'hybrid' || ($result['citation']['ma_nguon'] ?? null) !== $case['expected']) {
            fwrite(STDERR, $case['id'].' '.$result['reason']);
            exit(5);
        }
    }

    echo json_encode(['times' => $times, 'corpus' => $audit['corpus_sha256']], JSON_THROW_ON_ERROR);
    exit;
}

if ($argc !== 1) {
    exit(2);
}
$budget = app(EmbeddingBudget::class);
$before = $budget->status()['used_day'];
[$audit] = $corpus->load($corpus->dataset()['documents']);
if (! $audit['valid']) {
    throw new RuntimeException('Kiểm tra kho trước khi đo tải.');
}
$output = ['date_utc' => now('UTC')->toIso8601String(), 'mode' => 'offline_document_vector',
    'corpus_sha256' => $audit['corpus_sha256'], 'sources' => $audit['ready'], 'rounds' => ROUNDS];
foreach ($levels as $count) {
    $group = bin2hex(random_bytes(16));
    $workers = $times = [];
    try {
        for ($i = 0; $i < $count; $i++) {
            $worker = new Process([PHP_BINARY, __FILE__, $group, (string) $count, (string) $i], timeout: 90);
            $worker->start();
            $workers[] = $worker;
        }
        foreach ($workers as $worker) {
            if ($worker->wait() !== 0) {
                throw new RuntimeException('Lỗi tiến trình đo tải '.$worker->getExitCode());
            }
            $data = json_decode($worker->getOutput(), true, flags: JSON_THROW_ON_ERROR);
            if ($data['corpus'] !== $output['corpus_sha256']) {
                throw new RuntimeException('Kho thay đổi.');
            }
            array_push($times, ...$data['times']);
        }
        $output['observations'][] = ['workers' => $count, 'ms' => EmbeddingScores::latency($times), 'samples_ms' => $times];
    } finally {
        foreach ($workers as $worker) {
            $worker->stop(1);
        }
        foreach (glob(sys_get_temp_dir()."/rag-load-$group-*") as $file) {
            unlink($file);
        }
    }
}
if ($budget->status()['used_day'] !== $before || $corpus->load($corpus->dataset()['documents'])[0] !== $audit) {
    throw new RuntimeException('Kho hoặc số lượt dùng thay đổi trong lúc đo.');
}
echo json_encode($output + ['requests' => 0], JSON_THROW_ON_ERROR).PHP_EOL;
