<?php

namespace Tests\Integration;

use App\Models\NguonTriThuc;
use App\Models\User;
use App\Services\Rag\EmbeddingBatch;
use App\Services\Rag\EmbeddingStore;
use App\Services\Rag\KnowledgeChecklist;
use App\Services\Rag\KnowledgeReview;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\Support\ShoppingTestCase;

/** Mô phỏng nhiều ngày trên bộ dữ liệu 3.2C. Chạy riêng bằng Compose MySQL thử. */
final class EmbeddingCatalogBatchTest extends ShoppingTestCase
{
    public function test_all_scopes_eventually_finish_without_duplicate_requests_or_unapproved_documents(): void
    {
        config(['rag.enabled' => true, 'rag.gemini_key' => 'mock-only', 'rag.embedding_rpd' => 50, 'rag.embedding_rpm' => 15]);
        Http::fake(['*' => Http::response(['embedding' => ['values' => [1, ...array_fill(0, 1535, 0)]]])]);
        $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        $this->artisan('rag:index')->assertSuccessful();
        $approved = (new KnowledgeChecklist)->recommendedCodes();
        foreach (NguonTriThuc::all() as $source) {
            if (in_array($source->ma_nguon, $approved, true)) {
                app(KnowledgeReview::class)->decide($admin, (string) $source->id, $source->dau_noi_dung, true);
            }
        }

        $batch = app(EmbeddingBatch::class);
        $seen = [];
        $blocked = $batches = 0;
        Sleep::fake();
        try {
            for ($i = 0; $i < 19; $i++) {
                $result = $batch->run('all', '10', true);
                foreach ($result['results'] as $step) {
                    $this->assertTrue($step['saved']);
                    $key = $step['code'].'-'.$step['part'];
                    $this->assertArrayNotHasKey($key, $seen);
                    $seen[$key] = true;
                }
                if ($result['status'] === 'up_to_date') {
                    break;
                }
                if ($result['status'] === 'blocked') {
                    $blocked++;
                    $this->assertSame('daily', $result['budget']['blocked_by']);
                    $this->travel($result['budget']['wait_seconds'])->seconds();
                } else {
                    $this->assertSame('batch_done', $result['status']);
                    $batches++;
                    $this->travel(60)->seconds();
                }
            }
            $this->assertSame(2, $blocked);
            $this->assertSame(14, $batches);
            $this->assertCount(137, $seen);
            $this->assertSame('up_to_date', $batch->run('all', '10', true)['status']);
            Http::assertSentCount(137);
            $this->assertSame(137, app(EmbeddingStore::class)->status()['san_sang']);
            $this->assertSame(18, NguonTriThuc::whereNull('ngay_duyet')->count());
        } finally {
            Sleep::fake(false);
        }
    }
}
