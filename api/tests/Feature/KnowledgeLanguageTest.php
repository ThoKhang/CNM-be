<?php

namespace Tests\Feature;

use App\Models\NguonTriThuc;
use App\Services\Chat\CatalogAdvisor;
use App\Services\Chat\Evaluation\BenchmarkSet;
use App\Services\Chat\ShoppingLanguage;
use App\Services\Rag\KnowledgeSearch;
use App\Services\Rag\LocalIndex;
use App\Services\Rag\ProductQuestion;
use App\Services\Rag\RiderSize;
use Database\Seeders\ShopCatalogSeeder;
use Database\Seeders\ShowroomBikeSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Normalizer;
use Tests\TestCase;

final class KnowledgeLanguageTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now('UTC')->setDate(2026, 12, 29));
        Http::preventStrayRequests();
    }

    private function index(): void
    {
        $this->seed(ShopCatalogSeeder::class);
        $this->seed(ShowroomBikeSeeder::class);
        $this->artisan('rag:index')->assertSuccessful();
    }

    public function test_suites_are_disjoint_and_only_explicit_names_are_accepted(): void
    {
        $original = new BenchmarkSet;
        $extra = new BenchmarkSet(suite: '31e');
        $this->assertCount(60, $extra->retrieval);
        $this->assertSame([], $extra->advice);
        $this->assertNotSame($original->fingerprint, $extra->fingerprint);
        $previous = [...$original->retrieval, ...array_merge(...array_column($original->advice, 'turns'))];
        $this->assertSame([], array_intersect(
            array_map(LocalIndex::normalize(...), array_column($extra->retrieval, 'question')),
            array_map(LocalIndex::normalize(...), array_column($previous, 'question'))
        ));
        $this->assertSame([], array_intersect(array_column($extra->retrieval, 'id'), array_column([...$original->retrieval, ...$original->advice], 'id')));
        $technical = new BenchmarkSet(suite: '32c');
        $this->assertSame([], array_intersect(
            array_map(LocalIndex::normalize(...), array_column($technical->retrieval, 'question')),
            array_map(LocalIndex::normalize(...), array_column([...$previous, ...$extra->retrieval], 'question'))
        ));
        $this->assertSame([], array_intersect(array_column($technical->retrieval, 'id'),
            array_column([...$original->retrieval, ...$original->advice, ...$extra->retrieval], 'id')));
        foreach ([['--suite' => '../rag/development'], ['--suite' => '31e', '--stdin' => true]] as $options) {
            $this->assertSame(2, Artisan::call('chat:benchmark', $options + ['--check' => true, '--json' => true]));
            $this->assertSame('invalid', json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR)['status']);
        }
    }

    public function test_regression_requires_the_correct_first_source_and_exact_fields_for_every_case(): void
    {
        $this->index();
        foreach (['31d' => [100, 80, 20], '31e' => [60, 36, 24], '32c' => [32, 18, 14]] as $suite => [$total, $positive, $negative]) {
            $status = Artisan::call('chat:benchmark', ['--suite' => $suite, '--preview' => true, '--json' => true]);
            $report = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
            $failed = array_filter($report['results'], fn ($row) => $row['errors']);
            $this->assertSame(0, $status, json_encode(array_values($failed)));
            $this->assertSame($suite, $report['dataset']);
            $this->assertSame($total, $report['retrieval']['passed']);
            $this->assertSame($positive, $report['retrieval']['hit1']);
            $this->assertSame($negative, $report['retrieval']['groups']['negative']['passed']);
            $this->assertSame([], $report['errors']);
        }
        $this->assertSame(0, NguonTriThuc::published()->count());
        Http::assertNothingSent();
    }

    public function test_spoken_height_is_consistent_between_catalog_and_rag_and_keeps_the_requested_frame(): void
    {
        $this->index();
        $advisor = app(CatalogAdvisor::class);
        foreach (['một mét bảy mươi lăm' => 175, 'mét sáu lăm' => 165, 'met bay tam' => 178,
            'mét bảy' => 170, '1mét 70' => 170, 'mét sáu mươi tư' => 164, '1,75m' => 175] as $text => $cm) {
            $input = Normalizer::normalize("Cao $text chọn khung M/L", Normalizer::FORM_D);
            $size = ProductQuestion::parse($input, null)?->measurement;
            $this->assertSame((float) $cm, $size?->height, $text);
            $this->assertSame('M/L', $size->frame);
            $actual = $advisor->advise("Giant Escape 3 cao $text ngân sách dưới 10 triệu", preview: true);
            $this->assertEquals($cm, $actual['bo_loc']['chieu_cao_cm'] ?? null, $text);
            $this->assertSame(10000000, $actual['bo_loc']['gia_den']);
        }
        $this->assertSame(170.0, ProductQuestion::parse('Cao mét bảy năm 2024 chọn khung nào?', null)->measurement->height);
        $this->assertSame('M/L', ProductQuestion::parse('Cao mét tám, M/L có vừa không?', null)->measurement->frame);
        $this->assertNull(ProductQuestion::parse('Cao 170cm, size S hoặc L có vừa không?', null));
        $this->assertNull(ProductQuestion::parse('Cao 170cm, size S hay M có phù hợp không?', null));
        foreach (['mét bảy tư vấn xe đi học' => 170, 'mét bảy mươi tư vấn xe đi làm' => 170,
            'mét bảy tư đi học' => 174, 'mét sáu năm nay muốn đi học' => 160,
            'met bay tu 7 den 10 trieu di hoc' => 170] as $phrase => $height) {
            $actual = $advisor->advise("Cao $phrase", preview: true);
            $this->assertEquals($height, $actual['bo_loc']['chieu_cao_cm'] ?? null, $phrase);
        }
        $this->assertSame(205.0, RiderSize::parse(RiderSize::spokenHeight('Cao 2 mét 05 chọn khung nào?'))->height);
        $this->assertStringContainsString('165 cm', ShoppingLanguage::normalize('cao met sau lam'));
    }

    public function test_uncertain_numbers_must_not_use_a_generic_chart_or_mix_measurements(): void
    {
        $this->index();
        $search = app(KnowledgeSearch::class);
        $product = (string) NguonTriThuc::where('ma_nguon', 'co-giant-escape-3')->value('ma_san_pham');
        foreach (['cao mét bảy tám năm', 'cao hai mét bảy', 'cao mét bảy triệu', 'cao mét bảy hoặc 1m8',
            'cao mét sáu mươi lăm và mét bảy', 'cao mét bảy size M hoặc XL', 'chiều cao khung mét bảy',
            'cao mét bảy, vòng đầu 58 cm', 'cao mét bảy giá tám triệu', 'cao mét bảy bản Nhật Bản',
            'cao mét bảy đời 2023', 'cao mét bảy bản US và Canada'] as $bad) {
            $this->assertSame([], $search->preview("Giant Escape 3 $bad chọn khung nào?", null, $product), $bad);
        }
        $this->assertSame([], $search->search('Cao mét bảy nên chọn cỡ nào?', null, $product));
        foreach (['cao mét bảy triệu', 'cao mét bảy hoặc 180cm', 'cao mét sáu lăm và mét tám'] as $bad) {
            $actual = app(CatalogAdvisor::class)->advise("Tìm Giant Escape 3 $bad", preview: true);
            $this->assertSame('hoi_lai', $actual['che_do'], $bad);
            $this->assertEmpty($actual['san_pham']);
        }
    }

    public function test_a_qualifier_requires_both_structured_data_and_evidence_in_the_cited_chunk(): void
    {
        $this->index();
        $bike = (string) NguonTriThuc::where('ma_nguon', 'sp-giant-talon-2')->value('ma_san_pham');
        foreach (['29.4', '29,4', '29 hoặc 26', '29/26', '29 và 29', '26', '29.2'] as $wheel) {
            $this->assertSame([], app(KnowledgeSearch::class)->preview("Talon 2 bánh $wheel dùng lốp gì?", null, $bike), $wheel);
        }
        foreach ([
            ['sp-giant-talon-2', 'Talon 2 bánh 29 inch lốp nào?', 'Cỡ bánh', '29', 'Lốp'],
            ['sp-lezyne-pressure-drive', 'Bơm tay Pressure Drive có đồng hồ gì?', 'Loại bơm', 'Bơm tay', 'Đồng hồ'],
        ] as [$code, $input, $field, $value, $target]) {
            $row = NguonTriThuc::where('ma_nguon', $code)->sole();
            $q = ProductQuestion::parse($input, null);
            $body = $row->chunks->sole()->noi_dung;
            $metadata = $row->metadata;
            $this->assertSame([$target], array_keys($q->details($metadata, $body)));
            $this->assertNull($q->details($metadata, str_replace("$field: $value.", '', $body)));
            unset($metadata['tai_lieu']['thong_so_hang'][$field], $metadata['thong_so'][$field]);
            $this->assertNull($q->details($metadata, $body));
        }
    }

    public function test_public_questions_and_unrelated_secondary_hits_cannot_cross_topics(): void
    {
        $this->index();
        $search = app(KnowledgeSearch::class);
        foreach (['Tôi đã thanh toán Stripe thành công chưa?', 'Giao dịch của tôi trên Stripe thành công rồi à?',
            'Cho hỏi giữ chỗ trong giỏ được 3 giờ không?', 'Thử cỡ giày giữa hai size ra sao?',
            'Trên lốp mã ETRTO 47-650 nghĩa là gì?', 'Thời gian giữ xe trong giỏ là mấy tiếng?',
            'Tôi muốn hoàn tiền đơn của mình sau mấy ngày?', 'Phí ship và thời gian giao hàng của mình thế nào?',
            'Tiền ship về nhà mình bao nhiêu?', 'Cất xe vài tháng ở bãi đỗ nào để chống trộm?',
            'Tôi muốn bảo hành xe road và gravel khi đi đường nhựa lẫn sỏi'] as $q) {
            $this->assertSame([], $search->preview($q), $q);
        }
        foreach ([
            'Xem tiền ship trước khi xác nhận đơn ở đâu?' => 'faq-phi-van-chuyen',
            'Tôi sắp đi xa nhiều tuần nên cất xe ở đâu?' => 'hd-luu-kho',
            'Cuối tuần đi đường sỏi, đi làm đường nhựa, phân vân giữa gravel và road' => 'hd-road-gravel',
        ] as $input => $code) {
            $this->assertSame($code, $search->preview($input)[0]['ma_nguon'] ?? null, $input);
        }
        $set = new BenchmarkSet;
        foreach (['R001', 'R005', 'R018', 'R024', 'R037'] as $id) {
            $case = collect($set->retrieval)->firstWhere('id', $id);
            $this->assertSame([$case['code']], array_column($search->preview($case['question']), 'ma_nguon'), $id);
        }
    }
}
