<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckMembershipStatus
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user->role === 'member_premium' && !empty($user->premium_expired_at)) {
                if (strtotime($user->premium_expired_at) < time()) {
                    $user->update([
                        'role' => 'member_free',
                        'premium_expired_at' => null,
                    ]);
                }
            }
        }
        return $next($request);
    }
}