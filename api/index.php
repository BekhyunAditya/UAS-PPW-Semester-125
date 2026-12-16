<?php
try {
    require_once __DIR__ . '/../app/bootstrap.php';
    $path = $_GET['path'] ?? trim($_SERVER['PATH_INFO'] ?? '', '/');
    if (!is_string($path)) { throw new RuntimeException('Path tidak valid.', 400); }
    // Token dapat diambil sebelum database siap.
    if ($path === 'csrf') { requireMethod(['GET']); ApiController::json(['data' => ['csrf_token' => csrfToken()]]); }
    $db = Database::connect();
    $auth = new AuthController(new UserModel($db));
    $laporan = new LaporanController(new LaporanModel($db));
    $api = new ApiController($auth, $laporan);
    $api->run(trim($path, '/'));
} catch (Throwable $error) {
    $status = $error instanceof RuntimeException && !($error instanceof PDOException) ? (int) $error->getCode() : 500;
    if ($status < 400 || $status > 599) { $status = 500; }
    if ($status === 500) { error_log((string) $error); }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['message' => $status === 500 ? 'Terjadi kesalahan server. Periksa konfigurasi database dan log PHP.' : $error->getMessage()], JSON_UNESCAPED_UNICODE);
}
