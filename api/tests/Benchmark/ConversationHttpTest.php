<?php

namespace Tests\Benchmark;

use App\Models\NguonTriThuc;
use App\Models\PhienChat;
use App\Models\User;
use App\Services\Rag\KnowledgeReview;
use App\Services\Rag\SourceImporter;
use Database\Seeders\ShopCatalogSeeder;
use Database\Seeders\ShowroomBikeSeeder;
use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\Support\CartDatabaseTestCase;

/** HTTP thật, chỉ chạy riêng trên MySQL tmpfs của compose.cart-test.yaml. */
final class ConversationHttpTest extends CartDatabaseTestCase
{
    private const API = '/api/v1/chat/sessions';

    private const MARLIN = 'sp-trek-marlin-5-gen-3';

    private const TALON = 'sp-giant-talon-2';

    // Câu, nhóm đo, SKU đầu tiên, nguồn theo thứ tự hỏi.
    private const TURNS = [
        ['Xe địa hình', 'tu_van', 'GTL2-A-M', []],
        ['Chiếc thứ hai', 'tra_cuu', 'TM53-A-M', []],
        ['Còn khung và lốp thì sao?', 'tu_van', 'TM53-A-M', [self::MARLIN]],
        ['Còn xe đầu tiên thì sao?', 'tu_van', 'GTL2-A-M', [self::TALON]],
        ['So sánh khung và lốp xe thứ hai với xe đầu tiên', 'tu_van', 'TM53-A-M', [self::MARLIN, self::TALON]],
        ['Giá xe thứ hai bao nhiêu?', 'tra_cuu', 'TM53-A-M', []],
        ['Bắt đầu lại, đi học dưới 10 triệu', 'tu_van', 'DH01-DEN-M-275', []],
        ['Xe thứ ba có hợp với nhu cầu của tôi không?', 'tu_van', 'GES3-A-M', ['sp-giant-escape-3']],
        ['Nó còn hàng không?', 'tra_cuu', 'GES3-A-M', []],
        ['Nó có 3D không?', 'tra_cuu', 'GES3-A-M', []],
    ];

    private function prepareCatalog(): void
    {
        $this->assertFalse(PhienChat::exists() || NguonTriThuc::exists(), 'Cần DB thử riêng, mới tạo.');
        $this->seed(ShopCatalogSeeder::class);
        $this->seed(ShowroomBikeSeeder::class);
        $reviewer = User::factory()->create(['vai_tro' => 'admin']);
        foreach ([self::MARLIN, self::TALON, 'sp-giant-escape-3'] as $code) {
            $draft = app(SourceImporter::class)->stage($code);
            app(KnowledgeReview::class)->decide($reviewer, (string) $draft->id, $draft->dau_noi_dung, true);
        }
    }

    private function guest(): Client
    {
        $client = new Client([
            'base_uri' => 'http://127.0.0.1:8096', 'cookies' => new CookieJar,
            'headers' => ['Accept' => 'application/json', 'Origin' => 'http://localhost:5173'],
            'http_errors' => false, 'allow_redirects' => false, 'timeout' => 8, 'proxy' => '',
        ]);
        $this->assertSame(204, $client->get('/sanctum/csrf-cookie')->getStatusCode());

        return $client;
    }

    private function request(Client $guest, string $method, string $path, int $status, ?array $payload = null): array
    {
        $cookie = $guest->getConfig('cookies')->getCookieByName('XSRF-TOKEN');
        $options = ['headers' => ['X-XSRF-TOKEN' => rawurldecode($cookie->getValue())]];
        if ($payload !== null) {
            $options['json'] = $payload;
        }
        $start = hrtime(true);
        $response = $guest->request($method, $path, $options);
        $body = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        $elapsed = hrtime(true) - $start;
        $this->assertSame($status, $response->getStatusCode(), $body['code'] ?? $method);
        $this->assertStringContainsString('no-store', $response->getHeaderLine('Cache-Control'));
        if ($status === 429) {
            $this->assertSame('QUA_NHIEU_YEU_CAU', $body['code']);
            $this->assertGreaterThan(0, (int) $response->getHeaderLine('Retry-After'));
        }

        return [$body['data'] ?? null, $elapsed];
    }

