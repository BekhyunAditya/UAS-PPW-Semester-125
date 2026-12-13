<?php
namespace App\Core;

/**
 * Autoloader — memuat kelas otomatis berdasarkan namespace.
 *
 * Aturan: namespace App\Models\Pesanan  ->  file app/Models/Pesanan.php
 * Jadi nama file harus sama dengan nama kelas, dan folder sesuai namespace.
 */
class Autoloader
{
    public static function register(string $basePath): void
    {
        spl_autoload_register(function (string $kelas) use ($basePath): void {
            $awalan = 'App\\';

            // Abaikan kelas yang bukan milik kita
            if (strncmp($kelas, $awalan, strlen($awalan)) !== 0) {
                return;
            }

            $relatif = substr($kelas, strlen($awalan));              // Models\Pesanan
            $file    = $basePath . '/app/' . str_replace('\\', '/', $relatif) . '.php';

            if (is_file($file)) {
                require $file;
            }
        });
    }
}