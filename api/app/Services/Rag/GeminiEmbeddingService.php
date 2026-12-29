<?php

namespace App\Services\Rag;

final class GeminiEmbeddingService extends HttpEmbeddingProvider
{
    private const MODEL = 'gemini-embedding-2';

    public function profile(): EmbeddingProfile
    {
        if (config('rag.gemini_model') !== self::MODEL) {
            throw new EmbeddingException('Cấu hình RAG_GEMINI_MODEL không hỗ trợ định dạng truy hồi này.');
        }

        return new EmbeddingProfile('gemini', self::MODEL, 'qa-v1');
    }

    protected function fetch(EmbeddingProfile $profile, #[\SensitiveParameter] ?string $title,
        #[\SensitiveParameter] string $text, float $timeout): mixed
    {
        // Embedding 2 đặt chỉ dẫn truy hồi trong văn bản. Mỗi yêu cầu tạo đúng một vector.
        $input = $title === null ? "task: question answering | query: $text" : "title: $title | text: $text";
        $model = 'models/'.$profile->model;
        $payload = $this->post("https://generativelanguage.googleapis.com/v1beta/$model:embedContent", [
            'x-goog-api-key' => $this->key('rag.gemini_key'),
        ], [
            'model' => $model,
            'content' => ['parts' => [['text' => $input]]],
            'outputDimensionality' => EmbeddingProfile::DIMENSIONS,
        ], $timeout);

        if (property_exists($payload, 'model') && $payload->model !== $model) {
            throw new EmbeddingException('Mô hình embedding phản hồi không khớp.');
        }

        return $payload->embedding->values ?? null;
    }
}
