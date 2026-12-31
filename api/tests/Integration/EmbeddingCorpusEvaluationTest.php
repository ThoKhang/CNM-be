<?php

namespace Tests\Integration;

use App\Models\EmbeddingTriThuc;
use App\Models\NguonTriThuc;
use App\Models\User;
use App\Services\Chat\Evaluation\EmbeddingCorpus;
use App\Services\Chat\Evaluation\EmbeddingEvaluation;
use App\Services\Chat\Evaluation\EvidenceEvaluation;
use App\Services\Rag\EmbeddingStore;
use App\Services\Rag\KnowledgeChecklist;
use App\Services\Rag\KnowledgeReview;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use InvalidArgumentException;
use Tests\Support\ShoppingTestCase;

final class EmbeddingCorpusEvaluationTest extends ShoppingTestCase
{
    public function test_rejects_duplicate_vectors_stale_content_and_mid_run_revocation_and_resumes_after_http_error(): void
    {
        config(['rag.enabled' => true, 'rag.gemini_key' => 'mock-only-4c4', 'rag.embedding_rpm' => 250, 'rag.embedding_rpd' => 250]);
        $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        $this->artisan('rag:index')->assertSuccessful();
        $approved = (new KnowledgeChecklist)->recommendedCodes();
        $calls = 0;
        $withdraw = null;
        Http::fake(function (Request $request) use (&$calls, &$withdraw, $admin, $approved) {
            $calls++;
            if ($calls === count($approved) + 2) {
                return Http::response('sensitive-body', 429, ['Retry-After' => '90']);
            }
            if ($withdraw) {
                app(KnowledgeReview::class)->decide($admin, (string) $withdraw->id, $withdraw->dau_noi_dung, false);
            }
            $vector = array_fill(0, 1536, 0);
            $vector[$calls] = 1;

            return Http::response(['embedding' => ['values' => $vector]]);
        });
        $store = app(EmbeddingStore::class);
        foreach (NguonTriThuc::all() as $source) {
            if (in_array($source->ma_nguon, $approved, true)) {
                app(KnowledgeReview::class)->decide($admin, (string) $source->id, $source->dau_noi_dung, true);
                $this->assertTrue($store->index($source->chunks()->sole()->id));
                if ($source->ma_nguon === 'faq-chat-khach') {
                    $this->assertCount(147, app(EmbeddingCorpus::class)->dataset()['documents']);
                }
            }
        }
        $options = ['--json' => true];
        $this->assertSame(0, Artisan::call('rag:embedding-evaluate', $options));
        $report = json_decode(Artisan::output(), true);
        $this->assertTrue($report['audit']['valid']);
        $this->assertSame(147, $report['audit']['ready']);
        $this->assertSame(150, $report['question_count']);
        $this->assertSame(250 - 147, $report['max_requests']);
        $this->assertSame(0, $report['attempts']);
        $this->assertSame(0, Artisan::call('rag:embedding-evaluate', $options + ['--suite' => '8a']));
        $faq = json_decode(Artisan::output(), true);
        $this->assertSame('F001', $faq['first_case']);
        $this->assertSame('F010', $faq['last_case']);
        $this->assertSame(10, $faq['max_requests']);
        $this->assertSame($report['audit'], $faq['audit']);
        [$a, $b] = EmbeddingTriThuc::orderBy('id')->limit(2)->get();
        $original = $a->vec;
        $a->forceFill(['vec' => $b->vec])->save();
        $this->assertSame(1, Artisan::call('rag:embedding-evaluate', $options + ['--live' => true]));
        $this->assertStringContainsString('trung_vector', Artisan::output());
        $digest = $a->dau_noi_dung;
        $a->forceFill(['vec' => $original, 'dau_noi_dung' => str_repeat('0', 64)])->save();
        $this->assertSame(1, Artisan::call('rag:embedding-evaluate', $options + ['--live' => true]));
        $a->forceFill(['dau_noi_dung' => $digest])->save();
        Http::assertSentCount(147);
        Sleep::fake();
        try {
            $this->assertSame(1, Artisan::call('rag:embedding-evaluate', $options + ['--live' => true, '--limit' => '3']));
            $result = json_decode(Artisan::output(), true);
            $this->assertSame('interrupted', $result['status']);
            $this->assertSame('E002', $result['error']['step']);
            $this->assertSame(2, $result['attempts']);
            $this->assertCount(1, $result['results']);
            foreach (['sensitive-body', 'mock-only-4c4', '"values"', '"vector"'] as $hidden) {
                $this->assertStringNotContainsString($hidden, Artisan::output());
            }
            $this->travel(90)->seconds();
            $service = app(EmbeddingEvaluation::class);
            $next = $service->run(true, 'E002', '2');
            $this->assertSame('partial', $next['status']);
            $this->assertSame(['E002', 'E003'], array_column($next['results'], 'id'));
            $this->assertSame($result['audit'], $next['audit']);
            $this->assertSame(EmbeddingCorpus::FINGERPRINT, $next['sha256']);
            $this->checkReplay($service, $calls);
            $this->checkSemanticSearch($calls);
            $this->checkHybridSearch($calls);
            $withdraw = NguonTriThuc::published()->where('ma_nguon', 'hd-sang-so')->sole();
            $this->expectException(InvalidArgumentException::class);
            $this->expectExceptionMessage('thay đổi khi đo');
            $service->run(true, 'E150', '1');
        } finally {
            Sleep::fake(false);
        }
    }

