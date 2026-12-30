<?php

namespace App\Services\Rag;

final class GeminiEmbeddingService extends HttpEmbeddingProvider
{
    private const MODEL = 'gemini-embedding-2';

    public function __construct(private readonly EmbeddingBudget $budget = new EmbeddingBudget) {}

    public function profile(): EmbeddingProfile
    {
        if (config('rag.gemini_model') !== self::MODEL) {
            throw new EmbeddingException('Cấu hình RAG_GEMINI_MODEL không hỗ trợ định dạng truy hồi này.');
        }

        return new EmbeddingProfile('gemini', self::MODEL, 'qa-v1');
    }

    protected function fetch(EmbeddingProfile $profile, #[\SensitiveParameter] ?string $title,
        #[\SensitiveParameter] string $text, float $timeout, ?int $deadlineNs): mixed
    {
        // Embedding 2 đặt chỉ dẫn truy hồi trong văn bản. Mỗi yêu cầu tạo đúng một vector.
        $input = $title === null ? "task: question answering | query: $text" : "title: $title | text: $text";
        $model = 'models/'.$profile->model;
        $key = $this->key('rag.gemini_key');

        return $this->budget->request(function () use ($input, $model, $timeout, $key, $deadlineNs) {
            // Tính lại phần thời gian còn lại sau khi giữ chỗ trong MySQL.
            $remaining = min($timeout, $this->timeoutSeconds($deadlineNs));
            $payload = $this->post("https://generativelanguage.googleapis.com/v1beta/$model:embedContent", [
                'x-goog-api-key' => $key,
            ], [
                'model' => $model,
                'content' => ['parts' => [['text' => $input]]],
                'outputDimensionality' => EmbeddingProfile::DIMENSIONS,
            ], $remaining);

            if (property_exists($payload, 'model') && $payload->model !== $model) {
                throw new EmbeddingException('Mô hình embedding phản hồi không khớp.');
            }

            return EmbeddingVector::validate($payload->embedding->values ?? null);
        }, $deadlineNs);
    }
}
