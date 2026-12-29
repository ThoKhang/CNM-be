<?php

namespace Tests\Feature;

use App\Models\NguonTriThuc;
use App\Models\Product;
use App\Models\User;
use App\Services\ProductCatalog;
use App\Services\Rag\KnowledgeReader;
use App\Services\Rag\KnowledgeReview;
use App\Services\Rag\SourceImporter;
use App\Services\Rag\SourceLibrary;
use App\Services\Rag\SourceReferences;
use Database\Seeders\ShopCatalogSeeder;
use Database\Seeders\ShowroomBikeSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\Support\ReviewsFixture;
use Tests\TestCase;

final class KnowledgeMetadataTest extends TestCase
{
    use DatabaseTransactions, ReviewsFixture;

    private const CODE = 'sp-giant-contend-3';

    private string $references;

    private string $articles;

    private SourceLibrary $library;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->references = tempnam(sys_get_temp_dir(), 'refs');
        $this->write([]);
        // Dựng lại bộ 2.1A để kiểm thử nâng cấp từ 55 nguồn chưa có bảng cỡ và hồ sơ hãng.
        $this->articles = tempnam(sys_get_temp_dir(), 'articles');
        $articles = json_decode(file_get_contents(resource_path('rag/sources.json')), true, 12, JSON_THROW_ON_ERROR);
        $original = [
            'faq-gio-hang', 'faq-gia-thay-doi', 'faq-huy-don', 'faq-theo-doi-don',
            'faq-thanh-toan', 'faq-hoan-tien', 'faq-dia-chi', 'faq-danh-gia',
            'hd-do-thi', 'hd-dia-hinh', 'hd-duong-truong', 'hd-gravel', 'hd-khung', 'hd-phu-kien',
        ];
        file_put_contents($this->articles, json_encode(array_values(array_filter($articles,
            fn ($item) => in_array($item['ma_nguon'], $original, true))), JSON_THROW_ON_ERROR));
        $this->library = new SourceLibrary(app(ProductCatalog::class), $this->articles, new SourceReferences($this->references));
        $this->app->instance(SourceLibrary::class, $this->library);
    }

    protected function tearDown(): void
    {
        if (isset($this->references)) {
            unlink($this->references);
        }
        if (isset($this->articles)) {
            unlink($this->articles);
        }
        parent::tearDown();
    }

    private function write(array $entries): void
    {
        file_put_contents($this->references, json_encode($entries, JSON_THROW_ON_ERROR));
    }

    private function reference(): array
    {
        return [
            'ma_nguon' => self::CODE,
            'url' => 'https://www.giant-bicycles.com/test/catalog-fixture',
            'nam_mau' => 2024, 'thi_truong' => 'VN', 'ngay_xac_minh' => '2024-01-01',
            'dau_tu_lieu' => $this->library->get(self::CODE, forEvidence: true)->metadata['dau_tu_lieu'],
        ];
    }

    private function audit(int $exit): array
    {
        $this->assertSame($exit, Artisan::call('rag:audit', ['--json' => true]));

        return json_decode(Artisan::output(), true, 16, JSON_THROW_ON_ERROR);
    }

    public function test_all_55_sources_are_auditable_without_publishing_or_sending_data(): void
    {
        $this->seed(ShopCatalogSeeder::class);
        $this->seed(ShowroomBikeSeeder::class);
        $this->assertSame(55, $this->audit(1)['tong']['dau_vao']);
        $this->artisan('rag:index --dry-run')->assertSuccessful();
        $this->assertDatabaseCount('nguon_tri_thuc', 0);
        $this->artisan('rag:index')->assertSuccessful();
        $this->artisan('rag:index --catalog')->assertSuccessful();
        $this->assertDatabaseCount('nguon_tri_thuc', 55);
        $result = $this->audit(0)['tong'];
        $this->assertSame(36, $result['cho_doi_chieu']);
        $this->assertSame(24, $result['thieu_bang_co']);
        $this->assertSame(5, $result['minh_hoa']);
        $this->assertSame(0, $result['da_doi_chieu']);
        $this->assertSame(0, $result['cong_khai_hop_le']);
        foreach (['aero-r1', 'ridge-x3', 'terra-g2', 'city-s1', 'di-hoc-01'] as $slug) {
            $source = NguonTriThuc::where('ma_nguon', 'sp-'.$slug)->sole();
            $this->assertSame('minh_hoa', $source->metadata['nguon_goc']);
            $this->assertNull($source->metadata['tai_lieu']);
            $this->assertFalse($source->cong_khai);
            $this->assertSame(1, $source->phien_ban);
        }
        $this->assertSame('bien_soan', NguonTriThuc::where('ma_nguon', 'hd-do-thi')->sole()->metadata['nguon_goc']);
        $this->assertSame('cua_hang', NguonTriThuc::where('ma_nguon', 'faq-huy-don')->sole()->metadata['nguon_goc']);
        Http::assertNothingSent();
    }

    public function test_scheduled_catalog_sync_tracks_content_but_not_prices_or_stock_and_skips_hidden_products(): void
    {
        $this->seed(ShopCatalogSeeder::class);
        $events = collect(app(Schedule::class)->events())->filter(fn ($event) => str_contains($event->command, 'rag:index --catalog'));
        $this->assertSame('*/5 * * * *', $events->sole()->expression);
        $this->assertTrue($events->sole()->withoutOverlapping);
        $this->artisan('rag:index --catalog --dry-run')->assertSuccessful();
        $this->assertDatabaseCount('nguon_tri_thuc', 0);
        $this->artisan('rag:index --catalog')->assertSuccessful();
        $this->assertDatabaseCount('nguon_tri_thuc', 36);
        $product = Product::where('duong_dan_tinh', 'giant-contend-3')->sole();
        $one = NguonTriThuc::where('ma_nguon', self::CODE)->sole();
        $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        $this->reviewFixture(self::CODE);
        app(KnowledgeReview::class)->decide($admin, (string) $one->id, $one->dau_noi_dung, true);
        $product->variants()->update(['gia_ban' => 888888, 'so_luong_ton' => 0]);
        $product->update(['thong_so_ky_thuat' => (object) ((array) $product->thong_so_ky_thuat + ['nội bộ' => 'riêng'])]);
        $this->artisan('rag:index --catalog')->assertSuccessful();
        $this->assertDatabaseCount('nguon_tri_thuc', 36);
        $this->assertStringNotContainsString('888888', json_encode($one->metadata));
        $this->assertArrayNotHasKey('nội bộ', $one->metadata['thong_so']);
        $product->update(['mo_ta_chi_tiet' => 'Nội dung mô tả mới.']);
        $this->assertNull(app(KnowledgeReader::class)->published(self::CODE, 1));
        $this->artisan('rag:index --catalog')->assertSuccessful();
        $this->assertDatabaseCount('nguon_tri_thuc', 37);
        $two = NguonTriThuc::where('ma_nguon', self::CODE)->latest('phien_ban')->firstOrFail();
        $this->assertSame(2, $two->phien_ban);
        $this->assertFalse($two->dang_dung);
        $product->update(['trang_thai_ban' => false, 'mo_ta_chi_tiet' => 'Một nội dung mới.']);
        $this->artisan('rag:index --catalog')->assertSuccessful();
        $this->assertDatabaseCount('nguon_tri_thuc', 37);
        $this->artisan('rag:index --catalog --source=sp-giant-contend-3')->assertFailed();
        Http::assertNothingSent();
    }

    public function test_only_an_intact_unreviewed_legacy_draft_can_be_upgraded_in_place(): void
    {
        $importer = app(SourceImporter::class);
        $code = 'faq-huy-don';
        $doc = $this->library->get($code);
        $legacy = hash('sha256', json_encode([
            'split-v1', $code, 'faq', $doc->title, null, null, null, null, $doc->chunks,
        ], JSON_THROW_ON_ERROR));
        $one = $importer->stage($code);
        $one->forceFill(['metadata' => null, 'dau_noi_dung' => $legacy])->save();
        $same = $importer->stage($code);
        $this->assertSame($one->id, $same->id);
        $this->assertSame($doc->digest, $same->dau_noi_dung);
        $this->assertTrue($same->wasChanged('metadata'));
        $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        $this->actingAs($admin)->postJson('/api/v1/admin/knowledge/'.$one->id.'/publish',
            ['dau_noi_dung' => $legacy])->assertConflict();
        $one->refresh()->forceFill(['metadata' => null, 'dau_noi_dung' => $legacy, 'ngay_duyet' => now(),
            'nguoi_duyet' => $admin->getKey(), 'cong_khai' => true, 'dang_dung' => true])->save();
        $this->assertSame(2, $importer->stage($code)->phien_ban);
        $this->assertNull($one->refresh()->metadata);
        $this->getJson($one->duong_dan)->assertOk();
        $two = NguonTriThuc::where('ma_nguon', $code)->latest('phien_ban')->firstOrFail();
        $two->forceFill(['metadata' => null, 'dau_noi_dung' => $legacy])->save();
        $two->chunks()->update(['noi_dung' => 'Dữ liệu đã bị thay đổi.']);
        $this->assertSame(3, $importer->stage($code)->phien_ban);
    }

    public function test_edited_metadata_invalidates_review_and_public_citations(): void
    {
        $importer = app(SourceImporter::class);
        $source = $importer->stage('faq-huy-don');
        $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        $url = '/api/v1/admin/knowledge/'.$source->id;
        $this->actingAs($admin)->getJson($url)->assertOk()->assertJsonPath('data.metadata.nguon_goc', 'cua_hang');
        $payload = ['dau_noi_dung' => $source->dau_noi_dung];
        $this->postJson($url.'/publish', $payload)->assertOk();
        $this->getJson($source->duong_dan)->assertOk()->assertJsonMissingPath('data.metadata.tu_khoa');
        $source->forceFill(['metadata' => ['nguon_goc' => 'hang']])->save();
        $this->getJson($source->duong_dan)->assertNotFound();
        $two = $importer->stage('faq-huy-don');
        $this->assertSame(2, $two->phien_ban);
        $two->forceFill(['metadata' => []])->save();
        $this->postJson('/api/v1/admin/knowledge/'.$two->id.'/publish', $payload)->assertConflict();
    }

    public function test_reference_is_bound_to_product_content_and_changes_require_another_review(): void
    {
        $this->seed(ShopCatalogSeeder::class);
        $importer = app(SourceImporter::class);
        $draft = $importer->stage(self::CODE);
        $reference = $this->reference();
        $this->write([$reference]);
        $two = $importer->stage(self::CODE);
        $this->assertSame(2, $two->phien_ban);
        $this->assertNotSame($draft->dau_noi_dung, $two->dau_noi_dung);
        $this->assertSame($two->id, $importer->stage(self::CODE)->id);
        $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        $this->reviewFixture(self::CODE);
        app(KnowledgeReview::class)->decide($admin, (string) $two->id, $two->dau_noi_dung, true);
        $reader = app(KnowledgeReader::class);
        $hit = $reader->resolve(self::CODE, 2, (string) $two->chunks->sole()->id);
        $this->assertSame($reference['url'], $hit['metadata']['tai_lieu']['url']);
        $this->assertArrayNotHasKey('dau_tu_lieu', $hit['metadata']);
        $this->write([array_replace($reference, ['ngay_xac_minh' => '2024-03-12'])]);
        $this->assertNull($reader->published(self::CODE, 2));
        $this->assertSame(3, $importer->stage(self::CODE)->phien_ban);
        Product::where('duong_dan_tinh', 'giant-contend-3')->update(['mo_ta_chi_tiet' => 'Đổi cấu hình mẫu.']);
        $this->artisan('rag:index --source='.self::CODE)->assertFailed();
        $this->assertDatabaseCount('nguon_tri_thuc', 3);
        $report = $this->audit(1);
        $row = collect($report['nguon'])->firstWhere('ma_nguon', self::CODE);
        $this->assertNotSame($reference['dau_tu_lieu'], $row['dau_tu_lieu']);
        $this->assertSame('loi', $row['trang_thai']);
        Http::assertNothingSent();
    }

    public function test_bad_links_dates_repeated_entries_and_conflicting_references_are_rejected(): void
    {
        $this->seed(ShopCatalogSeeder::class);
        $ref = $this->reference();
        foreach ([
            ['url' => 'https://www.giant-bicycles.com.example.org/file'],
            ['url' => 'https://www.trekbikes.com/test/fixture'],
            ['url' => 'https://www.giant-bicycles.com/test?auth=abc'],
            ['url' => 'https://www.giant-bicycles.com/test/%2e%2e/'],
            ['url' => 'https://www.giant-bicycles.com/test%3Fauth'],
            ['url' => 'https://www.giant-bicycles.com/test%0A'],
            ['url' => 'https://www.giant-bicycles.com/%XX'],
            ['url' => 'http://www.giant-bicycles.com/test'],
            ['url' => 'https://user:pass@www.giant-bicycles.com/test'],
            ['ngay_xac_minh' => now()->addYear()->toDateString()],
            ['ngay_xac_minh' => '2025-02-29'],
            ['thi_truong' => 'vn'],
            ['dau_tu_lieu' => str_repeat('0', 64)],
            ['het_hieu_luc' => '2023-01-01 00:00:00'],
            ['het_hieu_luc' => '2024-01-02 00:00:00'],
            ['cong_khai' => true],
        ] as $change) {
            $this->write([array_replace($ref, $change)]);
            $this->artisan('rag:index --source='.self::CODE)->assertFailed();
        }
        $this->write([$ref, $ref]);
        $this->artisan('rag:index --source='.self::CODE)->assertFailed();
        $this->write([$ref, array_replace($ref, ['ma_nguon' => 'co-giant-contend-3', 'nam_mau' => 2025])]);
        $this->artisan('rag:index --source='.self::CODE)->assertFailed();
        $this->assertDatabaseCount('nguon_tri_thuc', 0);
        Http::assertNothingSent();
    }

    public function test_duplicate_normalized_article_titles_are_blocked_before_any_write(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'rag');
        try {
            file_put_contents($path, json_encode([
                ['ma_nguon' => 'faq-one', 'tieu_de' => 'Đi xe?'],
                ['ma_nguon' => 'faq-two', 'tieu_de' => 'DI XE'],
            ], JSON_THROW_ON_ERROR));
            $library = new SourceLibrary(app(ProductCatalog::class), $path);
            $this->expectException(InvalidArgumentException::class);
            $library->codes();
        } finally {
            unlink($path);
        }
    }

    public function test_expired_reference_is_immediately_removed_and_an_unrelated_entry_cannot_replace_it(): void
    {
        $this->seed(ShopCatalogSeeder::class);
        $this->write([$this->reference() + ['het_hieu_luc' => now('UTC')->addMinute()->toDateTimeString()]]);
        $source = app(SourceImporter::class)->stage(self::CODE);
        $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        $this->reviewFixture(self::CODE);
        app(KnowledgeReview::class)->decide($admin, (string) $source->id, $source->dau_noi_dung, true);
        $reader = app(KnowledgeReader::class);
        $this->assertNotNull($reader->published(self::CODE, 1));
        $this->travel(1)->minute();
        $this->assertNull($reader->published(self::CODE, 1));
        $this->artisan('rag:index --source='.self::CODE)->assertFailed();
        $this->write([array_replace($this->reference(), ['ma_nguon' => 'sp-missing'])]);
        $this->assertStringContainsString('sp-missing', implode(' ', $this->audit(1)['loi']));
        $this->assertDatabaseCount('nguon_tri_thuc', 1);
    }

    public function test_a_showroom_model_cannot_become_a_verified_brand_by_editing_the_reference_file(): void
    {
        $this->seed(ShowroomBikeSeeder::class);
        $doc = $this->library->get('sp-aero-r1');
        $this->write([[
            'ma_nguon' => $doc->code, 'url' => 'https://www.giant-bicycles.com/test/fixture',
            'dau_tu_lieu' => $doc->metadata['dau_tu_lieu'], 'nam_mau' => 2024, 'thi_truong' => 'VN',
            'ngay_xac_minh' => '2024-01-01',
        ]]);
        $this->artisan('rag:index --source=sp-aero-r1')->assertFailed();
        $this->assertDatabaseCount('nguon_tri_thuc', 0);
        $this->write([]);
        $this->artisan('rag:index --source=sp-aero-r1')->assertSuccessful();
        $this->assertSame('minh_hoa', NguonTriThuc::sole()->metadata['xac_minh']);
    }

    public function test_malformed_reference_list_fails_closed_and_never_replaces_an_existing_draft(): void
    {
        $this->seed(ShopCatalogSeeder::class);
        $draft = app(SourceImporter::class)->stage(self::CODE);
        foreach (['{}', 'null', '[', '[null]'] as $invalid) {
            file_put_contents($this->references, $invalid);
            $this->assertSame(1, $this->audit(1)['tong']['loi']);
            $this->artisan('rag:index --source='.self::CODE)->assertFailed();
        }
        $this->assertSame($draft->id, NguonTriThuc::sole()->id);
    }
}
