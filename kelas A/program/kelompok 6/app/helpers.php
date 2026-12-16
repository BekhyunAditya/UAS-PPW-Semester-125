<?php
function e($value) { return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function inputText($data, $key)
{
    if (!isset($data[$key])) { return ''; }
    if (!is_string($data[$key]) && !is_int($data[$key])) { throw new RuntimeException('Format ' . $key . ' tidak valid.', 422); }
    return trim((string) $data[$key]);
}

function positiveId($value)
{
    if ((!is_string($value) && !is_int($value)) || !preg_match('/^[1-9][0-9]*$/', (string) $value) || (float) $value > 2147483647) {
        throw new RuntimeException('ID tidak valid.', 422);
    }
    return (int) $value;
}

function csrfToken()
{
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}

function csrfField() { return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">'; }

function checkCsrf()
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? '');
    if (!is_string($token) || !hash_equals(csrfToken(), $token)) { throw new RuntimeException('Token formulir tidak valid. Muat ulang halaman.', 403); }
}

function requireMethod($allowed)
{
    if (!in_array($_SERVER['REQUEST_METHOD'], $allowed, true)) {
        header('Allow: ' . implode(', ', $allowed));
        throw new RuntimeException('Metode HTTP tidak diizinkan.', 405);
    }
}

function requireRole($user, $role)
{
    if ($user['role'] !== $role) { throw new RuntimeException('Akses tidak diizinkan.', 403); }
}

function redirectTo($url) { header('Location: ' . $url, true, 303); exit; }
function statusList() { return ['Menunggu', 'Sedang Diproses', 'Selesai', 'Ditolak']; }
function statusClass($status)
{
    $classes = ['Menunggu' => 'validasi', 'Sedang Diproses' => 'proses', 'Selesai' => 'selesai', 'Ditolak' => 'ditolak'];
    return $classes[$status] ?? 'validasi';
}

function validateUser($data, $passwordRequired = true)
{
    $clean = [];
    foreach (['nama_lengkap' => 100, 'email' => 100, 'no_telepon' => 15, 'username' => 50] as $key => $max) {
        $clean[$key] = inputText($data, $key);
        if ($clean[$key] === '' || mb_strlen($clean[$key]) > $max) { throw new RuntimeException($key . ' wajib diisi, maksimal ' . $max . ' karakter.', 422); }
    }
    if (!filter_var($clean['email'], FILTER_VALIDATE_EMAIL)) { throw new RuntimeException('Alamat email tidak valid.', 422); }
    if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $clean['username'])) { throw new RuntimeException('Username 3–50 karakter: huruf, angka, titik, garis bawah, atau tanda minus.', 422); }
    if (!preg_match('/^\+?[0-9]{8,14}$/', $clean['no_telepon'])) { throw new RuntimeException('Nomor telepon harus berisi 8–14 angka, boleh diawali +.', 422); }
    if ($passwordRequired) {
        $password = $data['password'] ?? '';
        if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72) { throw new RuntimeException('Password harus 8–72 byte.', 422); }
        $clean['password'] = $password;
    }
    return $clean;
}
