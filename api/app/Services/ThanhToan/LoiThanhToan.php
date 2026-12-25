<?php

namespace App\Services\ThanhToan;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** Lỗi nghiệp vụ trả về FE theo mẫu {message, code} ở mục 4 hợp đồng API. */
class LoiThanhToan extends RuntimeException
{
    public function __construct(
        public readonly int $httpStatus,
        public readonly string $ma,
        string $message,
        public readonly array $them = [],
    ) {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage(), 'code' => $this->ma] + $this->them, $this->httpStatus);
    }
}
