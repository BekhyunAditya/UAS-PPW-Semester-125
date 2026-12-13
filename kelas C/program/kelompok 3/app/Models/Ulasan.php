<?php
namespace App\Models;

use App\Core\Database;
use App\Core\Model;

/**
 * Ulasan — testimoni pelanggan pada tabel `ulasan`.
 */
class Ulasan extends Model
{
    protected static string $tabel = 'ulasan';
    protected static array $boleh  = [];

    /** Mengambil daftar ulasan terbaru beserta nama pelanggan dan layanan. */
    public static function terbaru(int $limit = 30): array
    {
        $limit = max(1, min(100, $limit));
        return Database::kueri(
            "SELECT ul.id, ul.pesanan_id, ul.rating, ul.komentar, ul.created_at,
                    u.nama AS nama_pelanggan,
                    l.nama AS layanan_nama,
                    p.kode AS kode_pesanan
               FROM ulasan ul
               JOIN users u ON u.id = ul.pelanggan_id
               LEFT JOIN pesanan p ON p.id = ul.pesanan_id
               LEFT JOIN layanan l ON l.id = p.layanan_id
              ORDER BY ul.id DESC
              LIMIT $limit"
        )->fetchAll();
    }

    /** Daftar pesanan milik pelanggan yang berstatus 'selesai' dan belum diulas. */
    public static function pesananSiapUntukPelanggan(int $pelangganId): array
    {
        return Database::kueri(
            "SELECT p.id, p.kode, p.tanggal, p.status, l.nama AS layanan_nama
               FROM pesanan p
               LEFT JOIN layanan l ON l.id = p.layanan_id
               LEFT JOIN ulasan ul ON ul.pesanan_id = p.id
              WHERE p.pelanggan_id = ?
                AND p.status = 'selesai'
                AND ul.id IS NULL
              ORDER BY p.id DESC",
            [$pelangganId]
        )->fetchAll();
    }

    /**
     * Menyimpan ulasan pelanggan untuk pesanan yang sudah selesai.
     *
     * @throws \RuntimeException jika pesanan tidak ditemukan
     * @throws \InvalidArgumentException jika pesanan belum selesai
     * @throws \DomainException jika pesanan sudah pernah diulas
     */
    public static function simpanDariPelanggan(
        int $pesananId,
        int $pelangganId,
        int $rating,
        string $kota,
        string $judul,
        string $pesan
    ): int {
        $pesanan = Database::kueri(
            'SELECT id, status FROM pesanan WHERE id = ? AND pelanggan_id = ? LIMIT 1',
            [$pesananId, $pelangganId]
        )->fetch();

        if (!$pesanan) {
            throw new \RuntimeException('Pesanan tidak ditemukan');
        }
        if ($pesanan['status'] !== 'selesai') {
            throw new \InvalidArgumentException('Pesanan hanya dapat diulas setelah berstatus selesai');
        }

        $sudahAda = Database::kueri(
            'SELECT id FROM ulasan WHERE pesanan_id = ? LIMIT 1',
            [$pesananId]
        )->fetch();
        if ($sudahAda) {
            throw new \DomainException('Pesanan ini sudah pernah diberi testimoni');
        }

        $header = $judul . ($kota !== '' ? " ($kota)" : '');
        $komentar = $header . "\n" . $pesan;

        Database::kueri(
            'INSERT INTO ulasan (pesanan_id, pelanggan_id, rating, komentar) VALUES (?, ?, ?, ?)',
            [$pesananId, $pelangganId, $rating, $komentar]
        );

        return (int) Database::koneksi()->lastInsertId();
    }
}
