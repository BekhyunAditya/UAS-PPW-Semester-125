<?php
namespace App\Controllers;

use App\Core\Controller;

class BerandaController extends Controller
{
    // Sesuaikan dengan lokasi file di app/Views (tanpa ekstensi, huruf besar-kecil harus sama)
    private const VIEW_BERANDA = 'customer/main';
    private const VIEW_LAYANAN = 'customer/Beranda_Layanan';

    // GET /beranda (P1): tujuan setelah pelanggan login
    public function index(): void
    {
        $this->view(self::VIEW_BERANDA);
    }

    // GET /layanan: halaman layanan (katalog)
    public function layanan(): void
    {
        $this->view(self::VIEW_LAYANAN);
    }
}