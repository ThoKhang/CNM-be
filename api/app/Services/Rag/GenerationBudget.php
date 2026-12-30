<?php

namespace App\Services\Rag;

final class GenerationBudget extends GeminiBudget
{
    protected function scope(): string
    {
        return 'gemini:answer';
    }

    protected function limits(): array
    {
        return [
            self::limit(config('rag.generation_rpm'), 600, 'RAG_GENERATE_RPM'),
            self::limit(config('rag.generation_rpd'), 10000, 'RAG_GENERATE_RPD'),
        ];
    }
}
