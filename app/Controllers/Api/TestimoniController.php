<?php
namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Ulasan;

/**
 * API Testimoni pelanggan — terhubung ke tabel `ulasan` melalui Model Ulasan.
 */
class TestimoniController extends Controller
{
    // GET /api/testimoni
    public function index(): void
    {
        $userId = (int) Auth::pengguna()['id'];

        $this->sukses('Data testimoni', [
            'items'        => Ulasan::terbaru(30),
            'pesanan_siap' => Ulasan::pesananSiapUntukPelanggan($userId),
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

        try {
            $id = Ulasan::simpanDariPelanggan($pesananId, $userId, $rating, $kota, $judul, $pesan);
            $this->sukses('Testimoni berhasil disimpan', ['id' => $id], 201);
        } catch (\RuntimeException $e) {
            $this->gagal($e->getMessage(), 404);
        } catch (\InvalidArgumentException $e) {
            $this->gagal($e->getMessage(), 422);
        } catch (\DomainException $e) {
            $this->gagal($e->getMessage(), 409);
        }
    }
}
