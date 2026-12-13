<?php
namespace App\Core;

/**
 * Middleware — pemeriksaan sebelum Controller dijalankan. Dipanggil oleh Router.
 *
 * Aturan yang dikenal:
 *   auth                -> harus login           (401, web dialihkan ke /masuk)
 *   guest               -> hanya yang belum login (web dialihkan ke halaman utama perannya, API 403)
 *   role:admin          -> hanya peran itu       (403)
 *   role:admin,petugas  -> salah satu dari peran (403)
 *   csrf                -> token CSRF valid pada POST/PUT/PATCH/DELETE (403)
 *
 * Aturan yang tidak dikenal menghentikan request (error), bukan diabaikan,
 * supaya salah ketik tidak membuat route terbuka tanpa disadari.
 */
class Middleware
{
    /** Mengembalikan true jika boleh lanjut. Jika false, respons penolakan sudah dikirim. */
    public static function jalankan(array $aturan, Request $request): bool
    {
        foreach ($aturan as $aturanItem) {
            [$nama, $arg] = array_pad(explode(':', $aturanItem, 2), 2, null);

            switch ($nama) {
                case 'auth':
                    if (Auth::pengguna() === null) {
                        return self::tolak($request, 401, 'Belum login', '/masuk');
                    }
                    break;

                case 'guest':
                    $sudahLogin = Auth::pengguna();
                    if ($sudahLogin !== null) {
                        // Web: dialihkan ke halaman utama sesuai peran. API: 403.
                        return self::tolak($request, 403, 'Sudah login', Auth::halamanUtama($sudahLogin['role']));
                    }
                    break;

                case 'role':
                    if (!Auth::punyaPeran(explode(',', (string) $arg))) {
                        return self::tolak($request, 403, 'Tidak punya akses');
                    }
                    break;

                case 'csrf':
                    if (in_array($request->metode(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                        $token = $request->input('_csrf') ?? $request->header('X-CSRF-Token');
                        if (!Auth::cekCsrf(is_string($token) ? $token : null)) {
                            return self::tolak($request, 403, 'Token CSRF tidak valid');
                        }
                    }
                    break;

                default:
                    throw new \RuntimeException("Middleware tidak dikenal: $nama");
            }
        }
        return true;
    }

    private static function tolak(Request $request, int $status, string $pesan, ?string $alihan = null): bool
    {
        if ($request->adalahApi()) {
            Response::gagal($pesan, $status);
        } elseif ($alihan !== null) {
            Response::redirect($alihan);
        } else {
            Response::html("$status - $pesan", $status);
        }
        return false;
    }
}