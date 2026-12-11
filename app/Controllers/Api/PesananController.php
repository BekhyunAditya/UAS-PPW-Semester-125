<?php
namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;

class PesananController extends Controller
{
    // GET /api/riwayat — riwayat pesanan milik pelanggan yang sedang login
    public function riwayat(): void
    {
        $userId = (int) Auth::pengguna()['id'];
        $sql = 'SELECT p.id, p.kode, p.tanggal, p.jam_mulai, p.alamat, p.total_harga, p.status,
                       l.jenis_tempat AS tipe_lokasi, l.nama AS ukuran, tk.nama AS tingkat_kotor
                FROM pesanan p
                LEFT JOIN layanan l ON l.id = p.layanan_id
                LEFT JOIN tingkat_kotor tk ON tk.id = p.tingkat_kotor_id
                WHERE p.pelanggan_id = ?
                ORDER BY p.id DESC';
        $daftar = Database::kueri($sql, [$userId])->fetchAll();
        $this->sukses('Riwayat pemesanan', $daftar);
    }

    // POST /api/pesanan/estimasi — belum diimplementasikan (menunggu model Pesanan::hitungHarga)
    public function estimasi(): void
    {
        $this->gagal('Estimasi harga belum diimplementasikan', 501);
    }
}
