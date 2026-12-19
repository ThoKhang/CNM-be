<?php

namespace App\Services\Rag;

use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

final class EmbeddingService
{
    // Cùng kích thước với ck_doan_vector trong 02-rag.sql và truy vấn rag.sql.
    private const DIMENSIONS = 1536;

    private const ENDPOINT = 'https://api.openai.com/v1/embeddings';

    /**
     * Chỉ nhận tư liệu công khai hoặc phần câu hỏi đã loại dữ liệu riêng.
     * $deadlineNs là thời hạn của cả lượt theo hrtime(true).
     *
     * @return list<float>
     *
     * @throws InvalidArgumentException Văn bản không hợp lệ.
     * @throws EmbeddingException Không có vector dùng được.
     */
    public function embed(#[\SensitiveParameter] string $text, ?int $deadlineNs = null): array
    {
        if (! config('rag.enabled')) {
            throw new EmbeddingException('RAG đang tắt.');
        }

        $key = trim((string) config('rag.key'));
        $model = trim((string) config('rag.embed_model'));
        if ($key === '' || $model === '') {
            throw new EmbeddingException('Cần cấu hình OPENAI_API_KEY và RAG_EMBED_MODEL.');
        }
        if (config('rag.dimensions') !== self::DIMENSIONS) {
            throw new EmbeddingException('MySQL của dự án yêu cầu RAG_DIMENSIONS=1536.');
        }

        if (! mb_check_encoding($text, 'UTF-8')) {
            throw new InvalidArgumentException('Văn bản cần ở định dạng UTF-8.');
        }
        $text = mb_trim($text);
        if ($text === '' || mb_strlen($text) > config('rag.max_input_chars')) {
            throw new InvalidArgumentException('Văn bản trống hoặc vượt RAG_MAX_INPUT_CHARS.');
        }

        $timeout = $this->timeoutSeconds($deadlineNs);
        try {
            $response = Http::withToken($key)
                ->acceptJson()
                ->withoutRedirecting()
                ->connectTimeout(min(0.45, $timeout))
                ->timeout($timeout)
                ->post(self::ENDPOINT, [
                    'input' => $text,
                    'model' => $model,
                    'encoding_format' => 'float',
                    'dimensions' => self::DIMENSIONS,
                ]);
        } catch (HttpClientException) {
            throw new EmbeddingException('Không thể kết nối dịch vụ embedding trong thời gian cho phép.');
        }

        if (! $response->successful()) {
            throw new EmbeddingException('Dịch vụ embedding trả HTTP '.$response->status().'.', $response->status());
        }

        $payload = $response->json();
        if (($payload['model'] ?? null) !== $model || ($payload['data'][0]['index'] ?? null) !== 0) {
            throw new EmbeddingException('Phản hồi embedding sai mô hình hoặc thiếu kết quả.');
        }

        return $this->validateVector($payload['data'][0]['embedding'] ?? null);
    }

    private function timeoutSeconds(?int $deadlineNs): float
    {
        $cap = config('rag.embed_cap_ms');
        $remaining = $deadlineNs === null
            ? config('rag.server_budget_ms')
            : intdiv($deadlineNs - hrtime(true), 1_000_000);

        // Chừa thời gian kiểm tra nguồn và sản phẩm trước khi trả lời.
        $wait = min($cap, $remaining - 350);
        if ($wait < 150) {
            throw new EmbeddingException('Không còn đủ thời gian để tạo embedding.');
        }

        return $wait / 1000;
    }

    /** @return list<float> */
    private function validateVector(mixed $vector): array
    {
        if (! is_array($vector) || ! array_is_list($vector) || count($vector) !== self::DIMENSIONS) {
            throw new EmbeddingException('Vector embedding phải có đúng 1536 phần tử.');
        }

        $normSquared = 0.0;
        foreach ($vector as $index => $value) {
            if ((! is_float($value) && ! is_int($value)) || ! is_finite($value)) {
                throw new EmbeddingException('Vector embedding chứa phần tử không hợp lệ.');
            }
            $vector[$index] = (float) $value;
            $normSquared += $value * $value;
        }
        if (! is_finite($normSquared) || $normSquared <= 0) {
            throw new EmbeddingException('Vector embedding không thể dùng để tính cosine.');
        }

        return $vector;
    }
}
