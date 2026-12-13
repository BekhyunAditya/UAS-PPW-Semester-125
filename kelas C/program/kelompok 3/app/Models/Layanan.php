<?php
namespace App\Models;

use App\Core\Database;
use App\Core\Model;

class Layanan extends Model
{
    protected static string $tabel = 'layanan';
    protected static array $boleh  = ['nama', 'jenis_tempat', 'metode_hitung', 'tarif_dasar', 'durasi_menit', 'deskripsi', 'aktif'];

    /** Layanan yang aktif, boleh difilter jenis tempat dan metode hitung. */
    public static function aktif(?string $jenisTempat = null, ?string $metodeHitung = null): array
    {
        $sql    = 'SELECT * FROM layanan WHERE aktif = 1';
        $params = [];

        if ($jenisTempat) {
            $sql     .= ' AND jenis_tempat = ?';
            $params[] = $jenisTempat;
        }
        if ($metodeHitung) {
            $sql     .= ' AND metode_hitung = ?';
            $params[] = $metodeHitung;
        }

        return Database::kueri($sql . ' ORDER BY id', $params)->fetchAll();
    }
}