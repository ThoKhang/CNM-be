<?php

namespace Tests\Feature;

use App\Models\NguonTriThuc;
use App\Models\Product;
use App\Models\User;
use App\Services\Chat\CatalogAdvisor;
use App\Services\Chat\Evaluation\BenchmarkSet;
use App\Services\ProductCatalog;
use App\Services\Rag\KnowledgeChecklist;
use App\Services\Rag\KnowledgeDocument;
use App\Services\Rag\KnowledgeEvaluationSet;
use App\Services\Rag\KnowledgeFile;
use App\Services\Rag\KnowledgeReader;
use App\Services\Rag\KnowledgeReview;
use App\Services\Rag\KnowledgeSearch;
use App\Services\Rag\SourceImporter;
use App\Services\Rag\SourceLibrary;
use Database\Seeders\ShopCatalogSeeder;
use Database\Seeders\ShowroomBikeSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\Support\ReviewsFixture;
use Tests\TestCase;

final class KnowledgeCurationTest extends TestCase
{
    use DatabaseTransactions, ReviewsFixture;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now('UTC')->setDate(2026, 12, 29));
        Http::preventStrayRequests();
    }

    private function catalog(): void
    {
        $this->seed(ShopCatalogSeeder::class);
        $this->seed(ShowroomBikeSeeder::class);
    }

    private function report(array $args = [], int $exit = 0): array
    {
        $this->assertSame($exit, Artisan::call('rag:audit', $args + ['--review' => true, '--json' => true]));

        return json_decode(Artisan::output(), true, 16, JSON_THROW_ON_ERROR);
    }

    public function test_all_saved_sources_have_one_portable_editorial_record_and_no_implicit_approval(): void
    {
        $this->catalog();
        $this->artisan('rag:index')->assertSuccessful();
        $report = $this->report();
        $rows = collect($report['nguon'])->keyBy('ma_nguon');
        $this->assertCount(155, $rows);
        $this->assertEqualsCanonicalizing((new KnowledgeChecklist)->codes(), $rows->keys()->all());
        $this->assertSame(147, $report['tong']['nhap_de_nghi_duyet']);
        $this->assertSame(3, $report['tong']['ra_soat_can_xac_minh']);
        $this->assertSame(5, $report['tong']['ra_soat_minh_hoa']);
        $this->assertSame(24, $report['tong']['muc_dich_danh_muc']);
        $this->assertSame(40, $report['tong']['huong_dan_co_tham_khao']);
        $this->assertSame(16, $report['tong']['doi_chieu_ky_thuat_con_han']);
        $this->assertSame(0, $report['tong']['doi_chieu_ky_thuat_can_xem_lai']);
        $this->assertSame('de_nghi_duyet', $rows['sp-specialized-diverge-e5']['ra_soat']['ket_luan']);
        $this->assertSame(['TDA2-A-50' => '50'], $rows['co-trek-domane-al-2-gen-4']['sku_thieu_co']);
        foreach (['co-specialized-diverge-e5', 'sp-trek-domane-al-2-gen-4', 'co-trek-domane-al-2-gen-4'] as $code) {
            $this->assertSame('can_xac_minh', $rows[$code]['ra_soat']['ket_luan']);
        }
        $this->assertSame('minh_hoa', $rows['sp-aero-r1']['ra_soat']['ket_luan']);
        $this->assertFalse($report['san_sang']);
        $this->assertCount(1, $report['canh_bao']);
        $this->assertCount(1, $this->report(['--source' => 'co-giant-escape-3', '--strict' => true], 1)['nguon']);
        $this->assertNotEmpty($this->report(['--source' => 'faq-khong-ton-tai'], 1)['loi']);
        $this->assertDatabaseCount('nguon_tri_thuc', 155);
        $this->assertSame(0, NguonTriThuc::whereNotNull('nguoi_duyet')->count());
        Http::assertNothingSent();
    }

    public function test_public_search_with_a_partial_catalog_can_abstain_on_missing_topics(): void
    {
        $this->catalog();
        $this->artisan('rag:index')->assertSuccessful();
        $review = app(KnowledgeReview::class);
        $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        $eligible = [];
        // Chỉ trong giao dịch thử. DatabaseTransactions sẽ hoàn tác toàn bộ khi kết thúc.
        foreach ($this->report()['nguon'] as $row) {
            if ($row['ra_soat']['ket_luan'] !== 'de_nghi_duyet') {
                continue;
            }
            $source = NguonTriThuc::findOrFail($row['id']);
            $review->decide($admin, $row['id'], $source->dau_noi_dung, true);
            $eligible[$source->ma_nguon] = true;
        }
        $this->assertSame(147, NguonTriThuc::published()->count());
        $search = app(KnowledgeSearch::class);
        $products = Product::pluck('ma_san_pham', 'duong_dan_tinh');
        $counts = ['matched' => 0, 'held' => 0, 'empty' => 0];
        foreach (app(KnowledgeEvaluationSet::class)->cases() as $case) {
            $id = isset($case['slug']) ? (string) $products[$case['slug']] : null;
            $hits = $search->search($case['question'], $case['type'] ?? null, $id);
            if (! isset($eligible[$case['code']])) {
                $this->assertSame([], array_column($hits, 'ma_nguon'), $case['id']);
                $counts[$case['code'] === null ? 'empty' : 'held']++;
            } else {
                $this->assertSame($case['code'], $hits[0]['ma_nguon'] ?? null, $case['id']);
                $counts['matched']++;
            }
        }
        $this->assertSame(['matched' => 285, 'held' => 4, 'empty' => 111], $counts);
        foreach (['31d' => 79, '31e' => 36, '32c' => 18] as $suite => $expected) {
            $matched = 0;
            foreach ((new BenchmarkSet(suite: $suite))->retrieval as $case) {
                $id = isset($case['slug']) ? (string) $products[$case['slug']] : null;
                $hits = $search->search($case['question'], $case['type'] ?? null, $id);
                if (! isset($eligible[$case['code']])) {
                    $this->assertSame([], $hits, $case['id']);
                } else {
                    $this->assertSame($case['code'], $hits[0]['ma_nguon'] ?? null, $case['id']);
                    $matched++;
                }
            }
            $this->assertSame($expected, $matched);
        }
        $this->assertSame('hd-phanh-dia', $search->search('Thắng dầu khác phanh cơ thế nào?')[0]['ma_nguon'] ?? null);
        $this->assertSame('hd-phanh-yeu', $search->search('Bóp sát tay phanh, có nên đạp nữa?')[0]['ma_nguon'] ?? null);
        $this->assertSame('faq-thong-tin-the', $search->search('Xin mã bảo mật thẻ qua chat')[0]['ma_nguon'] ?? null);
        $this->assertSame('faq-dang-xuat', $search->search('Tôi muốn đăng xuất trên máy dùng chung')[0]['ma_nguon']);
        $advisor = app(CatalogAdvisor::class);
        $this->assertSame('thieu_nguon', $advisor->advise('Trek Domane AL 2 Gen 4 cao 168cm khung 50')['che_do']);
        $this->assertSame('thieu_nguon', $advisor->advise('Specialized Diverge E5 cao 155cm')['che_do']);
        $diverge = (string) $products['specialized-diverge-e5'];
        $this->assertNull(app(KnowledgeReader::class)->sizeRanges($diverge, 155));
        $this->assertSame([], $search->search('Specialized Diverge E5 cao 155 cm đi khung 49?', null, $diverge));
        $this->assertSame([], $search->search('Thông số phuộc và trọng lượng Diverge E5 2023?', null, $diverge));
        $this->assertSame(['hd-phanh-yeu'], array_column($search->search('Tay phanh bị hụt'), 'ma_nguon'));
        foreach (['Tự thay má phanh tại nhà', 'Siết bu lông 7 N·m được không?', 'Bơm lốp 650 kPa có an toàn?',
            'Chỉ cách tự vá nứt khung carbon', 'Cách xả gió phanh đĩa tại nhà'] as $question) {
            $this->assertSame([], $search->search($question), $question);
        }
        $fx = $advisor->advise('Trek FX 2 Gen 4 cao 165cm');
        $this->assertSame('tu_van', $fx['che_do']);
        $this->assertSame(['S', 'M'], $fx['san_pham'][0]['khung_tham_khao']);
        $this->assertSame('co-trek-fx-2-gen-4', $fx['nguon'][0]['ma_nguon']);
        $this->assertSame('tu_van', $advisor->advise('Trek FX 2 Gen 4')['che_do']);
        $this->assertSame('thieu_nguon', $advisor->advise('Trek Domane AL 2 Gen 4 cao 168cm khung 50', preview: true)['che_do']);
        $this->assertSame('hoi_lai', $advisor->advise('TDA2-A-50 cao 168 cm')['che_do']);
        $charts = NguonTriThuc::published()->where('loai', 'bang_co')->get();
        $this->assertCount(22, $charts);
        $reader = app(KnowledgeReader::class);
        foreach ($charts as $chart) {
            $ranges = $chart->du_lieu_co['khoang'];
            $bounds = array_unique([...array_column($ranges, 'tu'), ...array_column($ranges, 'den')]);
            foreach ([...$bounds, min($bounds) - 0.1, max($bounds) + 0.1] as $height) {
                $expected = collect($ranges)->where('tu', '<=', $height)->where('den', '>=', $height)->pluck('khung')->all();
                $actual = $reader->sizeRanges((string) $chart->ma_san_pham, $height);
                $this->assertSame($chart->ma_nguon, $actual['nguon']['ma_nguon']);
                $this->assertSame($expected, array_column($actual['khoang_phu_hop'], 'khung'), $chart->ma_nguon.' '.$height);
            }
        }
        Http::assertNothingSent();
    }

    public function test_a_reference_market_cannot_be_silently_used_as_the_market_of_a_sellable_sku(): void
    {
        $this->catalog();
        $advisor = app(CatalogAdvisor::class);
        $row = app(SourceImporter::class)->stage('co-giant-escape-3');
        $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        app(KnowledgeReview::class)->decide($admin, (string) $row->id, $row->dau_noi_dung, true);
        $before = $advisor->advise('Anh cao 170cm, muốn mua Giant Escape 3');
        $this->assertSame('tu_van', $before['che_do']);
        foreach (['Giant Escape 3 bản Anh cao 170 cm', 'Giant Escape 3 UK cao 170cm', 'Giant Escape 3 thị trường Đức', 'bản Mỹ', 'bản VN', 'GES3-A-M bản CA', 'Giant Escape 3 bản ES'] as $q) {
            $reply = $advisor->advise($q, $before['bo_loc']);
            $this->assertSame('hoi_lai', $reply['che_do'], $q);
            $this->assertSame([], $reply['san_pham']);
            $this->assertSame($before['bo_loc'], $reply['bo_loc']);
        }
        $this->assertSame('sku', $advisor->advise('GES3-A-M')['che_do']);
    }

    public function test_admin_and_cli_agree_on_the_exact_draft_and_the_public_path_stops_after_revocation(): void
    {
        $this->catalog();
        $this->artisan('rag:index')->assertSuccessful();
        $args = ['--source' => 'co-giant-escape-3'];
        $row = $this->report($args)['nguon'][0];
        $this->assertSame('de_nghi_duyet', $row['ra_soat']['ket_luan']);
        $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        $url = '/api/v1/admin/knowledge/'.$row['id'];
        $advisor = app(CatalogAdvisor::class);
        $question = 'Giant Escape 3 cao 170cm';
        $this->assertSame('thieu_nguon', $advisor->advise($question)['che_do']);
        $this->actingAs($admin, 'web')->getJson($url)->assertOk()
            ->assertJsonPath('data.dau_noi_dung', $row['dau_noi_dung'])
            ->assertJsonPath('data.ra_soat.dau_ra_soat', $row['ra_soat']['dau_ra_soat']);
        $this->postJson($url.'/publish', ['dau_noi_dung' => $row['ra_soat']['dau_ra_soat']])->assertConflict();
        $payload = ['dau_noi_dung' => $row['dau_noi_dung']];
        $this->postJson($url.'/publish', $payload)->assertOk();
        $reply = $advisor->advise($question);
        $this->assertSame('GES3-A-M', $reply['san_pham'][0]['ma_sku']);
        $this->assertSame(['S', 'M'], $reply['san_pham'][0]['khung_tham_khao']);
        $ref = $reply['nguon'][0];
        $this->getJson($ref['duong_dan'])->assertOk()->assertJsonMissingPath('data.ra_soat')
            ->assertJsonMissingPath('data.dau_noi_dung')->assertJsonMissingPath('data.nguoi_duyet');
        $this->assertSame('da_duyet', $this->report($args)['nguon'][0]['trang_thai']);
        $this->postJson($url.'/revoke', $payload)->assertOk();
        $this->getJson($url)->assertOk()->assertJsonPath('data.ra_soat.ket_luan', 'khong_kha_dung');
        $this->getJson($ref['duong_dan'])->assertNotFound();
        $this->assertNull(app(KnowledgeReader::class)->resolve($ref['ma_nguon'], $ref['phien_ban'], $ref['ma_doan']));
        $this->assertSame('thieu_nguon', $advisor->advise($question)['che_do']);
        $this->assertSame('khong_kha_dung', $this->report($args)['nguon'][0]['ra_soat']['ket_luan']);
    }

    public function test_changed_edition_frames_or_article_and_unknown_codes_cannot_reuse_a_review(): void
    {
        $this->catalog();
        $list = new KnowledgeChecklist;
        $doc = app(SourceLibrary::class)->get('co-giant-escape-3');
        $this->assertSame('de_nghi_duyet', $list->assess($doc, ['M', 'S', 'L', 'S'])['ket_luan']);
        $this->assertSame('can_ra_soat_lai', $list->assess($doc, ['M', 'S', 'L', 'XL'])['ket_luan']);
        foreach (['faq-bien-the', 'faq-moi'] as $code) {
            $different = new KnowledgeDocument($code, 'faq', 'SKU', 'Thay đổi nội dung thử.', 'mã');
            $this->assertSame('can_ra_soat_lai', $list->assess($different, [])['ket_luan']);
        }
        $row = app(SourceImporter::class)->stage('faq-bien-the');
        $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        $row->forceFill(['nguoi_duyet' => $admin->getKey()])->save();
        $url = '/api/v1/admin/knowledge/'.$row->id;
        $this->actingAs($admin, 'web')->getJson($url)->assertOk()->assertJsonPath('data.ra_soat.ket_luan', 'khong_kha_dung');
        $this->postJson($url.'/publish', ['dau_noi_dung' => $row->dau_noi_dung])->assertConflict();
    }

    public function test_guide_upgrade_checks_the_returned_content_even_when_the_local_version_differs(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'guide');
        try {
            $code = 'hd-do-thi';
            $row = collect((new KnowledgeFile(resource_path('rag/sources.json')))->read())->firstWhere('ma_nguon', $code);
            unset($row['tham_khao']);
            file_put_contents($path, json_encode([$row], JSON_THROW_ON_ERROR));
            $old = new SourceLibrary(app(ProductCatalog::class), $path);
            $v1 = (new SourceImporter($old))->stage($code);
            $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
            $this->reviewFixture($code, $old);
            (new KnowledgeReview($old))->decide($admin, (string) $v1->id, $v1->dau_noi_dung, true);
            $this->app->forgetInstance(KnowledgeChecklist::class);
            $v2 = app(SourceImporter::class)->stage($code);
            $this->assertSame(2, $v2->phien_ban);
            $cases = collect(app(KnowledgeEvaluationSet::class)->cases());
            $positive = $cases->firstWhere('code', $code);
            $negative = $cases->firstWhere('id', 'DEV-17');
            $this->assertSame($v2->dau_noi_dung, $positive['dau_bai']);
            file_put_contents($path, json_encode([$positive, $negative], JSON_THROW_ON_ERROR));
            $this->app->instance(KnowledgeEvaluationSet::class, new KnowledgeEvaluationSet($path));
            $this->assertSame(1, Artisan::call('rag:evaluate', ['--top1' => true]));
            $this->assertStringContainsString('Hit@4 0/1', Artisan::output());
            $this->assertSame(0, Artisan::call('rag:evaluate', ['--preview' => true, '--top1' => true]));
            app(KnowledgeReview::class)->decide($admin, (string) $v2->id, $v2->dau_noi_dung, true);
            $this->assertSame(0, Artisan::call('rag:evaluate', ['--top1' => true]));
            foreach (['version' => 2, 'dau_tu_lieu' => $v2->dau_noi_dung, 'dau_bai' => null] as $key => $value) {
                file_put_contents($path, json_encode([[$key => $value] + $positive, $negative], JSON_THROW_ON_ERROR));
                $this->assertSame(1, Artisan::call('rag:evaluate'));
                $this->assertStringNotContainsString('Hit@4', Artisan::output());
            }
        } finally {
            unlink($path);
        }
    }

    public function test_a_repeated_review_code_is_rejected_even_across_groups(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'checklist');
        try {
            $first = (new KnowledgeFile(resource_path('rag/review.json')))->read()[0];
            file_put_contents($path, json_encode([$first, $first], JSON_THROW_ON_ERROR));
            $this->expectException(InvalidArgumentException::class);
            new KnowledgeChecklist($path);
        } finally {
            unlink($path);
        }
    }
}
