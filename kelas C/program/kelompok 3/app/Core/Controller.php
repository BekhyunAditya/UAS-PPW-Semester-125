<?php
namespace App\Core;

/**
 * Controller dasar — dipakai semua Controller.
 * Menyediakan cara seragam untuk menampilkan View dan membalas JSON.
 */
abstract class Controller
{
    protected Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    /**
     * Menampilkan View dari app/Views. Nama boleh memakai subfolder, contoh: 'auth/Masuk'.
     * Nama harus SAMA PERSIS dengan nama file (huruf besar-kecil dihitung di hosting Linux).
     * - nama.php  : dijalankan sebagai PHP, $data tersedia sebagai variabel
     * - nama.html : ditampilkan apa adanya (untuk halaman dari Tim Frontend)
     */
    protected function view(string $nama, array $data = []): void
    {
        if (!preg_match('#^[A-Za-z0-9_/\-]+$#', $nama)) {
            throw new \InvalidArgumentException('Nama view tidak valid');
        }

        $dasar = BASE_PATH . '/app/Views/' . $nama;

        if (is_file($dasar . '.php')) {
            extract($data, EXTR_SKIP);
            header('Content-Type: text/html; charset=UTF-8');
            include $dasar . '.php';
            return;
        }

        if (is_file($dasar . '.html')) {
            header('Content-Type: text/html; charset=UTF-8');
            echo $this->isiPenampung($this->sesuaikanAset((string) file_get_contents($dasar . '.html')));
            return;
        }

        throw new \RuntimeException("View tidak ditemukan: $nama");
    }

    /**
     * Mengisi penampung sederhana di file .html dari Tim Frontend:
     *   {{nama_pengguna}} -> nama pengguna yang login (sudah di-escape)
     *   {{csrf_token}}    -> token CSRF sesi (untuk form atau Fetch yang butuh)
     *   {{base_url}}      -> folder dasar aplikasi ('' jika public/ adalah document root)
     *   {{google_client_id}} -> Client ID Google dari config
     */
    private function isiPenampung(string $html): string
    {
        if (strpos($html, '{{') === false) {
            return $html;
        }

        $pengguna = Auth::pengguna();
        $base = Request::basePath();
        $foto = $pengguna['foto_profil'] ?? null;
        $fotoRel = ($foto !== null && $foto !== '') ? $foto : '/img/default-avatar.svg';
        $fotoUrl = (strpos($fotoRel, 'http') === 0) ? $fotoRel : ($base . $fotoRel);

        return str_replace(
            ['{{nama_pengguna}}', '{{csrf_token}}', '{{base_url}}', '{{google_client_id}}', '{{foto_profil}}'],
            [
                e($pengguna['nama'] ?? ''),
                e(Auth::tokenCsrf()),
                e($base),
                e(config('google_client_id', '')),
                e($fotoUrl),
            ],
            $html
        );
    }

    /**
     * Jika aplikasi dibuka dari subfolder (bukan document root), awali semua
     * href/src/action yang berawalan "/" dengan folder dasar, supaya "/css/x.css"
     * dan "/daftar" tetap benar. Jika public/ adalah document root, tidak ada yang diubah.
     * Catatan: url(/img/...) di dalam file CSS tidak ikut diubah.
     */
    private function sesuaikanAset(string $html): string
    {
        $base = Request::basePath();
        if ($base === '') {
            return $html;
        }

        $awalan = htmlspecialchars($base, ENT_QUOTES, 'UTF-8');
        return preg_replace_callback(
            '~\b(href|src|action)=(["\'])/(?!/)~i',
            fn(array $m): string => $m[1] . '=' . $m[2] . $awalan . '/',
            $html
        );
    }

    protected function sukses(string $pesan, $data = null, int $status = 200): void
    {
        Response::sukses($pesan, $data, $status);
    }

    protected function gagal(string $pesan, int $status = 400, array $errors = []): void
    {
        Response::gagal($pesan, $status, $errors);
    }
}