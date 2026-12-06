<?php
/**
 * routes/web.php — route halaman web (mengembalikan View).
 * Variabel $router disediakan oleh public/index.php.
 *
 * Setiap halaman punya URL bersih (/daftar) dan, sementara, alias lama berakhiran .html
 * (/daftar.html) supaya link di file HTML Tim Frontend tetap jalan. Hapus alias
 * setelah semua link di HTML diganti ke URL bersih.
 *
 * Middleware BELUM dipasang pada halaman Tim Frontend karena form login belum tersambung.
 * Jika dipasang sekarang, halaman pemesanan tidak bisa dibuka. Setelah login jalan,
 * aktifkan baris middleware yang dikomentari di bawah.
 */

use App\Controllers\AuthController;
use App\Controllers\BerandaController;
use App\Controllers\ContohController;
use App\Controllers\LegalController;
use App\Controllers\PesananController;
use App\Controllers\Admin;

/** @var \App\Core\Router $router */

/* ---------- Autentikasi (P2): publik ---------- */
// TODO setelah login jalan: tambahkan ['guest'] pada halaman masuk dan daftar
$router->get('/',                       [AuthController::class, 'landing']);
$router->get('/masuk',                  [AuthController::class, 'formMasuk']);
$router->get('/daftar',                 [AuthController::class, 'formDaftar']);
$router->get('/daftar/formulir',        [AuthController::class, 'formulirPendaftaran']);
$router->get('/masuk/gmail',            [AuthController::class, 'formulirMasukGmail']);
$router->get('/masuk/email',            [AuthController::class, 'formulirMasukEmail']);
$router->post('/keluar',                [AuthController::class, 'keluar'], ['auth', 'csrf']);

// Alias lama (hapus kalau link di HTML sudah diganti)
$router->get('/masuk.html',                  [AuthController::class, 'formMasuk']);
$router->get('/daftar.html',                 [AuthController::class, 'formDaftar']);
$router->get('/formulir_pendaftaran.html',   [AuthController::class, 'formulirPendaftaran']);
$router->get('/formulir_masuk_gmail.html',   [AuthController::class, 'formulirMasukGmail']);
$router->get('/formulir_masuk_email.html',   [AuthController::class, 'formulirMasukEmail']);

/* ---------- Halaman hukum: publik ---------- */
$router->get('/ketentuan-layanan',  [LegalController::class, 'ketentuan']);
$router->get('/kebijakan-privasi',  [LegalController::class, 'privasi']);

$router->get('/ketentuan_layanan.html', [LegalController::class, 'ketentuan']);   // alias lama
$router->get('/kebijakan_privasi.html', [LegalController::class, 'privasi']);     // alias lama

/* ---------- Pelanggan (P1, P4) ---------- */
// TODO setelah login jalan: tambahkan ['auth', 'role:pelanggan'] pada semua route di bagian ini
$router->get('/beranda',                [BerandaController::class, 'index']);
$router->get('/booking/rumah',          [PesananController::class, 'bookingRumah']);
$router->get('/booking/kondisi',        [PesananController::class, 'bookingKondisi']);
$router->get('/booking/ukuran',         [PesananController::class, 'bookingUkuran']);

$router->get('/beranda.html',                  [BerandaController::class, 'index']);            // alias lama
$router->get('/booking_rumah.html',            [PesananController::class, 'bookingRumah']);     // alias lama
$router->get('/booking_kondisi_rumah.html',    [PesananController::class, 'bookingKondisi']);   // alias lama
$router->get('/booking_besar_rumah.html',      [PesananController::class, 'bookingUkuran']);    // alias lama

/* ---------- Admin: sudah dilindungi ---------- */
$router->get('/admin/dashboard', [Admin\DashboardController::class, 'index'], ['auth', 'role:admin']);

/* ---------- Contoh latihan (boleh dihapus) ---------- */
$router->get('/contoh',        [ContohController::class, 'index']);
$router->get('/contoh/{id}',   [ContohController::class, 'detail']);