<?php

namespace App\Http\Middleware;

use App\Exceptions\AccountLockedException;
use App\Services\EndSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function __construct(private readonly EndSession $endSession) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()->trang_thai_hoat_dong) {
            ($this->endSession)($request);
            throw new AccountLockedException;
        }

        return $next($request);
    }
}
