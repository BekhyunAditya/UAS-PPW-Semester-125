<?php
namespace App\Models;

use App\Core\Database;
use App\Core\Model;

/**
 * Gudang — pengelolaan alat, bahan pembersih, dan catatan operasional gudang.
 */
class Gudang extends Model
{
    protected static string $tabel = 'alat';
    protected static array $boleh  = [];

    /** Mengambil daftar alat, bahan, dan 30 catatan perlengkapan terakhir. */
    public static function dataDashboard(): array
    {
        $alat = Database::kueri(
            "SELECT a.id, a.nama, a.kode_aset, a.tarif_pakai, a.status_aset,
                    EXISTS(
                        SELECT 1 FROM peminjaman_alat pa
                        WHERE pa.alat_id = a.id
                          AND pa.status IN ('dialokasikan', 'dipinjamkan')
                    ) AS sedang_dipinjam
               FROM alat a
              ORDER BY a.nama, a.kode_aset"
        )->fetchAll();

        $bahan = Database::kueri(
            'SELECT id, nama, stok, stok_minimum, harga_per_satuan FROM bahan ORDER BY nama'
        )->fetchAll();

        $catatan = Database::kueri(
            "SELECT id, periode, keterangan FROM biaya_operasional
              WHERE kategori = 'perlengkapan_kantor'
              ORDER BY id DESC LIMIT 30"
        )->fetchAll();

        return [
            'alat'    => $alat,
            'bahan'   => $bahan,
            'catatan' => $catatan,
        ];
    }

    /** Menambahkan catatan barang gudang pada tabel biaya_operasional. */
    public static function tambahCatatan(string $barang, string $ket, int $adminId): array
    {
        $periode    = date('Ym');
        $keterangan = $barang . ' — ' . $ket;

        Database::kueri(
            "INSERT INTO biaya_operasional (periode, kategori, jumlah, keterangan, dicatat_oleh)
             VALUES (?, 'perlengkapan_kantor', 0, ?, ?)",
            [$periode, $keterangan, $adminId]
        );

        return [
            'id'         => (int) Database::koneksi()->lastInsertId(),
            'periode'    => $periode,
            'keterangan' => $keterangan,
        ];
    }

    /** Menambahkan bahan baru ke gudang. */
    public static function tambahBahan(string $nama, float $stok, float $stokMinimum, float $harga, int $adminId): array
    {
        $duplikat = Database::kueri('SELECT id FROM bahan WHERE nama = ? LIMIT 1', [$nama])->fetch();
        if ($duplikat) {
            throw new \DomainException('Bahan dengan nama tersebut sudah ada');
        }

        Database::kueri(
            'INSERT INTO bahan (nama, satuan, stok, stok_minimum, harga_per_satuan) VALUES (?, NULL, ?, ?, ?)',
            [$nama, $stok, $stokMinimum, $harga]
        );
        $newId = (int) Database::koneksi()->lastInsertId();

        Database::kueri(
            "INSERT INTO biaya_operasional (periode, kategori, jumlah, keterangan, dicatat_oleh)
             VALUES (?, 'perlengkapan_kantor', 0, ?, ?)",
            [date('Ym'), "$nama — Bahan baru ditambahkan (Stok awal: $stok)", $adminId]
        );

        return ['id' => $newId, 'nama' => $nama];
    }

