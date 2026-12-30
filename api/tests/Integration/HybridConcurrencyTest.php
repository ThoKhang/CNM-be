<?php

namespace Tests\Integration;

use App\Models\NguonTriThuc;
use App\Models\User;
use App\Services\Rag\EmbeddingBudget;
use App\Services\Rag\EmbeddingStore;
use App\Services\Rag\GenerationBudget;
use App\Services\Rag\KnowledgeReview;
use App\Services\Rag\SourceImporter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\Process;
use Tests\Support\CartDatabaseTestCase;

final class HybridConcurrencyTest extends CartDatabaseTestCase
{
    public function test_shared_budget_and_local_fallback_under_concurrent_waves(): void
    {
        $this->assertFalse(DB::table('han_muc_embedding')->where('nha_cung_cap', 'gemini')->exists());
        $this->assertFalse(DB::table('han_muc_embedding')->where('nha_cung_cap', 'gemini:answer')->exists());
        $this->assertFalse(NguonTriThuc::where('ma_nguon', 'hd-gravel')->exists());
        $this->travelTo(Carbon::parse('2026-12-29 12:00:00 UTC'));
        config(['rag.enabled' => true, 'rag.gemini_key' => 'mock-only', 'rag.embedding_rpm' => 30, 'rag.embedding_rpd' => 4]);
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response(['embedding' => ['values' => [1, ...array_fill(0, 1535, 0)]]])]);
        $admin = User::factory()->create(['vai_tro' => 'admin']);
        $source = null;
        try {
            $source = app(SourceImporter::class)->stage('hd-gravel');
            app(KnowledgeReview::class)->decide($admin, (string) $source->id, $source->dau_noi_dung, true);
            $this->assertTrue(app(EmbeddingStore::class)->index($source->chunks()->sole()->id));
            $budget = app(EmbeddingBudget::class);
            $this->assertSame(1, $budget->status()['used_day']);
            $quota = $this->wave('quota');
            $this->assertSame(3, array_sum(array_column($quota, 'calls')));
            $this->assertSame(3, count(array_filter($quota, fn ($r) => $r['method'] === 'hybrid')));
            $this->assertSame(3, count(array_filter($quota, fn ($r) => $r['reason'] === 'han_muc_noi_bo' && $r['method'] === 'local')));
            $this->assertSame(4, $budget->status()['used_day']);
            $this->assertSame('daily', $budget->status()['blocked_by']);

            config(['rag.embedding_rpd' => 100]);
            $generation = $this->wave('generation');
            $this->assertSame(6, array_sum(array_column($generation, 'calls')));
            $this->assertSame(2, array_sum(array_column($generation, 'generations')));
            $this->assertSame(2, count(array_filter($generation, fn ($r) => $r['method'] === 'gemini')));
            $this->assertSame(4, count(array_filter($generation, fn ($r) => $r['method'] === 'quote' && $r['reason'] === 'daily')));
            $this->assertSame(2, app(GenerationBudget::class)->status()['used_day']);
            $this->assertSame(10, $budget->status()['used_day']);

            $outage = $this->wave('outage');
            $this->assertSame(6, array_sum(array_column($outage, 'calls')));
            $this->assertSame(['local'], array_values(array_unique(array_column($outage, 'method'))));
            $this->assertSame('gemini_429', $outage[0]['reason']);
            $this->assertSame(16, $budget->status()['used_day']);
            $this->assertSame(1, $budget->status()['consecutive_failures']);
            $this->assertSame('cooldown', $budget->status()['blocked_by']);
            $this->assertSame(120, $budget->status()['wait_seconds']);
            $this->assertFalse($budget->status()['paused']);
        } finally {
            if ($source) {
                $source->chunks()->delete();
                $source->delete();
            }
            $admin->delete();
            DB::table('han_muc_embedding')->whereIn('nha_cung_cap', ['gemini', 'gemini:answer'])->delete();
        }
    }

    private function wave(string $scenario): array
    {
        $group = bin2hex(random_bytes(16));
        $processes = $answers = [];
        try {
            foreach (range(0, 5) as $index) {
                $worker = new Process([PHP_BINARY, base_path('tests/Support/hybrid-worker.php'), $group, (string) $index, $scenario], timeout: 22);
                $worker->start();
                $processes[] = $worker;
            }
            foreach ($processes as $worker) {
                $this->assertSame(0, $worker->wait(), $worker->getErrorOutput().$worker->getOutput());
                $answer = json_decode($worker->getOutput(), true, flags: JSON_THROW_ON_ERROR);
                $this->assertSame('select', $answer['action'], json_encode($answer));
                $this->assertSame('hd-gravel', $answer['source']);
                $this->assertLessThanOrEqual(1, $answer['calls']);
                $answers[] = $answer;
            }
        } finally {
            foreach ($processes as $worker) {
                $worker->stop(1);
            }
            foreach (glob(sys_get_temp_dir().'/rag-'.$group.'-*') as $file) {
                unlink($file);
            }
        }

        return $answers;
    }
}
