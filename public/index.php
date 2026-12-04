<?php
/**
 * public/index.php — pintu masuk sementara Kleanly
 *
 * Untuk sekarang hanya menampilkan halaman utama dari app/Views.
 * Nanti isi file ini diganti: muat autoloader dan config, lalu jalankan Router.
 */

declare(strict_types=1);

// Folder proyek = satu tingkat di atas public/
define('BASE_PATH', dirname(__DIR__));

// Halaman utama yang dibuat Tim Frontend
$halamanUtama = BASE_PATH . '/app/Views/auth/Masuk_Atau_Daftar.html';

// Ambil path yang diminta, lalu buang folder tempat public/ berada
// (agar tetap jalan di XAMPP: http://localhost/kleanly/public/)
$uri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$rute = '/' . trim(substr($uri, strlen($base)), '/');

// Hanya "/" dan "/index.php" yang menampilkan halaman utama
if ($rute !== '/' && $rute !== '/index.php') {
    http_response_code(404);
    echo '404 - Halaman tidak ditemukan';
    exit;
}

// Pastikan file halaman ada
if (!is_file($halamanUtama)) {
    http_response_code(500);
    echo 'File tampilan tidak ditemukan: app/Views/auth/Masuk_Atau_Daftar.html';
    exit;
}

// Tampilkan file apa adanya (file .html tidak menjalankan PHP)
header('Content-Type: text/html; charset=UTF-8');
readfile($halamanUtama);