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
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Support\ReviewsFixture;
use Tests\TestCase;

final class KnowledgeReadinessTest extends TestCase
{
    use DatabaseTransactions, ReviewsFixture;

    private string $sources;

    private string $references;

    private SourceLibrary $library;

    private User $admin;

    private const FAQ = [
        'ma_nguon' => 'faq-thu', 'tieu_de' => 'Chọn xe nào?',
        'tu_khoa' => 'đường nhựa', 'noi_dung' => 'Chọn xe đường trường.',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->sources = tempnam(sys_get_temp_dir(), 'sources');
        $this->references = tempnam(sys_get_temp_dir(), 'references');
        file_put_contents($this->references, '[]');
        $this->write([self::FAQ]);
        $this->library = new SourceLibrary(app(ProductCatalog::class), $this->sources, new SourceReferences($this->references));
        $this->app->instance(SourceLibrary::class, $this->library);
        $this->admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
    }

    protected function tearDown(): void
    {
        foreach ([$this->sources, $this->references] as $file) {
            unlink($file);
        }

        parent::tearDown();
    }

    private function write(array $entries): void
    {
        file_put_contents($this->sources, json_encode($entries, JSON_THROW_ON_ERROR));
    }

    private function publish(string $code): NguonTriThuc
    {
        $source = app(SourceImporter::class)->stage($code);

        $this->reviewFixture($code);

        return app(KnowledgeReview::class)->decide($this->admin, (string) $source->id, $source->dau_noi_dung, true);
    }

    private function audit(int $exit, bool $strict = false): array
    {
        $result = Artisan::call('rag:audit', ['--json' => true] + ($strict ? ['--strict' => true] : []));
        $this->assertSame($exit, $result);

        return json_decode(Artisan::output(), true, 16, JSON_THROW_ON_ERROR);
    }

    private function chart(string $slug): string
    {
        $code = 'co-'.$slug;
        $this->write([['ma_nguon' => $code, 'khoang' => [
            ['khung' => 'S', 'tu' => 155, 'den' => 165],
            ['khung' => 'M', 'tu' => 165, 'den' => 175],
        ]]]);
        $stamp = $this->library->get($code, forEvidence: true)->metadata['dau_tu_lieu'];
        file_put_contents($this->references, json_encode([[
            'ma_nguon' => $code, 'dau_tu_lieu' => $stamp, 'nam_mau' => 2024,
            'thi_truong' => 'VN', 'ngay_xac_minh' => '2024-01-01',
            'url' => 'https://www.giant-bicycles.com/test/size-fixture',
        ]], JSON_THROW_ON_ERROR));

        return $code;
    }

    public function test_invalid_citation_identifiers_cannot_be_coerced_to_a_published_id(): void
    {
        $faq = $this->publish('faq-thu');
        $reader = app(KnowledgeReader::class);
        $id = (string) $faq->chunks->sole()->id;
        $this->assertNotNull($reader->resolve('faq-thu', 1, $id));
        foreach (['0'.$id, $id.'.0', $id.'e0', $id.' ', '+'.$id] as $wrong) {
            $this->assertNull($reader->resolve('faq-thu', 1, $wrong));
        }
        $this->assertNull($reader->published('faq-thu ', 1));
    }

    public function test_revoked_content_needs_an_explicit_new_draft_and_fresh_approval(): void
    {
        $first = $this->publish('faq-thu');
        app(KnowledgeReview::class)->decide($this->admin, (string) $first->id, $first->dau_noi_dung, false);
        $this->artisan('rag:index')->assertSuccessful();
        $this->assertDatabaseCount('nguon_tri_thuc', 1);
        $this->artisan('rag:index --redraft')->assertFailed();
        $this->artisan('rag:index --source=faq-thu --redraft --queue')->assertFailed();
        $this->artisan('rag:index --source=faq-thu --redraft')->assertSuccessful();
        $this->assertDatabaseCount('nguon_tri_thuc', 2);
        $this->artisan('rag:index --source=faq-thu --redraft')->assertFailed();
        $this->assertSame(0, NguonTriThuc::published()->count());
        $second = $this->publish('faq-thu');
        $this->assertSame(2, $second->phien_ban);
        $this->getJson($first->duong_dan)->assertNotFound();
        $this->getJson($second->duong_dan)->assertOk();
    }

