<?php
namespace App\Core;

/**
 * Model dasar — operasi umum satu tabel.
 * Kelas turunan mengisi $tabel dan $boleh.
 *
 * $boleh = daftar kolom yang boleh diisi dari input. Kolom lain (misalnya role atau status)
 * diabaikan oleh buat(), sehingga tidak bisa diisi pengguna lewat form atau JSON.
 *
 * Nama tabel dan nama kolom hanya berasal dari kode (bukan dari input pengguna),
 * sedangkan semua NILAI dikirim lewat parameter.
 */
abstract class Model
{
    protected static string $tabel = '';
    protected static array $boleh = [];

    public static function semua(): array
    {
        return Database::kueri('SELECT * FROM ' . static::$tabel . ' ORDER BY id')->fetchAll();
    }

    public static function cari($id): ?array
    {
        $baris = Database::kueri('SELECT * FROM ' . static::$tabel . ' WHERE id = ?', [$id])->fetch();
        return $baris ?: null;
    }

    public static function buat(array $data): int
    {
        $data = array_intersect_key($data, array_flip(static::$boleh));
        if (!$data) {
            throw new \InvalidArgumentException('Tidak ada kolom yang boleh diisi');
        }

        $kolom = implode(', ', array_keys($data));
        $tanda = implode(', ', array_fill(0, count($data), '?'));

        Database::kueri('INSERT INTO ' . static::$tabel . " ($kolom) VALUES ($tanda)", array_values($data));
        return (int) Database::koneksi()->lastInsertId();
    }
}