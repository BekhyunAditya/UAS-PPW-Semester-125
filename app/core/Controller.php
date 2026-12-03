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
     * Menampilkan View dari app/Views.
     * - nama.php  : dijalankan sebagai PHP, $data tersedia sebagai variabel
     * - nama.html : ditampilkan apa adanya (untuk prototipe dari Tim Frontend)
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
            readfile($dasar . '.html');
            return;
        }

        throw new \RuntimeException("View tidak ditemukan: $nama");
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