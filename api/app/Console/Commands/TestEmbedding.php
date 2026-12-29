<?php

namespace App\Console\Commands;

use App\Contracts\EmbeddingProvider;
use App\Services\Rag\EmbeddingException;
use Illuminate\Console\Command;
use InvalidArgumentException;

final class TestEmbedding extends Command
{
    protected $signature = 'rag:embed';

    protected $description = 'Thử một yêu cầu embedding thật có thể tính phí với câu hỏi mẫu công khai';

    public function handle(): int
    {
        $start = hrtime(true);
        try {
            $service = app(EmbeddingProvider::class);
            $vector = $service->embedQuery('Chọn xe đạp nào để đi học trong thành phố?');
        } catch (EmbeddingException|InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            '%s · %d chiều · %.0f ms',
            $service->profile()->model,
            count($vector),
            (hrtime(true) - $start) / 1_000_000,
        ));

        return self::SUCCESS;
    }
}
