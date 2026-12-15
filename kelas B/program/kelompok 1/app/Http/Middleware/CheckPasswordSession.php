<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckPasswordSession
{
    public static function fingerprint($user): string
    {
        return hash_hmac('sha256', $user->getAuthPassword(), config('app.key') ?? '');
    }

    public function handle(Request $request, Closure $next)
    {
        $current = self::fingerprint($request->user());
        $saved = $request->session()->get('matra_password');
        if ($saved !== null && $request->session()->get('matra_password_user') === $request->user()->id && ! hash_equals($saved, $current)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return redirect($request->is('dashboardPJ.html') ? '/loginPJ.html' : '/loginAdmin.html');
            }
            abort(401, 'Password berubah. Silakan login kembali.');
        }
        $request->session()->put('matra_password_user', $request->user()->id);
        $request->session()->put('matra_password', $current);

        return $next($request);
    }
}
