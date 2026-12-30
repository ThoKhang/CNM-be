<?php

namespace App\Services\Rag;

/** Bộ thử OpenAI cũ. Mã tích hợp mới nhận App\Contracts\EmbeddingProvider từ Laravel. */
final class EmbeddingService extends HttpEmbeddingProvider
{
    public function profile(): EmbeddingProfile
    {
        return new EmbeddingProfile('openai', (string) config('rag.embed_model'), 'plain-v1');
    }

    /** Giữ cách gọi cũ cho ứng dụng dùng trực tiếp bộ thử. */
    public function embed(#[\SensitiveParameter] string $text, ?int $deadlineNs = null): array
    {
        return $this->embedQuery($text, $deadlineNs);
    }

    protected function fetch(EmbeddingProfile $profile, #[\SensitiveParameter] ?string $title,
        #[\SensitiveParameter] string $text, float $timeout, ?int $deadlineNs): mixed
    {
        $payload = $this->post('https://api.openai.com/v1/embeddings', [
            'Authorization' => 'Bearer '.$this->key('rag.key'),
        ], [
            'input' => $title === null ? $text : $title."\n".$text,
            'model' => $profile->model,
            'encoding_format' => 'float',
            'dimensions' => EmbeddingProfile::DIMENSIONS,
        ], $timeout);

        if (($payload->model ?? null) !== $profile->model || ! is_array($payload->data ?? null)
            || count($payload->data) !== 1 || ($payload->data[0]->index ?? null) !== 0) {
            throw new EmbeddingException('Phản hồi embedding sai mô hình hoặc thiếu kết quả.');
        }

        return $payload->data[0]->embedding ?? null;
    }
}
