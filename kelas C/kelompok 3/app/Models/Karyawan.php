<?php
namespace App\Models;

use App\Core\Database;
use App\Core\Model;

/**
 * Karyawan — data karyawan, perhitungan gaji, potongan, dan pembayaran slip gaji.
 */
class Karyawan extends Model
{
    protected static string $tabel = 'karyawan';
    protected static array $boleh  = [];

    /** Daftar karyawan aktif beserta ringkasan insentif, potongan, dan status slip periode tertentu. */
    public static function daftarGajiPeriode(string $periode): array
    {
        return Database::kueri(
            "SELECT k.id, k.kode_karyawan, k.jabatan, k.status_kepegawaian, k.nama, k.no_hp,
                    k.gaji_pokok, k.tunjangan_transport, k.tunjangan_jabatan,
                    COALESCE((SELECT SUM(pg.insentif) FROM penugasan pg WHERE pg.karyawan_id = k.id), 0) AS total_insentif,
                    COALESCE((SELECT SUM(pg.bonus_kepuasan) FROM penugasan pg WHERE pg.karyawan_id = k.id), 0) AS total_bonus,
                    COALESCE((SELECT SUM(pt.jumlah) FROM potongan_gaji pt WHERE pt.karyawan_id = k.id AND pt.periode = ? AND pt.status = 'disetujui'), 0) AS total_potongan,
                    (SELECT sg.status FROM slip_gaji sg WHERE sg.karyawan_id = k.id AND sg.periode = ? ORDER BY sg.id DESC LIMIT 1) AS status_slip,
                    (SELECT COUNT(*) FROM penugasan pg WHERE pg.karyawan_id = k.id) AS jumlah_tugas
               FROM karyawan k
              WHERE k.aktif = 1
              ORDER BY k.nama",
            [$periode, $periode]
        )->fetchAll();
    }

