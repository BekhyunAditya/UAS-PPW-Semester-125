<?php
/**
 * Membuat 3 akun demo (admin, petugas, pelanggan). Jalankan sekali dari terminal:
 *   php database/buat_akun_demo.php
 * Password demo: password123 (hanya untuk pengembangan, jangan dipakai di hosting publik).
 */

use App\Core\Autoloader;
use App\Core\Database;

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Core/Autoloader.php';
Autoloader::register(BASE_PATH);

$akun = [
    ['Admin Demo',     'admin@kleanly.test',     'admin'],
    ['Petugas Demo',   'petugas@kleanly.test',   'petugas'],
    ['Pelanggan Demo', 'pelanggan@kleanly.test', 'pelanggan'],
];

foreach ($akun as [$nama, $email, $role]) {
    Database::kueri(
        'INSERT IGNORE INTO users (nama, email, password_hash, role) VALUES (?, ?, ?, ?)',
        [$nama, $email, password_hash('password123', PASSWORD_DEFAULT), $role]
    );
    echo "OK: $email ($role)\n";
}