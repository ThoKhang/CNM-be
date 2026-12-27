<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use RuntimeException;

class VerificationTokenException extends RuntimeException implements ShouldntReport
{
    public function __construct(private readonly string $errorCode, string $message)
    {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode,
            'errors' => (object) [],
            'request_id' => (string) Str::uuid(),
        ], 422);
    }
}