    /** Menandai slip gaji karyawan periode tertentu sebagai dibayar. */
    public static function bayarGaji(int $karyawanId, string $periode, int $adminId): array
    {
        $k = Database::kueri(
            "SELECT k.id, k.gaji_pokok, k.tunjangan_transport, k.tunjangan_jabatan,
                    COALESCE((SELECT SUM(pg.insentif) FROM penugasan pg WHERE pg.karyawan_id = k.id), 0) AS total_insentif,
                    COALESCE((SELECT SUM(pg.bonus_kepuasan) FROM penugasan pg WHERE pg.karyawan_id = k.id), 0) AS total_bonus,
                    COALESCE((SELECT SUM(pt.jumlah) FROM potongan_gaji pt WHERE pt.karyawan_id = k.id AND pt.periode = ? AND pt.status = 'disetujui'), 0) AS total_potongan
               FROM karyawan k
              WHERE k.id = ? AND k.aktif = 1",
            [$periode, $karyawanId]
        )->fetch();

        if (!$k) {
            throw new \RuntimeException('Karyawan tidak ditemukan');
        }

        $gajiPokok = (float) $k['gaji_pokok'];
        $tunjTrans = (float) ($k['tunjangan_transport'] ?? 0);
        $tunjJab   = (float) ($k['tunjangan_jabatan'] ?? 0);
        $insentif  = (float) $k['total_insentif'];
        $bonus     = (float) $k['total_bonus'];
        $potongan  = (float) $k['total_potongan'];
        $diterima  = max(0.0, $gajiPokok + $tunjTrans + $tunjJab + $insentif + $bonus - $potongan);

        $existing = Database::kueri(
            'SELECT id, status FROM slip_gaji WHERE karyawan_id = ? AND periode = ? ORDER BY id DESC LIMIT 1',
            [$karyawanId, $periode]
        )->fetch();

        if ($existing && $existing['status'] === 'dibayar') {
            throw new \DomainException('Gaji periode ini sudah dibayarkan');
        }

        if ($existing) {
            Database::kueri(
                "UPDATE slip_gaji
                    SET gaji_pokok = ?, tunjangan_transport = ?, tunjangan_jabatan = ?,
                        total_insentif = ?, total_bonus = ?, total_potongan = ?, gaji_diterima = ?,
                        status = 'dibayar', dibayar_pada = NOW(), dibuat_oleh = ?
                  WHERE id = ?",
                [$gajiPokok, $tunjTrans, $tunjJab, $insentif, $bonus, $potongan, $diterima, $adminId, (int) $existing['id']]
            );
        } else {
            Database::kueri(
                "INSERT INTO slip_gaji (karyawan_id, periode, gaji_pokok, tunjangan_transport, tunjangan_jabatan,
                                        total_insentif, total_bonus, total_potongan, gaji_diterima, status, dibayar_pada, dibuat_oleh)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'dibayar', NOW(), ?)",
                [$karyawanId, $periode, $gajiPokok, $tunjTrans, $tunjJab, $insentif, $bonus, $potongan, $diterima, $adminId]
            );
        }

        return [
            'karyawan_id'   => $karyawanId,
            'periode'       => $periode,
            'gaji_diterima' => $diterima,
            'status'        => 'dibayar',
        ];
    }

    /** Menambahkan karyawan baru dengan kode otomatis KRY-NNN. */
    public static function tambah(string $nama, string $noHp, float $gajiPokok, float $tunjTrans): array
    {
        $maxId = (int) (Database::kueri('SELECT COALESCE(MAX(id), 0) AS m FROM karyawan')->fetch()['m'] ?? 0);
        $kode  = 'KRY-' . str_pad((string) ($maxId + 1), 3, '0', STR_PAD_LEFT);
        while (Database::kueri('SELECT 1 FROM karyawan WHERE kode_karyawan = ? LIMIT 1', [$kode])->fetch()) {
            $maxId++;
            $kode = 'KRY-' . str_pad((string) ($maxId + 1), 3, '0', STR_PAD_LEFT);
        }

        Database::kueri(
            'INSERT INTO karyawan (user_id, nama, no_hp, kode_karyawan, jabatan, status_kepegawaian, tanggal_masuk, gaji_pokok, tunjangan_transport, tunjangan_jabatan, aktif)
             VALUES (NULL, ?, ?, ?, NULL, NULL, CURDATE(), ?, ?, 0, 1)',
            [$nama, $noHp !== '' ? $noHp : null, $kode, $gajiPokok, $tunjTrans]
        );

        return [
            'id'            => (int) Database::koneksi()->lastInsertId(),
            'kode_karyawan' => $kode,
            'nama'          => $nama,
            'jabatan'       => null,
        ];
    }

    /** Memperbarui data karyawan atau menonaktifkannya. */
    public static function perbarui(int $karyawanId, string $nama, string $noHp, float $gajiPokok, float $tunjTrans, int $aktif): array
    {
        $existing = Database::kueri('SELECT id FROM karyawan WHERE id = ? LIMIT 1', [$karyawanId])->fetch();
        if (!$existing) {
            throw new \RuntimeException('Karyawan tidak ditemukan');
        }

        Database::kueri(
            'UPDATE karyawan
                SET nama = ?, no_hp = ?, jabatan = NULL, status_kepegawaian = NULL,
                    gaji_pokok = ?, tunjangan_transport = ?, tunjangan_jabatan = 0, aktif = ?
              WHERE id = ?',
            [$nama, $noHp !== '' ? $noHp : null, $gajiPokok, $tunjTrans, $aktif, $karyawanId]
        );

        return [
            'id'    => $karyawanId,
            'aktif' => $aktif,
        ];
    }

    /** Mencatat potongan gaji pada periode tertentu jika slip belum dibayar. */
    public static function catatPotongan(int $karyawanId, string $periode, string $jenis, float $jumlah, string $keterangan, int $adminId): array
    {
        $slip = Database::kueri(
            'SELECT status FROM slip_gaji WHERE karyawan_id = ? AND periode = ? ORDER BY id DESC LIMIT 1',
            [$karyawanId, $periode]
        )->fetch();
        if ($slip && $slip['status'] === 'dibayar') {
            throw new \DomainException('Gaji periode ini sudah dibayar sehingga potongan tidak dapat ditambahkan');
        }

        Database::kueri(
            "INSERT INTO potongan_gaji (karyawan_id, periode, jenis, jumlah, keterangan, status, diputuskan_oleh)
             VALUES (?, ?, ?, ?, ?, 'disetujui', ?)",
            [$karyawanId, $periode, $jenis, $jumlah, $keterangan !== '' ? $keterangan : 'Potongan admin', $adminId]
        );

        return [
            'id'      => (int) Database::koneksi()->lastInsertId(),
            'periode' => $periode,
            'jumlah'  => $jumlah,
        ];
    }
}
