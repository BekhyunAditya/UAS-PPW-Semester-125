<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware CheckRole (Layer Middleware untuk Autorisasi / RBAC).
 *
 * Memeriksa apakah pengguna yang sedang login memiliki salah satu role
 * yang diizinkan (contoh pemakaian pada route: middleware('role:admin')
 * atau middleware('role:pembeli,admin')).
 */
class CheckRole
{
    /**
     * Memvalidasi hak akses berdasarkan kolom `role` pada tabel `users`.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // 1. Jika belum login (fallback jika middleware auth belum berjalan)
        if (! $user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unauthenticated. Silakan login terlebih dahulu.',
                    'errors' => null,
                ], Response::HTTP_UNAUTHORIZED);
            }

            return redirect()->route('login');
        }

        // 2. Tolak dengan 403 Forbidden jika role user tidak termasuk daftar yang diizinkan
        if (! in_array($user->role, $roles, true)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Akses ditolak. Anda tidak memiliki hak akses untuk endpoint ini.',
                    'errors' => null,
                ], Response::HTTP_FORBIDDEN);
            }

            abort(
                Response::HTTP_FORBIDDEN,
                'Akses ditolak. Halaman ini hanya dapat diakses oleh role yang berwenang.'
            );
        }

        return $next($request);
    }
}
