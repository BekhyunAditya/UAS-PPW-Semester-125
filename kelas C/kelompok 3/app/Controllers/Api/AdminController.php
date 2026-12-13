<?php
namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Gudang;
use App\Models\Karyawan;
use App\Models\Penugasan;

/**
 * API Operasional Admin:
 * - Penugasan (daftar karyawan, alat, jadwal aktif, pesanan siap tugas, simpan & selesaikan penugasan)
 * - Gudang (daftar alat, bahan, catatan barang)
 * - Karyawan & Gaji (daftar gaji periode berjalan, konfirmasi kirim gaji, potongan)
 */
class AdminController extends Controller
{
    // GET /api/admin/penugasan
    public function penugasanIndex(): void
    {
        $this->sukses('Data penugasan', Penugasan::dataDashboard());
    }

    // POST /api/admin/penugasan
    public function penugasanStore(): void
    {
        if ($this->request->jsonRusak()) {
            $this->gagal('Body JSON tidak valid', 400);
            return;
        }

        $pesananId   = (int) $this->request->input('pesanan_id', 0);
        $ketuaId     = (int) $this->request->input('ketua_tim_id', 0);
        $karyawanIds = $this->request->input('karyawan_ids', []);
        $alatIds     = $this->request->input('alat_ids', []);
        $insentif    = (float) $this->request->input('insentif', 0);
        $kontribusi  = trim((string) $this->request->input('kontribusi', ''));

        if ($pesananId <= 0) {
            $this->gagal('Pilih pesanan yang akan ditugaskan', 422);
            return;
        }
        if ($ketuaId <= 0) {
            $this->gagal('Pilih ketua tim terlebih dahulu', 422);
            return;
        }
        if (!is_array($alatIds) || count($alatIds) === 0) {
            $this->gagal('Pilih minimal 1 peralatan', 422);
            return;
        }

        $timIds = [$ketuaId];
        if (is_array($karyawanIds)) {
            foreach ($karyawanIds as $kid) {
                $kid = (int) $kid;
                if ($kid > 0 && !in_array($kid, $timIds, true)) {
                    $timIds[] = $kid;
                }
            }
        }
        $alatIds = array_values(array_unique(array_filter(array_map('intval', $alatIds), fn($id) => $id > 0)));
        $adminId = (int) Auth::pengguna()['id'];

        try {
            $hasil = Penugasan::simpanPenugasan($pesananId, $ketuaId, $timIds, $alatIds, $insentif, $kontribusi, $adminId);
            $this->sukses('Penugasan berhasil disimpan', $hasil, 201);
        } catch (\DomainException $e) {
            $this->gagal($e->getMessage(), 409);
        } catch (\RuntimeException $e) {
            $this->gagal($e->getMessage(), 404);
        }
    }

    // POST /api/admin/penugasan/{id}/selesai
    public function penugasanSelesai(string $id): void
    {
        if (!ctype_digit($id)) {
            $this->gagal('Pesanan tidak ditemukan', 404);
            return;
        }

        try {
            $hasil = Penugasan::tandaiSelesai((int) $id, (int) Auth::pengguna()['id']);
            $this->sukses('Tugas selesai, alat & tim tersedia kembali', $hasil);
        } catch (\DomainException $e) {
            $this->gagal($e->getMessage(), 409);
        } catch (\RuntimeException $e) {
            $this->gagal($e->getMessage(), 404);
        }
    }

    // GET /api/admin/gudang
    public function gudangIndex(): void
    {
        $this->sukses('Data gudang', Gudang::dataDashboard());
    }

    // POST /api/admin/gudang/catatan
    public function gudangCatatan(): void
    {
        if ($this->request->jsonRusak()) {
            $this->gagal('Body JSON tidak valid', 400);
            return;
        }

        $barang = trim((string) $this->request->input('barang', ''));
        $ket    = trim((string) $this->request->input('keterangan', ''));

        if ($barang === '' || $ket === '') {
            $this->gagal('Nama barang dan keterangan wajib diisi', 422);
            return;
        }

        $hasil = Gudang::tambahCatatan($barang, $ket, (int) Auth::pengguna()['id']);
        $this->sukses('Catatan gudang tersimpan', $hasil, 201);
    }

    // POST /api/admin/gudang/bahan
    public function gudangBahanStore(): void
    {
        if ($this->request->jsonRusak()) {
            $this->gagal('Body JSON tidak valid', 400);
            return;
        }

        $nama        = trim((string) $this->request->input('nama', ''));
        $stok        = (float) $this->request->input('stok', 0);
        $stokMinimum = (float) $this->request->input('stok_minimum', 3);
        $harga       = (float) $this->request->input('harga_per_satuan', 0);

        if ($nama === '') {
            $this->gagal('Nama bahan wajib diisi', 422);
            return;
        }
        if ($stok < 0 || $stokMinimum < 0 || $harga < 0) {
            $this->gagal('Stok dan harga tidak boleh negatif', 422);
            return;
        }

        try {
            $hasil = Gudang::tambahBahan($nama, $stok, $stokMinimum, $harga, (int) Auth::pengguna()['id']);
            $this->sukses('Bahan berhasil ditambahkan', $hasil, 201);
        } catch (\DomainException $e) {
            $this->gagal($e->getMessage(), 409);
        }
    }

