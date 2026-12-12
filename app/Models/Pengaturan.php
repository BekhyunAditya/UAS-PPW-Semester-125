<?php
namespace App\Models;

use App\Core\Database;
use App\Core\Model;

/** Pengaturan bisnis (persen DP, tarif transport, preset booking, dan sebagainya) dari tabel pengaturan. */
class Pengaturan extends Model
{
    protected static string $tabel = 'pengaturan';
    protected static array $boleh  = [];

    /** Semua pengaturan sebagai array kunci => nilai (teks). */
    public static function semua(): array
    {
        $hasil = [];
        foreach (Database::kueri('SELECT kunci, nilai FROM pengaturan')->fetchAll() as $baris) {
            $hasil[$baris['kunci']] = $baris['nilai'];
        }
        return $hasil;
    }

    public static function ambil(string $kunci, $bawaan = null)
    {
        $nilai = Database::kueri('SELECT nilai FROM pengaturan WHERE kunci = ?', [$kunci])->fetchColumn();
        return $nilai === false ? $bawaan : $nilai;
    }
}