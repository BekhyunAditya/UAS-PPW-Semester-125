<?php
namespace App\Controllers;

use App\Core\Controller;

class BerandaController extends Controller
{
    // Lokasi file di app/Views (tanpa ekstensi, huruf besar-kecil harus sama)
    private const VIEW_BERANDA     = 'pages/main';
    private const VIEW_LAYANAN     = 'pages/Beranda_Layanan';
    private const VIEW_KEPEGAWAIAN = 'pages/kepegawaian';

    // GET /beranda (P1): tujuan setelah pelanggan login
    public function index(): void
    {
        $this->view(self::VIEW_BERANDA);
    }

    // GET /kepegawaian: halaman info dan pendaftaran pegawai (publik)
    public function kepegawaian(): void
    {
        $this->view(self::VIEW_KEPEGAWAIAN);
    }

    // GET /layanan: halaman layanan (katalog)
    public function layanan(): void
    {
        $this->view(self::VIEW_LAYANAN);
    }
}