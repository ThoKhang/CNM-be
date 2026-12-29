<?php

namespace Tests\Feature;

use App\Models\DoanTriThuc;
use App\Models\NguonTriThuc;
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
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ReviewsFixture;
use Tests\TestCase;

final class KnowledgeIntegrityTest extends TestCase
{
    use DatabaseTransactions, ReviewsFixture;

    private const FAQ = [
        'ma_nguon' => 'faq-thu', 'tieu_de' => 'Chọn xe nào?',
        'tu_khoa' => 'xe đạp', 'noi_dung' => 'Thử xe trên đường nhựa.',
    ];

    private string $path;

    private string $references;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->path = tempnam(sys_get_temp_dir(), 'sources');
        $this->references = tempnam(sys_get_temp_dir(), 'refs');
        file_put_contents($this->references, '[]');
        $this->write([self::FAQ]);
        $this->app->instance(SourceLibrary::class, new SourceLibrary(
            app(ProductCatalog::class), $this->path, new SourceReferences($this->references)
        ));
        $this->admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
    }

    protected function tearDown(): void
    {
        foreach ([$this->path, $this->references] as $file) {
            unlink($file);
        }
        parent::tearDown();
    }

    private function write(array $entries): void
    {
        file_put_contents($this->path, json_encode($entries, JSON_THROW_ON_ERROR));
    }

    private function publish(string $code = 'faq-thu'): NguonTriThuc
    {
        $draft = app(SourceImporter::class)->stage($code);

        $this->reviewFixture($code);

        return app(KnowledgeReview::class)->decide($this->admin, (string) $draft->id, $draft->dau_noi_dung, true);
    }

    public function test_revocation_between_reading_the_source_and_its_chunks_blocks_the_citation(): void
    {
        $source = $this->publish();
        $id = (string) $source->chunks->sole()->id;
        DoanTriThuc::retrieved(function ($chunk) use ($source) {
            if ($chunk->nguon_id === $source->id) {
                DB::table('nguon_tri_thuc')->where('id', $source->id)->update(['dang_dung' => false, 'cong_khai' => false]);
            }
        });
        $result = app(KnowledgeReader::class)->resolve('faq-thu', 1, $id);
        $this->assertFalse($source->refresh()->dang_dung);
        $this->assertNull($result);
    }

    public function test_search_cannot_return_an_article_withdrawn_while_checking_the_final_chunks(): void
    {
        $source = $this->publish();
        $read = 0;
        DoanTriThuc::retrieved(function ($chunk) use ($source, &$read) {
            if ($chunk->nguon_id === $source->id && ++$read === 2) {
                DB::table('nguon_tri_thuc')->where('id', $source->id)->update(['dang_dung' => false, 'cong_khai' => false]);
            }
        });
        $hits = app(KnowledgeSearch::class)->search('đường nhựa');
        $this->assertFalse($source->refresh()->dang_dung);
        $this->assertSame([], $hits);
    }

    public function test_expiry_during_approval_does_not_retire_the_current_version(): void
    {
        $first = $this->publish();
        $this->write([self::FAQ + ['het_hieu_luc' => now('UTC')->addMinute()->toDateTimeString()]]);
        $next = app(SourceImporter::class)->stage('faq-thu');
        $this->reviewFixture('faq-thu');
        DoanTriThuc::retrieved(function ($chunk) use ($next) {
            if ($chunk->nguon_id === $next->id) {
                $this->travel(2)->minutes();
            }
        });
        $this->actingAs($this->admin)->postJson('/api/v1/admin/knowledge/'.$next->id.'/publish', [
            'dau_noi_dung' => $next->dau_noi_dung,
        ])->assertConflict();
        $this->assertTrue($first->refresh()->dang_dung);
        $this->assertNull($next->refresh()->ngay_duyet);
        $this->getJson($first->duong_dan)->assertOk();
    }

    public function test_preview_disallows_stale_editorial_drafts_but_live_articles_keep_their_approved_revision(): void
    {
        $first = $this->publish();
        $this->write([array_replace(self::FAQ, ['noi_dung' => 'Thử xe trên đường sỏi.'])]);
        $draft = app(SourceImporter::class)->stage('faq-thu');
        $search = app(KnowledgeSearch::class);
        $this->assertSame(2, $search->preview('đường sỏi')[0]['phien_ban']);
        $this->write([array_replace(self::FAQ, ['noi_dung' => 'Tập trên đường bằng.'])]);
        $this->assertSame([], $search->preview('đường sỏi'));
        $this->assertSame(1, $search->search('đường nhựa')[0]['phien_ban']);
        $this->getJson($first->duong_dan)->assertOk();
        $this->getJson($draft->duong_dan)->assertNotFound();
        $this->write([]);
        $this->assertSame([], $search->preview('đường sỏi'));
        $this->assertSame(1, $search->search('đường nhựa')[0]['phien_ban']);
    }

    public function test_duplicate_high_ranked_chunks_do_not_crowd_out_other_relevant_sources(): void
    {
        $paragraph = trim(str_repeat('Lốp gravel trên đường sỏi ', 32)).'.';
        $this->write([
            ['ma_nguon' => 'hd-lop', 'tieu_de' => 'Lốp gravel', 'tu_khoa' => 'gravel', 'noi_dung' => str_repeat($paragraph."\n", 10)],
            ['ma_nguon' => 'hd-banh', 'tieu_de' => 'Kiểm tra bánh', 'tu_khoa' => 'chuyến đi', 'noi_dung' => 'Kiểm tra bánh xe gravel trước khi đi.'],
        ]);
        $first = $this->publish('hd-lop');
        $this->assertCount(10, $first->chunks);
        $this->publish('hd-banh');
        $hits = app(KnowledgeSearch::class)->search('gravel');
        $this->assertSame(['hd-lop', 'hd-banh'], array_column($hits, 'ma_nguon'));
    }

    public static function duplicates(): iterable
    {
        yield 'same key' => ['[{"ma_nguon":"faq-a","tieu_de":"Xe","tu_khoa":"xe","noi_dung":"A","noi_dung":"B"}]', false];
        yield 'escaped key' => ['[{"ma_nguon":"faq-a","tieu_de":"Xe","tu_khoa":"xe","noi_dung":"A","noi_\u0064ung":"B"}]', false];
        yield 'chart row' => ['[{"ma_nguon":"co-a","khoang":[{"khung":"S","tu":150,"tu":166,"den":170}]}]', false];
        yield 'reference' => ['[{"ma_nguon":"sp-a","url":"link-a","url":"link-b"}]', true];
    }

    #[DataProvider('duplicates')]
    public function test_ambiguous_json_is_rejected_before_any_write(string $data, bool $reference): void
    {
        file_put_contents($reference ? $this->references : $this->path, $data);
        $library = app(SourceLibrary::class);
        $this->expectException(InvalidArgumentException::class);
        $reference ? $library->referenceCodes() : $library->codes();
    }

    public function test_file_checks_distinguish_objects_and_do_not_reuse_stale_bytes(): void
    {
        $file = new KnowledgeFile($this->path);
        $a = [['key' => '"quoted":"}{"', 'inner' => ['key' => 'A\\B']], ['key' => 'x']];
        $this->write($a);
        $this->assertSame($a, $file->read());
        $this->assertSame($a, $file->read());
        $a[1]['key'] = 'y';
        $this->write($a);
        $this->assertSame($a, $file->read());
        foreach (['[', '{"0":"wrong shape"}', '[]'.str_repeat(' ', 1024 * 1024)] as $bad) {
            file_put_contents($this->path, $bad);
            try {
                $file->read();
                $this->fail('Tệp lỗi không được phép trả kết quả cũ.');
            } catch (InvalidArgumentException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
        $this->write($a);
        $this->assertSame($a, $file->read());
    }

    public function test_evaluation_does_not_pass_missing_or_conflicting_answers_as_correct_abstentions(): void
    {
        $this->publish();
        $this->app->instance(KnowledgeEvaluationSet::class, new KnowledgeEvaluationSet($this->references));
        $positive = ['id' => 'C1', 'question' => 'đường nhựa', 'code' => 'faq-thu', 'version' => 1];
        $negative = ['id' => 'C2', 'question' => 'chính sách đổi trả', 'code' => null, 'version' => null];
        foreach ([
            [], [$negative], [$positive], [$positive, $positive, $negative],
            [$positive, array_diff_key($negative, ['code' => true])],
            [$positive, array_replace($negative, ['type' => 'bang_co'])],
            [$positive, array_replace($negative, ['version' => 1])],
            [$positive, array_replace($negative, ['question' => '  '])],
            [array_replace($positive, ['slug' => 'giant-escape-3']), $negative],
        ] as $cases) {
            file_put_contents($this->references, json_encode($cases, JSON_THROW_ON_ERROR));
            $this->assertSame(1, Artisan::call('rag:evaluate'));
            $this->assertStringNotContainsString('Hit@4', Artisan::output());
        }
        file_put_contents($this->references, json_encode([$positive, $negative], JSON_THROW_ON_ERROR));
        $this->assertSame(0, Artisan::call('rag:evaluate'));
        $this->assertStringContainsString('Hit@4 1/1', Artisan::output());
    }

    public function test_an_expired_source_during_a_read_is_not_reported_as_ready(): void
    {
        $alreadyLive = NguonTriThuc::published()->count();
        $this->write([self::FAQ + ['het_hieu_luc' => now('UTC')->addMinute()->toDateTimeString()]]);
        $source = $this->publish();
        DoanTriThuc::retrieved(function ($chunk) use ($source) {
            if ($chunk->nguon_id === $source->id) {
                $this->travel(2)->minutes();
            }
        });
        $this->assertSame(1, Artisan::call('rag:audit', ['--json' => true, '--strict' => true]));
        $report = json_decode(Artisan::output(), true, 16, JSON_THROW_ON_ERROR);
        $this->assertSame($alreadyLive, $report['tong']['cong_khai_hop_le']);
        $row = collect($report['nguon'])->sole('ma_nguon', $source->ma_nguon);
        $this->assertNull($row['phien_ban_cong_khai']);
        $this->assertFalse($report['san_sang']);
        $this->getJson($source->duong_dan)->assertNotFound();
    }

    public function test_a_hidden_brand_or_last_variant_invalidates_both_direct_and_ranked_reads(): void
    {
        $this->seed(ShopCatalogSeeder::class);
        $source = $this->publish('sp-giant-escape-3');
        $product = Product::findOrFail($source->ma_san_pham);
        $search = app(KnowledgeSearch::class);
        $reader = app(KnowledgeReader::class);
        $query = fn () => $search->search('đi học', 'san_pham', (string) $product->getKey());
        $this->assertNotEmpty($query());
        $product->brand()->update(['trang_thai_hien_thi' => false]);
        $this->assertNull($reader->published($source->ma_nguon, 1));
        $this->assertSame([], $query());
        $product->brand()->update(['trang_thai_hien_thi' => true]);
        $this->assertNotEmpty($query());
        $product->variants()->update(['trang_thai_ban' => false]);
        $this->assertNull($reader->published($source->ma_nguon, 1));
        $this->assertSame([], $query());
    }
}
