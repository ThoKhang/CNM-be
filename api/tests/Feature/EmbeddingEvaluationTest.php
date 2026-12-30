<?php

namespace Tests\Feature;

use App\Contracts\EmbeddingProvider;
use App\Services\Chat\Evaluation\EmbeddingCorpus;
use App\Services\Chat\Evaluation\EmbeddingEvaluation;
use App\Services\Rag\KnowledgeChecklist;
use App\Services\Rag\KnowledgeText;
use App\Services\Rag\LocalIndex;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\TestCase;

final class EmbeddingEvaluationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['rag.enabled' => true, 'rag.gemini_key' => 'mock-only-4c4']);
    }

    public function test_locked_questions_cover_every_reviewed_source_once_and_can_be_embedded(): void
    {
        $set = app(EmbeddingCorpus::class)->dataset();
        $faq = app(EmbeddingCorpus::class)->dataset('8a');
        $sources = array_keys($faq['documents']);
        $this->assertEqualsCanonicalizing((new KnowledgeChecklist)->recommendedCodes(), $sources);
        $questions = $set['questions'];
        $this->assertCount(150, $questions);
        $this->assertCount(147, $sources);
        $this->assertCount(137, $set['documents']);
        $this->assertSame([], array_diff_assoc($set['documents'], $faq['documents']));
        $this->assertCount(10, $faq['questions']);
        $all = array_merge($questions, $faq['questions']);
        $this->assertEqualsCanonicalizing($sources, array_values(array_filter(array_column($all, 'code'))));
        $this->assertCount(160, array_unique(array_map([LocalIndex::class, 'normalize'], array_column($all, 'question'))));
        $this->assertCount(150, array_unique(array_map([LocalIndex::class, 'normalize'], array_column($questions, 'question'))));
        config(['rag.embedding_rpm' => 200, 'rag.embedding_rpd' => 200, 'rag.embed_cap_ms' => 3500]);
        Http::fake(function (Request $req, array $options) {
            $this->assertSame(1.75, $options['connect_timeout']);
            $this->assertSame(3.5, $options['timeout']);
            $this->assertStringStartsWith('task: question answering | query:', $req['content']['parts'][0]['text']);

            return Http::response(['embedding' => ['values' => [1, ...array_fill(0, 1535, 0)]]]);
        });
        $provider = app(EmbeddingProvider::class);
        foreach ($questions as $i => $question) {
            $this->assertSame(sprintf('E%03d', $i + 1), $question['id']);
            $provider->embedQuery($question['question']);
        }
        foreach ($faq['questions'] as $i => $question) {
            $this->assertSame(sprintf('F%03d', $i + 1), $question['id']);
            $provider->embedQuery($question['question']);
        }
        Http::assertSentCount(160);
    }

    public function test_model_3d_is_not_currency_and_private_text_and_prices_remain_blocked(): void
    {
        Http::fake();
        foreach (['Xem xe 3D', 'Xoay mô hình 3d bằng gì?'] as $text) {
            $this->assertSame($text, KnowledgeText::clean($text, 200));
        }
        foreach (['3đ', '3Đ', '13d', '3000D', '2.3D', 'Mô hình 3D giá bán 3 triệu', '3D 500k', '3D số điện thoại', '3D 0901234567'] as $text) {
            try {
                app(EmbeddingProvider::class)->embedQuery($text);
                $this->fail('Phải chặn số tiền hoặc dữ liệu riêng.');
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
        Http::assertNothingSent();
        $this->assertDatabaseCount('han_muc_embedding', 0);
    }

    public function test_incomplete_corpus_never_sends_a_question_even_in_live_mode(): void
    {
        Http::fake();
        foreach ([true, false] as $live) {
            $this->assertSame(1, Artisan::call('rag:embedding-evaluate', ['--json' => true, '--live' => $live]));
            $report = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame('incomplete_corpus', $report['status']);
            $this->assertSame(0, $report['max_requests']);
            $this->assertSame(0, $report['attempts']);
            $this->assertCount(137, $report['audit']['issues']);
            $this->assertStringNotContainsString('mock-only-4c4', Artisan::output());
        }
        Http::assertNothingSent();
        $this->assertDatabaseCount('han_muc_embedding', 0);
    }

    public function test_invalid_options_disabled_production_or_busy_run_do_not_send_anything(): void
    {
        Http::fake();
        $base = ['--live' => true, '--json' => true];
        foreach ([['--from' => 'E151'], ['--limit' => '0'], ['--limit' => '151'], ['--from' => 'nhap tu do']] as $option) {
            $this->assertSame(2, Artisan::call('rag:embedding-evaluate', $base + $option));
        }
        Cache::lock('rag:embedding-evaluate:4c4', 15)->get(function () use ($base) {
            $this->assertSame(2, Artisan::call('rag:embedding-evaluate', $base));
            $this->assertStringContainsString('tiến trình khác', Artisan::output());
        });
        config(['rag.enabled' => false]);
        $this->assertSame(2, Artisan::call('rag:embedding-evaluate', $base));
        config(['rag.enabled' => true]);
        $this->app['env'] = 'production';
        $this->assertSame(2, Artisan::call('rag:embedding-evaluate', $base));
        Http::assertNothingSent();
    }

    public function test_probe_separates_wrong_matches_rejections_and_out_of_scope_questions(): void
    {
        $make = static fn ($rank, $top, $gap) => [
            'type' => $rank ? 'faq' : 'ngoai_pham_vi', 'group' => 'test', 'code' => $rank ? 'faq-xem-3d' : null,
            'embedding_ms' => 101, 'ranking_ms' => 9, 'local_cosine' => ['rank' => $rank],
            'gemini' => ['rank' => $rank, 'top3' => [$top], 'gap' => $gap],
        ];
        $score = EmbeddingEvaluation::summary([
            $make(1, 0.7, 0.02), $make(2, 0.8, 0.03), $make(4, 0.9, 0.01), $make(null, 0.75, 0.06), $make(null, 0.6, 0.12),
        ]);
        $this->assertSame(3, $score['positive']);
        $this->assertSame(2, $score['outside_sample']);
        $this->assertSame(1, $score['gemini']['hit1']);
        $this->assertSame(2, $score['by_type']['faq']['hit3']);
        $this->assertSame(0.5833, $score['gemini']['mrr']);
        foreach (['correct', 'wrong', 'positive_rejected', 'outside_accepted', 'outside_rejected'] as $metric) {
            $this->assertSame(1, $score['probe'][$metric]);
        }
    }
}
