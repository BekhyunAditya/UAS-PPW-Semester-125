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

// Ambil path yang diminta, lalu buang folder tempat public/ berada
// (agar tetap jalan di XAMPP: http://localhost/kleanly/public/)
$uri  = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');

// Samakan spasi dan tanda '+' agar substr tidak meleset pada folder "Projek PPW + Basdat"
$uriNorm  = str_replace('+', ' ', $uri);
$baseNorm = str_replace('+', ' ', $base);
$rute     = '/' . trim(substr($uriNorm, strlen($baseNorm)), '/');

// Hilangkan '/index.php' di depan jika diakses lewat index.php/Masuk.html
if (stripos($rute, '/index.php/') === 0) {
    $rute = substr($rute, strlen('/index.php'));
}

$rute = strtolower($rute);

// Daftar rute halaman Auth Tim Frontend
$daftarRute = [
    '/'                           => '/app/Views/auth/Masuk_Atau_Daftar.html',
    '/index.php'                  => '/app/Views/auth/Masuk_Atau_Daftar.html',
    '/masuk.html'                 => '/app/Views/auth/Masuk.html',
    '/daftar.html'                => '/app/Views/auth/Daftar.html',
    '/formulir_pendaftaran.html'  => '/app/Views/auth/Formulir_Pendaftaran.html',
    '/formulir_masuk_gmail.html'  => '/app/Views/auth/Formulir_Masuk_Gmail.html',
    '/formulir_masuk_email.html'  => '/app/Views/auth/Formulir_Masuk_Email.html',
    '/ketentuan_layanan.html'     => '/app/Views/legal/Ketentuan_Layanan.html',
    '/kebijakan_privasi.html'     => '/app/Views/legal/Kebijakan_Privasi.html',
    '/booking_rumah.html'         => '/app/Views/pages/Booking_Milih_Rumah.html',
    '/booking_kondisi_rumah.html' => '/app/Views/pages/Booking_Kondisi_Rumah.html',
    '/booking_besar_rumah.html'   => '/app/Views/pages/Booking_Besar_Rumah.html',
    '/beranda.html'               => '/app/Views/customer/beranda.html', // sesuaikan folder beranda.html kamu
];

// Cek apakah rute terdaftar
if (!isset($daftarRute[$rute])) {
    http_response_code(404);
    echo '404 - Halaman tidak ditemukan (Rute terbaca: ' . htmlspecialchars($rute) . ')';
    exit;
}

// Halaman yang ditampilkan sesuai rute yang diklik
$halamanUtama = BASE_PATH . $daftarRute[$rute];

// Pastikan file halaman ada
if (!is_file($halamanUtama)) {
    http_response_code(500);
    echo 'File tampilan tidak ditemukan: ' . $daftarRute[$rute];
    exit;
}

// Tampilkan file dan otomatis hilangkan '/' di awal "/css/" dan "/img/"
// Tampilkan file dan otomatis arahkan semua aset ke folder public/
header('Content-Type: text/html; charset=UTF-8');
$baseHref = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/') . '/';
$html = file_get_contents($halamanUtama);
$html = str_replace('<head>', '<head><base href="' . htmlspecialchars($baseHref, ENT_QUOTES, 'UTF-8') . '">', $html);
$html = str_replace(['="/css/', '="/img/', "='/css/", "='/img/"], ['="css/', '="img/', "='css/", "='img/"], $html);
echo $html;