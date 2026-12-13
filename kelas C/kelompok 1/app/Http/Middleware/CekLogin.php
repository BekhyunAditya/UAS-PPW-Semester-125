<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CekLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has('user')) {
            $request->session()->put('url.intended', $request->fullUrl());

            return redirect()->route('login')
                ->with('pesan', 'Silakan login dulu untuk booking lapangan.');
        }

        return $next($request);
    }
}
