<?php
namespace App\Controllers\Api;

use App\Core\Controller;
use App\Models\Layanan;

class LayananController extends Controller
{
    // GET /api/layanan?jenis_tempat=rumah&metode_hitung=paket
    public function index(): void
    {
        $jenis  = (string) $this->request->query('jenis_tempat', '');
        $metode = (string) $this->request->query('metode_hitung', '');

        $this->sukses('Daftar layanan', Layanan::aktif($jenis ?: null, $metode ?: null));
    }

    // GET /api/layanan/{id}
    public function show(string $id): void
    {
        $layanan = ctype_digit($id) ? Layanan::cari((int) $id) : null;
        if (!$layanan || (int) $layanan['aktif'] !== 1) {
            $this->gagal('Layanan tidak ditemukan', 404);
            return;
        }
        $this->sukses('Detail layanan', $layanan);
    }
}
