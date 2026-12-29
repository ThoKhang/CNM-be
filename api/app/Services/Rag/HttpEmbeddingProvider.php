<?php

namespace App\Services\Rag;

use App\Contracts\EmbeddingProvider;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

abstract class HttpEmbeddingProvider implements EmbeddingProvider
{
    final public function embedQuery(#[\SensitiveParameter] string $query, ?int $deadlineNs = null): array
    {
        return $this->embedText(null, $query, $deadlineNs);
    }

    final public function embedDocument(#[\SensitiveParameter] string $title, #[\SensitiveParameter] string $body, ?int $deadlineNs = null): array
    {
        return $this->embedText($title, $body, $deadlineNs);
    }

    abstract protected function fetch(EmbeddingProfile $profile, #[\SensitiveParameter] ?string $title,
        #[\SensitiveParameter] string $text, float $timeout): mixed;

    private function embedText(#[\SensitiveParameter] ?string $title, #[\SensitiveParameter] string $text, ?int $deadlineNs): array
    {
        if (! config('rag.enabled')) {
            throw new EmbeddingException('RAG đang tắt.');
        }
        $profile = $this->profile();
        if ($profile->provider !== config('rag.embed_provider')) {
            throw new EmbeddingException('Nhà cung cấp embedding không khớp cấu hình đang dùng.');
        }
        $limit = min(1000, config('rag.max_input_chars'));
        if ($title !== null) {
            $title = KnowledgeText::clean($title, 255);
            $limit -= mb_strlen($title) + 1;
        }
        $text = KnowledgeText::clean($text, $limit);
        $input = $title === null ? $text : $title.' '.$text;
        $plain = LocalIndex::normalize($input);
        // FAQ công khai có thể nói về sổ địa chỉ và người nhận. Bộ nhận diện câu hỏi
        // riêng tư chỉ áp dụng cho truy vấn, kiểm tra dữ liệu nhạy cảm áp dụng cho cả hai.
        if (($title === null && KnowledgeText::asksForPersonalData($input))
            || preg_match('/\b(?:cccd|cmnd|cvv|cvc|so the cua|mat khau (?:la|cua)|ma xac thuc (?:la|cua)|dia chi (?:nha|cua toi)|ho ten (?:la|cua))\b/', $plain)
            || preg_match('/\b(?:AIza[\w-]{20,}|sk-[\w-]{12,}|XD[-_][a-z0-9_-]+)\b/i', $input)
            || ($title === null && preg_match('/\b(?:don(?: hang)? (?:cua )?(?:toi|minh|em)|don xd|dia chi|sdt|so the|so tai khoan|mat khau|ma xac thuc|lich su mua|ho ten|(?:toi|minh|em) (?:ten|song o|nha o)|ma bao mat|ma pin)\b/', $plain))) {
            throw new InvalidArgumentException('Không gửi nội dung riêng tư cho dịch vụ embedding.');
        }
        $timeout = $this->timeoutSeconds($deadlineNs);
        $result = $this->fetch($profile, $title, $text, $timeout);

        return EmbeddingVector::validate($result);
    }

    protected function key(string $setting): string
    {
        $key = config($setting);
        if (! is_string($key) || ! preg_match('/\A[!-~]+\z/', $key)) {
            throw new EmbeddingException('Thiếu hoặc sai định dạng khóa dịch vụ embedding.');
        }

        return $key;
    }

    protected function post(string $endpoint, #[\SensitiveParameter] array $headers,
        #[\SensitiveParameter] array $body, float $timeout): object
    {
        try {
            $response = Http::withHeaders($headers)->acceptJson()->withoutRedirecting()
                ->connectTimeout(min(0.45, $timeout))->timeout($timeout)->post($endpoint, $body);
        } catch (HttpClientException) {
            throw new EmbeddingException('Không thể kết nối dịch vụ embedding trong thời gian cho phép.', connectionFailure: true);
        }
        if (! $response->successful()) {
            $status = $response->status();
            $delay = trim((string) $response->header('Retry-After'));
            throw new EmbeddingException('Dịch vụ embedding trả HTTP '.$status.'.', $status,
                retryAfterSeconds: in_array($status, [429, 503], true) && preg_match('/\A[0-9]{1,6}\z/', $delay) ? (int) $delay : null);
        }
        // Giữ phân biệt giữa mảng JSON và đối tượng có các khóa "0", "1", ...
        $payload = json_decode($response->body(), false, 12);
        if (! is_object($payload) || property_exists($payload, 'error')) {
            throw new EmbeddingException('Phản hồi embedding không hợp lệ.');
        }

        return $payload;
    }

    private function timeoutSeconds(?int $deadlineNs): float
    {
        $remaining = (int) config('rag.server_budget_ms');
        if ($deadlineNs !== null) {
            $remaining = min($remaining, intdiv(max(0, $deadlineNs - hrtime(true)), 1_000_000));
        }
        // Chừa thời gian kiểm tra nguồn và sản phẩm trước khi trả lời.
        $wait = min(config('rag.embed_cap_ms'), $remaining - 350);
        if ($wait < 150) {
            throw new EmbeddingException('Không còn đủ thời gian để tạo embedding.');
        }

        return $wait / 1000;
    }
}
