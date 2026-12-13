<?php
namespace App\Models;

use App\Core\Database;
use App\Core\Model;

class TingkatKotor extends Model
{
    protected static string $tabel = 'tingkat_kotor';
    protected static array $boleh  = ['nama', 'deskripsi', 'pengali_harga', 'pengali_bahan'];

    public static function cariNama(string $nama): ?array
    {
        $baris = Database::kueri('SELECT * FROM tingkat_kotor WHERE nama = ?', [$nama])->fetch();
        return $baris ?: null;
    }
}