<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCartCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user->vai_tro === 'user' && $user->trang_thai_hoat_dong && $user->tokenCan('cart'), 403);

        return $next($request);
    }
}
