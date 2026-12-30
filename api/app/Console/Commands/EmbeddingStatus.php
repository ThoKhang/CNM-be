<?php

namespace App\Console\Commands;

use App\Services\Rag\EmbeddingException;
use App\Services\Rag\EmbeddingStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

final class EmbeddingStatus extends Command
{
    protected $signature = 'rag:embeddings {--json : Xuất JSON}';

    protected $description = 'Kiểm kê vector của các đoạn đã duyệt, không ghi dữ liệu hay gọi API.';

    public function handle(): int
    {
        if (! Schema::hasTable('embedding_tri_thuc')) {
            $this->error('Chưa có bảng embedding_tri_thuc. Chạy php artisan migrate.');

            return self::FAILURE;
        }
        try {
            $report = ['bat_api' => (bool) config('rag.enabled')] + app(EmbeddingStore::class)->status();
        } catch (EmbeddingException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
        if ($this->option('json')) {
            $this->line(json_encode($report, JSON_THROW_ON_ERROR));
        } else {
            $this->table(['Thông tin', 'Giá trị'], collect($report)->map(fn ($value, $key) => [
                $key, is_bool($value) ? ($value ? 'Bật' : 'Tắt') : $value,
            ])->values()->all());
        }

        return self::SUCCESS;
    }
}
