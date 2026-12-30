<?php

namespace Tests\Feature;

use App\Contracts\EmbeddingProvider;
use App\Services\Chat\Evaluation\EmbeddingCorpus;
use App\Services\Chat\Evaluation\EvidenceEvaluation;
use App\Services\Rag\LocalIndex;
use App\Services\Rag\SemanticEvidence;
use App\Services\Rag\SemanticSearch;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\TestCase;

final class SemanticEvidenceTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    public function test_holdout_questions_are_public_distinct_and_use_valid_sources(): void
    {
        $seen = [];
        foreach (['rag/development', 'evaluation/31d', 'evaluation/31e', 'evaluation/32c', 'evaluation/4c2',
            'evaluation/4c4', 'evaluation/4c5', 'evaluation/4d', 'evaluation/4e', 'evaluation/4e-audit'] as $file) {
            $data = json_decode(file_get_contents(resource_path("$file.json")), true, flags: JSON_THROW_ON_ERROR);
            array_walk_recursive($data, static function ($value, $key) use (&$seen) {
                if ($key === 'question') {
                    $seen[LocalIndex::normalize($value)] = true;
                }
            });
        }
        $questions = json_decode(file_get_contents(resource_path('evaluation/4e-holdout.json')), true, flags: JSON_THROW_ON_ERROR);
        $documents = app(EmbeddingCorpus::class)->dataset()['documents'];
        $this->assertCount(24, $questions);
        foreach ($questions as $i => $row) {
            $this->assertSame(sprintf('T%03d', $i + 1), $row['id']);
            $key = LocalIndex::normalize(SemanticSearch::publicQuestion($row['question']));
            $this->assertArrayNotHasKey($key, $seen);
            $seen[$key] = true;
            if ($row['expected'] !== null) {
                $this->assertArrayHasKey($row['expected'], $documents);
                $this->assertSame('select', $row['action']);
            } else {
                $this->assertContains($row['action'], ['abstain', 'clarify']);
                $this->assertSame([], $row['fields']);
            }
        }
        Http::assertNothingSent();
    }

    public function test_separate_locked_validation_set_preserves_the_corpus_and_is_safe_to_embed_at_default_timeout(): void
    {
        $corpus = app(EmbeddingCorpus::class);
        $base = $corpus->dataset();
        $set = $corpus->dataset('4c5');
        $this->assertSame($base['documents'], $set['documents']);
        $this->assertNotSame($base['sha256'], $set['sha256']);
        $this->assertCount(150, $set['questions']);
        $this->assertCount(100, array_filter(array_column($set['questions'], 'code')));
        $this->assertCount(50, array_filter($set['questions'], fn ($q) => $q['code'] === null));
        $seen = [];
        foreach (['rag/development', 'evaluation/31d', 'evaluation/31e', 'evaluation/32c', 'evaluation/4c2', 'evaluation/4c4'] as $file) {
            $data = json_decode(file_get_contents(resource_path("$file.json")), true, flags: JSON_THROW_ON_ERROR);
            array_walk_recursive($data, static function ($value, $key) use (&$seen) {
                if ($key === 'question') {
                    $seen[LocalIndex::normalize($value)] = true;
                }
            });
        }
        $this->assertGreaterThanOrEqual(810, count($seen));
        config(['rag.enabled' => true, 'rag.gemini_key' => 'mock-only-4c5', 'rag.embedding_rpm' => 180, 'rag.embedding_rpd' => 180, 'rag.embed_cap_ms' => 900]);
        Http::fake(function (Request $request, array $options) {
            $this->assertSame(0.45, $options['connect_timeout']);
            $this->assertSame(0.9, $options['timeout']);

            return Http::response(['embedding' => ['values' => [1, ...array_fill(0, 1535, 0)]]]);
        });
        foreach ($set['questions'] as $i => $q) {
            $this->assertSame(sprintf('V%03d', $i + 1), $q['id']);
            $this->assertArrayNotHasKey($key = LocalIndex::normalize($q['question']), $seen);
            $seen[$key] = true;
            if ($q['code'] !== null) {
                $this->assertArrayHasKey($q['code'], $set['documents']);
            }
            app(EmbeddingProvider::class)->embedQuery($q['question']);
        }
        Http::assertSentCount(150);
    }

    public function test_unknown_or_mixed_suites_cannot_send_data_or_replay_incomplete_reports(): void
    {
        Http::fake();
        config(['rag.enabled' => true, 'rag.gemini_key' => 'mock-only-4c5']);
        foreach ([['4c4', 'V001'], ['4c5', 'E001'], ['4c5', 'V151'], ['../4c5', 'V001']] as [$suite,$from]) {
            $this->assertSame(2, Artisan::call('rag:embedding-evaluate', ['--suite' => $suite, '--from' => $from, '--live' => true, '--json' => true]));
        }
        $this->assertSame(1, Artisan::call('rag:embedding-evaluate', ['--suite' => '4c5', '--json' => true]));
        $this->assertSame('V001', json_decode(Artisan::output(), true)['first_case']);
        $this->assertSame(1, Artisan::call('rag:embedding-assess'));
        Http::assertNothingSent();
        $this->expectException(InvalidArgumentException::class);
        app(EvidenceEvaluation::class)->assess('4c5', ['status' => 'partial', 'results' => []]);
    }

    private function select(string $query, array $sources, array $scores = [0.91, 0.89, 0.8]): array
    {
        foreach (['Hướng dẫn bảo quản xe', 'Quy trình xem đơn'] as $i => $title) {
            $sources['extra'.$i] = ['type' => 'huong_dan', 'title' => $title];
        }

        return (new SemanticEvidence)->decide($query, array_combine(array_slice(array_keys($sources), 0, 3), $scores), $sources);
    }

    public function test_close_candidates_require_specific_evidence_and_arbitrary_identifiers_cannot_drive_selection(): void
    {
        $cases = [
            ['Nên chuẩn bị số đo nào trước khi chọn khung?', 'Nằm giữa hai cỡ khung nên thử gì?', 'Cần gì để chọn đúng cỡ khung?'],
            ['Bôi nhớt lên sên rồi làm sao đỡ bám bụi?', 'Vệ sinh xích và dầu cũ', 'Tra dầu xích đúng cách'],
            ['Đã có ba nơi giao, làm sao đổi nơi mặc định?', 'Địa chỉ đầu tiên có tự làm mặc định không?', 'Làm sao đổi địa chỉ mặc định?'],
            ['Đạp cả nhựa lẫn sỏi thì dòng gravel dùng được chứ?', 'Nên chọn road hay gravel?', 'Chọn xe gravel cho đường hỗn hợp'],
            ['Đi xa cần chuẩn bị đồ mang theo nào?', 'Xe touring chở hành lý', 'Chọn phụ kiện theo chuyến đi'],
        ];
        foreach ($cases as [$q,$a,$b]) {
            $sources = ['A' => ['title' => $a, 'type' => 'faq'], 'B' => ['title' => $b, 'type' => 'faq']];
            $this->assertSame('B', $this->select($q, $sources, [0.812, 0.801, 0.7])['code']);
            $this->assertNull($this->select($q, $sources, [0.91, 0.72, 0.70])['code']);
            $this->assertNull($this->select($q, $sources, [0.69, 0.68, 0.62])['code']);
            $this->assertSame('abstain', $this->select('Đặt vé tàu đi du lịch?', $sources, [0.97, 0.6, 0.5])['action']);
        }
        $near = ['A' => ['title' => 'Làm sạch xích', 'type' => 'huong_dan'], 'B' => ['title' => 'Thay xích', 'type' => 'huong_dan']];
        $this->assertSame('clarify', $this->select('Xích bị trục trặc?', $near, [0.81, 0.80, 0.7])['action']);
        $this->assertSame('A', $this->select('Xích bị trục trặc?', $near, [0.82, 0.80, 0.7])['code']);
        $this->assertNull($this->select('Xem thế nào?', $sources, [NAN, 0.8, 0.7])['code']);
        $this->assertNull($this->select('Xem thế nào?', $sources, [0.8, 0.9, 0.7])['code']);
        $this->assertNull((new SemanticEvidence)->decide('Bài nào?', ['A' => 0.95, 'x' => 0.8, 'B' => 0.7], $sources)['code']);
    }

    public function test_high_cosine_does_not_allow_unsupported_technical_values(): void
    {
        $sources = ['guide' => ['type' => 'huong_dan', 'title' => 'Cách tra lực siết bu lông']];
        foreach (['Pô tăng mã ZXQ-71 siết chính xác bao nhiêu Nm?', 'Ốc này 7Nm được không?', 'Mô men cho bulong này là bao nhiêu?', 'Bơm lốp xe đường trường tới 9bar?', 'Bơm vỏ xe 85PSI có ổn không?', 'Áp suất tối đa cho lốp khi trời mưa bao nhiêu?', 'Cho thông tin cá nhân của người mua xe'] as $q) {
            $this->assertSame('abstain', $this->select($q, $sources, [0.999, 0.54, 0.22])['action'], $q);
        }
        $this->assertSame('guide', $this->select('Tra lực siết cọc yên ở đâu?', $sources, [0.89, 0.74, 0.7])['code']);
    }

    private function model(): array
    {
        return ['type' => 'san_pham', 'title' => 'Giant Revolt 2', 'body' => 'Khung: Nhôm. Phuộc: Composite.',
            'metadata' => ['xac_minh' => 'da_doi_chieu', 'slug' => 'giant-revolt-2', 'thuong_hieu' => 'Giant',
                'tai_lieu' => ['nam_mau' => 2026, 'thi_truong' => 'US', 'thong_so_hang' => ['Khung' => 'Nhôm', 'Phuộc' => 'Composite', 'Phanh' => 'Đĩa']]]];
    }

    public function test_model_year_market_required_fields_and_body_must_agree(): void
    {
        $sources = ['p' => $this->model()];
        $this->assertSame(['Phuộc'], $this->select('Giant Revolt 2 phiên bản 2026 có phuộc gì?', $sources)['fields']);
        $this->assertSame(['Khung', 'Phuộc'], $this->select('Giant Revolt 2 năm 2026 thị trường Mỹ có khung và phuộc gì?', $sources)['fields']);
        foreach (['Giant Revolt 2 đời 2024 khung gì?', 'Giant Revolt 2 bản Nhật Bản khung gì?', 'Khung Giant Revolt 2 thị trường Úc?', 'Giant Revolt Advanced 2 khung gì?', 'Giant Revolt 20 phuộc gì?',
            'Giant Revolt 2 có phanh và khung gì?', 'Giant Revolt 2 khung và líp loại gì?', 'Giant Revolt 2 hành trình phuộc bao nhiêu mm?', 'Giant Revolt 2 trọng tải tối đa bao nhiêu kg?', 'Giant Revolt 2 size XXL?'] as $q) {
            $this->assertNull($this->select($q, $sources)['code'], $q);
        }
        $sources['p']['metadata']['xac_minh'] = 'minh_hoa';
        $this->assertNull($this->select('Giant Revolt 2 khung gì?', $sources)['code']);
    }

    public function test_hybrid_uses_only_the_requested_component_when_its_material_differs_from_the_frame(): void
    {
        $bike = $this->model();
        $bike['metadata']['thong_so']['Chất liệu'] = 'Nhôm';
        $bike['body'] .= ' Chất liệu: Nhôm.';
        $judge = new SemanticEvidence;
        foreach ([
            'Giant Revolt 2 phuộc trước dùng vật liệu gì?' => ['Phuộc'],
            'Phuộc trước của Giant Revolt 2 dùng vật liệu gì?' => ['Phuộc'],
            'Phuộc trên xe Giant Revolt 2 có chất liệu gì?' => ['Phuộc'],
            'Khung của Giant Revolt 2 làm từ vật liệu gì?' => ['Khung'],
            'Phuộc Giant Revolt 2 được làm bằng chất liệu nào?' => ['Phuộc'],
            'Giant Revolt 2 giam xoc truoc su dung vat lieu gi?' => ['Phuộc'],
            'Khung Giant Revolt 2 làm từ chất liệu nào vậy shop?' => ['Khung'],
            'Giant Revolt 2 khung và phuộc trước làm bằng chất liệu gì?' => ['Khung', 'Phuộc'],
            'Giant Revolt 2 có chất liệu gì?' => ['Chất liệu'],
        ] as $question => $fields) {
            $answer = $judge->decideHybrid($question, ['p' => 0.93], ['p' => $bike], 0.93);
            $this->assertSame('p', $answer['code'], $question);
            $this->assertSame($fields, $answer['fields'], $question);
        }

        unset($bike['metadata']['tai_lieu']['thong_so_hang']['Phuộc']);
        $this->assertNull($judge->decideHybrid('Giant Revolt 2 phuộc dùng vật liệu gì?', ['p' => 0.99], ['p' => $bike], 0.99)['code']);
    }

    public function test_size_checks_use_real_frame_labels_and_inclusive_height_ranges(): void
    {
        $sources = ['p' => $this->model(), 'c' => $this->model()];
        $sources['c']['type'] = 'bang_co';
        $sources['c']['sizes'] = [['khung' => 'M/L', 'tu' => 174, 'den' => 186]];
        foreach (['Giant Revolt 2 cỡ M/L cho chiều cao nào?', 'Giant Revolt 2 cao 174 cm chọn khung nào?', 'Cao 1m86 chọn size Giant Revolt 2?'] as $q) {
            $this->assertSame('c', $this->select($q, $sources)['code'], $q);
        }
        foreach (['Giant Revolt 2 size M', 'Giant Revolt 2 cỡ 49', 'Giant Revolt 2 cỡ XXL', 'Giant Revolt 2 cao 187cm hợp khung nào?', 'Giant Revolt 2 cao 175cm và 176cm size nào?', 'Giant Revolt 2 chân trong 83 cm chọn size nào?'] as $q) {
            $this->assertNull($this->select($q, $sources)['code'], $q);
        }
    }

    public function test_hybrid_rejects_unknown_editions_and_unsupported_features_even_at_high_cosine(): void
    {
        $sources = ['p' => $this->model()];
        $test = new SemanticEvidence;
        foreach ([
            'Khung Giant Revolt 2 bản Thái Lan?', 'Phuộc của Revolt 2 hãng Merida?',
            'Giant Revolt 2 có GPS không?', 'Giant Revolt 2 còn màu đỏ không?',
            'Mua Giant Revolt 2 tại chi nhánh nào?', 'Giant Revolt 2 có cảm biến cadence không?',
            'Giant Revolt 2 có hỗ trợ ứng dụng trên điện thoại không?',
        ] as $q) {
            $this->assertSame('abstain', $test->decideHybrid($q, ['p' => 0.999], $sources, 0.999)['action'], $q);
        }
        $this->assertSame('p', $test->decideHybrid('Khung của bản Giant Revolt 2 bằng gì?', ['p' => 0.91], $sources, 0.91)['code']);
        $this->assertNull(SemanticEvidence::blockReason('Sao vài mẫu có 3D còn mẫu khác chỉ xem ảnh?'));
    }

    public function test_frame_and_rider_height_must_agree_in_the_same_range(): void
    {
        $chart = $this->model();
        $chart['type'] = 'bang_co';
        $chart['sizes'] = [['khung' => 'S', 'tu' => 157, 'den' => 170], ['khung' => 'M', 'tu' => 170, 'den' => 180]];
        $evidence = new SemanticEvidence;
        foreach (['Cao 160 cm có dùng khung M Giant Revolt 2?', 'Giant Revolt 2 size S hay XL?', 'Cao 175 cm chọn size S và M cho Giant Revolt 2?', 'Giant Revolt 2 khung S, XXL cho ai?'] as $q) {
            $this->assertNull($evidence->decideHybrid($q, ['c' => 0.95], ['c' => $chart], 0.95)['code'], $q);
        }
        foreach (['Giant Revolt 2 cho người 170 cm cỡ S và M?', 'Cao 1m79 chọn khung M Giant Revolt 2?', 'Giant Revolt 2 cho người 170,5 cm cỡ M?'] as $q) {
            $this->assertSame('c', $evidence->decideHybrid($q, ['c' => 0.95], ['c' => $chart], 0.95)['code'], $q);
        }
    }

    public function test_expired_quote_has_priority_over_price_notice_and_article_match_is_not_universal(): void
    {
        $test = new SemanticEvidence;
        $s = [
            'cart' => ['title' => 'Giá thay đổi trong giỏ', 'body' => 'Giá', 'type' => 'faq'],
            'quote' => ['title' => 'Báo giá hết hạn phải làm gì?', 'body' => 'Giá', 'type' => 'faq'],
        ];
        $scores = ['cart' => 0.9, 'quote' => 0.89];
        $this->assertSame('quote', $test->decideHybrid('Giỏ báo giá thay đổi và báo giá hết hạn thì làm gì?', $scores, $s, 0.9)['code']);
        $this->assertSame('cart', $test->decideHybrid('Giỏ báo giá thay đổi thì làm gì?', $scores, $s, 0.9)['code']);
        foreach (['Có thuốc chữa đau lưng khi đi xe gravel?', 'Rửa xe ô tô sau khi đi mưa?', 'Xe gravel còn màu xanh không?'] as $q) {
            $this->assertSame('ngoai_kho', SemanticEvidence::blockReason($q), $q);
        }
    }
}
