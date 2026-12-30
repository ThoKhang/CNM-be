<?php

namespace App\Services\Rag;

use RuntimeException;

/** Chỉ chứa lý do an toàn để hiển thị, không kèm dữ liệu yêu cầu hay phản hồi thô. */
final class EmbeddingException extends RuntimeException
{
    public function __construct(string $message, int $code = 0, private readonly bool $connectionFailure = false,
        public readonly ?int $retryAfterSeconds = null, public readonly ?string $blockedBy = null,
        private readonly bool $timedOut = false)
    {
        parent::__construct($message, $code);
    }

    /** Chỉ để worker quyết định lên lịch lần sau. Không tự gửi tiếp trong cùng lượt. */
    public function retryable(): bool
    {
        return $this->connectionFailure || in_array($this->getCode(), [408, 429, 500, 502, 503, 504], true);
    }

    /** Không lưu nội dung phản hồi, URL hoặc thông tin kết nối. */
    public function failureCode(): string
    {
        return match (true) {
            $this->getCode() !== 0 => 'http_'.$this->getCode(),
            $this->timedOut => 'timeout',
            $this->connectionFailure => 'connection',
            default => 'invalid_response',
        };
    }
}
