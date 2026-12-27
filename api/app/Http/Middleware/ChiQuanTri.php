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
        $nguoiDung = $request->user();
        if (! $nguoiDung || $nguoiDung->getAttribute('vai_tro') !== 'admin' || ! $nguoiDung->getAttribute('trang_thai_hoat_dong')) {
            abort(403);
        }

        return $next($request);
    }
}
