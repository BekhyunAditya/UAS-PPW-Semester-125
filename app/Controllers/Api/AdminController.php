<?php
namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;

/**
 * API Operasional Admin:
 * - Penugasan (daftar karyawan, alat, jadwal aktif, pesanan siap tugas, simpan penugasan)
 * - Gudang (daftar alat, bahan, catatan barang)
 * - Karyawan & Gaji (daftar gaji periode berjalan, konfirmasi kirim gaji)
 */
class AdminController extends Controller
{
    // GET /api/admin/penugasan
    public function penugasanIndex(): void
    {
        $karyawan = Database::kueri(
            'SELECT k.id, k.kode_karyawan, k.jabatan, k.nama, k.no_hp,
                    EXISTS(
                        SELECT 1 FROM penugasan pg
                        JOIN pesanan ps ON ps.id = pg.pesanan_id
                        WHERE pg.karyawan_id = k.id
                          AND ps.status IN (\'ditugaskan\', \'dikerjakan\')
                    ) AS sedang_bertugas
               FROM karyawan k
              WHERE k.aktif = 1
              ORDER BY k.nama'
        )->fetchAll();

        $alat = Database::kueri(
            'SELECT a.id, a.nama, a.kode_aset, a.tarif_pakai, a.status_aset,
                    EXISTS(
                        SELECT 1 FROM peminjaman_alat pa
                        WHERE pa.alat_id = a.id
                          AND pa.status IN (\'dialokasikan\', \'dipinjamkan\')
                    ) AS sedang_dipinjam
               FROM alat a
              WHERE a.status_aset = \'aktif\'
              ORDER BY a.nama'
        )->fetchAll();

        $jadwalAktif = Database::kueri(
            'SELECT p.id, p.kode, p.tanggal, p.jam_mulai, p.jam_selesai_estimasi, p.status,
                    p.pool_insentif, l.nama AS layanan_nama, u.nama AS nama_pelanggan,
                    (SELECT k2.nama FROM penugasan pg
                       JOIN karyawan k2 ON k2.id = pg.karyawan_id
                      WHERE pg.pesanan_id = p.id AND pg.peran_tim = \'ketua\' LIMIT 1) AS nama_ketua,
                    (SELECT COUNT(*) FROM penugasan pg WHERE pg.pesanan_id = p.id) AS jumlah_tim
               FROM pesanan p
               LEFT JOIN layanan l ON l.id = p.layanan_id
               LEFT JOIN users u ON u.id = p.pelanggan_id
              WHERE p.status IN (\'ditugaskan\', \'dikerjakan\')
              ORDER BY p.tanggal ASC, p.jam_mulai ASC'
        )->fetchAll();

        $siapTugas = Database::kueri(
            'SELECT p.id, p.kode, p.tanggal, p.jam_mulai, p.jam_selesai_estimasi, p.alamat, p.catatan,
                    p.total_harga, l.nama AS layanan_nama, l.jenis_tempat, tk.nama AS tingkat_kotor,
                    u.nama AS nama_pelanggan, u.no_hp AS no_hp_pelanggan
               FROM pesanan p
               LEFT JOIN layanan l ON l.id = p.layanan_id
               LEFT JOIN tingkat_kotor tk ON tk.id = p.tingkat_kotor_id
               LEFT JOIN users u ON u.id = p.pelanggan_id
              WHERE p.status = \'dibayar\'
              ORDER BY p.tanggal ASC, p.jam_mulai ASC, p.id ASC'
        )->fetchAll();

        $this->sukses('Data penugasan', [
            'karyawan'     => $karyawan,
            'alat'         => $alat,
            'jadwal_aktif' => $jadwalAktif,
            'siap_tugas'   => $siapTugas,
        ]);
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
            $hasil = Database::transaksi(function () use ($pesananId, $ketuaId, $timIds, $alatIds, $insentif, $kontribusi, $adminId): array {
                $p = Database::kueri(
                    'SELECT id, kode, tanggal, jam_selesai_estimasi, status FROM pesanan WHERE id = ? FOR UPDATE',
                    [$pesananId]
                )->fetch();

                if (!$p) {
                    throw new \RuntimeException('Pesanan tidak ditemukan');
                }
                if ($p['status'] !== 'dibayar') {
                    throw new \DomainException('Pesanan harus berstatus dibayar sebelum ditugaskan');
                }

                $totalBobot = 0.0;
                foreach ($timIds as $kid) {
                    $totalBobot += ($kid === $ketuaId) ? 1.5 : 1.0;
                }

                foreach ($timIds as $kid) {
                    $peran = ($kid === $ketuaId) ? 'ketua' : 'anggota';
                    $bobot = ($kid === $ketuaId) ? 1.5 : 1.0;
                    $jatah = $totalBobot > 0 ? round(($insentif * $bobot) / $totalBobot, 3) : 0;

                    Database::kueri(
                        'INSERT INTO penugasan (pesanan_id, karyawan_id, peran_tim, bobot, insentif, bonus_kepuasan, ditugaskan_oleh)
                         VALUES (?, ?, ?, ?, ?, 0, ?)',
                        [$pesananId, $kid, $peran, $bobot, $jatah, $adminId]
                    );
                }

                $biayaAlat = 0.0;
                $batasKembali = ($p['tanggal'] ?? date('Y-m-d')) . ' ' . ($p['jam_selesai_estimasi'] ?? '17:00:00');
                foreach ($alatIds as $aid) {
                    $alat = Database::kueri('SELECT id, tarif_pakai FROM alat WHERE id = ? AND status_aset = \'aktif\'', [$aid])->fetch();
                    if (!$alat) {
                        continue;
                    }
                    $tarif = (float) ($alat['tarif_pakai'] ?? 0);
                    $biayaAlat += $tarif;
                    Database::kueri(
                        'INSERT INTO peminjaman_alat (pesanan_id, alat_id, karyawan_id, status, dialokasikan_pada, batas_kembali, kondisi_keluar, biaya_pakai, dicatat_oleh)
                         VALUES (?, ?, ?, \'dialokasikan\', NOW(), ?, \'baik\', ?, ?)',
                        [$pesananId, $aid, $ketuaId, $batasKembali, $tarif, $adminId]
                    );
                }

                Database::kueri(
                    'UPDATE pesanan SET status = \'ditugaskan\', pool_insentif = ?, biaya_alat = ? WHERE id = ?',
                    [$insentif, $biayaAlat, $pesananId]
                );

                $catatan = 'Tim ditugaskan oleh admin' . ($kontribusi !== '' ? " ($kontribusi)" : '');
                Database::kueri(
                    'INSERT INTO riwayat_status (pesanan_id, status_lama, status_baru, diubah_oleh, catatan)
                     VALUES (?, \'dibayar\', \'ditugaskan\', ?, ?)',
                    [$pesananId, $adminId, $catatan]
                );

                return ['id' => $pesananId, 'kode' => $p['kode'], 'status' => 'ditugaskan'];
            });

            $this->sukses('Penugasan berhasil disimpan', $hasil, 201);
        } catch (\DomainException $e) {
            $this->gagal($e->getMessage(), 409);
        } catch (\RuntimeException $e) {
            $this->gagal($e->getMessage(), 404);
        }
    }

    // GET /api/admin/gudang
    public function gudangIndex(): void
    {
        $alat = Database::kueri(
            'SELECT a.id, a.nama, a.kode_aset, a.tarif_pakai, a.status_aset,
                    EXISTS(
                        SELECT 1 FROM peminjaman_alat pa
                        WHERE pa.alat_id = a.id
                          AND pa.status IN (\'dialokasikan\', \'dipinjamkan\')
                    ) AS sedang_dipinjam
               FROM alat a
              ORDER BY a.nama, a.kode_aset'
        )->fetchAll();

        $bahan = Database::kueri(
            'SELECT id, nama, stok, stok_minimum, harga_per_satuan FROM bahan ORDER BY nama'
        )->fetchAll();

        $catatan = Database::kueri(
            'SELECT id, periode, keterangan FROM biaya_operasional
              WHERE kategori = \'perlengkapan_kantor\'
              ORDER BY id DESC LIMIT 30'
        )->fetchAll();

        $this->sukses('Data gudang', [
            'alat'    => $alat,
            'bahan'   => $bahan,
            'catatan' => $catatan,
        ]);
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

        $periode    = date('Ym');
        $keterangan = $barang . ' — ' . $ket;
        $adminId    = (int) Auth::pengguna()['id'];

        Database::kueri(
            'INSERT INTO biaya_operasional (periode, kategori, jumlah, keterangan, dicatat_oleh)
             VALUES (?, \'perlengkapan_kantor\', 0, ?, ?)',
            [$periode, $keterangan, $adminId]
        );

        $this->sukses('Catatan gudang tersimpan', [
            'id'         => (int) Database::koneksi()->lastInsertId(),
            'periode'    => $periode,
            'keterangan' => $keterangan,
        ], 201);
    }

    // GET /api/admin/karyawan-gaji
    public function karyawanGajiIndex(): void
    {
        $periodeInput = trim((string) $this->request->query('periode', ''));
        $periode = preg_match('/^\d{6}$/', $periodeInput) ? $periodeInput : date('Ym');
        $rows = Database::kueri(
            'SELECT k.id, k.kode_karyawan, k.jabatan, k.status_kepegawaian, k.nama, k.no_hp,
                    k.gaji_pokok, k.tunjangan_transport, k.tunjangan_jabatan,
                    COALESCE((SELECT SUM(pg.insentif) FROM penugasan pg WHERE pg.karyawan_id = k.id), 0) AS total_insentif,
                    COALESCE((SELECT SUM(pg.bonus_kepuasan) FROM penugasan pg WHERE pg.karyawan_id = k.id), 0) AS total_bonus,
                    COALESCE((SELECT SUM(pt.jumlah) FROM potongan_gaji pt WHERE pt.karyawan_id = k.id AND pt.periode = ? AND pt.status = \'disetujui\'), 0) AS total_potongan,
                    (SELECT sg.status FROM slip_gaji sg WHERE sg.karyawan_id = k.id AND sg.periode = ? ORDER BY sg.id DESC LIMIT 1) AS status_slip,
                    (SELECT COUNT(*) FROM penugasan pg WHERE pg.karyawan_id = k.id) AS jumlah_tugas
               FROM karyawan k
              WHERE k.aktif = 1
              ORDER BY k.nama',
            [$periode, $periode]
        )->fetchAll();

        $this->sukses('Data gaji karyawan', [
            'periode' => $periode,
            'items'   => $rows,
        ]);
    }

    // POST /api/admin/karyawan-gaji/{id}/bayar
    public function karyawanGajiBayar(string $id): void
    {
        if (!ctype_digit($id)) {
            $this->gagal('Karyawan tidak ditemukan', 404);
            return;
        }

        $karyawanId   = (int) $id;
        $periodeInput = trim((string) $this->request->input('periode', ''));
        $periode      = preg_match('/^\d{6}$/', $periodeInput) ? $periodeInput : date('Ym');
        $adminId      = (int) Auth::pengguna()['id'];

        $k = Database::kueri(
            'SELECT k.id, k.gaji_pokok, k.tunjangan_transport, k.tunjangan_jabatan,
                    COALESCE((SELECT SUM(pg.insentif) FROM penugasan pg WHERE pg.karyawan_id = k.id), 0) AS total_insentif,
                    COALESCE((SELECT SUM(pg.bonus_kepuasan) FROM penugasan pg WHERE pg.karyawan_id = k.id), 0) AS total_bonus,
                    COALESCE((SELECT SUM(pt.jumlah) FROM potongan_gaji pt WHERE pt.karyawan_id = k.id AND pt.periode = ? AND pt.status = \'disetujui\'), 0) AS total_potongan
               FROM karyawan k
              WHERE k.id = ? AND k.aktif = 1',
            [$periode, $karyawanId]
        )->fetch();

        if (!$k) {
            $this->gagal('Karyawan tidak ditemukan', 404);
            return;
        }

        $gajiPokok   = (float) $k['gaji_pokok'];
        $tunjTrans   = (float) ($k['tunjangan_transport'] ?? 0);
        $tunjJab     = (float) ($k['tunjangan_jabatan'] ?? 0);
        $insentif    = (float) $k['total_insentif'];
        $bonus       = (float) $k['total_bonus'];
        $potongan    = (float) $k['total_potongan'];
        $diterima    = max(0.0, $gajiPokok + $tunjTrans + $tunjJab + $insentif + $bonus - $potongan);

        $existing = Database::kueri(
            'SELECT id, status FROM slip_gaji WHERE karyawan_id = ? AND periode = ? ORDER BY id DESC LIMIT 1',
            [$karyawanId, $periode]
        )->fetch();

        if ($existing && $existing['status'] === 'dibayar') {
            $this->gagal('Gaji periode ini sudah dibayarkan', 409);
            return;
        }

        if ($existing) {
            Database::kueri(
                'UPDATE slip_gaji
                    SET gaji_pokok = ?, tunjangan_transport = ?, tunjangan_jabatan = ?,
                        total_insentif = ?, total_bonus = ?, total_potongan = ?, gaji_diterima = ?,
                        status = \'dibayar\', dibayar_pada = NOW(), dibuat_oleh = ?
                  WHERE id = ?',
                [$gajiPokok, $tunjTrans, $tunjJab, $insentif, $bonus, $potongan, $diterima, $adminId, (int) $existing['id']]
            );
        } else {
            Database::kueri(
                'INSERT INTO slip_gaji (karyawan_id, periode, gaji_pokok, tunjangan_transport, tunjangan_jabatan,
                                        total_insentif, total_bonus, total_potongan, gaji_diterima, status, dibayar_pada, dibuat_oleh)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, \'dibayar\', NOW(), ?)',
                [$karyawanId, $periode, $gajiPokok, $tunjTrans, $tunjJab, $insentif, $bonus, $potongan, $diterima, $adminId]
            );
        }

        $this->sukses('Gaji berhasil dikirim', [
            'karyawan_id'   => $karyawanId,
            'periode'       => $periode,
            'gaji_diterima' => $diterima,
            'status'        => 'dibayar',
        ]);
    }

    // POST /api/admin/karyawan
    public function karyawanStore(): void
    {
        if ($this->request->jsonRusak()) {
            $this->gagal('Body JSON tidak valid', 400);
            return;
        }

        $nama       = trim((string) $this->request->input('nama', ''));
        $noHp       = trim((string) $this->request->input('no_hp', ''));
        $jabatan    = null;
        $status     = null;
        $gajiPokok  = (float) $this->request->input('gaji_pokok', 0);
        $tunjTrans  = (float) $this->request->input('tunjangan_transport', 0);
        $tunjJab    = 0.0;

        if ($nama === '') {
            $this->gagal('Nama karyawan wajib diisi', 422);
            return;
        }
        if ($gajiPokok < 0 || $tunjTrans < 0) {
            $this->gagal('Nominal gaji dan tunjangan tidak boleh negatif', 422);
            return;
        }

        $maxId = (int) (Database::kueri('SELECT COALESCE(MAX(id), 0) AS m FROM karyawan')->fetch()['m'] ?? 0);
        $kode  = 'KRY-' . str_pad((string) ($maxId + 1), 3, '0', STR_PAD_LEFT);
        while (Database::kueri('SELECT 1 FROM karyawan WHERE kode_karyawan = ? LIMIT 1', [$kode])->fetch()) {
            $maxId++;
            $kode = 'KRY-' . str_pad((string) ($maxId + 1), 3, '0', STR_PAD_LEFT);
        }

        Database::kueri(
            'INSERT INTO karyawan (user_id, nama, no_hp, kode_karyawan, jabatan, status_kepegawaian, tanggal_masuk, gaji_pokok, tunjangan_transport, tunjangan_jabatan, aktif)
             VALUES (NULL, ?, ?, ?, ?, ?, CURDATE(), ?, ?, ?, 1)',
            [$nama, $noHp !== '' ? $noHp : null, $kode, $jabatan, $status, $gajiPokok, $tunjTrans, $tunjJab]
        );

        $this->sukses('Karyawan berhasil ditambahkan', [
            'id'            => (int) Database::koneksi()->lastInsertId(),
            'kode_karyawan' => $kode,
            'nama'          => $nama,
            'jabatan'       => $jabatan,
        ], 201);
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

        $karyawanId = (int) $id;
        $existing = Database::kueri('SELECT id FROM karyawan WHERE id = ? LIMIT 1', [$karyawanId])->fetch();
        if (!$existing) {
            $this->gagal('Karyawan tidak ditemukan', 404);
            return;
        }

        $nama      = trim((string) $this->request->input('nama', ''));
        $noHp      = trim((string) $this->request->input('no_hp', ''));
        $jabatan   = null;
        $status    = null;
        $gajiPokok = (float) $this->request->input('gaji_pokok', 0);
        $tunjTrans = (float) $this->request->input('tunjangan_transport', 0);
        $tunjJab   = 0.0;
        $aktif     = $this->request->input('aktif', 1) ? 1 : 0;

        if ($nama === '') {
            $this->gagal('Nama karyawan wajib diisi', 422);
            return;
        }
        if ($gajiPokok < 0 || $tunjTrans < 0) {
            $this->gagal('Nominal gaji dan tunjangan tidak boleh negatif', 422);
            return;
        }

        Database::kueri(
            'UPDATE karyawan
                SET nama = ?, no_hp = ?, jabatan = ?, status_kepegawaian = ?,
                    gaji_pokok = ?, tunjangan_transport = ?, tunjangan_jabatan = ?, aktif = ?
              WHERE id = ?',
            [$nama, $noHp !== '' ? $noHp : null, $jabatan, $status, $gajiPokok, $tunjTrans, $tunjJab, $aktif, $karyawanId]
        );

        $this->sukses($aktif ? 'Data karyawan berhasil diperbarui' : 'Karyawan dinonaktifkan', [
            'id' => $karyawanId,
            'aktif' => $aktif,
        ]);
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

        $karyawanId   = (int) $id;
        $periodeInput = trim((string) $this->request->input('periode', ''));
        $periode      = preg_match('/^\d{6}$/', $periodeInput) ? $periodeInput : date('Ym');
        $jenis        = trim((string) $this->request->input('jenis', 'lainnya'));
        $jumlah       = (float) $this->request->input('jumlah', 0);
        $keterangan   = trim((string) $this->request->input('keterangan', ''));
        $adminId      = (int) Auth::pengguna()['id'];

        if (!in_array($jenis, ['kerusakan_alat', 'kehilangan_alat', 'lainnya'], true)) {
            $jenis = 'lainnya';
        }
        if ($jumlah <= 0) {
            $this->gagal('Nominal potongan harus lebih dari 0', 422);
            return;
        }

        $slip = Database::kueri(
            'SELECT status FROM slip_gaji WHERE karyawan_id = ? AND periode = ? ORDER BY id DESC LIMIT 1',
            [$karyawanId, $periode]
        )->fetch();
        if ($slip && $slip['status'] === 'dibayar') {
            $this->gagal('Gaji periode ini sudah dibayar sehingga potongan tidak dapat ditambahkan', 409);
            return;
        }

        Database::kueri(
            'INSERT INTO potongan_gaji (karyawan_id, periode, jenis, jumlah, keterangan, status, diputuskan_oleh)
             VALUES (?, ?, ?, ?, ?, \'disetujui\', ?)',
            [$karyawanId, $periode, $jenis, $jumlah, $keterangan !== '' ? $keterangan : 'Potongan admin', $adminId]
        );

        $this->sukses('Potongan gaji berhasil dicatat', [
            'id' => (int) Database::koneksi()->lastInsertId(),
            'periode' => $periode,
            'jumlah' => $jumlah,
        ], 201);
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

        $duplikat = Database::kueri('SELECT id FROM bahan WHERE nama = ? LIMIT 1', [$nama])->fetch();
        if ($duplikat) {
            $this->gagal('Bahan dengan nama tersebut sudah ada', 409);
            return;
        }

        $adminId = (int) Auth::pengguna()['id'];
        Database::kueri(
            'INSERT INTO bahan (nama, satuan, stok, stok_minimum, harga_per_satuan) VALUES (?, NULL, ?, ?, ?)',
            [$nama, $stok, $stokMinimum, $harga]
        );
        $newId = (int) Database::koneksi()->lastInsertId();

        Database::kueri(
            'INSERT INTO biaya_operasional (periode, kategori, jumlah, keterangan, dicatat_oleh)
             VALUES (?, \'perlengkapan_kantor\', 0, ?, ?)',
            [date('Ym'), "$nama — Bahan baru ditambahkan (Stok awal: $stok)", $adminId]
        );

        $this->sukses('Bahan berhasil ditambahkan', ['id' => $newId, 'nama' => $nama], 201);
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

        $bahanId = (int) $id;
        $delta   = (float) $this->request->input('delta', 0);
        $catatan = trim((string) $this->request->input('catatan', ''));
        $adminId = (int) Auth::pengguna()['id'];

        if ($delta == 0.0) {
            $this->gagal('Perubahan stok tidak boleh 0', 422);
            return;
        }

        try {
            $hasil = Database::transaksi(function () use ($bahanId, $delta, $catatan, $adminId): array {
                $b = Database::kueri('SELECT id, nama, stok FROM bahan WHERE id = ? FOR UPDATE', [$bahanId])->fetch();
                if (!$b) {
                    throw new \RuntimeException('Bahan tidak ditemukan');
                }
                $stokBaru = (float) $b['stok'] + $delta;
                if ($stokBaru < 0) {
                    throw new \DomainException('Stok bahan tidak mencukupi (tidak boleh kurang dari 0)');
                }

                Database::kueri('UPDATE bahan SET stok = ? WHERE id = ?', [$stokBaru, $bahanId]);

                $aksi = $delta > 0 ? ('Tambah +' . $delta) : ('Kurangi ' . $delta);
                $ket  = $b['nama'] . ' — ' . $aksi . ' (Sisa: ' . $stokBaru . ')' . ($catatan !== '' ? " [$catatan]" : '');
                Database::kueri(
                    'INSERT INTO biaya_operasional (periode, kategori, jumlah, keterangan, dicatat_oleh)
                     VALUES (?, \'perlengkapan_kantor\', 0, ?, ?)',
                    [date('Ym'), $ket, $adminId]
                );

                return ['id' => $bahanId, 'nama' => $b['nama'], 'stok' => $stokBaru];
            });

            $this->sukses('Stok bahan diperbarui', $hasil);
        } catch (\DomainException $e) {
            $this->gagal($e->getMessage(), 422);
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

        $maxId = (int) (Database::kueri('SELECT COALESCE(MAX(id), 0) AS m FROM alat')->fetch()['m'] ?? 0);
        $kode  = 'ALT-' . str_pad((string) ($maxId + 1), 3, '0', STR_PAD_LEFT);
        while (Database::kueri('SELECT 1 FROM alat WHERE kode_aset = ? LIMIT 1', [$kode])->fetch()) {
            $maxId++;
            $kode = 'ALT-' . str_pad((string) ($maxId + 1), 3, '0', STR_PAD_LEFT);
        }

        $adminId = (int) Auth::pengguna()['id'];
        Database::kueri(
            'INSERT INTO alat (nama, kode_aset, tanggal_beli, harga_perolehan, tarif_pakai, status_aset)
             VALUES (?, ?, CURDATE(), 0, ?, \'aktif\')',
            [$nama, $kode, $tarif]
        );
        $newId = (int) Database::koneksi()->lastInsertId();

        Database::kueri(
            'INSERT INTO biaya_operasional (periode, kategori, jumlah, keterangan, dicatat_oleh)
             VALUES (?, \'perlengkapan_kantor\', 0, ?, ?)',
            [date('Ym'), "$nama ($kode) — Unit alat baru ditambahkan", $adminId]
        );

        $this->sukses('Unit alat berhasil ditambahkan', ['id' => $newId, 'kode_aset' => $kode], 201);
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

        $alatId = (int) $id;
        $status = trim((string) $this->request->input('status_aset', 'aktif'));
        if (!in_array($status, ['aktif', 'perawatan', 'rusak', 'hilang'], true)) {
            $this->gagal('Status alat tidak valid', 422);
            return;
        }

        $alat = Database::kueri('SELECT id, nama, kode_aset FROM alat WHERE id = ? LIMIT 1', [$alatId])->fetch();
        if (!$alat) {
            $this->gagal('Alat tidak ditemukan', 404);
            return;
        }

        $dipinjam = Database::kueri(
            'SELECT 1 FROM peminjaman_alat WHERE alat_id = ? AND status IN (\'dialokasikan\', \'dipinjamkan\') LIMIT 1',
            [$alatId]
        )->fetch();
        if ($dipinjam) {
            $this->gagal('Alat sedang dialokasikan/dipinjam pada penugasan aktif', 409);
            return;
        }

        $adminId = (int) Auth::pengguna()['id'];
        Database::kueri('UPDATE alat SET status_aset = ? WHERE id = ?', [$status, $alatId]);
        Database::kueri(
            'INSERT INTO biaya_operasional (periode, kategori, jumlah, keterangan, dicatat_oleh)
             VALUES (?, \'perlengkapan_kantor\', 0, ?, ?)',
            [date('Ym'), "{$alat['nama']} ({$alat['kode_aset']}) — Status diubah menjadi $status", $adminId]
        );

        $this->sukses('Status alat diperbarui', ['id' => $alatId, 'status_aset' => $status]);
    }

    // POST /api/admin/penugasan/{id}/selesai
    public function penugasanSelesai(string $id): void
    {
        if (!ctype_digit($id)) {
            $this->gagal('Pesanan tidak ditemukan', 404);
            return;
        }

        $pesananId = (int) $id;
        $adminId   = (int) Auth::pengguna()['id'];

        try {
            $hasil = Database::transaksi(function () use ($pesananId, $adminId): array {
                $p = Database::kueri(
                    'SELECT id, kode, status FROM pesanan WHERE id = ? FOR UPDATE',
                    [$pesananId]
                )->fetch();

                if (!$p) {
                    throw new \RuntimeException('Pesanan tidak ditemukan');
                }
                if (!in_array($p['status'], ['ditugaskan', 'dikerjakan'], true)) {
                    throw new \DomainException('Hanya pesanan berstatus ditugaskan atau dikerjakan yang dapat diselesaikan');
                }

                Database::kueri(
                    "UPDATE pesanan SET status = 'selesai', selesai_pada = NOW() WHERE id = ?",
                    [$pesananId]
                );

                Database::kueri(
                    "UPDATE peminjaman_alat
                        SET status = 'dikembalikan', dikembalikan_pada = NOW(), kondisi_kembali = 'baik'
                      WHERE pesanan_id = ? AND status IN ('dialokasikan', 'dipinjamkan')",
                    [$pesananId]
                );

                Database::kueri(
                    "INSERT INTO riwayat_status (pesanan_id, status_lama, status_baru, diubah_oleh, catatan)
                     VALUES (?, ?, 'selesai', ?, ?)",
                    [$pesananId, $p['status'], $adminId, 'Tugas dinyatakan selesai oleh admin']
                );

                return ['id' => $pesananId, 'kode' => $p['kode'], 'status' => 'selesai'];
            });

            $this->sukses('Tugas selesai, alat & tim tersedia kembali', $hasil);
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

        $alatId  = (int) $id;
        $adminId = (int) Auth::pengguna()['id'];

        $alat = Database::kueri('SELECT id, nama, kode_aset FROM alat WHERE id = ? LIMIT 1', [$alatId])->fetch();
        if (!$alat) {
            $this->gagal('Alat tidak ditemukan', 404);
            return;
        }

        $dipinjam = Database::kueri(
            "SELECT 1 FROM peminjaman_alat WHERE alat_id = ? AND status IN ('dialokasikan', 'dipinjamkan') LIMIT 1",
            [$alatId]
        )->fetch();
        if ($dipinjam) {
            $this->gagal('Alat sedang dipinjam pada penugasan aktif sehingga tidak dapat dihapus', 409);
            return;
        }

        try {
            Database::kueri('DELETE FROM alat WHERE id = ?', [$alatId]);
            Database::kueri(
                "INSERT INTO biaya_operasional (periode, kategori, jumlah, keterangan, dicatat_oleh)
                 VALUES (?, 'perlengkapan_kantor', 0, ?, ?)",
                [date('Ym'), "{$alat['nama']} ({$alat['kode_aset']}) — Unit alat dihapus dari gudang", $adminId]
            );
            $this->sukses('Unit alat berhasil dihapus', ['id' => $alatId]);
        } catch (\PDOException $e) {
            $this->gagal('Alat sudah memiliki riwayat peminjaman di database. Ubah statusnya ke Rusak/Hilang jika tidak dipakai lagi.', 409);
        }
    }

    // POST /api/admin/gudang/bahan/{id}/hapus
    public function gudangBahanDelete(string $id): void
    {
        if (!ctype_digit($id)) {
            $this->gagal('Bahan tidak ditemukan', 404);
            return;
        }

        $bahanId = (int) $id;
        $adminId = (int) Auth::pengguna()['id'];

        $bahan = Database::kueri('SELECT id, nama FROM bahan WHERE id = ? LIMIT 1', [$bahanId])->fetch();
        if (!$bahan) {
            $this->gagal('Bahan tidak ditemukan', 404);
            return;
        }

        try {
            Database::kueri('DELETE FROM bahan WHERE id = ?', [$bahanId]);
            Database::kueri(
                "INSERT INTO biaya_operasional (periode, kategori, jumlah, keterangan, dicatat_oleh)
                 VALUES (?, 'perlengkapan_kantor', 0, ?, ?)",
                [date('Ym'), "{$bahan['nama']} — Bahan dihapus dari gudang", $adminId]
            );
            $this->sukses('Bahan berhasil dihapus', ['id' => $bahanId]);
        } catch (\PDOException $e) {
            $this->gagal('Bahan sudah tercatat dalam riwayat pemakaian/resep sehingga tidak dapat dihapus permanen.', 409);
        }
    }
}
