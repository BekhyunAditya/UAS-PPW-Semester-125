<?php
$router->get('/', [HomeController::class, 'index']);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->get('/beranda', [HomeController::class, 'beranda']);

$router->post('/register', [AuthController::class, 'register']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/logout', [AuthController::class, 'logout']);


$router->get('/menu/detail', [MenuController::class, 'detail']);
$router->post('/keranjang/tambah', [MenuController::class, 'tambahKeKeranjang']);

$router->get('/keranjang', [KeranjangController::class, 'index']);
$router->post('/checkout', [KeranjangController::class, 'checkout']);
$router->post('/keranjang/hapus', [KeranjangController::class, 'hapus']);

$router->get('/pesanan', [PesananController::class, 'index']);
$router->post('/pesanan/batal', [PesananController::class, 'batal']);
$router->post('/pesanan/selesai', [PesananController::class, 'selesai']);
$router->get('/pesanan/sukses', [PesananController::class, 'sukses']);

$router->get('/api/menu', [ApiController::class, 'daftarMenu']);
$router->get('/api/menu/{id}', [ApiController::class, 'detailMenu']);
$router->post('/api/register', [ApiController::class, 'register']);
$router->post('/api/login', [ApiController::class, 'login']);
$router->post('/api/logout', [ApiController::class, 'logout']);
$router->get('/api/pesanan', [ApiController::class, 'daftarPesanan']);
$router->post('/api/pesanan', [ApiController::class, 'buatPesanan']);
$router->patch('/api/pesanan/{kode}', [ApiController::class, 'ubahStatusPesanan']);
