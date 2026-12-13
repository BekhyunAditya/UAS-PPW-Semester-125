<?php
namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;

/**
 * API Testimoni pelanggan — terhubung ke tabel `ulasan`.
 */
class TestimoniController extends Controller
{
    // GET /api/testimoni
    public function index(): void
    {
        $userId = (int) Auth::pengguna()['id'];

        $items = Database::kueri(
            "SELECT ul.id, ul.pesanan_id, ul.rating, ul.komentar, ul.created_at,
                    u.nama AS nama_pelanggan,
                    l.nama AS layanan_nama,
                    p.kode AS kode_pesanan
               FROM ulasan ul
               JOIN users u ON u.id = ul.pelanggan_id
               LEFT JOIN pesanan p ON p.id = ul.pesanan_id
               LEFT JOIN layanan l ON l.id = p.layanan_id
              ORDER BY ul.id DESC
              LIMIT 30"
        )->fetchAll();

        $pesananSiap = Database::kueri(
            "SELECT p.id, p.kode, p.tanggal, p.status, l.nama AS layanan_nama
               FROM pesanan p
               LEFT JOIN layanan l ON l.id = p.layanan_id
               LEFT JOIN ulasan ul ON ul.pesanan_id = p.id
              WHERE p.pelanggan_id = ?
                AND p.status = 'selesai'
                AND ul.id IS NULL
              ORDER BY p.id DESC",
            [$userId]
        )->fetchAll();

        $this->sukses('Data testimoni', [
            'items'        => $items,
            'pesanan_siap' => $pesananSiap,
        ]);
    }

    // POST /api/testimoni
    public function store(): void
    {
        if ($this->request->jsonRusak()) {
            $this->gagal('Body JSON tidak valid', 400);
            return;
        }

        $userId    = (int) Auth::pengguna()['id'];
        $pesananId = (int) $this->request->input('pesanan_id', 0);
        $rating    = (int) $this->request->input('rating', 5);
        $kota      = trim((string) $this->request->input('kota', ''));
        $judul     = trim((string) $this->request->input('judul', ''));
        $pesan     = trim((string) $this->request->input('pesan', ''));

        if ($pesananId <= 0) {
            $this->gagal('Pilih pesanan yang ingin diulas', 422);
            return;
        }
        if ($rating < 1 || $rating > 5) {
            $this->gagal('Rating harus antara 1 sampai 5', 422);
            return;
        }
        if ($judul === '' || $pesan === '') {
            $this->gagal('Judul dan pesan testimoni wajib diisi', 422);
            return;
        }

        $pesanan = Database::kueri(
            "SELECT id, status FROM pesanan WHERE id = ? AND pelanggan_id = ? LIMIT 1",
            [$pesananId, $userId]
        )->fetch();

        if (!$pesanan) {
            $this->gagal('Pesanan tidak ditemukan', 404);
            return;
        }
        if ($pesanan['status'] !== 'selesai') {
            $this->gagal('Pesanan hanya dapat diulas setelah berstatus selesai', 422);
            return;
        }

        $sudahAda = Database::kueri(
            'SELECT id FROM ulasan WHERE pesanan_id = ? LIMIT 1',
            [$pesananId]
        )->fetch();
        if ($sudahAda) {
            $this->gagal('Pesanan ini sudah pernah diberi testimoni', 409);
            return;
        }

        $header = $judul . ($kota !== '' ? " ($kota)" : '');
        $komentar = $header . "\n" . $pesan;

        Database::kueri(
            'INSERT INTO ulasan (pesanan_id, pelanggan_id, rating, komentar) VALUES (?, ?, ?, ?)',
            [$pesananId, $userId, $rating, $komentar]
        );

        $this->sukses('Testimoni berhasil disimpan', [
            'id' => (int) Database::koneksi()->lastInsertId(),
        ], 201);
    }
}