    // POST /api/admin/gudang/bahan/{id}/stok
    public function gudangBahanStok(string $id): void
    {
        if (!ctype_digit($id)) {
            $this->gagal('Bahan tidak ditemukan', 404);
            return;
        }
        if ($this->request->jsonRusak()) {
            $this->gagal('Body JSON tidak valid', 400);
            return;
        }

        $delta   = (float) $this->request->input('delta', 0);
        $catatan = trim((string) $this->request->input('catatan', ''));
        if ($delta == 0.0) {
            $this->gagal('Perubahan stok tidak boleh 0', 422);
            return;
        }

        try {
            $hasil = Gudang::ubahStokBahan((int) $id, $delta, $catatan, (int) Auth::pengguna()['id']);
            $this->sukses('Stok bahan diperbarui', $hasil);
        } catch (\DomainException $e) {
            $this->gagal($e->getMessage(), 422);
        } catch (\RuntimeException $e) {
            $this->gagal($e->getMessage(), 404);
        }
    }

    // POST /api/admin/gudang/bahan/{id}/hapus
    public function gudangBahanDelete(string $id): void
    {
        if (!ctype_digit($id)) {
            $this->gagal('Bahan tidak ditemukan', 404);
            return;
        }

        try {
            $hasil = Gudang::hapusBahan((int) $id, (int) Auth::pengguna()['id']);
            $this->sukses('Bahan berhasil dihapus', $hasil);
        } catch (\DomainException $e) {
            $this->gagal($e->getMessage(), 409);
        } catch (\RuntimeException $e) {
            $this->gagal($e->getMessage(), 404);
        }
    }

    // POST /api/admin/gudang/alat
    public function gudangAlatStore(): void
    {
        if ($this->request->jsonRusak()) {
            $this->gagal('Body JSON tidak valid', 400);
            return;
        }

        $nama  = trim((string) $this->request->input('nama', ''));
        $tarif = (float) $this->request->input('tarif_pakai', 10000);
        if ($nama === '') {
            $this->gagal('Nama alat wajib diisi', 422);
            return;
        }
        if ($tarif < 0) {
            $this->gagal('Tarif pakai tidak boleh negatif', 422);
            return;
        }

        $hasil = Gudang::tambahAlat($nama, $tarif, (int) Auth::pengguna()['id']);
        $this->sukses('Unit alat berhasil ditambahkan', $hasil, 201);
    }

    // POST /api/admin/gudang/alat/{id}/status
    public function gudangAlatStatus(string $id): void
    {
        if (!ctype_digit($id)) {
            $this->gagal('Alat tidak ditemukan', 404);
            return;
        }
        if ($this->request->jsonRusak()) {
            $this->gagal('Body JSON tidak valid', 400);
            return;
        }

        $status = trim((string) $this->request->input('status_aset', 'aktif'));
        if (!in_array($status, ['aktif', 'perawatan', 'rusak', 'hilang'], true)) {
            $this->gagal('Status alat tidak valid', 422);
            return;
        }

        try {
            $hasil = Gudang::ubahStatusAlat((int) $id, $status, (int) Auth::pengguna()['id']);
            $this->sukses('Status alat diperbarui', $hasil);
        } catch (\DomainException $e) {
            $this->gagal($e->getMessage(), 409);
        } catch (\RuntimeException $e) {
            $this->gagal($e->getMessage(), 404);
        }
    }

    // POST /api/admin/gudang/alat/{id}/hapus
    public function gudangAlatDelete(string $id): void
    {
        if (!ctype_digit($id)) {
            $this->gagal('Alat tidak ditemukan', 404);
            return;
        }

        try {
            $hasil = Gudang::hapusAlat((int) $id, (int) Auth::pengguna()['id']);
            $this->sukses('Unit alat berhasil dihapus', $hasil);
        } catch (\DomainException $e) {
            $this->gagal($e->getMessage(), 409);
        } catch (\RuntimeException $e) {
            $this->gagal($e->getMessage(), 404);
        }
    }

    // GET /api/admin/karyawan-gaji
    public function karyawanGajiIndex(): void
    {
        $periodeInput = trim((string) $this->request->query('periode', ''));
        $periode = preg_match('/^\d{6}$/', $periodeInput) ? $periodeInput : date('Ym');

        $this->sukses('Data gaji karyawan', [
            'periode' => $periode,
            'items'   => Karyawan::daftarGajiPeriode($periode),
        ]);
    }

