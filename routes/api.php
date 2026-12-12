<?php
/**
 * routes/api.php — route JSON. Variabel $router disediakan oleh public/index.php.
 *
 * Middleware: 'auth' (harus login), 'role:admin', 'role:admin,petugas', 'csrf', 'guest'.
 * Route API belum memakai 'csrf' (keputusan tim masih terbuka); cookie sesi sudah SameSite=Lax.
 */

use App\Controllers\Api\PingController;
use App\Controllers\Api\PesananController;
use App\Controllers\Api\LayananController;
use App\Controllers\Api\AuthController;
use App\Controllers\Api\ProfilController;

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

// Layanan (baca: publik)
$router->get('/api/layanan',        [LayananController::class, 'index']);
$router->get('/api/layanan/{id}',   [LayananController::class, 'show']);

// Pesanan: riwayat, estimasi, buat pesanan, dan detail (butuh login)
$router->get('/api/riwayat',           [PesananController::class, 'riwayat'],  ['auth']);
$router->post('/api/pesanan/estimasi', [PesananController::class, 'estimasi'], ['auth']);
$router->post('/api/pesanan',          [PesananController::class, 'store'],    ['auth', 'role:pelanggan', 'csrf']);
$router->get('/api/pesanan/{id}',      [PesananController::class, 'show'],     ['auth']);

// Admin: daftar pesanan & konfirmasi pembayaran
$router->get('/api/admin/pesanan',                  [PesananController::class, 'adminIndex'], ['auth', 'role:admin']);
$router->post('/api/admin/pesanan/{id}/konfirmasi', [PesananController::class, 'konfirmasi'], ['auth', 'role:admin', 'csrf']);
