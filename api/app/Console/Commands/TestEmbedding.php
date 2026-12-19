<?php

namespace App\Console\Commands;

use App\Services\Rag\EmbeddingException;
use App\Services\Rag\EmbeddingService;
use Illuminate\Console\Command;
use InvalidArgumentException;

final class TestEmbedding extends Command
{
    protected $signature = 'rag:embed';

    protected $description = 'Thử một yêu cầu embedding thật có thể tính phí với câu hỏi mẫu công khai';

    public function handle(EmbeddingService $service): int
    {
        $start = hrtime(true);
        try {
            $vector = $service->embed('Chọn xe đạp nào để đi học trong thành phố?');
        } catch (EmbeddingException|InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            '%s · %d chiều · %.0f ms',
            config('rag.embed_model'),
            count($vector),
            (hrtime(true) - $start) / 1_000_000,
        ));

        return self::SUCCESS;
    }
}
