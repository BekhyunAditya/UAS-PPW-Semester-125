<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CekAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has('admin')) {
            $request->session()->put('url.intended', $request->fullUrl());

            return redirect()->route('admin.login')
                ->with('pesan', 'Silakan login sebagai admin terlebih dahulu.');
        }

        return $next($request);
    }
}
