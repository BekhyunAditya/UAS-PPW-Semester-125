<?php
namespace App\Models;

use App\Core\Database;
use App\Core\Model;

/**
 * Penugasan — pengelolaan tim, alokasi alat, dan penyelesaian tugas admin.
 */
class Penugasan extends Model
{
    protected static string $tabel = 'penugasan';
    protected static array $boleh  = [];

    /** Mengambil data karyawan, alat aktif, jadwal berjalan, dan pesanan siap tugas. */
    public static function dataDashboard(): array
    {
        $karyawan = Database::kueri(
            "SELECT k.id, k.kode_karyawan, k.jabatan, k.nama, k.no_hp,
                    EXISTS(
                        SELECT 1 FROM penugasan pg
                        JOIN pesanan ps ON ps.id = pg.pesanan_id
                        WHERE pg.karyawan_id = k.id
                          AND ps.status IN ('ditugaskan', 'dikerjakan')
                    ) AS sedang_bertugas
               FROM karyawan k
              WHERE k.aktif = 1
              ORDER BY k.nama"
        )->fetchAll();

        $alat = Database::kueri(
            "SELECT a.id, a.nama, a.kode_aset, a.tarif_pakai, a.status_aset,
                    EXISTS(
                        SELECT 1 FROM peminjaman_alat pa
                        WHERE pa.alat_id = a.id
                          AND pa.status IN ('dialokasikan', 'dipinjamkan')
                    ) AS sedang_dipinjam
               FROM alat a
              WHERE a.status_aset = 'aktif'
              ORDER BY a.nama"
        )->fetchAll();

        $jadwalAktif = Database::kueri(
            "SELECT p.id, p.kode, p.tanggal, p.jam_mulai, p.jam_selesai_estimasi, p.status,
                    p.pool_insentif, l.nama AS layanan_nama, u.nama AS nama_pelanggan,
                    (SELECT k2.nama FROM penugasan pg
                       JOIN karyawan k2 ON k2.id = pg.karyawan_id
                      WHERE pg.pesanan_id = p.id AND pg.peran_tim = 'ketua' LIMIT 1) AS nama_ketua,
                    (SELECT COUNT(*) FROM penugasan pg WHERE pg.pesanan_id = p.id) AS jumlah_tim
               FROM pesanan p
               LEFT JOIN layanan l ON l.id = p.layanan_id
               LEFT JOIN users u ON u.id = p.pelanggan_id
              WHERE p.status IN ('ditugaskan', 'dikerjakan')
              ORDER BY p.tanggal ASC, p.jam_mulai ASC"
        )->fetchAll();

        $siapTugas = Database::kueri(
            "SELECT p.id, p.kode, p.tanggal, p.jam_mulai, p.jam_selesai_estimasi, p.alamat, p.catatan,
                    p.total_harga, l.nama AS layanan_nama, l.jenis_tempat, tk.nama AS tingkat_kotor,
                    u.nama AS nama_pelanggan, u.no_hp AS no_hp_pelanggan
               FROM pesanan p
               LEFT JOIN layanan l ON l.id = p.layanan_id
               LEFT JOIN tingkat_kotor tk ON tk.id = p.tingkat_kotor_id
               LEFT JOIN users u ON u.id = p.pelanggan_id
              WHERE p.status = 'dibayar'
              ORDER BY p.tanggal ASC, p.jam_mulai ASC, p.id ASC"
        )->fetchAll();

        return [
            'karyawan'     => $karyawan,
            'alat'         => $alat,
            'jadwal_aktif' => $jadwalAktif,
            'siap_tugas'   => $siapTugas,
        ];
    }

    /** Menyimpan penugasan tim + alokasi alat dan mengubah status pesanan menjadi 'ditugaskan'. */
    public static function simpanPenugasan(
        int $pesananId,
        int $ketuaId,
        array $timIds,
        array $alatIds,
        float $insentif,
        string $kontribusi,
        int $adminId
    ): array {
        return Database::transaksi(function () use ($pesananId, $ketuaId, $timIds, $alatIds, $insentif, $kontribusi, $adminId): array {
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
                $alat = Database::kueri("SELECT id, tarif_pakai FROM alat WHERE id = ? AND status_aset = 'aktif'", [$aid])->fetch();
                if (!$alat) {
                    continue;
                }
                $tarif = (float) ($alat['tarif_pakai'] ?? 0);
                $biayaAlat += $tarif;
                Database::kueri(
                    "INSERT INTO peminjaman_alat (pesanan_id, alat_id, karyawan_id, status, dialokasikan_pada, batas_kembali, kondisi_keluar, biaya_pakai, dicatat_oleh)
                     VALUES (?, ?, ?, 'dialokasikan', NOW(), ?, 'baik', ?, ?)",
                    [$pesananId, $aid, $ketuaId, $batasKembali, $tarif, $adminId]
                );
            }

            Database::kueri(
                "UPDATE pesanan SET status = 'ditugaskan', pool_insentif = ?, biaya_alat = ? WHERE id = ?",
                [$insentif, $biayaAlat, $pesananId]
            );

            $catatan = 'Tim ditugaskan oleh admin' . ($kontribusi !== '' ? " ($kontribusi)" : '');
            Database::kueri(
                "INSERT INTO riwayat_status (pesanan_id, status_lama, status_baru, diubah_oleh, catatan)
                 VALUES (?, 'dibayar', 'ditugaskan', ?, ?)",
                [$pesananId, $adminId, $catatan]
            );

            return ['id' => $pesananId, 'kode' => $p['kode'], 'status' => 'ditugaskan'];
        });
    }

    /** Menandai penugasan pesanan selesai dan mengembalikan alat ke status tersedia. */
    public static function tandaiSelesai(int $pesananId, int $adminId): array
    {
        return Database::transaksi(function () use ($pesananId, $adminId): array {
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
    }
}
