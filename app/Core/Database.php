<?php
namespace App\Core;

use PDO;

/**
 * Database — satu koneksi PDO bersama untuk seluruh request.
 * Semua kueri memakai prepared statement: nilai dari pengguna TIDAK PERNAH
 * ditempel ke teks SQL, hanya dikirim lewat parameter.
 *
 * Catatan: kamu sudah punya Core/Database yang teruji di repositori.
 * Berkas ini pengganti agar prototipe bisa berjalan sendiri; bandingkan lalu pakai yang teruji.
 */
class Database
{
    private static ?PDO $pdo = null;

    public static function koneksi(): PDO
    {
        if (self::$pdo === null) {
            $c   = require BASE_PATH . '/config/database.php';
            $dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['nama']};charset=utf8mb4";

            self::$pdo = new PDO($dsn, $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$pdo;
    }

    /** Menjalankan kueri dengan parameter, mengembalikan statement. */
    public static function kueri(string $sql, array $params = []): \PDOStatement
    {
        $stmt = self::koneksi()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /** Membungkus beberapa langkah dalam satu transaksi: semua berhasil atau semua dibatalkan. */
    public static function transaksi(callable $kerja)
    {
        $pdo = self::koneksi();
        $pdo->beginTransaction();
        try {
            $hasil = $kerja();
            $pdo->commit();
            return $hasil;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}