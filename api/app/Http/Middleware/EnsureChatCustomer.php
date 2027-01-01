<?php

namespace App\Http\Middleware;

use App\Exceptions\AccountLockedException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureChatCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        // Chat SPA dùng cookie, không âm thầm coi bearer token lỗi là khách.
        abort_if($request->bearerToken() !== null, 401);

        $user = $request->user();
        if ($user) {
            AccountLockedException::ensureActive($user);
            abort_unless($user->vai_tro === 'user', 403);
        }

        return $next($request)->header('Cache-Control', 'private, no-store');
    }
}
