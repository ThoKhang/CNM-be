<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrderAccess
{
    public function handle(Request $request, Closure $next, string $role = 'user'): Response
    {
        $user = $request->user();
        $ability = $role === 'admin' ? 'orders:admin' : 'orders';
        abort_unless($user->vai_tro === $role && $user->trang_thai_hoat_dong && $user->tokenCan($ability), 403);

        return $next($request);
    }
}
