<?php

namespace App\Contracts;

use App\Services\Rag\EmbeddingProfile;

interface EmbeddingProvider
{
    /** Định danh không chứa thông tin xác thực. Có thể đọc kể cả khi tắt API. */
    public function profile(): EmbeddingProfile;

    /** @return list<float> */
    public function embedQuery(#[\SensitiveParameter] string $query, ?int $deadlineNs = null): array;

    /** @return list<float> */
    public function embedDocument(#[\SensitiveParameter] string $title, #[\SensitiveParameter] string $body, ?int $deadlineNs = null): array;
}
