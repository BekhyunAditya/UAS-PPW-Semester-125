<?php
namespace App\Controllers;

use App\Core\Controller;

class BerandaController extends Controller
{
    // Lokasi file di app/Views (tanpa ekstensi, huruf besar-kecil harus sama)
    private const VIEW_BERANDA     = 'pages/main';
    private const VIEW_LAYANAN     = 'pages/Beranda_Layanan';
    private const VIEW_KEPEGAWAIAN = 'pages/kepegawaian';
    private const VIEW_LOKASI      = 'pages/lokasi';
    private const VIEW_TESTIMONI   = 'pages/testimoni';

    // GET /beranda (P1): tujuan setelah pelanggan login
    public function index(): void
    {
        $this->view(self::VIEW_BERANDA);
    }

    // GET /profil: profil pelanggan (data dimuat lewat /api/profil)
    public function profil(): void
    {
        $this->view('pages/profile');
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

    // GET /lokasi: halaman jangkauan lokasi & kantor pusat (publik)
    public function lokasi(): void
    {
        $this->view(self::VIEW_LOKASI);
    }

    // GET /testimoni: halaman testimoni pelanggan (wajib login pelanggan)
    public function testimoni(): void
    {
        $this->view(self::VIEW_TESTIMONI);
    }
}