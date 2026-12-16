<?php
date_default_timezone_set('Asia/Jakarta');
ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('lapor_rt_session');
session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite' => 'Lax', 'path' => '/']);
session_start();
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/Models/Database.php';
require_once __DIR__ . '/Models/UserModel.php';
require_once __DIR__ . '/Models/LaporanModel.php';
require_once __DIR__ . '/Controllers/AuthController.php';
require_once __DIR__ . '/Controllers/LaporanController.php';
require_once __DIR__ . '/Controllers/ApiController.php';

// Tangani permintaan terlalu besar sebelum PHP mengosongkan $_POST dan $_FILES.
$limit = ini_get('post_max_size');
$bytes = (int) $limit;
$unit = strtolower(substr($limit, -1));
if ($unit === 'g') { $bytes *= 1024 * 1024 * 1024; }
elseif ($unit === 'm') { $bytes *= 1024 * 1024; }
elseif ($unit === 'k') { $bytes *= 1024; }
if ($bytes > 0 && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $bytes) { throw new RuntimeException('Ukuran permintaan melebihi batas server.', 413); }
