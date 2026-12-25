<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireProductAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user->vai_tro === 'admin' && $user->trang_thai_hoat_dong, 403);

        $id = $request->route('id');
        if ($id !== null) {
            abort_unless(preg_match('/^[1-9][0-9]{0,19}$/D', $id)
                && (strlen($id) < 20 || strcmp($id, '18446744073709551615') <= 0), 404);
        }

        return $next($request);
    }
}
