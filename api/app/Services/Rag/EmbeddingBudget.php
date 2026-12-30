<?php

namespace App\Services\Rag;

final class EmbeddingBudget extends GeminiBudget
{
    protected function scope(): string
    {
        return 'gemini';
    }

    protected function limits(): array
    {
        return [
            self::limit(config('rag.embedding_rpm'), 600, 'RAG_EMBED_RPM'),
            self::limit(config('rag.embedding_rpd'), 10000, 'RAG_EMBED_RPD'),
        ];
    }
}
