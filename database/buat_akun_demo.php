<?php
/**
 * Membuat 3 akun demo (admin, petugas, pelanggan). Impor database/schema.sql dulu, lalu jalankan sekali:
 *   php database/buat_akun_demo.php
 * Password demo: password123 (hanya untuk pengembangan, jangan dipakai di hosting publik).
 */

use App\Core\Autoloader;
use App\Core\Database;

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Core/Autoloader.php';
Autoloader::register(BASE_PATH);

$akun = [
    ['Admin Demo',     'admin@kleanly.test',     'admin',     '081100000001'],
    ['Petugas Demo',   'petugas@kleanly.test',   'petugas',   '081100000002'],
    ['Pelanggan Demo', 'pelanggan@kleanly.test', 'pelanggan', '081100000003'],
];

foreach ($akun as [$nama, $email, $role, $noHp]) {
    Database::kueri(
        'INSERT IGNORE INTO users (nama, email, password_hash, no_hp, role) VALUES (?, ?, ?, ?, ?)',
        [$nama, $email, password_hash('password123', PASSWORD_DEFAULT), $noHp, $role]
    );
    echo "OK: $email ($role)\n";
}