<?php

namespace App\Http\Middleware;

use App\Exceptions\AccountLockedException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next, ?string $mode = null): Response
    {
        $user = $request->user();
        if ($user) {
            AccountLockedException::ensureActive($user);
        } elseif ($mode !== 'optional') {
            abort(401);
        }

        return $next($request);
    }
}
