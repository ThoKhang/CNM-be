<?php

namespace App\Exceptions;

use App\Models\User;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class AccountLockedException extends AccessDeniedHttpException
{
    public function __construct(public readonly User $user)
    {
        parent::__construct('Tài khoản đã bị khóa.');
    }

    public static function ensureActive(User $user): void
    {
        if (! $user->trang_thai_hoat_dong) {
            throw new self($user);
        }
    }
}
