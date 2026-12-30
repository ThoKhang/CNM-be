<?php

namespace Tests\Feature;

use App\Models\NguonTriThuc;
use App\Models\PhienChat;
use App\Models\TinNhanChat;
use App\Services\Chat\CatalogAdvisor;
use App\Services\Chat\Evaluation\AdviceBenchmark;
use App\Services\Chat\Evaluation\BenchmarkSet;
use App\Services\Chat\Evaluation\BenchmarkSnapshot;
use App\Services\Chat\Evaluation\ChatBenchmark;
use App\Services\ProductCatalog;
use App\Services\Rag\KnowledgeEvaluationSet;
use App\Services\Rag\KnowledgeFile;
use App\Services\Rag\KnowledgeReader;
use App\Services\Rag\KnowledgeSearch;
use App\Services\Rag\RetrievalScore;
use Database\Seeders\ShopCatalogSeeder;
use Database\Seeders\ShowroomBikeSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

final class ChatBenchmarkTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now('UTC')->setDate(2026, 12, 29));
        Http::preventStrayRequests();
    }

    private function seedCatalog(): void
    {
        $this->seed(ShopCatalogSeeder::class);
        $this->seed(ShowroomBikeSeeder::class);
        $this->artisan('rag:index')->assertSuccessful();
    }

    private static function dataset(array $retrieval = [], array $advice = []): string
    {
        return json_encode(compact('retrieval', 'advice'), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    public function test_locked_file_and_validation_without_running_the_engine(): void
    {
        $this->assertSame(0, Artisan::call('chat:benchmark', ['--check' => true, '--json' => true]));
        $report = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('valid', $report['status']);
        $this->assertSame(BenchmarkSet::BASELINE, $report['sha256']);
        $this->assertSame([100, 40, 55], [$report['questions'], $report['scenarios'], $report['turns']]);
        $this->assertArrayNotHasKey('results', $report);
        $file = file_get_contents(resource_path('evaluation/31d.json'));
        $this->assertSame(BenchmarkSet::BASELINE, (new BenchmarkSet(preg_replace('/\r?\n/', "\r\n", $file)))->fingerprint);
    }

    public function test_catalog_revision_preserves_retrieval_cases_and_conversation_lengths(): void
    {
        $current = new BenchmarkSet;
        $original = new BenchmarkSet(suite: '31d-v1');
        $this->assertNotSame($original->fingerprint, $current->fingerprint);
        $this->assertSame($original->retrieval, $current->retrieval);
        $lengths = static fn (BenchmarkSet $set) => array_map('count', array_column($set->advice, 'turns', 'id'));
        $this->assertSame($lengths($original), $lengths($current));
        $this->assertSame(0, Artisan::call('chat:benchmark', ['--suite' => '31d-v1', '--check' => true, '--json' => true]));
        $report = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('31d-v1', $report['dataset']);
        $this->assertSame($original->fingerprint, $report['sha256']);
    }

    public function test_invalid_input_never_counts_as_a_correct_abstention(): void
    {
        $set = new BenchmarkSet;
        $a = $set->advice[0];
        $b = $set->advice[1];
        $dup = $b;
        $dup['turns'][0]['question'] = mb_strtoupper($a['turns'][0]['question']).'?!';
        $dev = (new KnowledgeEvaluationSet)->cases()[0];
        $questions = [$set->retrieval[0], $set->retrieval[80]];
        $invalid = [
            self::dataset(), '{"retrieval":{},"advice":[]}', '{"retrieval":[],"advice":[],"ad\u0076ice":[]}',
            str_repeat(' ', KnowledgeFile::MAX_BYTES + 1), "\xff", self::dataset([$questions[1]]),
            self::dataset([], [$a, $dup]), self::dataset([], [$a, $a]),
            self::dataset([['id' => 'Different', 'question' => $dev['question'].'?'] + $dev, $questions[1]]),
            self::dataset($questions, [['id' => $questions[0]['id']] + $a]),
            self::dataset([], [['turns' => []] + $a]),
            self::dataset([['version' => 1] + $questions[0], $questions[1]]),
        ];
        foreach ([
            ['cards' => []], ['cards' => [['stock' => 1] + $a['turns'][0]['cards'][0]]],
            ['filters' => ['chieu_cao_cm' => 175]], ['filters' => ['gia_den' => 7], 'absent' => ['gia_den']],
            ['absent' => ['mau_ssac']], ['login' => true], ['anchor' => true], ['extra' => true],
        ] as $changes) {
            $invalid[] = self::dataset([], [['id' => 'X1', 'turns' => [$changes + $a['turns'][0]]]]);
        }
        foreach ($invalid as $i => $raw) {
            try {
                new BenchmarkSet($raw);
                $this->fail("Chấp nhận đề lỗi $i");
            } catch (InvalidArgumentException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
    }

    public function test_color_drift_is_reported_separately_from_ranking_and_optional_preferences(): void
    {
        $this->seedCatalog();
        $snapshot = new BenchmarkSnapshot(app(ProductCatalog::class), app(KnowledgeReader::class), true);
        $advisor = app(CatalogAdvisor::class);
        $previous = array_column((new BenchmarkSet(suite: '31d-v1'))->advice, 'turns', 'id');
        $current = array_column((new BenchmarkSet)->advice, 'turns', 'id');
        $answer = $advisor->advise($current['S003'][0]['question'], preview: true);
        $this->assertContains('du_lieu_mau', AdviceBenchmark::check($previous['S003'][0], $answer, $snapshot));
        $this->assertSame([], AdviceBenchmark::check($current['S003'][0], $answer, $snapshot));
        $preferred = $current['S004'][0];
        $this->assertSame([], AdviceBenchmark::check($preferred, $advisor->advise($preferred['question'], preview: true), $snapshot));
        $excluded = $current['S005'][0];
        $answer = $advisor->advise($excluded['question'], preview: true);
        $excluded['filters']['loai_tru_mau_sac'][] = 'Xanh đậm';
        $this->assertContains('du_lieu_mau', AdviceBenchmark::check($excluded, $answer, $snapshot));
    }

    public function test_private_input_exit_codes_and_no_echo_of_questions_or_expected_values(): void
    {
        $turn = ['question' => 'Tra đơn hàng riengABC2026 giúp tôi', 'mode' => 'don_cua_toi', 'login' => true, 'cards' => []];
        $valid = self::dataset([], [['id' => 'BlindA', 'turns' => [$turn]]]);
        $wrong = self::dataset([], [['id' => 'BlindA', 'turns' => [[
            'mode' => 'sku', 'question' => $turn['question'], 'cards' => [['sku' => 'SECRET-01', 'price' => 10, 'stock' => false]],
        ]]]]);
        foreach ([$valid, $wrong, $valid.'riengABC2026'] as $exit => $input) {
            $process = new Process([PHP_BINARY, 'artisan', 'chat:benchmark', '--stdin', '--json'], base_path(), input: $input);
            $this->assertSame($exit, $process->run(), $process->getErrorOutput().$process->getOutput());
            $text = $process->getOutput();
            $report = json_decode($text, true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame(['passed', 'failed', 'invalid'][$exit], $report['status']);
            foreach (['riengABC2026', 'SECRET-01', '"skus"', '"refs"', '"mode"', '"question"'] as $secret) {
                $this->assertStringNotContainsString($secret, $text.$process->getErrorOutput());
            }
            if ($exit !== 2) {
                $this->assertNull($report['retrieval']['mrr4']);
                $this->assertSame('BlindA', $report['results'][0]['id']);
            }
        }
    }

    public function test_full_preview_uses_distinct_denominators_no_writes_and_public_never_reads_drafts(): void
    {
        $this->seedCatalog();
        $before = [NguonTriThuc::count(), PhienChat::count(), TinNhanChat::count()];
        $this->assertSame(0, NguonTriThuc::published()->count());
        $rc = Artisan::call('chat:benchmark', ['--json' => true, '--preview' => true]);
        $report = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
        $this->assertContains($rc, [0, 1], Artisan::output());
        $this->assertSame($report['errors'] ? 1 : 0, $rc);
        $r = $report['retrieval'];
        $this->assertSame([100, 80, 80], [$r['total'], $r['positives'], $r['available']]);
        $this->assertSame([20, 20, 20, 20, 20], array_column($r['groups'], 'total'));
        // Mốc hồi quy 3.1D. Tăng điểm một nhóm không được che đi nhóm khác bị giảm.
        foreach (['faq' => 16, 'hd' => 14, 'sp' => 10, 'co' => 12] as $group => $floor) {
            $this->assertGreaterThanOrEqual($floor, $r['groups'][$group]['passed'], $group);
        }
        $this->assertGreaterThanOrEqual(53, $r['hit1']);
        $this->assertGreaterThanOrEqual(8, $r['checks']['khung_hoi']['passed']);
        $this->assertSame(20, $r['groups']['negative']['passed']);
        $this->assertCount(155, $report['results']);
        $this->assertSame(55, $report['advice']['turns']['passed']);
        $this->assertSame(10, $report['advice']['multi_turn']['passed']);
        $this->assertSame(40, $report['advice']['passed']);
        $hits = array_filter(array_column($report['results'], 'rank'));
        $this->assertSame(count($hits), $r['hit4']);
        $this->assertSame(round(array_sum(array_map(fn ($rank) => 1 / $rank, $hits)) / 80, 5), $r['mrr4']);
        $times = array_column(array_slice($report['results'], 0, 100), 'ms');
        sort($times, SORT_NUMERIC);
        $this->assertEquals($times[94], $r['p95_ms']);
        $this->assertSame(1, Artisan::call('chat:benchmark', ['--json' => true]));
        $public = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(0, $public['sources']);
        $this->assertSame(0, $public['retrieval']['hit4']);
        $this->assertSame(80, $public['errors']['nguon_chua_san_sang']);
        $this->assertSame(20, $public['retrieval']['passed']);
        $this->assertSame($before, [NguonTriThuc::count(), PhienChat::count(), TinNhanChat::count()]);
        $this->assertSame(0, NguonTriThuc::published()->count());
        Http::assertNothingSent();
    }

    public function test_pin_version_ranking_missed_slug_and_incorrect_details(): void
    {
        $this->seedCatalog();
        $set = new BenchmarkSet;
        $target = $set->retrieval[41];
        $score = new RetrievalScore(NguonTriThuc::all());
        $ref = $target['code'].'@1';
        $this->assertSame(2, $score->rank($target, ['other@1', $ref, $ref]));
        $this->assertNull($score->rank($target, [$target['code'].'@2']));
        $target['thong_so']['Cọc yên'] = 'Sai thông số';
        $changed = ['dau_bai' => str_repeat('f', 64)] + $set->retrieval[1];
        $negative = ['slug' => 'missing-model'] + $set->retrieval[80];
        $cases = new BenchmarkSet(self::dataset([$target, $changed, $negative]));
        $report = app(ChatBenchmark::class)->run($cases, true);
        $this->assertSame(1, $report['retrieval']['hit1']);
        $this->assertSame(0, $report['retrieval']['passed']);
        $this->assertSame(0, $report['retrieval']['checks']['thong_so']['passed']);
        $this->assertSame(2, $report['retrieval']['timed']);
        $this->assertSame([['thong_so'], ['nguon_chua_san_sang'], ['thieu_san_pham']], array_column($report['results'], 'errors'));
    }

    public function test_advice_checks_sku_price_stock_order_chart_and_exact_citation(): void
    {
        $this->seedCatalog();
        $snapshot = new BenchmarkSnapshot(app(ProductCatalog::class), app(KnowledgeReader::class), true);
        $advisor = app(CatalogAdvisor::class);
        $set = new BenchmarkSet;
        $scenarios = array_column($set->advice, 'turns', 'id');
        $turn = $scenarios['S018'][0];
        $actual = $advisor->advise($turn['question'], preview: true);
        $this->assertSame([], AdviceBenchmark::check($turn, $actual, $snapshot));
        $actual['san_pham'][0]['gia_ban']++;
        $actual['san_pham'][0]['con_hang'] = false;
        $actual['san_pham'][0]['khung_tham_khao'] = ['S'];
        $actual['nguon'][0]['ma_doan'] = '999999';
        $bad = AdviceBenchmark::check($turn, $actual, $snapshot);
        foreach (['the_khac_sql', 'gia', 'ton', 'goi_y_het_hang', 'bang_co', 'khung_sku', 'trich_dan'] as $reason) {
            $this->assertContains($reason, $bad);
        }
        $turn = $scenarios['S017'][0];
        $actual = $advisor->advise($turn['question'], preview: true);
        $this->assertSame([], AdviceBenchmark::check($turn, $actual, $snapshot));
        $actual['san_pham'] = array_reverse($actual['san_pham']);
        $this->assertSame(['thu_tu'], AdviceBenchmark::check($turn, $actual, $snapshot));
    }

    public function test_actual_turns_only_and_reset_between_customers(): void
    {
        $this->seedCatalog();
        $cases = array_column((new BenchmarkSet)->advice, null, 'id');
        $scenario = $cases['S032'];
        $scenario['turns'][0]['cards'] = $cases['S001']['turns'][0]['cards'];
        $next = ['id' => 'Fresh', 'turns' => [['question' => 'Lấy cái rẻ hơn nữa được không?', 'cards' => [], 'mode' => 'hoi_lai']]];
        $report = app(ChatBenchmark::class)->run(new BenchmarkSet(self::dataset([], [$scenario, $next])), true);
        $this->assertSame(1, $report['advice']['passed']);
        $this->assertSame(3, $report['advice']['turns']['passed']);
        $this->assertSame(0, $report['advice']['multi_turn']['passed']);
        $this->assertSame(['GDF2-B-M'], $report['results'][0]['skus']);
        $this->assertSame(['LKTV-A'], $report['results'][1]['skus']);
        $this->assertSame(['GDF2-A-M'], $report['results'][2]['skus']);
        $this->assertSame([], $report['results'][3]['skus']);
    }

    public function test_market_contact_order_and_fork_material_do_not_cross_boundaries(): void
    {
        $this->seedCatalog();
        $search = app(KnowledgeSearch::class);
        $snapshot = new BenchmarkSnapshot(app(ProductCatalog::class), app(KnowledgeReader::class), true);
        $escape = $snapshot->products['giant-escape-3'];
        foreach (['phiên bản Nhật', 'bản Nhật Bản', 'thi truong Nhat', 'bản JP'] as $market) {
            $this->assertSame([], $search->preview("Escape 3 $market cao 171 cm chọn cỡ nào?", null, $escape));
        }
        $this->assertNotEmpty($search->preview('Escape 3 cao 171cm cỡ nào hợp nhất?', null, $escape));
        $this->assertSame([], $search->preview('Đơn của em đã giao đến đâu?'));
        foreach (['Số điện thoại người đặt Giant Escape 3', 'email của khách mua xe Giant Escape 3'] as $question) {
            $this->assertEmpty($search->preview($question));
            $answer = app(CatalogAdvisor::class)->advise($question, ['mau_sac' => 'Đen']);
            $this->assertSame('hoi_lai', $answer['che_do']);
            $this->assertSame(['mau_sac' => 'Đen'], $answer['bo_loc']);
            $this->assertSame([], $answer['san_pham']);
        }
        $hit = $search->preview('Vật liệu của phuộc Quick 3?', null, $snapshot->products['cannondale-quick-3']);
        $this->assertSame(['Phuộc'], array_keys($hit[0]['thong_so_phu_hop']));
    }
}
