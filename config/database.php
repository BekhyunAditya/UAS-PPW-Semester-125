<?php
/**
 * config/database.php — koneksi database.
 * Nilai di bawah adalah bawaan XAMPP. Jangan commit password asli ke GitHub.
 * Setiap orang boleh menimpanya di config/database.local.php yang tidak di-push ke dalam Git
 */
$bawaan = [
    'host' => 'localhost',
    'port' => 3306,
    'nama' => 'kleanly',
    'user' => 'root',
    'pass' => '',
];

$lokal = __DIR__ . '/database.local.php';
return is_file($lokal) ? array_merge($bawaan, require $lokal) : $bawaan;