    public function test_conversation_over_loopback(): void
    {
        $rounds = (int) (getenv('CHAT_HTTP_ROUNDS') ?: 1);
        $this->assertContains($rounds, range(1, 6));
        $this->prepareCatalog();
        $server = new Process([PHP_BINARY, '-S', '127.0.0.1:8096', '-t', 'public', 'public/index.php'], base_path(), [
            'APP_ENV' => 'testing', 'APP_KEY' => config('app.key'), 'APP_DEBUG' => 'false',
            'SESSION_DRIVER' => 'file', 'CACHE_STORE' => 'file', 'SANCTUM_STATEFUL_DOMAINS' => 'localhost:5173',
            'RAG_ENABLED' => 'false', 'RAG_CHAT_ENABLED' => 'false', 'RAG_GENERATE_ENABLED' => 'false', 'GEMINI_API_KEY' => '',
        ], timeout: null);
        $times = [];
        $server->start();
        try {
            $server->setTimeout(10);
            $this->assertTrue($server->waitUntil(fn ($type, $data) => str_contains($data, 'started')));
            $server->setTimeout(null);
            for ($round = 1; $round <= $rounds; $round++) {
                if ($round > 1) {
                    sleep(61); // Giữ nguyên hạn mức 10 lượt ghi mỗi phút.
                }
                $guest = $this->guest();
                $this->assertSame(419, $guest->post(self::API)->getStatusCode());
                [$state] = $this->request($guest, 'POST', self::API, 201);
                $url = self::API.'/'.$state['ma_phien_chat'];
                foreach (self::TURNS as $i => [$question, $group, $sku, $sources]) {
                    $turn = [
                        'noi_dung' => $question, 'ma_yeu_cau' => (string) Str::uuid(),
                        'phien_ban_bo_loc' => $state['phien_ban_bo_loc'],
                        'phien_ban_ngu_canh' => $state['phien_ban_ngu_canh'],
                    ];
                    [$answer, $post] = $this->request($guest, 'POST', "$url/messages", 200, $turn);
                    [$state, $get] = $this->request($guest, 'GET', $url, 200);
                    $this->assertSame($i + 1, $answer['phien_ban_ngu_canh']);
                    $this->assertSame($i + 1, $state['phien_ban_ngu_canh']);
                    $this->assertSame($answer['phien_ban_bo_loc'], $state['phien_ban_bo_loc']);
                    $this->assertSame(count($sources) === 2 ? 'so_sanh' : 'tu_van', $answer['che_do'], 'Lượt '.($i + 1));
                    $this->assertSame($sku, $answer['san_pham'][0]['ma_sku'] ?? null);
                    $this->assertSame($sources, array_column($answer['nguon'], 'ma_nguon'));
                    $times[$group][] = $post + $get;
                    $times['post'][] = $post;
                    $times['get'][] = $get;
                }
                $this->request($guest, 'POST', "$url/messages", 429, $turn);
                $this->request($this->guest(), 'GET', "$url/messages", 404);
                [$history] = $this->request($guest, 'GET', "$url/messages?per_page=50", 200);
                $this->assertCount(2 * count(self::TURNS), $history);
            }
        } finally {
            $server->stop(1);
        }
        $summary = [];
        foreach ($times as $key => $samples) {
            sort($samples);
            $n = count($samples);
            $ms = fn ($p) => round($samples[(int) ceil($p * $n) - 1] / 1e6, 2);
            $summary[$key] = ['n' => $n, 'p50_ms' => $ms(.50), 'p95_ms' => $ms(.95), 'max_ms' => $ms(1)];
        }
        fwrite(STDOUT, json_encode($summary, JSON_THROW_ON_ERROR).PHP_EOL);
        $this->assertLessThanOrEqual(1000, $summary['tra_cuu']['p95_ms']);
        $this->assertLessThanOrEqual(5000, $summary['tu_van']['p95_ms']);
    }
}
