<?php

use App\Services\Chat\ConversationMemoryService;
use App\Services\Rag\EmbeddingBudget;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('chat:forget-expired', function (ConversationMemoryService $memory) {
    $this->info('Số phiên đã dọn ngữ cảnh hết hạn hoặc đã đóng: '.$memory->prune());
})->purpose('Dọn ngữ cảnh tư vấn hết hạn, giữ nguyên lịch sử tin nhắn');

Schedule::command('chat:forget-expired')->everyFiveMinutes()
    ->when(fn () => Schema::hasColumn('phien_chat', 'ngu_canh_het_han'))->withoutOverlapping(10);

// DQ · Phục hồi sự kiện Stripe chờ và đối soát lần thanh toán/hoàn tiền chưa rõ. Cần `php artisan schedule:work` hoặc cron.
Schedule::command('thanh-toan:quet')->everyMinute()->withoutOverlapping();
Schedule::command('don-hang:het-han')->everyMinute()->withoutOverlapping();
Schedule::command('mail:recover-stuck')->everyMinute()->withoutOverlapping();
Schedule::command('auth:prune-expired-verification-tokens')->hourly()->withoutOverlapping();

// Đối chiếu cả thay đổi từ SQL, danh mục cha và biến thể. Chạy trực tiếp, không cần worker hay khóa AI.
Schedule::command('rag:index --catalog --quiet')->everyFiveMinutes()->withoutOverlapping(15)
    ->onFailure(fn () => logger()->error('Đồng bộ kho RAG chưa hoàn tất. Chạy php artisan rag:audit --json để kiểm tra nguồn.'));

// Chủ động bật riêng. Lịch chỉ xử lý hướng dẫn và FAQ, không gửi sản phẩm hoặc bảng cỡ.
if (config('rag.embedding_auto') && config('rag.enabled') && config('rag.embed_provider') === 'gemini') {
    Schedule::command('rag:embedding-batch --scope=articles --live')->everyMinute()
        ->when(fn () => app(EmbeddingBudget::class)->status()['blocked_by'] === null)
        ->withoutOverlapping(20)->runInBackground()
        ->onFailure(fn () => logger()->warning('Lô embedding bị gián đoạn. Kiểm tra rag:embedding-batch --json.'));
}