    /** Menambah atau mengurangi stok bahan secara transaksional. */
    public static function ubahStokBahan(int $bahanId, float $delta, string $catatan, int $adminId): array
    {
        return Database::transaksi(function () use ($bahanId, $delta, $catatan, $adminId): array {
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
                "INSERT INTO biaya_operasional (periode, kategori, jumlah, keterangan, dicatat_oleh)
                 VALUES (?, 'perlengkapan_kantor', 0, ?, ?)",
                [date('Ym'), $ket, $adminId]
            );

            return ['id' => $bahanId, 'nama' => $b['nama'], 'stok' => $stokBaru];
        });
    }

    /** Menghapus bahan dari gudang jika tidak terikat riwayat pemakaian. */
    public static function hapusBahan(int $bahanId, int $adminId): array
    {
        $bahan = Database::kueri('SELECT id, nama FROM bahan WHERE id = ? LIMIT 1', [$bahanId])->fetch();
        if (!$bahan) {
            throw new \RuntimeException('Bahan tidak ditemukan');
        }

        try {
            Database::kueri('DELETE FROM bahan WHERE id = ?', [$bahanId]);
        } catch (\PDOException $e) {
            throw new \DomainException('Bahan sudah tercatat dalam riwayat pemakaian/resep sehingga tidak dapat dihapus permanen.');
        }

        Database::kueri(
            "INSERT INTO biaya_operasional (periode, kategori, jumlah, keterangan, dicatat_oleh)
             VALUES (?, 'perlengkapan_kantor', 0, ?, ?)",
            [date('Ym'), "{$bahan['nama']} — Bahan dihapus dari gudang", $adminId]
        );

        return ['id' => $bahanId];
    }

    /** Menambahkan unit alat baru dengan kode aset otomatis ALT-NNN. */
    public static function tambahAlat(string $nama, float $tarif, int $adminId): array
    {
        $maxId = (int) (Database::kueri('SELECT COALESCE(MAX(id), 0) AS m FROM alat')->fetch()['m'] ?? 0);
        $kode  = 'ALT-' . str_pad((string) ($maxId + 1), 3, '0', STR_PAD_LEFT);
        while (Database::kueri('SELECT 1 FROM alat WHERE kode_aset = ? LIMIT 1', [$kode])->fetch()) {
            $maxId++;
            $kode = 'ALT-' . str_pad((string) ($maxId + 1), 3, '0', STR_PAD_LEFT);
        }

        Database::kueri(
            "INSERT INTO alat (nama, kode_aset, tanggal_beli, harga_perolehan, tarif_pakai, status_aset)
             VALUES (?, ?, CURDATE(), 0, ?, 'aktif')",
            [$nama, $kode, $tarif]
        );
        $newId = (int) Database::koneksi()->lastInsertId();

        Database::kueri(
            "INSERT INTO biaya_operasional (periode, kategori, jumlah, keterangan, dicatat_oleh)
             VALUES (?, 'perlengkapan_kantor', 0, ?, ?)",
            [date('Ym'), "$nama ($kode) — Unit alat baru ditambahkan", $adminId]
        );

        return ['id' => $newId, 'kode_aset' => $kode];
    }

    /** Mengubah status aset alat jika tidak sedang dialokasikan/dipinjam. */
    public static function ubahStatusAlat(int $alatId, string $status, int $adminId): array
    {
        $alat = Database::kueri('SELECT id, nama, kode_aset FROM alat WHERE id = ? LIMIT 1', [$alatId])->fetch();
        if (!$alat) {
            throw new \RuntimeException('Alat tidak ditemukan');
        }

        $dipinjam = Database::kueri(
            "SELECT 1 FROM peminjaman_alat WHERE alat_id = ? AND status IN ('dialokasikan', 'dipinjamkan') LIMIT 1",
            [$alatId]
        )->fetch();
        if ($dipinjam) {
            throw new \DomainException('Alat sedang dialokasikan/dipinjam pada penugasan aktif');
        }

        Database::kueri('UPDATE alat SET status_aset = ? WHERE id = ?', [$status, $alatId]);
        Database::kueri(
            "INSERT INTO biaya_operasional (periode, kategori, jumlah, keterangan, dicatat_oleh)
             VALUES (?, 'perlengkapan_kantor', 0, ?, ?)",
            [date('Ym'), "{$alat['nama']} ({$alat['kode_aset']}) — Status diubah menjadi $status", $adminId]
        );

        return ['id' => $alatId, 'status_aset' => $status];
    }

    /** Menghapus unit alat jika tidak sedang dipinjam atau memiliki riwayat peminjaman. */
    public static function hapusAlat(int $alatId, int $adminId): array
    {
        $alat = Database::kueri('SELECT id, nama, kode_aset FROM alat WHERE id = ? LIMIT 1', [$alatId])->fetch();
        if (!$alat) {
            throw new \RuntimeException('Alat tidak ditemukan');
        }

        $dipinjam = Database::kueri(
            "SELECT 1 FROM peminjaman_alat WHERE alat_id = ? AND status IN ('dialokasikan', 'dipinjamkan') LIMIT 1",
            [$alatId]
        )->fetch();
        if ($dipinjam) {
            throw new \DomainException('Alat sedang dipinjam pada penugasan aktif sehingga tidak dapat dihapus');
        }

        try {
            Database::kueri('DELETE FROM alat WHERE id = ?', [$alatId]);
        } catch (\PDOException $e) {
            throw new \DomainException('Alat sudah memiliki riwayat peminjaman di database. Ubah statusnya ke Rusak/Hilang jika tidak dipakai lagi.');
        }

        Database::kueri(
            "INSERT INTO biaya_operasional (periode, kategori, jumlah, keterangan, dicatat_oleh)
             VALUES (?, 'perlengkapan_kantor', 0, ?, ?)",
            [date('Ym'), "{$alat['nama']} ({$alat['kode_aset']}) — Unit alat dihapus dari gudang", $adminId]
        );

        return ['id' => $alatId];
    }
}