    // POST /api/admin/karyawan-gaji/{id}/bayar
    public function karyawanGajiBayar(string $id): void
    {
        if (!ctype_digit($id)) {
            $this->gagal('Karyawan tidak ditemukan', 404);
            return;
        }

        $periodeInput = trim((string) $this->request->input('periode', ''));
        $periode      = preg_match('/^\d{6}$/', $periodeInput) ? $periodeInput : date('Ym');

        try {
            $hasil = Karyawan::bayarGaji((int) $id, $periode, (int) Auth::pengguna()['id']);
            $this->sukses('Gaji berhasil dikirim', $hasil);
        } catch (\DomainException $e) {
            $this->gagal($e->getMessage(), 409);
        } catch (\RuntimeException $e) {
            $this->gagal($e->getMessage(), 404);
        }
    }

    // POST /api/admin/karyawan
    public function karyawanStore(): void
    {
        if ($this->request->jsonRusak()) {
            $this->gagal('Body JSON tidak valid', 400);
            return;
        }

        $nama      = trim((string) $this->request->input('nama', ''));
        $noHp      = trim((string) $this->request->input('no_hp', ''));
        $gajiPokok = (float) $this->request->input('gaji_pokok', 0);
        $tunjTrans = (float) $this->request->input('tunjangan_transport', 0);

        if ($nama === '') {
            $this->gagal('Nama karyawan wajib diisi', 422);
            return;
        }
        if ($gajiPokok < 0 || $tunjTrans < 0) {
            $this->gagal('Nominal gaji dan tunjangan tidak boleh negatif', 422);
            return;
        }

        $hasil = Karyawan::tambah($nama, $noHp, $gajiPokok, $tunjTrans);
        $this->sukses('Karyawan berhasil ditambahkan', $hasil, 201);
    }

    // POST /api/admin/karyawan/{id}
    public function karyawanUpdate(string $id): void
    {
        if (!ctype_digit($id)) {
            $this->gagal('Karyawan tidak ditemukan', 404);
            return;
        }
        if ($this->request->jsonRusak()) {
            $this->gagal('Body JSON tidak valid', 400);
            return;
        }

        $nama      = trim((string) $this->request->input('nama', ''));
        $noHp      = trim((string) $this->request->input('no_hp', ''));
        $gajiPokok = (float) $this->request->input('gaji_pokok', 0);
        $tunjTrans = (float) $this->request->input('tunjangan_transport', 0);
        $aktif     = $this->request->input('aktif', 1) ? 1 : 0;

        if ($nama === '') {
            $this->gagal('Nama karyawan wajib diisi', 422);
            return;
        }
        if ($gajiPokok < 0 || $tunjTrans < 0) {
            $this->gagal('Nominal gaji dan tunjangan tidak boleh negatif', 422);
            return;
        }

        try {
            $hasil = Karyawan::perbarui((int) $id, $nama, $noHp, $gajiPokok, $tunjTrans, $aktif);
            $this->sukses($aktif ? 'Data karyawan berhasil diperbarui' : 'Karyawan dinonaktifkan', $hasil);
        } catch (\RuntimeException $e) {
            $this->gagal($e->getMessage(), 404);
        }
    }

    // POST /api/admin/karyawan-gaji/{id}/potongan
    public function karyawanPotongan(string $id): void
    {
        if (!ctype_digit($id)) {
            $this->gagal('Karyawan tidak ditemukan', 404);
            return;
        }
        if ($this->request->jsonRusak()) {
            $this->gagal('Body JSON tidak valid', 400);
            return;
        }

        $periodeInput = trim((string) $this->request->input('periode', ''));
        $periode      = preg_match('/^\d{6}$/', $periodeInput) ? $periodeInput : date('Ym');
        $jenis        = trim((string) $this->request->input('jenis', 'lainnya'));
        $jumlah       = (float) $this->request->input('jumlah', 0);
        $keterangan   = trim((string) $this->request->input('keterangan', ''));

        if (!in_array($jenis, ['kerusakan_alat', 'kehilangan_alat', 'lainnya'], true)) {
            $jenis = 'lainnya';
        }
        if ($jumlah <= 0) {
            $this->gagal('Nominal potongan harus lebih dari 0', 422);
            return;
        }

        try {
            $hasil = Karyawan::catatPotongan((int) $id, $periode, $jenis, $jumlah, $keterangan, (int) Auth::pengguna()['id']);
            $this->sukses('Potongan gaji berhasil dicatat', $hasil, 201);
        } catch (\DomainException $e) {
            $this->gagal($e->getMessage(), 409);
        }
    }
}
