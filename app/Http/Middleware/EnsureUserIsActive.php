<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun yang di-suspend/nonaktif langsung ditolak walaupun token masih valid.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isActive()) {
            $user->currentAccessToken()?->delete();
            abort(403, 'Akun kamu tidak aktif. Hubungi Admin.');
        }

        return $next($request);
    }
}
