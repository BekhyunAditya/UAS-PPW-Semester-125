<?php
/**
 * config/database.php — koneksi database.
 * Nilai di bawah memakai 127.0.0.1 agar koneksi TCP bekerja konsisten di Windows & Linux.
 * Bisa ditimpa lewat environment variable (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS)
 * atau file config/database.local.php yang tidak di-push ke Git.
 */
$bawaan = [
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'port' => (int) (getenv('DB_PORT') ?: 3306),
    'nama' => getenv('DB_NAME') ?: 'kleanly',
    'user' => getenv('DB_USER') ?: 'root',
    'pass' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
];

$lokal = __DIR__ . '/database.local.php';
return is_file($lokal) ? array_merge($bawaan, require $lokal) : $bawaan;