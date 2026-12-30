<?php

namespace App\Services\Rag;

use GuzzleHttp\Exception\ConnectTimeoutException;
use GuzzleHttp\Exception\NetworkTimeoutException;
use GuzzleHttp\Exception\ResponseTimeoutException;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\Http;

trait RagHttpClient
{
    protected function key(string $setting): string
    {
        $key = config($setting);
        if (! is_string($key) || ! preg_match('/\A[!-~]+\z/', $key)) {
            throw new EmbeddingException('Thiếu hoặc sai định dạng khóa dịch vụ RAG.');
        }

        return $key;
    }

    protected function post(string $endpoint, #[\SensitiveParameter] array $headers,
        #[\SensitiveParameter] array $body, float $timeout, bool $strict = false): object
    {
        try {
            // Tách thời gian kết nối và tổng thời gian HTTP trong cùng ngân sách.
            $connect = min($timeout, max(0.45, $timeout / 2));
            $response = Http::withHeaders($headers)->acceptJson()->withoutRedirecting()
                ->connectTimeout($connect)->timeout($timeout)->post($endpoint, $body);
        } catch (HttpClientException $e) {
            $cause = $e->getPrevious();
            $timedOut = $cause instanceof ConnectTimeoutException || $cause instanceof NetworkTimeoutException
                || $cause instanceof ResponseTimeoutException;
            throw new EmbeddingException('Không thể kết nối dịch vụ RAG trong thời gian cho phép.',
                connectionFailure: true, timedOut: $timedOut);
        }
        if (! $response->successful()) {
            $status = $response->status();
            $delay = trim((string) $response->header('Retry-After'));
            throw new EmbeddingException(($strict ? 'Dịch vụ Gemini' : 'Dịch vụ embedding').' trả HTTP '.$status.'.', $status,
                retryAfterSeconds: in_array($status, [429, 503], true) ? self::retryDelay($delay) : null);
        }
        // Giữ phân biệt giữa mảng JSON và đối tượng có các khóa "0", "1", ...
        $bytes = $response->body();
        if ($strict) {
            try {
                KnowledgeFile::decode($bytes, 'Phản hồi Gemini', false);
            } catch (\InvalidArgumentException) {
                throw new EmbeddingException('Phản hồi Gemini sai định dạng.');
            }
        }
        $payload = json_decode($bytes, false, 12);
        if (! is_object($payload) || property_exists($payload, 'error')) {
            throw new EmbeddingException('Phản hồi RAG không hợp lệ.');
        }

        return $payload;
    }

    private static function retryDelay(string $delay): ?int
    {
        if (preg_match('/\A[0-9]{1,9}\z/', $delay)) {
            return (int) $delay;
        }
        // Retry-After cũng có thể là một mốc giờ HTTP tuyệt đối theo GMT.
        if (strlen($delay) !== 29 || ! str_ends_with($delay, ' GMT')) {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat(DATE_RFC7231, $delay, new \DateTimeZone('UTC'));

        return $date && $date->format(DATE_RFC7231) === $delay ? max(0, $date->getTimestamp() - now()->timestamp) : null;
    }
}
