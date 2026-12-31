<?php

namespace Tests\Benchmark;

use App\Models\NguonTriThuc;
use App\Models\PhienChat;
use App\Models\User;
use App\Services\Rag\KnowledgeChecklist;
use App\Services\Rag\KnowledgeReview;
use App\Services\Rag\SourceImporter;
use Database\Seeders\ShopCatalogSeeder;
use Database\Seeders\ShowroomBikeSeeder;
use Illuminate\Support\Facades\Http;
use Tests\Support\CartDatabaseTestCase;
use Tests\Support\DungDuLieuThanhToan;

/** Chỉ tạo tài khoản và đơn giả trong MySQL tạm của phiên đo 8D. */
final class ChatWebFixtureTest extends CartDatabaseTestCase
{
    use DungDuLieuThanhToan;

    public function test_prepare_disposable_browser_catalog(): void
    {
        if (getenv('CHAT_WEB_FIXTURE') !== '8d') {
            $this->markTestSkipped('Chỉ dùng với máy chủ đo trình duyệt 8D.');
        }
        Http::preventStrayRequests();
        $this->assertSame('db', config('database.connections.mysql.host'));
        $this->assertFalse(PhienChat::exists() || NguonTriThuc::exists());
        $this->assertFalse(config('rag.enabled') || config('rag.chat_enabled') || config('rag.generation_enabled'));
        $this->seed(ShopCatalogSeeder::class);
        $this->seed(ShowroomBikeSeeder::class);
        $reviewer = User::factory()->create(['vai_tro' => 'admin', 'mat_khau' => null]);
        foreach ((new KnowledgeChecklist)->recommendedCodes() as $code) {
            $draft = app(SourceImporter::class)->stage($code);
            app(KnowledgeReview::class)->decide($reviewer, (string) $draft->id, $draft->dau_noi_dung, true);
        }

        foreach (range(1, 5) as $number) {
            $owner = User::factory()->create(['email' => "chat8d-$number@example.test"]);
            $this->taoDon($owner, han: '+4 hours')->forceFill([
                'ma_hien_thi_don_hang' => 'XD-20261231-'.str_repeat((string) $number, 16),
            ])->save();
        }
        $this->assertGreaterThanOrEqual(147, NguonTriThuc::published()->count());
    }
}
