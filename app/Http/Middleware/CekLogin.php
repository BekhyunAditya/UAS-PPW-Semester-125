<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CekLogin
{
    //Memastikan pengguna memiliki Session login yang valid sebelum request diteruskan ke Controller.
     
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->hasSession()) {
            return response()->json(['message' => 'Session tidak tersedia.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        $penggunaLogin = $request->session()->get('pengguna_login');

        $idPengguna = is_array($penggunaLogin) ? ($penggunaLogin['id'] ?? null) : null;

        if ( !is_scalar($idPengguna) || trim((string) $idPengguna) === '' ) {
            $request->session()->forget('pengguna_login');

            return redirect()->route('login')->with('error', 'Kamu harus login terlebih dahulu.');
        }

        return $next($request);
    }
}