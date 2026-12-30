<?php

namespace Tests\Feature;

use App\Models\DoanTriThuc;
use App\Models\EmbeddingTriThuc;
use App\Models\NguonTriThuc;
use App\Models\Product;
use App\Models\User;
use App\Services\Rag\EmbeddingException;
use App\Services\Rag\EmbeddingStore;
use App\Services\Rag\KnowledgeChecklist;
use App\Services\Rag\KnowledgeReview;
use App\Services\Rag\KnowledgeSearch;
use App\Services\Rag\SourceImporter;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Support\ShoppingTestCase;

final class EmbeddingStoreTest extends ShoppingTestCase
{
    private const URL = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-embedding-2:embedContent';

    private User $admin;

    private EmbeddingStore $store;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        config(['rag.enabled' => true, 'rag.gemini_key' => 'fake-gemini-credential']);
        $this->store = app(EmbeddingStore::class);
    }

    private function publish(string $code = 'hd-phanh-yeu'): DoanTriThuc
    {
        $source = app(SourceImporter::class)->stage($code);
        $this->decision($source, true);

        return $source->chunks()->sole();
    }

    private function decision(NguonTriThuc $source, bool $publish): void
    {
        app(KnowledgeReview::class)->decide($this->admin, (string) $source->id, $source->dau_noi_dung, $publish);
    }

    private function response(int $first = 1): array
    {
        return ['embedding' => ['values' => [$first, ...array_fill(0, 1535, 0)]]];
    }

    public function test_disabled_api_and_status_command_never_send_text_or_write_anything(): void
    {
        Http::fake();
        $chunk = $this->publish();
        app(SourceImporter::class)->stage('faq-chat-khach');
        config(['rag.enabled' => false]);
        $this->assertSame(0, Artisan::call('rag:embeddings', ['--json' => true]));
        $status = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
        $this->assertFalse($status['bat_api']);
        $this->assertSame(1, $status['nguon_hop_le']);
        $this->assertSame(1, $status['chua_tao']);
        $this->assertSame(0, $status['san_sang']);
        $this->assertStringNotContainsString('fake-gemini-credential', Artisan::output());
        $this->expectException(EmbeddingException::class);
        try {
            $this->store->index($chunk->id);
        } finally {
            Http::assertNothingSent();
            $this->assertDatabaseCount('embedding_tri_thuc', 0);
        }
    }

    public function test_every_approved_document_can_be_embedded_without_modifying_the_local_index_or_publishing_drafts(): void
    {
        config(['rag.embedding_rpm' => 150, 'rag.embedding_rpd' => 150]);
        Http::fake([self::URL => Http::response($this->response())]);
        $this->artisan('rag:index')->assertSuccessful();
        $approved = (new KnowledgeChecklist)->recommendedCodes();
        foreach (NguonTriThuc::all() as $source) {
            if (in_array($source->ma_nguon, $approved, true)) {
                $this->decision($source, true);
            }
        }
        $before = DB::table('doan_tri_thuc')->orderBy('id')->get()->all();
        $this->assertSame(137, $this->store->status()['chua_tao']);
        Http::assertNothingSent();
        foreach (DoanTriThuc::with('source')->get() as $chunk) {
            $public = in_array($chunk->source->ma_nguon, $approved, true);
            $this->assertSame($public, $this->store->index($chunk->id), $chunk->source->ma_nguon);
        }
        Http::assertSentCount(137);
        $this->assertDatabaseCount('embedding_tri_thuc', 137);
        $this->assertSame(137, $this->store->status()['san_sang']);
        $this->assertSame(18, NguonTriThuc::whereNull('ngay_duyet')->count());
        $this->assertEquals($before, DB::table('doan_tri_thuc')->orderBy('id')->get()->all());
        $this->artisan('rag:audit --released')->assertSuccessful();
        $this->assertSame('hd-phanh-yeu', app(KnowledgeSearch::class)->search('Tay phanh bị hụt')[0]['ma_nguon']);
        Http::assertSentCount(137);
    }

    public function test_repeated_indexing_is_idempotent_and_keeps_providers_isolated(): void
    {
        $chunk = $this->publish();
        Http::fake([
            self::URL => Http::response($this->response()),
            'https://api.openai.com/v1/embeddings' => Http::response([
                'model' => 'text-embedding-3-small',
                'data' => [['index' => 0, 'embedding' => $this->response(2)['embedding']['values']]],
            ]),
        ]);
        $this->assertTrue($this->store->index($chunk->id));
        $this->assertFalse($this->store->index($chunk->id));
        $this->assertSame(1.0, $this->store->read($chunk->id)[0]);
        $row = $chunk->embeddings()->sole();
        $this->assertTrue($row->chunk->is($chunk));
        $this->assertFalse(isset($row->toArray()['vec']));
        $this->assertFalse(isset($row->toArray()['dau_noi_dung']));
        $this->assertNull($row->ma_luot);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request['content']['parts'][0]['text']
            === 'title: '.$chunk->source->tieu_de.' | text: '.$chunk->noi_dung);

        config(['rag.embed_provider' => 'openai', 'rag.key' => 'fake-openai']);
        $other = app(EmbeddingStore::class);
        $this->assertNull($other->read($chunk->id));
        $this->assertSame(1, $other->status()['chua_tao']);
        $this->assertTrue($other->index($chunk->id));
        $this->assertSame(2.0, $other->read($chunk->id)[0]);
        $this->assertSame(1.0, $this->store->read($chunk->id)[0]);
        $this->assertDatabaseCount('embedding_tri_thuc', 2);
        $this->getJson($chunk->source->duong_dan)->assertOk()->assertJsonMissingPath('data.vec')
            ->assertJsonMissingPath('data.embeddings');
        Http::assertSentCount(2);
    }

    public function test_failure_keeps_no_raw_error_or_partial_vector_and_manual_retry_can_repair_it(): void
    {
        $chunk = $this->publish();
        Http::fake([self::URL => Http::sequence()->push('private-response', 429)->push($this->response())]);
        try {
            $this->store->index($chunk->id);
            $this->fail('Phải báo lỗi hết hạn mức.');
        } catch (EmbeddingException $e) {
            $this->assertSame(429, $e->getCode());
        }
        $this->assertNull($this->store->read($chunk->id));
        $this->assertSame(1, $this->store->status()['loi']);
        $failed = EmbeddingTriThuc::sole();
        $this->assertNull($failed->vec);
        $this->assertNull($failed->ma_luot);
        $this->assertStringNotContainsString('private-response', json_encode($failed->getAttributes()));
        $this->travel(60)->seconds();
        $this->assertTrue($this->store->index($chunk->id));
        $this->assertSame($failed->id, EmbeddingTriThuc::sole()->id);
        $this->assertSame(1, $this->store->status()['san_sang']);
        Http::assertSentCount(2);
    }

    public function test_stale_response_cannot_overwrite_a_new_claim_and_an_active_claim_prevents_another_request(): void
    {
        $chunk = $this->publish();
        $level = DB::transactionLevel();
        $attempt = 0;
        Http::fake(function () use ($chunk, $level, &$attempt) {
            $this->assertSame($level, DB::transactionLevel());
            if (++$attempt === 1) {
                $this->assertSame(1, $this->store->status()['dang_xu_ly']);
                $this->assertFalse($this->store->index($chunk->id));
                $this->travel(120)->seconds();
                $this->assertSame(1, $this->store->status()['can_tao_lai']);
                $this->assertTrue($this->store->index($chunk->id));

                return Http::response($this->response(1));
            }

            return Http::response($this->response(2));
        });
        $this->assertFalse($this->store->index($chunk->id));
        $this->assertSame(2.0, $this->store->read($chunk->id)[0]);
        $this->assertDatabaseCount('embedding_tri_thuc', 1);
        Http::assertSentCount(2);
    }

    public function test_revocation_during_http_discards_the_result_and_blocks_reindexing(): void
    {
        $chunk = $this->publish();
        Http::fake(function () use ($chunk) {
            $this->decision($chunk->source, false);

            return Http::response($this->response());
        });
        $this->assertFalse($this->store->index($chunk->id));
        $this->assertDatabaseCount('embedding_tri_thuc', 0);
        $this->assertNull($this->store->read($chunk->id));
        $this->assertFalse($this->store->index($chunk->id));
        Http::assertSentCount(1);
    }

    public function test_old_vectors_are_unusable_after_expiry_or_catalog_and_chunk_changes(): void
    {
        Http::fake([self::URL => Http::response($this->response())]);
        $technical = $this->publish();
        $product = $this->publish('sp-giant-escape-3');
        $ordinary = $this->publish('hd-gravel');
        foreach ([$technical, $product, $ordinary] as $chunk) {
            $this->assertTrue($this->store->index($chunk->id));
        }
        Product::findOrFail($product->source->ma_san_pham)->brand()->update(['trang_thai_hien_thi' => false]);
        $ordinary->forceFill(['noi_dung' => 'Không còn khớp nội dung đã duyệt.'])->save();
        $this->travelTo(Carbon::parse('2027-03-29 00:00:00 UTC'));
        foreach ([$technical, $product, $ordinary] as $chunk) {
            $this->assertNull($this->store->read($chunk->id));
            $this->assertFalse($this->store->index($chunk->id));
        }
        $this->assertSame(0, $this->store->status()['doan_hop_le']);
        Http::assertSentCount(3);
    }

    public function test_corrupt_or_stale_vectors_are_excluded_until_repaired(): void
    {
        $chunk = $this->publish();
        Http::fake([self::URL => Http::response($this->response())]);
        $this->assertTrue($this->store->index($chunk->id));
        foreach ([['vec' => array_fill(0, 1536, 0)], ['vec' => array_fill(0, 1536, '1')],
            ['dau_noi_dung' => str_repeat('0', 64)]] as $change) {
            EmbeddingTriThuc::sole()->forceFill($change)->save();
            $this->assertNull($this->store->read($chunk->id));
            $this->assertSame(1, $this->store->status()['can_tao_lai']);
            $this->assertTrue($this->store->index($chunk->id));
            $this->assertSame(1.0, $this->store->read($chunk->id)[0]);
        }
        Http::assertSentCount(4);
    }

    public function test_identical_text_on_a_new_approval_cannot_reopen_an_old_vector(): void
    {
        Http::fake([self::URL => Http::response($this->response())]);
        $first = $this->publish('hd-gravel');
        $this->assertTrue($this->store->index($first->id));
        $this->decision($first->source, false);
        $next = app(SourceImporter::class)->stage('hd-gravel', redraft: true);
        $this->decision($next, true);
        $second = $next->chunks()->sole();
        $this->assertSame($first->noi_dung, $second->noi_dung);
        $this->assertNotSame($first->id, $second->id);
        $this->assertNull($this->store->read($first->id));
        $this->assertNull($this->store->read($second->id));
        $this->assertSame(1, $this->store->status()['chua_tao']);
        $this->assertTrue($this->store->index($second->id));
        $this->assertSame(1, $this->store->status()['san_sang']);
        Http::assertSentCount(2);
    }

    public function test_mysql_rejects_invalid_combinations_and_orphans_and_cascades_only_from_the_chunk(): void
    {
        $chunk = $this->publish();
        Http::fake([self::URL => Http::response($this->response())]);
        $this->store->index($chunk->id);
        $row = EmbeddingTriThuc::sole();
        $attributes = $row->getAttributes();
        unset($attributes['id']);
        foreach ([
            [[], 1062], [['doan_tri_thuc_id' => $chunk->id + 1000], 1452],
            [['so_chieu' => 768], 3819], [['mo_hinh' => 'second', 'vec' => '[0,1]'], 3819],
            [['mo_hinh' => 'second', 'vec' => null], 3819], [['mo_hinh' => 'second', 'trang_thai' => 'loi'], 3819],
            [['mo_hinh' => 'second', 'trang_thai' => 'dang_xu_ly', 'vec' => null], 3819],
        ] as [$override, $code]) {
            try {
                DB::table('embedding_tri_thuc')->insert($override + $attributes);
                $this->fail('MySQL phải từ chối bản ghi không hợp lệ.');
            } catch (QueryException $e) {
                $this->assertSame($code, $e->errorInfo[1]);
            }
        }
        $chunk->delete();
        $this->assertDatabaseCount('embedding_tri_thuc', 0);
        $this->assertDatabaseHas('nguon_tri_thuc', ['id' => $chunk->nguon_id]);
    }
}
