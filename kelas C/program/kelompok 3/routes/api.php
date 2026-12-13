<?php
/**
 * routes/api.php — route JSON. Variabel $router disediakan oleh public/index.php.
 *
 * Middleware: 'auth' (harus login), 'role:admin', 'role:admin,petugas', 'csrf', 'guest'.
 * Cookie sesi sudah SameSite=Lax.
 */

use App\Controllers\Api\AdminController;
use App\Controllers\Api\PingController;
use App\Controllers\Api\PesananController;
use App\Controllers\Api\LayananController;
use App\Controllers\Api\AuthController;
use App\Controllers\Api\ProfilController;
use App\Controllers\Api\TestimoniController;

/** @var \App\Core\Router $router */

$router->get('/api/ping', [PingController::class, 'index']);

// Autentikasi
$router->post('/api/auth/register', [AuthController::class, 'register']);
$router->post('/api/auth/login',    [AuthController::class, 'login']);
$router->post('/api/auth/google',   [AuthController::class, 'google'], ['guest']);
$router->post('/api/auth/logout',   [AuthController::class, 'logout'], ['auth']);
$router->get('/api/auth/me',        [AuthController::class, 'me'],     ['auth']);

// Profil pengguna yang sedang login
$router->get('/api/profil',           [ProfilController::class, 'show'],     ['auth']);
$router->post('/api/profil',          [ProfilController::class, 'update'],   ['auth', 'csrf']);
$router->post('/api/profil/alamat',   [ProfilController::class, 'alamat'],   ['auth', 'csrf']);
$router->post('/api/profil/password', [ProfilController::class, 'password'], ['auth', 'csrf']);
$router->post('/api/profil/foto',     [ProfilController::class, 'foto'],     ['auth', 'csrf']);

// Layanan (baca: publik)
$router->get('/api/layanan',        [LayananController::class, 'index']);
$router->get('/api/layanan/{id}',   [LayananController::class, 'show']);

// Pesanan: riwayat, estimasi, buat pesanan, dan detail (butuh login)
$router->get('/api/riwayat',           [PesananController::class, 'riwayat'],  ['auth']);
$router->post('/api/pesanan/estimasi', [PesananController::class, 'estimasi'], ['auth']);
$router->post('/api/pesanan',          [PesananController::class, 'store'],    ['auth', 'role:pelanggan', 'csrf']);
$router->get('/api/pesanan/{id}',       [PesananController::class, 'show'],     ['auth']);
$router->post('/api/pesanan/{id}/batal', [PesananController::class, 'batal'],   ['auth', 'role:pelanggan', 'csrf']);

// Admin: daftar pesanan & konfirmasi pembayaran
$router->get('/api/admin/pesanan',                  [PesananController::class, 'adminIndex'], ['auth', 'role:admin']);
$router->post('/api/admin/pesanan/{id}/konfirmasi', [PesananController::class, 'konfirmasi'], ['auth', 'role:admin', 'csrf']);
$router->post('/api/admin/pesanan/{id}/tolak',      [PesananController::class, 'tolak'],      ['auth', 'role:admin', 'csrf']);

// Admin: penugasan, gudang, karyawan & gaji
$router->get('/api/admin/penugasan',                    [AdminController::class, 'penugasanIndex'],    ['auth', 'role:admin']);
$router->post('/api/admin/penugasan',                   [AdminController::class, 'penugasanStore'],    ['auth', 'role:admin', 'csrf']);
$router->post('/api/admin/penugasan/{id}/selesai',      [AdminController::class, 'penugasanSelesai'],  ['auth', 'role:admin', 'csrf']);
$router->get('/api/admin/gudang',                       [AdminController::class, 'gudangIndex'],       ['auth', 'role:admin']);
$router->post('/api/admin/gudang/catatan',              [AdminController::class, 'gudangCatatan'],     ['auth', 'role:admin', 'csrf']);
$router->get('/api/admin/karyawan-gaji',                [AdminController::class, 'karyawanGajiIndex'], ['auth', 'role:admin']);
$router->post('/api/admin/karyawan-gaji/{id}/bayar',    [AdminController::class, 'karyawanGajiBayar'], ['auth', 'role:admin', 'csrf']);
$router->post('/api/admin/karyawan',                    [AdminController::class, 'karyawanStore'],     ['auth', 'role:admin', 'csrf']);
$router->post('/api/admin/karyawan/{id}',               [AdminController::class, 'karyawanUpdate'],    ['auth', 'role:admin', 'csrf']);
$router->post('/api/admin/karyawan-gaji/{id}/potongan', [AdminController::class, 'karyawanPotongan'],  ['auth', 'role:admin', 'csrf']);
$router->post('/api/admin/gudang/bahan',                [AdminController::class, 'gudangBahanStore'],  ['auth', 'role:admin', 'csrf']);
$router->post('/api/admin/gudang/bahan/{id}/stok',      [AdminController::class, 'gudangBahanStok'],   ['auth', 'role:admin', 'csrf']);
$router->post('/api/admin/gudang/bahan/{id}/hapus',     [AdminController::class, 'gudangBahanDelete'], ['auth', 'role:admin', 'csrf']);
$router->post('/api/admin/gudang/alat',                 [AdminController::class, 'gudangAlatStore'],   ['auth', 'role:admin', 'csrf']);
$router->post('/api/admin/gudang/alat/{id}/status',     [AdminController::class, 'gudangAlatStatus'],  ['auth', 'role:admin', 'csrf']);
$router->post('/api/admin/gudang/alat/{id}/hapus',      [AdminController::class, 'gudangAlatDelete'],  ['auth', 'role:admin', 'csrf']);

// Testimoni (tabel ulasan)
$router->get('/api/testimoni',  [TestimoniController::class, 'index'], ['auth']);
$router->post('/api/testimoni', [TestimoniController::class, 'store'], ['auth', 'role:pelanggan', 'csrf']);
