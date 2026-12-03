<?php
namespace App\Controllers\Api;

use App\Core\Controller;

/**
 * PROTOTIPE estimasi harga kantor (per m2) untuk melatih alur request JSON.
 * Nanti isinya diganti: Controller memanggil Pesanan::hitungHarga (Model yang sudah diuji).
 */
class PesananController extends Controller
{
    // POST /api/pesanan/estimasi
    public function estimasi(): void
    {
        if ($this->request->jsonRusak()) {
            $this->gagal('Body JSON tidak valid', 400);
            return;
        }

        $luas    = $this->request->input('luas_m2');
        $tingkat = $this->request->input('tingkat_kotor', 'ringan');
        $faktor  = ['ringan' => 1.0, 'sedang' => 1.3, 'berat' => 1.8];

        // Validasi di Controller; hasilnya 422 jika gagal
        $errors = [];
        if (!is_numeric($luas) || (float) $luas <= 0) {
            $errors['luas_m2'] = 'Luas harus lebih dari 0';
        }
        if (!is_string($tingkat) || !isset($faktor[$tingkat])) {
            $errors['tingkat_kotor'] = 'Tingkat kotor harus ringan, sedang, atau berat';
        }
        if ($errors) {
            $this->gagal('Validasi gagal', 422, $errors);
            return;
        }

        $dasar = 3000 * (float) $luas;
        $total = $dasar * $faktor[$tingkat];

        $this->sukses('Estimasi harga berhasil dihitung', [
            'dasar'        => (int) round($dasar),
            'faktor_kotor' => $faktor[$tingkat],
            'total_harga'  => (int) round($total),
        ]);
    }
}