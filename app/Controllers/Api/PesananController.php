<?php
namespace App\Controllers\Api;

use App\Core\Controller;

class PesananController extends Controller
{
    // POST /api/pesanan/estimasi — belum diimplementasikan (menunggu model Pesanan::hitungHarga)
    public function estimasi(): void
    {
        $this->gagal('Estimasi harga belum diimplementasikan', 501);
    }
}
