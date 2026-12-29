<?php

namespace Tests\Support;

use App\Services\Chat\CatalogAdvisor;
use Database\Seeders\ShopCatalogSeeder;
use Database\Seeders\ShowroomBikeSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

abstract class ShoppingTestCase extends TestCase
{
    use DatabaseTransactions;

    protected CatalogAdvisor $advisor;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();

        // Tài liệu hãng có thời hạn. Eloquent và CURRENT_TIMESTAMP phải cùng mốc khi nạp xe.
        $reference = Carbon::create(2026, 12, 29, 12, 0, 0, 'UTC');
        $this->travelTo($reference);
        $db = DB::connection();
        $db->statement('SET SESSION timestamp = ?', [$reference->getTimestamp()]);
        try {
            $this->seed(ShopCatalogSeeder::class);
            $this->seed(ShowroomBikeSeeder::class);
        } finally {
            // Rollback dữ liệu không đặt lại đồng hồ kết nối MySQL.
            $db->statement('SET SESSION timestamp = DEFAULT');
        }

        $this->advisor = app(CatalogAdvisor::class);
    }

    protected function ask(string $query, array $filters = []): array
    {
        return $this->advisor->advise($query, $filters);
    }
}
