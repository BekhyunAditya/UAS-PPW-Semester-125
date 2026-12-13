<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        $user?->loadMissing('role');
        $roleName = $user?->role?->role_name;

        if (!$user || $user->status !== 'active' || !in_array($roleName, $roles, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: role tidak memiliki izin.',
            ], 403);
        }

        return $next($request);
    }
}
