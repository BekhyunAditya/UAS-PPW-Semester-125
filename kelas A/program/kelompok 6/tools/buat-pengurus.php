<?php
// Hanya dapat dijalankan dari terminal lokal, bukan dari browser.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Akses ditolak.'); }
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../app/Models/Database.php';
require_once __DIR__ . '/../app/Models/UserModel.php';
$data = [];
foreach (['nama_lengkap' => 'Nama lengkap', 'email' => 'Email', 'no_telepon' => 'Nomor telepon', 'username' => 'Username', 'password' => 'Password (minimal 8 karakter; terlihat di terminal)'] as $key => $label) {
    echo $label . ': ';
    $data[$key] = rtrim(fgets(STDIN), "\r\n");
}
try {
    $model = new UserModel(Database::connect());
    $id = $model->create(validateUser($data), 'pengurus');
    echo 'Akun pengurus dibuat. ID: ' . $id . PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, 'Gagal: ' . (($error instanceof PDOException) ? 'Periksa koneksi database dan pastikan username/email belum dipakai.' : $error->getMessage()) . PHP_EOL);
    exit(1);
}
