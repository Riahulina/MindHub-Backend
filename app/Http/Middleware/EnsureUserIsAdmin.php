<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RBAC: hanya role 'admin' yang boleh lewat.
 * Dicek di server pada SETIAP request, bukan sekadar menyembunyikan tombol di app.
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat mengakses fitur ini.');
        }

        return $next($request);
    }
}
