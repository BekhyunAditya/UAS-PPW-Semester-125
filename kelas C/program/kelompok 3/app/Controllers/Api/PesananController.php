<?php
namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Pengaturan;
use App\Models\Pesanan;

class PesananController extends Controller
{
    // GET /api/riwayat — riwayat pesanan milik pelanggan yang sedang login
    public function riwayat(): void
    {
        $this->sukses('Riwayat pemesanan', Pesanan::riwayatPelanggan((int) Auth::pengguna()['id']));
    }

    // POST /api/pesanan/estimasi — menghitung harga dari pilihan booking, tanpa menyimpan
    public function estimasi(): void
    {
        if ($this->request->jsonRusak()) {
            $this->gagal('Body JSON tidak valid', 400);
            return;
        }

        $p      = $this->pilihan();
        $errors = $this->validasiPilihan($p);
        if ($errors) {
            $this->gagal('Validasi gagal', 422, $errors);
            return;
        }

        $hasil = Pesanan::dariPilihan($p['jenis_tempat'], $p['ukuran'], $p['kondisi']);
        $this->sukses('Estimasi harga berhasil dihitung', $this->ringkasHarga($hasil));
    }

    // POST /api/pesanan — membuat pesanan (pelanggan, butuh token CSRF)
    public function store(): void
    {
        if ($this->request->jsonRusak()) {
            $this->gagal('Body JSON tidak valid', 400);
            return;
        }

        $p      = $this->pilihan();
        $errors = $this->validasiPilihan($p);

        $alamat  = $this->teks('alamat');
        $nama    = $this->teks('nama_pemesan');
        $telepon = $this->teks('no_telepon');
        $catatan = $this->teks('catatan');
        $tanggal = $this->teks('tanggal');
        $waktu   = Pesanan::slotWaktu($this->teks('waktu'));

        if ($nama === '' || mb_strlen($nama) > 64) {
            $errors['nama_pemesan'] = 'Nama pemesan wajib diisi (maksimal 64 karakter)';
        }
        if (!preg_match('/^[0-9+][0-9\s-]{7,18}$/', $telepon)) {
            $errors['no_telepon'] = 'Nomor telepon tidak valid (hanya angka, minimal 8 digit)';
        }
        if (mb_strlen($alamat) < 10 || mb_strlen($alamat) > 255) {
            $errors['alamat'] = 'Alamat lengkap 10 sampai 255 karakter';
        }
        if (mb_strlen($catatan) > 500) {
            $errors['catatan'] = 'Catatan maksimal 500 karakter';
        }
        if ($waktu === null) {
            $errors['waktu'] = 'Waktu pembersihan tidak valid';
        }
        if (!Pesanan::tanggalValid($tanggal, Pengaturan::semua())) {
            $errors['tanggal'] = 'Pesanan minimal dibuat H+1 (mulai besok)';
        }
        if ($errors) {
            $this->gagal('Validasi gagal', 422, $errors);
            return;
        }

        // Kolom nama dan telepon per pesanan belum ada di tabel pesanan, jadi disimpan di catatan
        $isiCatatan = 'Pemesan: ' . $nama . ' | Telp: ' . $telepon . ($catatan !== '' ? "\n" . $catatan : '');

        $pesanan = Pesanan::buatDariBooking((int) Auth::pengguna()['id'], [
            'jenis_tempat' => $p['jenis_tempat'],
            'ukuran'       => $p['ukuran'],
            'kondisi'      => $p['kondisi'],
            'tanggal'      => $tanggal,
            'jam_mulai'    => $waktu[0],
            'jam_selesai'  => $waktu[1],
            'alamat'       => $alamat,
            'catatan'      => $isiCatatan,
        ]);

        $pesanan['whatsapp_admin'] = preg_replace('/[^0-9]/', '', (string) config('whatsapp_admin', '6281234567890'));
        $pesanan['redirect'] = url('/profil') . '#riwayat';
        $this->sukses('Pesanan berhasil dibuat', $pesanan, 201);
    }

    // GET /api/pesanan/{id} — detail pesanan (pemilik atau Admin)
    public function show(string $id): void
    {
        if (!ctype_digit($id)) {
            $this->gagal('Pesanan tidak ditemukan', 404);
            return;
        }

        $pesanan = Pesanan::detail((int) $id);
        if (!$pesanan) {
            $this->gagal('Pesanan tidak ditemukan', 404);
            return;
        }

        $user = Auth::pengguna();
        if ($user['role'] !== 'admin' && (int) $pesanan['pelanggan_id'] !== (int) $user['id']) {
            $this->gagal('Tidak punya akses ke pesanan ini', 403);
            return;
        }

        $pesanan['whatsapp_admin'] = preg_replace('/[^0-9]/', '', (string) config('whatsapp_admin', '6281234567890'));
        $this->sukses('Detail pesanan', $pesanan);
    }


