<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CekLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->hasSession()) {
            abort(500, 'Session tidak tersedia.');
        }

        $penggunaLogin = $request->session()->get('pengguna_login');

        $idPengguna = is_array($penggunaLogin) ? ($penggunaLogin['id'] ?? null) : null;

        if (!is_scalar($idPengguna) || trim((string)$idPengguna) === '') {
            $request->session()->forget('pengguna_login');

            return redirect()->route('login')->with('error', 'Kamu harus login terlebih dahulu.');
        }

        return $next($request);
    }
}