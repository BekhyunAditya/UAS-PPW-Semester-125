<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $expectsJson = $request->is('api/*') || $request->expectsJson();

        if ($user === null) {
            return $expectsJson
                ? response()->json(['message' => 'Unauthenticated.'], 401)
                : redirect()->guest(route('login'));
        }

        if (! in_array($user->role, $roles, true)) {
            return $expectsJson
                ? response()->json(['message' => 'Akses ditolak.'], 403)
                : abort(403);
        }

        return $next($request);
    }
}
