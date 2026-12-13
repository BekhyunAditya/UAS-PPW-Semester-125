
<?php

session_start();

require_once __DIR__ . '/../app/Controllers/AuthController.php';
require_once __DIR__ . '/../app/Controllers/BukuController.php';
require_once __DIR__ . '/../app/Controllers/PeminjamanController.php';
require_once __DIR__ . '/../app/Controllers/PengembalianController.php';
require_once __DIR__ . '/../app/Controllers/ApiBukuController.php';
require_once __DIR__ . '/../app/Controllers/ApiKategoriController.php';
require_once __DIR__ . '/../app/Helpers/ApiResponse.php';

$method = $_SERVER['REQUEST_METHOD'];

$path = parse_url(
    $_SERVER['REQUEST_URI'],
    PHP_URL_PATH
);

$base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');

if ($base !== '' && str_starts_with($path, $base)) {
    $path = substr($path, strlen($base));
}

$path = '/' . trim($path, '/');

try {

    // =========================
    // REST API BUKU
    // =========================

    if ($method === 'GET' && $path === '/api/buku') {
        (new ApiBukuController())->index();
    }

    elseif (preg_match('#^/api/buku/(\d+)$#', $path, $matches)) {

        $id = (int) $matches[1];

        if ($method === 'GET') {
            (new ApiBukuController())->show($id);
        }

        elseif ($method === 'PUT') {
            (new ApiBukuController())->update($id);
        }

        elseif ($method === 'DELETE') {
            (new ApiBukuController())->delete($id);
        }

        else {
            ApiResponse::error('Method tidak diizinkan.', 405);
        }
    }

    elseif ($method === 'POST' && $path === '/api/buku') {
        (new ApiBukuController())->store();
    }

        // =========================
    // REST API KATEGORI
    // =========================

    elseif ($method === 'GET' && $path === '/api/kategori') {
        (new ApiKategoriController())->index();
    }

    elseif (preg_match('#^/api/kategori/(\d+)$#', $path, $matches)) {

        $id = (int) $matches[1];

        if ($method === 'GET') {
            (new ApiKategoriController())->show($id);
        }

        else {
            ApiResponse::error('Method tidak diizinkan.', 405);
        }
    }

    // =========================
    // ROUTING LAMA
    // =========================

    elseif ($method === 'POST' && $path === '/register') {
        (new AuthController())->register();
    }

    elseif ($method === 'POST' && $path === '/login') {
        (new AuthController())->login();
    }

    elseif ($method === 'POST' && $path === '/logout') {
        (new AuthController())->logout();
    }

    elseif ($method === 'GET' && $path === '/buku') {
        (new BukuController())->index();
    }

    elseif ($method === 'POST' && $path === '/buku/tambah') {
        (new BukuController())->store();
    }

    elseif ($method === 'POST' && $path === '/buku/ubah') {
        (new BukuController())->update();
    }

    elseif ($method === 'POST' && $path === '/buku/hapus') {
        (new BukuController())->delete();
    }

    elseif ($method === 'POST' && $path === '/peminjaman') {
        (new PeminjamanController())->store();
    }

    elseif ($method === 'GET' && $path === '/riwayat-peminjaman') {
        (new PeminjamanController())->riwayat();
    }

    // =========================
    // PENGEMBALIAN BUKU
    // =========================

    elseif ($method === 'POST' && $path === '/pengembalian/ajukan') {
        (new PengembalianController())->ajukan();
    }

    elseif ($method === 'GET' && $path === '/pengembalian/riwayat') {
        (new PengembalianController())->riwayat();
    }

    elseif ($method === 'GET' && $path === '/pengembalian/menunggu') {
        (new PengembalianController())->menunggu();
    }

    elseif ($method === 'POST' && $path === '/pengembalian/konfirmasi') {
        (new PengembalianController())->konfirmasi();
    }

    else {

        if (str_starts_with($path, '/api/')) {
            ApiResponse::error('Endpoint API tidak ditemukan.', 404);
        }

        http_response_code(404);
        echo 'Route tidak ditemukan.';
    }

} catch (Throwable $e) {

    if (str_starts_with($path, '/api/')) {
        ApiResponse::error(
            'Terjadi kesalahan pada server.',
            500
        );
    }

    http_response_code(500);
    echo 'Terjadi kesalahan pada server.';
}