    public function test_audit_distinguishes_synchronized_from_ready_and_detects_removed_live_content(): void
    {
        $this->artisan('rag:index')->assertSuccessful();
        $this->assertSame(0, $this->audit(0)['tong']['loi']);
        $this->assertSame(1, $this->audit(1, true)['tong']['ban_nhap']);
        $this->publish('faq-thu');
        $this->assertTrue($this->audit(0, true)['san_sang']);
        $this->write([array_replace(self::FAQ, ['noi_dung' => 'Chọn xe đạp mới.'])]);
        $this->artisan('rag:index')->assertSuccessful();
        $report = $this->audit(1, true);
        $this->assertSame(1, $report['tong']['cong_khai_hop_le']);
        $this->assertSame(1, $report['tong']['ban_nhap']);
        $this->assertFalse($report['san_sang']);
        $this->write([]);
        $empty = $this->audit(1, true);
        $this->assertFalse($empty['san_sang']);
        $this->assertSame(1, $empty['tong']['ngoai_danh_sach']);
        $this->assertSame(1, NguonTriThuc::published()->count());
    }

    public function test_category_display_names_and_unverified_charts_must_not_hide_missing_size_evidence(): void
    {
        $this->seed(ShopCatalogSeeder::class);
        DB::table('danh_muc')->where('duong_dan_tinh', 'duong-truong')->update(['ten_danh_muc' => 'Xe đua đường nhựa']);
        $this->write([['ma_nguon' => 'co-giant-contend-3', 'khoang' => [['khung' => 'S', 'tu' => 155, 'den' => 165]]]]);
        $this->artisan('rag:index')->assertSuccessful();
        $result = $this->audit(0);
        $this->assertSame(24, $result['tong']['thieu_bang_co']);
        $this->assertFalse($result['san_sang']);
        $this->assertSame(36, $result['tong']['cho_doi_chieu']);
        $this->assertSame(0, $result['tong']['bang_co_da_doi_chieu']);
        $this->chart('giant-contend-3');
        $this->artisan('rag:index')->assertSuccessful();
        $second = $this->audit(0);
        $this->assertSame(1, $second['tong']['bang_co_da_doi_chieu']);
        $this->assertSame(1, $second['tong']['bang_co_thieu_khung']);
        $this->assertSame(23, $second['tong']['thieu_bang_co']);
    }

    public function test_after_a_slug_change_the_current_chart_wins_and_the_previous_url_stays_inaccessible(): void
    {
        $this->seed(ShopCatalogSeeder::class);
        // Danh mục thử của ca này chỉ bán hai cỡ S và M như bảng giả lập.
        Product::where('duong_dan_tinh', 'giant-contend-3')->sole()
            ->variants()->where('kich_thuoc_khung', 'L')->toBase()->update(['trang_thai_ban' => false]);
        $old = $this->publish($this->chart('giant-contend-3'));
        $product = Product::findOrFail($old->ma_san_pham);
        $product->update(['duong_dan_tinh' => 'contend-3-new']);
        $description = $this->publish('sp-contend-3-new');
        $this->assertTrue($old->refresh()->dang_dung);
        $new = $this->publish($this->chart('contend-3-new'));
        $this->assertTrue($description->refresh()->dang_dung);
        $this->getJson($old->duong_dan)->assertNotFound();
        $this->getJson($new->duong_dan)->assertOk();
        $match = app(KnowledgeReader::class)->sizeRanges((string) $product->getKey(), 160);
        $this->assertSame($new->ma_nguon, $match['nguon']['ma_nguon'] ?? null);
        $this->assertFalse($old->refresh()->dang_dung);
        $product->update(['duong_dan_tinh' => 'giant-contend-3']);
        $this->chart('giant-contend-3');
        $this->getJson($old->duong_dan)->assertNotFound();
    }

    public function test_an_unrelated_broken_article_file_does_not_stop_product_synchronization(): void
    {
        $this->seed(ShopCatalogSeeder::class);
        file_put_contents($this->sources, '[');
        $this->artisan('rag:index --catalog')->assertFailed();
        $this->assertDatabaseCount('nguon_tri_thuc', 36);
        $this->assertSame(0, NguonTriThuc::published()->count());
    }

