<?php

/**
 * Konfigurasi URL aplikasi.
 *
 * Base path dideteksi otomatis dari lokasi index.php yang sedang diakses,
 * jadi aplikasi tetap jalan walau foldernya diganti (mis. htdocs/SIPENA),
 * dipanggil lewat php -S, atau di-deploy ke root domain.
 *
 * Kalau deteksi otomatis tidak cocok (mis. di belakang reverse proxy),
 * set environment variable APP_BASE_PATH, contoh: APP_BASE_PATH=/sipena
 */

// Mengambil base path dari environment variable jika tersedia
$basePath = getenv('APP_BASE_PATH');

if ($basePath === false || $basePath === '') {
    // Mendeteksi lokasi index.php yang sedang dijalankan
    $scriptName = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/index.php';
    $basePath = str_replace('\\', '/', dirname($scriptName));

    // CLI / path tanpa direktori: dirname() menghasilkan '.'.
    if ($basePath === '.') {
        $basePath = '';
    }
}

// Menghapus garis miring di bagian akhir base path
$basePath = rtrim($basePath, '/');

// Menyimpan base path sebagai konstanta jika belum didefinisikan
if (!defined('APP_BASE_PATH')) {
    define('APP_BASE_PATH', $basePath);
}

// URL halaman utama, dipakai untuk link dan action form.
if (!defined('APP_URL')) {
    define('APP_URL', $basePath . '/index.php');
}

// URL folder aset statis (css, js, assets, uploads).
if (!defined('ASSET_URL')) {
    define('ASSET_URL', $basePath . '/public');
}