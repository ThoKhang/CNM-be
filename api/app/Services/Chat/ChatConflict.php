<?php

namespace App\Services\Chat;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class ChatConflict extends ConflictHttpException
{
    public function __construct(public readonly string $errorCode, string $message)
    {
        parent::__construct($message);
    }
}