    public function test_long_product_slugs_are_indexed_without_truncation_or_collisions(): void
    {
        $this->seed(ShopCatalogSeeder::class);
        $prefix = str_repeat('a', 279);
        foreach (['giant-contend-3' => 'x', 'giant-escape-3' => 'y'] as $original => $suffix) {
            Product::where('duong_dan_tinh', $original)->update(['duong_dan_tinh' => $prefix.$suffix]);
        }
        $this->artisan('rag:index --catalog')->assertSuccessful();
        $this->assertDatabaseCount('nguon_tri_thuc', 36);
        foreach (['x', 'y'] as $suffix) {
            $slug = $prefix.$suffix;
            $source = NguonTriThuc::where('duong_dan', '/san-pham/'.$slug)->sole();
            $this->assertLessThanOrEqual(100, strlen($source->ma_nguon));
            $this->assertSame($slug, $source->metadata['slug']);
            $this->publish($source->ma_nguon);
            $this->getJson('/api/v1/chat/knowledge/'.$source->ma_nguon.'/1')->assertOk();
        }
        $this->assertSame(2, NguonTriThuc::published()->count());
        Http::assertNothingSent();
    }

    public function test_recognized_frame_scales_reject_inverted_height_ranges_even_when_rows_are_reordered(): void
    {
        $this->seed(ShopCatalogSeeder::class);
        $wrong = [
            ['khung' => 'M', 'tu' => 150, 'den' => 160],
            ['khung' => 'S', 'tu' => 160, 'den' => 170],
        ];
        foreach ([$wrong, array_reverse($wrong)] as $ranges) {
            $this->write([['ma_nguon' => 'co-giant-contend-3', 'khoang' => $ranges]]);
            $this->artisan('rag:index')->assertFailed();
            $this->assertDatabaseMissing('nguon_tri_thuc', ['ma_nguon' => 'co-giant-contend-3']);
        }
        $this->write([['ma_nguon' => 'co-giant-contend-3', 'khoang' => [
            ['khung' => 'M', 'tu' => 165, 'den' => 175],
            ['khung' => 'S', 'tu' => 155, 'den' => 168],
        ]]]);
        $this->artisan('rag:index')->assertSuccessful();
    }

    public function test_retired_history_does_not_block_a_new_approved_article(): void
    {
        $old = $this->publish('faq-thu');
        $this->write([array_replace(self::FAQ, ['ma_nguon' => 'faq-moi'])]);
        $this->publish('faq-moi');
        $this->assertFalse($this->audit(1, true)['san_sang']);
        app(KnowledgeReview::class)->decide($this->admin, (string) $old->id, $old->dau_noi_dung, false);
        $result = $this->audit(0, true);
        $this->assertSame(1, $result['tong']['ngoai_danh_sach']);
        $this->assertTrue($result['san_sang']);
    }

    public function test_a_fully_verified_fixture_is_ready_until_its_product_changes(): void
    {
        $this->seed(ShopCatalogSeeder::class);
        $slug = 'giant-contend-3';
        Product::where('duong_dan_tinh', '!=', $slug)->update(['trang_thai_ban' => false]);
        $product = Product::where('duong_dan_tinh', $slug)->sole();
        $this->write([['ma_nguon' => 'co-'.$slug, 'khoang' => [
            ['khung' => 'S', 'tu' => 155, 'den' => 165],
            ['khung' => 'M', 'tu' => 165, 'den' => 175],
            ['khung' => 'L', 'tu' => 175, 'den' => 185],
        ]]]);
        $refs = [];
        foreach (['sp-'.$slug, 'co-'.$slug] as $code) {
            $refs[] = [
                'ma_nguon' => $code, 'dau_tu_lieu' => $this->library->get($code)->metadata['dau_tu_lieu'],
                'nam_mau' => 2024, 'thi_truong' => 'VN', 'ngay_xac_minh' => '2024-01-01',
                'url' => 'https://www.giant-bicycles.com/test/fixture',
            ];
        }
        file_put_contents($this->references, json_encode($refs, JSON_THROW_ON_ERROR));
        $this->publish('sp-'.$slug);
        $this->publish('co-'.$slug);
        $this->assertTrue($this->audit(0, true)['san_sang']);
        $product->variants()->update(['so_luong_ton' => 0]);
        $this->assertTrue($this->audit(0, true)['san_sang']);
        $product->update(['mo_ta_chi_tiet' => 'Khung mới.']);
        $this->assertFalse($this->audit(1, true)['san_sang']);
        $this->assertNull(app(KnowledgeReader::class)->sizeRanges((string) $product->getKey(), 160));
        Http::assertNothingSent();
    }
}
