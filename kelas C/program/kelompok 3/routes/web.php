<?php
/**
 * routes/web.php — route halaman web (mengembalikan View).
 * Variabel $router disediakan oleh public/index.php.
 *
 * Middleware:
 *   guest            -> hanya tamu (yang sudah login dialihkan ke halaman utama perannya)
 *   auth + role:xxx  -> harus login dengan peran tertentu (belum login dialihkan ke /masuk)
 *   csrf             -> wajib untuk POST dari form halaman .php
 *
 * Setiap halaman punya URL bersih (/daftar) dan, sementara, alias lama berakhiran .html
 * (/daftar.html) agar link di file HTML Tim Frontend tetap jalan. Hapus alias setelah
 * semua link di HTML diganti ke URL bersih. Alias tidak peka huruf besar-kecil.
 */

use App\Controllers\AuthController;
use App\Controllers\BerandaController;
use App\Controllers\LegalController;
use App\Controllers\PesananController;
use App\Controllers\Admin;
use App\Controllers\Petugas;

/** @var \App\Core\Router $router */

$tamu      = ['guest'];
$pelanggan = ['auth', 'role:pelanggan'];

/* ---------- Autentikasi (P2): hanya untuk tamu ---------- */
$router->get('/',                  [AuthController::class, 'landing'],             $tamu);
$router->get('/masuk',             [AuthController::class, 'formMasuk'],           $tamu);
$router->get('/masuk/email',       [AuthController::class, 'formulirMasukEmail'],  $tamu);
$router->get('/daftar',            [AuthController::class, 'formDaftar'],          $tamu);
$router->get('/daftar/formulir',   [AuthController::class, 'formulirPendaftaran'], $tamu);
$router->get('/daftar/berhasil',   [AuthController::class, 'berhasilDaftar'],      $tamu);
$router->get('/masuk/berhasil',    [AuthController::class, 'masukBerhasil'],       ['auth']);
$router->post('/keluar',           [AuthController::class, 'keluar'],              ['auth', 'csrf']);

// Alias lama (sesuai link di file HTML yang sudah ada)
$router->get('/masuk_atau_daftar.html',        [AuthController::class, 'landing'],             $tamu);
$router->get('/masuk.html',                    [AuthController::class, 'formMasuk'],           $tamu);
$router->get('/formulir_masuk_email.html',     [AuthController::class, 'formulirMasukEmail'],  $tamu);
$router->get('/daftar.html',                   [AuthController::class, 'formDaftar'],          $tamu);
$router->get('/formulir_pendaftaran.html',     [AuthController::class, 'formulirPendaftaran'], $tamu);
$router->get('/halaman_berhasil_daftar.html',  [AuthController::class, 'berhasilDaftar'],      $tamu);
$router->get('/masuk_ke_beranda.html',         [AuthController::class, 'masukBerhasil'],       ['auth']);

/* ---------- Halaman hukum: publik ---------- */
$router->get('/ketentuan-layanan',  [LegalController::class, 'ketentuan']);
$router->get('/kebijakan-privasi',  [LegalController::class, 'privasi']);

$router->get('/ketentuan_layanan.html', [LegalController::class, 'ketentuan']);   // alias lama
$router->get('/kebijakan_privasi.html', [LegalController::class, 'privasi']);     // alias lama

/* ---------- Halaman info pegawai & lokasi: publik ---------- */
$router->get('/kepegawaian',       [BerandaController::class, 'kepegawaian']);
$router->get('/kepegawaian.html',  [BerandaController::class, 'kepegawaian']);   // alias lama
$router->get('/lokasi',            [BerandaController::class, 'lokasi']);
$router->get('/lokasi.html',       [BerandaController::class, 'lokasi']);        // alias lama

/* ---------- Pelanggan (P1, P3, P4): harus login sebagai pelanggan ---------- */
$router->get('/beranda',          [BerandaController::class, 'index'],          $pelanggan);
$router->get('/layanan',          [BerandaController::class, 'layanan'],        $pelanggan);
$router->get('/booking/rumah',    [PesananController::class, 'bookingRumah'],   $pelanggan);
$router->get('/booking/kondisi',  [PesananController::class, 'bookingKondisi'], $pelanggan);
$router->get('/booking/ukuran',   [PesananController::class, 'bookingUkuran'],  $pelanggan);
$router->get('/booking/alamat',   [PesananController::class, 'bookingAlamat'],  $pelanggan);
$router->get('/booking/konfirmasi', [PesananController::class, 'bookingKonfirmasi'], $pelanggan);
$router->get('/profil',           [BerandaController::class, 'profil'],         $pelanggan);
$router->get('/testimoni',        [BerandaController::class, 'testimoni'],      $pelanggan);

// Alias lama
$router->get('/beranda.html',                  [BerandaController::class, 'index'],          $pelanggan);
$router->get('/main.html',                     [BerandaController::class, 'index'],          $pelanggan);
$router->get('/beranda_layanan.html',          [BerandaController::class, 'layanan'],        $pelanggan);
$router->get('/booking_milih_rumah.html',      [PesananController::class, 'bookingRumah'],   $pelanggan);
$router->get('/booking_rumah.html',            [PesananController::class, 'bookingRumah'],   $pelanggan);
$router->get('/booking_kondisi_rumah.html',    [PesananController::class, 'bookingKondisi'], $pelanggan);
$router->get('/booking_besar_rumah.html',      [PesananController::class, 'bookingUkuran'],  $pelanggan);
$router->get('/booking_alamat.html',           [PesananController::class, 'bookingAlamat'],  $pelanggan);
$router->get('/booking_konfirmasi.html',       [PesananController::class, 'bookingKonfirmasi'], $pelanggan);
$router->get('/profile.html',                  [BerandaController::class, 'profil'],         $pelanggan);
$router->get('/testimoni.html',                [BerandaController::class, 'testimoni'],      $pelanggan);

/* ---------- Admin ---------- */
$admin = ['auth', 'role:admin'];
$router->get('/admin/dashboard', [Admin\DashboardController::class, 'index'],     $admin);
$router->get('/admin/pesanan',   [Admin\DashboardController::class, 'pesanan'],   $admin);
$router->get('/admin/penugasan', [Admin\DashboardController::class, 'penugasan'], $admin);
$router->get('/admin/karyawan',  [Admin\DashboardController::class, 'karyawan'],  $admin);
$router->get('/admin/gudang',    [Admin\DashboardController::class, 'gudang'],    $admin);

// Alias lama
$router->get('/dashboard_admin_pesanan.html',   [Admin\DashboardController::class, 'pesanan'],   $admin);
$router->get('/dashboard_admin_penugasan.html', [Admin\DashboardController::class, 'penugasan'], $admin);
$router->get('/dashboard_admin_karyawan.html',  [Admin\DashboardController::class, 'karyawan'],  $admin);
$router->get('/dashboard_admin_gudang.html',    [Admin\DashboardController::class, 'gudang'],    $admin);

/* ---------- Petugas ---------- */
$router->get('/petugas/tugas',   [Petugas\TugasController::class, 'index'],   ['auth', 'role:petugas']);
