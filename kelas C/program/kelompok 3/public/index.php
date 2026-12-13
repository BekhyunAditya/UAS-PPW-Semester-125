<?php
/**
 * public/index.php — pintu masuk tunggal Kleanly
 *
 * Semua request lewat file ini. Urutan kerja:
 * config -> autoloader -> helpers -> sesi -> Request -> Router -> routes -> jalankan.
 */

declare(strict_types=1);

// Server bawaan PHP (php -S) tidak membaca .htaccess. Jika yang diminta file nyata
// (css, js, gambar), layani langsung agar berfungsi baik di Windows maupun Linux,
// baik dijalankan dengan `php -S localhost:8000 -t public` maupun `php -S localhost:8000 public/index.php`.
if (PHP_SAPI === 'cli-server') {
    $jalur  = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
    $jalur  = '/' . ltrim(str_replace('\\', '/', $jalur), '/');
    $public = realpath(__DIR__);
    $file   = $public !== false ? realpath(__DIR__ . $jalur) : false;

    if (
        $jalur !== '/'
        && $public !== false
        && $file !== false
        && strpos($file, $public . DIRECTORY_SEPARATOR) === 0
        && is_file($file)
        && basename($file) !== 'index.php'
    ) {
        $docRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
        if ($docRoot === $public) {
            return false;
        }

        $ext  = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $mime = [
            'css'   => 'text/css; charset=UTF-8',
            'js'    => 'application/javascript; charset=UTF-8',
            'json'  => 'application/json; charset=UTF-8',
            'map'   => 'application/json; charset=UTF-8',
            'png'   => 'image/png',
            'jpg'   => 'image/jpeg',
            'jpeg'  => 'image/jpeg',
            'gif'   => 'image/gif',
            'svg'   => 'image/svg+xml',
            'webp'  => 'image/webp',
            'ico'   => 'image/x-icon',
            'woff'  => 'font/woff',
            'woff2' => 'font/woff2',
        ];
        if (isset($mime[$ext])) {
            header('Content-Type: ' . $mime[$ext]);
        }
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    }
}

use App\Core\Auth;
use App\Core\Autoloader;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;

// Folder proyek = satu tingkat di atas public/
define('BASE_PATH', dirname(__DIR__));

// 1. Config (buku pengaturan)
$config = require BASE_PATH . '/config/app.php';

// Mode debug: tampilkan semua error saat pengembangan, sembunyikan saat dipublikasikan
error_reporting(E_ALL);
ini_set('display_errors', !empty($config['debug']) ? '1' : '0');
ini_set('log_errors', '1');

// Penyangga output: mencegah error "headers already sent" saat redirect atau sesi
ob_start();

$request = null;

try {
    // 2. Autoloader (asisten perpustakaan). Dimuat manual karena dialah yang memuat kelas lain.
    require BASE_PATH . '/app/Core/Autoloader.php';
    Autoloader::register(BASE_PATH);

    // 3. Fungsi bantu global (e, rupiah, csrf_field)
    require BASE_PATH . '/app/Core/Helpers.php';

    // 4. Mulai sesi (login), baca request, siapkan Router, daftarkan route
    Auth::mulai();
    $request = Request::dariGlobal();
    $router  = new Router();
    require BASE_PATH . '/routes/web.php';
    require BASE_PATH . '/routes/api.php';

    // 5. Jalankan
    $router->dispatch($request);
} catch (Throwable $e) {
    // Error tak terduga (termasuk kesalahan saat memuat file di atas) berakhir di sini
    error_log((string)$e);
    ob_clean();

    $pesan = !empty($config['debug'])
        ? $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
        : 'Terjadi kesalahan pada server';

    if ($request !== null && $request->adalahApi()) {
        Response::gagal($pesan, 500);
    } else {
        http_response_code(500);
        echo '500 - ' . htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8');
    }
}

ob_end_flush();