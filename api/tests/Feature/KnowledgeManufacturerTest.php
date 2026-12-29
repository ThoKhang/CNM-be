<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Services\ProductCatalog;
use App\Services\Rag\KnowledgeEvaluationSet;
use App\Services\Rag\KnowledgeFile;
use App\Services\Rag\KnowledgeReader;
use App\Services\Rag\KnowledgeReview;
use App\Services\Rag\KnowledgeSearch;
use App\Services\Rag\SourceImporter;
use App\Services\Rag\SourceLibrary;
use App\Services\Rag\SourceReferences;
use Database\Seeders\ShopCatalogSeeder;
use Database\Seeders\ShowroomBikeSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class KnowledgeManufacturerTest extends TestCase
{
    use DatabaseTransactions;

    private const BIKE = 'sp-giant-escape-3';

    private const CHART = 'co-giant-escape-3';

    private Product $bike;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        // Cố định ngày đối chiếu để các ca chạy lại sau hạn vẫn kiểm đúng bản tư liệu này.
        $this->travelTo(now('UTC')->setDate(2026, 12, 29));
        $this->seed(ShopCatalogSeeder::class);
        $this->bike = Product::where('duong_dan_tinh', 'giant-escape-3')->sole();
    }

    public function test_bundled_profiles_and_charts_match_the_catalogue_and_stay_private(): void
    {
        $this->seed(ShowroomBikeSeeder::class);
        $this->artisan('rag:index --dry-run')->assertSuccessful();
        $this->assertDatabaseCount('nguon_tri_thuc', 0);
        $this->artisan('rag:index')->assertSuccessful();
        $this->artisan('rag:index --catalog')->assertSuccessful();
        $this->assertDatabaseCount('nguon_tri_thuc', 155);
        $this->assertSame(0, Artisan::call('rag:audit', ['--json' => true]));
        $audit = json_decode(Artisan::output(), true, 16, JSON_THROW_ON_ERROR);
        $this->assertFalse($audit['san_sang']);
        foreach (['ban_nhap' => 155, 'da_doi_chieu' => 36, 'cho_doi_chieu' => 0, 'minh_hoa' => 5,
            'faq' => 50, 'huong_dan' => 40, 'huong_dan_co_tham_khao' => 40,
            'bang_co_da_doi_chieu' => 24, 'thieu_bang_co' => 0, 'bang_co_thieu_khung' => 1,
            'loi' => 0, 'canh_bao' => 1, 'cong_khai_hop_le' => 0] as $field => $expected) {
            $this->assertSame($expected, $audit['tong'][$field], $field);
        }
        $this->artisan('rag:audit --strict')->assertFailed();
        $rows = collect($audit['nguon'])->keyBy('ma_nguon');
        foreach ($rows as $code => $row) {
            if (! str_starts_with($code, 'co-')) {
                continue;
            }
            $product = $rows['sp-'.substr($code, 3)];
            $frames = $product['khung_dang_ban'];
            if ($code === 'co-trek-domane-al-2-gen-4') {
                $this->assertContains('50', $frames);
                $this->assertStringContainsString('(50)', $audit['canh_bao'][0]);
                $frames = array_values(array_diff($frames, ['50']));
            }
            $this->assertEqualsCanonicalizing($frames, array_column($row['khoang_cm'], 'khung'));
            foreach (['url', 'thi_truong', 'nam_mau', 'ma_hang'] as $key) {
                $this->assertSame($product['tai_lieu'][$key] ?? null, $row['tai_lieu'][$key] ?? null);
            }
        }
        $this->assertSame('5301359', $rows['sp-trek-domane-al-2-gen-4']['tai_lieu']['ma_hang']);
        $this->assertArrayNotHasKey('nam_mau', $rows['sp-trek-domane-al-2-gen-4']['tai_lieu']);
        $this->assertArrayNotHasKey('tai_lieu', $rows['sp-aero-r1']);
        $this->assertSame('https://resources.specialized.com/image/sizeChartAllez', $rows['co-specialized-allez-sport']['tai_lieu']['url_bo_sung']);
        $this->assertSame(0, Artisan::call('rag:evaluate', ['--preview' => true, '--top1' => true]));
        $output = Artisan::output();
        $this->assertStringContainsString('Đúng hạng 1 289/289 · Hit@4 289/289 · Trả rỗng đúng 111/111', $output);
        foreach (['Thông số đúng ở hạng 1 · 64/64', 'Tập cỡ khung đúng ở hạng 1 · 52/52', 'Cỡ được hỏi đúng ở hạng 1 · 17/17'] as $score) {
            $this->assertStringContainsString($score, $output);
        }
        $this->artisan('rag:evaluate')->assertFailed();
        Http::assertNothingSent();
    }

    public function test_a_pinned_edition_on_an_upgraded_database_matches_but_a_different_stamp_fails(): void
    {
        $empty = tempnam(sys_get_temp_dir(), 'refs');
        try {
            file_put_contents($empty, '[]');
            $old = new SourceImporter(new SourceLibrary(app(ProductCatalog::class), references: new SourceReferences($empty)));
            $draft = $old->stage(self::BIKE);
            $this->assertSame(1, $draft->phien_ban);
            $this->artisan('rag:index')->assertSuccessful();
            $this->assertSame(2, app(SourceImporter::class)->stage(self::BIKE)->phien_ban);
            $this->assertSame('cho_doi_chieu', $draft->refresh()->metadata['xac_minh']);
            $this->assertSame(0, Artisan::call('rag:evaluate', ['--preview' => true]));
            $this->assertStringContainsString('→ '.self::BIKE.'@2', Artisan::output());
            $cases = (new KnowledgeFile(resource_path('rag/development.json')))->read();
            $positive = collect($cases)->firstWhere('code', self::BIKE);
            $negative = collect($cases)->firstWhere('id', 'DEV-17');
            $positive['dau_tu_lieu'] = str_repeat('0', 64);
            file_put_contents($empty, json_encode([$positive, $negative], JSON_THROW_ON_ERROR));
            $this->app->instance(KnowledgeEvaluationSet::class, new KnowledgeEvaluationSet($empty));
            $this->assertSame(1, Artisan::call('rag:evaluate', ['--preview' => true]));
            $this->assertStringContainsString('Hit@4 0/1', Artisan::output());
        } finally {
            unlink($empty);
        }
    }

    public function test_height_boundaries_use_only_the_named_bike_and_only_after_review(): void
    {
        $id = (string) $this->bike->getKey();
        $chart = app(SourceImporter::class)->stage(self::CHART);
        $this->assertSame('US', $chart->metadata['tai_lieu']['thi_truong']);
        $this->assertSame(2024, $chart->metadata['tai_lieu']['nam_mau']);
        $search = app(KnowledgeSearch::class);
        $question = '1m65 nên mua khung gì?';
        $this->assertSame([], $search->search($question, 'bang_co', $id));
        $this->assertSame('S', $search->preview($question, 'bang_co', $id)[0]['khoang_phu_hop'][0]['khung']);
        $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        $review = app(KnowledgeReview::class);
        $review->decide($admin, (string) $chart->id, $chart->dau_noi_dung, true);
        $this->assertSame([], $search->search($question, 'bang_co'));
        $this->assertSame([], $search->search($question, 'bang_co', (string) Product::where('duong_dan_tinh', 'giant-contend-3')->value('ma_san_pham')));
        foreach (['159,5 cm' => [], '160 cm' => ['S'], '1m70' => ['S', 'M'], '170.5 cm' => ['M'],
            '1,80 m' => ['M', 'L'], '1.90 m' => ['L'], '191 cm' => []] as $height => $frames) {
            $hit = $search->search("Tôi cao $height nên chọn khung gì?", null, $id);
            $this->assertCount(1, $hit);
            $this->assertSame($frames, array_column($hit[0]['khoang_phu_hop'], 'khung'), $height);
            $this->assertSame(self::CHART, $hit[0]['ma_nguon']);
            $this->assertArrayNotHasKey('dau_tu_lieu', $hit[0]['metadata']);
        }
        $this->assertSame('S', $search->search('Giant Escape 3 cao 1m65 chọn cỡ nào?', null, $id)[0]['khoang_phu_hop'][0]['khung']);
        $this->assertSame('S', $search->search('Cao 1m65 chọn khung nào cho Escape 3 bản US 2024?', null, $id)[0]['khoang_phu_hop'][0]['khung']);
        foreach (['Cao 1m7 hay 1m65', 'Cao 1m65 và 1m75', 'Cao -165 cm', 'Chiều dài khung 165 cm', 'Giá 165 cm', 'Cao 1650 cm',
            'Giant Contend 3 cao 1m65 chọn khung gì?', 'Cao 1m70 chọn cỡ nào cho Giant Stance?',
            'Cao 1m70 đi Escape 3 bản VN 2024 chọn khung nào?', 'Cao 1m70 đi Escape 3 đời 2025 chọn khung nào?'] as $q) {
            $this->assertSame([], $search->search($q, 'bang_co', $id), $q);
        }
        $review->decide($admin, (string) $chart->id, $chart->dau_noi_dung, false);
        $this->assertSame([], $search->search($question, 'bang_co', $id));
        $this->assertSame([], $search->preview($question, 'bang_co', $id));
    }

    public function test_live_wheel_change_or_expiry_blocks_both_profile_and_chart(): void
    {
        $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        foreach ([self::BIKE, self::CHART] as $code) {
            $source = app(SourceImporter::class)->stage($code);
            app(KnowledgeReview::class)->decide($admin, (string) $source->id, $source->dau_noi_dung, true);
        }
        $reader = app(KnowledgeReader::class);
        $id = (string) $this->bike->getKey();
        $this->assertNotNull($reader->published(self::BIKE, 1));
        $this->assertNotNull($reader->sizeRanges($id, 170));
        // Để MySQL ghi thời điểm như seeder, tránh dùng ngày đang cố định riêng cho tài liệu hãng.
        $variants = $this->bike->variants()->toBase();
        $variants->update(['kich_thuoc_banh' => '29']);
        $this->assertNull($reader->published(self::BIKE, 1));
        $this->assertNull($reader->sizeRanges($id, 170));
        $variants->update(['kich_thuoc_banh' => '700C']);
        $this->assertNotNull($reader->sizeRanges($id, 170));
        $this->travelTo(now('UTC')->setDate(2027, 6, 28)->startOfDay());
        $this->assertNull($reader->published(self::BIKE, 1));
        $this->assertNull($reader->sizeRanges($id, 170));
        $this->artisan('rag:index --source='.self::CHART)->assertFailed();
    }

    public function test_changed_or_untrusted_manufacturer_facts_do_not_enter_another_draft(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'editions');
        try {
            $refs = (new SourceReferences)->entries();
            $bike = $refs[self::BIKE];
            $chart = $refs[self::CHART];
            $specs = $bike['thong_so_hang'];
            $this->app->instance(SourceLibrary::class, new SourceLibrary(app(ProductCatalog::class), references: new SourceReferences($path)));
            file_put_contents($path, json_encode([$bike, $chart], JSON_THROW_ON_ERROR));
            $this->artisan('rag:index --source='.self::BIKE)->assertSuccessful();
            $this->artisan('rag:index --source='.self::CHART)->assertSuccessful();
            foreach ([
                ['thong_so_hang' => ['Lốp' => 'Lốp khác'] + $specs],
                ['thong_so_hang' => ['Giá' => '1'] + $specs],
                ['thong_so_hang' => ['Khung' => 'https://example.test'] + $specs],
                ['thong_so_hang' => ['Khung' => "Nhôm\nGhi chú"] + $specs],
                ['thong_so_hang' => null],
                ['url' => 'https://www.giant-bicycles.com/us/escape-2-2024'],
                ['nam_mau' => 2025], ['thi_truong' => 'GB'],
            ] as $change) {
                file_put_contents($path, json_encode([array_replace($bike, $change), $chart], JSON_THROW_ON_ERROR));
                $this->artisan('rag:index --source='.self::BIKE)->assertFailed();
                $this->artisan('rag:index --source='.self::CHART)->assertFailed();
            }
            file_put_contents($path, json_encode([$chart], JSON_THROW_ON_ERROR));
            $this->artisan('rag:index --source='.self::CHART)->assertFailed();
            $this->assertDatabaseCount('nguon_tri_thuc', 2);
        } finally {
            unlink($path);
        }
    }
}
