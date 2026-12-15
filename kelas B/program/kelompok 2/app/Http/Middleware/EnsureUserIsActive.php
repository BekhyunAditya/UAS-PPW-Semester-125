<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->status !== 'AKTIF') {
            return ($request->is('api/*') || $request->expectsJson())
                ? response()->json(['message' => 'Akun tidak aktif.'], 403)
                : abort(403);
        }

        return $next($request);
    }
}
