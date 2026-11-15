<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CekLogin
{
    /**
     * Memastikan pengguna memiliki Session login yang valid
     * sebelum request diteruskan ke Controller.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Pastikan route menggunakan Session.
        if (!$request->hasSession()) {
            return response()->json([
                'message' => 'Session tidak tersedia.'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        // Ambil data pengguna yang tersimpan dalam Session.
        $penggunaLogin = $request->session()->get('pengguna_login');

        // Ambil ID pengguna apabila struktur Session berbentuk array.
        $idPengguna = is_array($penggunaLogin)
            ? ($penggunaLogin['id'] ?? null)
            : null;

        // Pastikan data login memiliki ID pengguna yang valid.
        if (
            !is_scalar($idPengguna) ||
            trim((string) $idPengguna) === ''
        ) {
            // Hapus Session login yang tidak valid.
            $request->session()->forget('pengguna_login');

            return response()->json([
                'message' => 'Kamu harus login terlebih dahulu.'
            ], Response::HTTP_UNAUTHORIZED);
        }

        // Teruskan request apabila pemeriksaan berhasil.
        return $next($request);
    }
}