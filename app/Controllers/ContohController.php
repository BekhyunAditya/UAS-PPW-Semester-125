<?php
namespace App\Controllers;

use App\Core\Controller;

/**
 * Contoh cara Controller mengirim data ke View .php dan membaca parameter URL.
 * Hapus kalau sudah tidak dibutuhkan.
 */
class ContohController extends Controller
{
    // GET /contoh
    public function index(): void
    {
        $this->view('contoh', [
            'judul'  => 'Halaman contoh',
            'id'     => '-',
            'daftar' => ['Bersih Seluruh Rumah', 'Bersih Sebagian Rumah', 'Bersih Kantor dan Gedung'],
        ]);
    }

    // GET /contoh/{id}   ($id diisi Router dari URL)
    public function detail(string $id): void
    {
        $this->view('contoh', [
            'judul'  => 'Detail contoh',
            'id'     => $id,
            'daftar' => [],
        ]);
    }
}