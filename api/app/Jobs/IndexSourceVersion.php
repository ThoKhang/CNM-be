<?php

namespace App\Jobs;

use App\Services\Rag\SourceImporter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use InvalidArgumentException;

final class IndexSourceVersion implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 60];

    public function __construct(public readonly string $code)
    {
        $this->onQueue('rag-index')->afterCommit();
    }

    public function handle(SourceImporter $importer): void
    {
        try {
            $importer->stage($this->code);
        } catch (InvalidArgumentException $e) {
            // Lỗi nội dung cần biên tập, thử lại cùng dữ liệu không giúp ích.
            $this->fail($e);
        }
    }
}