    private function checkReplay(EmbeddingEvaluation $service, int &$calls): void
    {
        config(['rag.embedding_rpm' => 400, 'rag.embedding_rpd' => 400]);
        $record = $service->run(true, 'V001', '150', '4c5');
        $this->assertSame('complete', $record['status']);
        $this->assertSame(150, $record['attempts']);
        $after = $calls;
        $replay = app(EvidenceEvaluation::class);
        $report = $replay->assess('4c5', $record);
        $this->assertSame(100, $report['decisions']['positive_stopped']);
        $this->assertSame(50, $report['decisions']['negative_stopped']);
        $this->assertSame($record['summary'], $report['baseline']);
        $this->assertSame(150, $report['estimated_retrieval_ms']['n']);
        $this->assertStringNotContainsString('mock-only-4c4', json_encode($report));

        foreach (['audit.corpus_sha256' => 'other', 'results.1.id' => 'V001',
            'results.0.code' => 'hd-luc-siet', 'results.0.gemini.gap' => 1,
            'results.0.local_cosine.top3' => [], 'results.0.ranking_ms' => -1,
        ] as $path => $value) {
            $bad = $record;
            data_set($bad, $path, $value);
            try {
                $replay->assess('4c5', $bad);
                $this->fail("Phải chặn báo cáo sai $path");
            } catch (InvalidArgumentException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
        $this->assertSame($after, $calls);
    }

    private function checkSemanticSearch(int &$calls): void
    {
        $before = $calls;
        $this->assertSame(0, Artisan::call('rag:semantic-evaluate'));
        $this->assertSame(28, json_decode(Artisan::output(), true)['max_requests']);
        $this->assertSame($before, $calls);
        $this->assertSame(0, Artisan::call('rag:semantic-evaluate', ['--live' => true]));
        $report = json_decode(Artisan::output(), true);
        $this->assertSame('complete', $report['status']);
        $this->assertSame(28, $report['semantic_ms']['n']);
        $this->assertSame(20, $report['summary']['missed']);
        $this->assertSame(12, $report['summary']['rejected']);
        $this->assertSame($before + 28, $calls);
        $this->assertSame(147, EmbeddingTriThuc::count());
    }

    private function checkHybridSearch(int &$calls): void
    {
        $before = $calls;
        $this->assertSame(2, Artisan::call('rag:hybrid-evaluate', ['--holdout' => true, '--audit' => true, '--live' => true]));
        $this->assertSame(2, Artisan::call('rag:hybrid-evaluate', ['--holdout' => true, '--cases' => 'A001', '--live' => true]));
        $this->assertSame(0, Artisan::call('rag:hybrid-evaluate', ['--holdout' => true]));
        $holdout = json_decode(Artisan::output(), true);
        $this->assertSame('4e-holdout', $holdout['dataset']);
        $this->assertSame(24, $holdout['cases']);
        $this->assertSame(21, $holdout['max_requests']);
        $this->assertSame(0, Artisan::call('rag:hybrid-evaluate', ['--holdout' => true, '--cases' => 'T021,T023,T024', '--live' => true]));
        $local = json_decode(Artisan::output(), true);
        $this->assertSame(3, $local['summary']['rejected']);
        $this->assertSame('clarify', $local['results'][0]['action']);
        $this->assertSame($before, $calls);
        $this->assertSame(0, Artisan::call('rag:hybrid-evaluate', ['--audit' => true]));
        $audit = json_decode(Artisan::output(), true);
        $this->assertSame('4e-audit', $audit['dataset']);
        $this->assertSame(12, $audit['cases']);
        $this->assertSame(8, $audit['max_requests']);
        $this->assertNotNull($audit['budget_ready_at_utc']);
        $this->assertSame(2, Artisan::call('rag:hybrid-evaluate', ['--audit' => true, '--cases' => 'H001', '--live' => true]));
        $this->assertSame(0, Artisan::call('rag:hybrid-evaluate', ['--audit' => true, '--cases' => 'A009,A010,A011,A012', '--live' => true]));
        $offline = json_decode(Artisan::output(), true);
        $this->assertSame(4, $offline['summary']['rejected']);
        $this->assertSame(0, $offline['summary']['wrong_action']);
        $this->assertSame(0, $offline['hybrid_ms']['n']);
        $this->assertSame(0, Artisan::call('rag:hybrid-evaluate', ['--cases' => 'H008,H004,H031']));
        $preview = json_decode(Artisan::output(), true);
        $this->assertSame(['H004', 'H008', 'H031'], $preview['case_ids']);
        $this->assertSame('subset', $preview['scope']);
        $this->assertSame(2, $preview['max_requests']);
        $this->assertSame(0, Artisan::call('rag:hybrid-evaluate'));
        $this->assertSame(28, json_decode(Artisan::output(), true)['max_requests']);
        $this->assertSame($before, $calls);
        $this->assertSame(0, Artisan::call('rag:hybrid-evaluate', ['--live' => true]));
        $report = json_decode(Artisan::output(), true);
        $this->assertSame('complete', $report['status']);
        $this->assertSame(28, $report['hybrid_ms']['n']);
        $this->assertSame(34, count($report['results']));
        $this->assertSame(14, $report['summary']['rejected']);
        $this->assertSame(0, $report['summary']['wrong_action']);
        $this->assertSame(0, $report['summary']['wrong_fields']);
        $this->assertSame(hash('sha256', str_replace("\r\n", "\n", file_get_contents(resource_path('evaluation/4e-criteria.json')))), $report['criteria_sha256']);
        // Mỗi vector giả nằm trên một trục khác nhau, cosine bằng 0 kể cả khi khớp tên.
        $this->assertSame(20, $report['summary']['missed']);
        $this->assertSame(0, $report['summary']['false_accept']);
        $this->assertSame(20, $report['retrieval']['hybrid']['n']);
        $this->assertGreaterThan(0, $report['retrieval']['keyword']['hit1']);
        $this->assertSame('clarify', $report['results'][28]['action']);
        $this->assertSame($before + 28, $calls);
        $this->assertSame(147, EmbeddingTriThuc::count());
        foreach (['mock-only-4c4', '"values"', '"vector"', '"question"', '"noi_dung"'] as $hidden) {
            $this->assertStringNotContainsString($hidden, Artisan::output());
        }
    }
}
