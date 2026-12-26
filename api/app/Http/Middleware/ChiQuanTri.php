<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Đặt sau auth:sanctum và EnsureUserIsActive. */
class ChiQuanTri
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->vai_tro === 'admin', 403);

        return $next($request);
    }
}