    // GET /api/admin/pesanan — daftar semua pesanan untuk dashboard admin
    public function adminIndex(): void
    {
        $this->sukses('Daftar pesanan', Pesanan::daftarUntukAdmin());
    }

    // POST /api/admin/pesanan/{id}/konfirmasi — konfirmasi pembayaran oleh admin
    public function konfirmasi(string $id): void
    {
        if (!ctype_digit($id)) {
            $this->gagal('Pesanan tidak ditemukan', 404);
            return;
        }

        try {
            $hasil = Pesanan::konfirmasiPembayaran((int) $id, (int) Auth::pengguna()['id']);
            $this->sukses('Pembayaran berhasil dikonfirmasi', $hasil);
        } catch (\DomainException $e) {
            $this->gagal($e->getMessage(), 409);
        } catch (\RuntimeException $e) {
            $this->gagal($e->getMessage(), 404);
        }
    }

    // POST /api/pesanan/{id}/batal — membatalkan pesanan milik pelanggan yang belum ditugaskan
    public function batal(string $id): void
    {
        if (!ctype_digit($id)) {
            $this->gagal('Pesanan tidak ditemukan', 404);
            return;
        }

        $alasan = mb_substr($this->teks('alasan'), 0, 255);
        try {
            $hasil = Pesanan::batalkanOlehPelanggan((int) $id, (int) Auth::pengguna()['id'], $alasan);
            $this->sukses('Pesanan berhasil dibatalkan', $hasil);
        } catch (\InvalidArgumentException $e) {
            $this->gagal($e->getMessage(), 403);
        } catch (\DomainException $e) {
            $this->gagal($e->getMessage(), 409);
        } catch (\RuntimeException $e) {
            $this->gagal($e->getMessage(), 404);
        }
    }

    // POST /api/admin/pesanan/{id}/tolak — menolak pembayaran oleh admin
    public function tolak(string $id): void
    {
        if (!ctype_digit($id)) {
            $this->gagal('Pesanan tidak ditemukan', 404);
            return;
        }

        $alasan = mb_substr($this->teks('alasan'), 0, 255);
        try {
            $hasil = Pesanan::tolakPembayaran((int) $id, (int) Auth::pengguna()['id'], $alasan);
            $this->sukses('Pembayaran ditolak dan pesanan dibatalkan', $hasil);
        } catch (\DomainException $e) {
            $this->gagal($e->getMessage(), 409);
        } catch (\RuntimeException $e) {
            $this->gagal($e->getMessage(), 404);
        }
    }

    // ------------------------------------------------------------------

    /** Membaca satu input sebagai teks (nilai bukan teks dianggap kosong). */
    private function teks(string $kunci): string
    {
        $nilai = $this->request->input($kunci, '');
        return is_string($nilai) ? trim($nilai) : '';
    }

    private function pilihan(): array
    {
        return [
            'jenis_tempat' => $this->teks('jenis_tempat'),
            'ukuran'       => $this->teks('ukuran'),
            'kondisi'      => $this->teks('kondisi'),
        ];
    }

    private function validasiPilihan(array $p): array
    {
        $errors = [];
        if (!in_array($p['jenis_tempat'], Pesanan::JENIS_TEMPAT, true)) {
            $errors['jenis_tempat'] = 'Jenis tempat harus rumah, kantor, atau acara';
        }
        if (!in_array($p['ukuran'], Pesanan::UKURAN, true)) {
            $errors['ukuran'] = 'Ukuran harus kecil, sedang, atau besar';
        }
        if (!array_key_exists($p['kondisi'], Pesanan::KONDISI)) {
            $errors['kondisi'] = 'Kondisi harus biasa, sedang, atau sangat';
        }
        return $errors;
    }

    private function ringkasHarga(array $hasil): array
    {
        $h = $hasil['harga'];
        return [
            'layanan'            => $hasil['layanan']['nama'],
            'tingkat_kotor'      => $hasil['tingkat']['nama'],
            'dasar'              => $h['dasar'],
            'faktor_kotor'       => $h['faktor_kotor'],
            'subtotal'           => $h['subtotal'],
            'biaya_tambahan'     => $h['biaya_tambahan'],
            'total_harga'        => $h['total_harga'],
            'petugas_disarankan' => $h['petugas_disarankan'],
            'skema_bayar'        => $h['skema_bayar'],
            'dp'                 => $h['dp'],
            'pelunasan'          => $h['pelunasan'],
        ];
    }
}