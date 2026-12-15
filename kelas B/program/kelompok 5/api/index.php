<?php
// REST API SIPENA
// Dipanggil dari index.php (root) kalo URL awalnya /api/
// Pake $userModel, $seminarModel, $registrationModel yg udah dibikin di index.php biar nyambung sama halaman web
// Kompatibel PHP 7.4 (jgn pake match, str_starts_with, atau union type di sini)

// Kalo file ini dibuka langsung (misal lewat php -S atau Apache rewrite) tanpa lewat index.php,
// siapin session, koneksi DB, sama Model sendiri
if (!isset($userModel)) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    require_once __DIR__ . '/../config/database.php';   // bikin $pdo
    require_once __DIR__ . '/../app/Models/UserModel.php';
    require_once __DIR__ . '/../app/Models/SeminarModel.php';
    require_once __DIR__ . '/../app/Models/RegistrationModel.php';
    $userModel         = new UserModel($pdo);
    $seminarModel      = new SeminarModel($pdo);
    $registrationModel = new RegistrationModel($pdo);
}

header('Content-Type: application/json; charset=utf-8');

const STATUS_PENDAFTARAN = ['Menunggu', 'Terverifikasi', 'Ditolak'];
const STATUS_SEMINAR     = ['Aktif', 'Selesai'];

// Lempar output JSON abis itu langsung stop biar ga lanjut ke bawah
function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Helper kalo error / gagal, otomatis bungkus jadi JSON error
function fail(string $message, int $status, array $extra = []): void
{
    json_response(array_merge(['status' => 'error', 'message' => $message], $extra), $status);
}

// Helper kalo berhasil, otomatis bungkus jadi JSON success
function ok($data = null, string $message = '', int $status = 200): void
{
    $out = ['status' => 'success'];
    if ($message !== '') { $out['message'] = $message; }
    if ($data !== null)  { $out['data'] = $data; }
    json_response($out, $status);
}

// Nangkep data yg dikirim user, bisa bentuk JSON (Postman raw/JSON) atau form biasa
function request_input(): array
{
    $json = json_decode(file_get_contents('php://input'), true);
    return is_array($json) ? $json : $_POST;
}

// Cek udah login belom & rolenya sesuai ga. Kalo ga lolos bakalan langsung ditolak (401/403)
function require_role(string $role): array
{
    $user = isset($_SESSION['user']) ? $_SESSION['user'] : null;
    if (!$user) {
        fail('Belum login', 401);
    }
    if (($user['role'] ?? '') !== $role) {
        fail('Akses ditolak', 403);
    }
    return $user;
}

// Rapihin & cek input seminar. $base dipake kalo lagi edit biar field yg ga dikirim tetep pake data lama
function seminar_payload(array $in, array $base = []): array
{
    // Ambil dari input baru dulu; kalo ga dikirim, ambil dari data lama ($base)
    $pick = function ($key, $default = '') use ($in, $base) {
        if (array_key_exists($key, $in)) { return $in[$key]; }
        return array_key_exists($key, $base) ? $base[$key] : $default;
    };

    $d = [
        'nama_seminar' => trim((string) $pick('nama_seminar')),
        'deskripsi'    => trim((string) $pick('deskripsi')),
        'tanggal'      => trim((string) $pick('tanggal')),
        'waktu'        => trim((string) $pick('waktu')),
        'lokasi'       => trim((string) $pick('lokasi')),
        'kuota'        => $pick('kuota', 0),
        'status'       => trim((string) $pick('status', 'Aktif')),
    ];

    $errors = [];
    if ($d['nama_seminar'] === '') {
        $errors['nama_seminar'] = 'Nama seminar wajib diisi';
    }
    // Cek tgl beneran ada di kalender (biar tgl asal kayak 2026-02-30 bakalan mental)
    $dt = DateTime::createFromFormat('Y-m-d', $d['tanggal']);
    if (!$dt || $dt->format('Y-m-d') !== $d['tanggal']) {
        $errors['tanggal'] = 'Format tanggal harus YYYY-MM-DD';
    }
    if ($d['lokasi'] === '') {
        $errors['lokasi'] = 'Lokasi wajib diisi';
    }
    $kuota = filter_var($d['kuota'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    if ($kuota === false) {
        $errors['kuota'] = 'Kuota harus angka 0 atau lebih';
    } else {
        $d['kuota'] = $kuota;
    }
    if (!in_array($d['status'], STATUS_SEMINAR, true)) {
        $errors['status'] = 'Status harus: ' . implode(', ', STATUS_SEMINAR);
    }
    return [$d, $errors];
}

// Potong URL biar cuma sisa bagian abis /api/, misal '/SIPENA/api/seminars/1' jadi '/seminars/1'
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path   = '/' . trim(substr($uri, strpos($uri, '/api/') + 4), '/');
$method = $_SERVER['REQUEST_METHOD'];
$m      = [];

try {
    // Autentikasi

    // POST /api/register (bikin akun baru)
    if ($method === 'POST' && $path === '/register') {
        $in        = request_input();
        $nama      = trim((string) ($in['nama'] ?? ''));
        $email     = trim((string) ($in['email'] ?? ''));
        $noTelepon = trim((string) ($in['no_telepon'] ?? ''));
        $password  = (string) ($in['password'] ?? '');
        $confirm   = $in['confirm_password'] ?? null;
        // Kalo role ga diisi atau ngasal, otomatis jadi 'peserta'
        $role      = in_array($in['role'] ?? '', ['peserta', 'penyelenggara'], true) ? $in['role'] : 'peserta';

        $errors = [];
        if ($nama === '') {
            $errors['nama'] = 'Nama lengkap wajib diisi';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Format email tidak valid';
        } elseif ($userModel->findByEmail($email)) {
            $errors['email'] = 'Email sudah terdaftar';
        }
        if ($noTelepon === '') {
            $errors['no_telepon'] = 'Nomor HP wajib diisi';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'Password minimal 8 karakter';
        } elseif ($confirm !== null && $confirm !== $password) {
            // Confirm password dicek cuma kalo field-nya ikut dikirim
            $errors['confirm_password'] = 'Konfirmasi password tidak cocok';
        }
        if ($errors) {
            fail('Data tidak valid', 422, ['errors' => $errors]);
        }

        $id = $userModel->create([
            'nama'       => $nama,
            'email'      => $email,
            'no_telepon' => $noTelepon,
            'nim_nip'    => trim((string) ($in['nim_nip'] ?? '')),
            'instansi'   => trim((string) ($in['instansi'] ?? '')),
            'password'   => $password,
            'role'       => $role,
        ]);
        if (!$id) {
            fail('Gagal mendaftarkan akun', 500);
        }
        json_response(['status' => 'success', 'message' => 'Akun berhasil dibuat', 'id_user' => $id], 201);
    }

    // POST /api/login (masuk akun & simpen ke session)
    if ($method === 'POST' && $path === '/login') {
        $in       = request_input();
        $email    = trim((string) ($in['email'] ?? ''));
        $password = (string) ($in['password'] ?? '');

        if ($email === '' || $password === '') {
            fail('Email dan password wajib diisi', 422);
        }
        $user = $userModel->authenticate($email, $password);
        if (!$user) {
            fail('Email atau password salah', 401);
        }
        // Role opsional; kalo ikut dikirim tapi beda sama yg di DB, bakalan ditolak
        if (!empty($in['role']) && $in['role'] !== $user['role']) {
            fail('Akun ini tidak terdaftar sebagai ' . $in['role'], 403);
        }

        // Ganti ID session baru abis login biar ga gampang dibajak
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id_user'  => (int) $user['id_user'],
            'nama'     => $user['nama'],
            'email'    => $user['email'],
            'nim_nip'  => $user['nim_nip'],
            'instansi' => $user['instansi'],
            'role'     => $user['role'],
        ];
        ok($_SESSION['user'], 'Login berhasil');
    }

    // POST /api/logout (keluar & apus session)
    if ($method === 'POST' && $path === '/logout') {
        $_SESSION = [];
        session_destroy();
        ok(null, 'Logout berhasil');
    }

    // Seminar

    // GET /api/seminars?q=...&status=Aktif (liat semua seminar, bisa cari atau filter status)
    if ($method === 'GET' && $path === '/seminars') {
        ok($seminarModel->getAll(trim((string) ($_GET['q'] ?? '')), trim((string) ($_GET['status'] ?? ''))));
    }

    // GET /api/seminars/{id} (detail 1 seminar + itung berapa yg udah daftar)
    if ($method === 'GET' && preg_match('#^/seminars/(\d+)$#', $path, $m)) {
        $seminar = $seminarModel->findById((int) $m[1]);
        if (!$seminar) {
            fail('Seminar tidak ditemukan', 404);
        }
        $seminar['jumlah_pendaftar'] = $registrationModel->countBySeminar((int) $m[1]);
        ok($seminar);
    }

    // POST /api/seminars (bikin seminar baru - khusus penyelenggara)
    if ($method === 'POST' && $path === '/seminars') {
        $user = require_role('penyelenggara');
        list($data, $errors) = seminar_payload(request_input());
        if ($errors) {
            fail('Data tidak valid', 422, ['errors' => $errors]);
        }
        $data['id_penyelenggara'] = (int) $user['id_user'];
        if (!$seminarModel->create($data)) {
            fail('Gagal menyimpan seminar', 500);
        }
        ok(null, 'Seminar berhasil ditambahkan', 201);
    }

    // PUT /api/seminars/{id} (edit seminar - cuma penyelenggara yg bikin)
    if ($method === 'PUT' && preg_match('#^/seminars/(\d+)$#', $path, $m)) {
        $user    = require_role('penyelenggara');
        $seminar = $seminarModel->findById((int) $m[1]);
        if (!$seminar) {
            fail('Seminar tidak ditemukan', 404);
        }
        // Cek dulu beneran punya dia ga, kalo bukan bakalan ditolak
        if ((int) $seminar['id_penyelenggara'] !== (int) $user['id_user']) {
            fail('Bukan seminar Anda', 403);
        }
        list($data, $errors) = seminar_payload(request_input(), $seminar);
        if ($errors) {
            fail('Data tidak valid', 422, ['errors' => $errors]);
        }
        $seminarModel->update((int) $m[1], $data);
        ok(null, 'Seminar berhasil diperbarui');
    }

    // DELETE /api/seminars/{id} (hapus seminar - cuma penyelenggara yg bikin)
    if ($method === 'DELETE' && preg_match('#^/seminars/(\d+)$#', $path, $m)) {
        $user    = require_role('penyelenggara');
        $seminar = $seminarModel->findById((int) $m[1]);
        if (!$seminar) {
            fail('Seminar tidak ditemukan', 404);
        }
        // Cek dulu beneran punya dia ga, kalo bukan bakalan ditolak
        if ((int) $seminar['id_penyelenggara'] !== (int) $user['id_user']) {
            fail('Bukan seminar Anda', 403);
        }
        $seminarModel->delete((int) $m[1]);
        ok(null, 'Seminar berhasil dihapus');
    }

    // GET /api/seminars/{id}/participants?status=Menunggu (liat list peserta di seminar ini)
    if ($method === 'GET' && preg_match('#^/seminars/(\d+)/participants$#', $path, $m)) {
        $user    = require_role('penyelenggara');
        $seminar = $seminarModel->findById((int) $m[1]);
        if (!$seminar) {
            fail('Seminar tidak ditemukan', 404);
        }
        if ((int) $seminar['id_penyelenggara'] !== (int) $user['id_user']) {
            fail('Bukan seminar Anda', 403);
        }
        $status = trim((string) ($_GET['status'] ?? ''));
        if ($status !== '' && !in_array($status, STATUS_PENDAFTARAN, true)) {
            fail('Status harus: ' . implode(', ', STATUS_PENDAFTARAN), 422);
        }
        ok($registrationModel->getBySeminar((int) $m[1], $status));
    }

    // Pendaftaran

    // POST /api/registrations   body: {"id_seminar": 1}  (peserta daftar seminar)
    if ($method === 'POST' && $path === '/registrations') {
        $user      = require_role('peserta');
        $in        = request_input();
        $idSeminar = (int) ($in['id_seminar'] ?? 0);

        if ($idSeminar <= 0) {
            fail('id_seminar wajib diisi', 422);
        }
        $seminar = $seminarModel->findById($idSeminar);
        if (!$seminar) {
            fail('Seminar tidak ditemukan', 404);
        }
        if (($seminar['status'] ?? '') !== 'Aktif') {
            fail('Seminar tidak tersedia atau sudah ditutup', 409);
        }
        // Kalo udah pernah daftar di seminar yg sama, langsung ditolak biar ga dobel
        if ($registrationModel->isAlreadyRegistered((int) $user['id_user'], $idSeminar)) {
            fail('Anda sudah terdaftar di seminar ini', 409);
        }
        // Kalo kuota > 0, cek udah penuh belom; kalo penuh bakalan mental
        if ((int) $seminar['kuota'] > 0 && $registrationModel->countBySeminar($idSeminar) >= (int) $seminar['kuota']) {
            fail('Kuota seminar sudah penuh', 409);
        }
        // Pas baru daftar statusnya otomatis 'Menunggu'
        $regId = $registrationModel->create((int) $user['id_user'], $idSeminar, 'Menunggu');
        if (!$regId) {
            fail('Gagal menyimpan pendaftaran', 500);
        }
        json_response(['status' => 'success', 'message' => 'Pendaftaran berhasil', 'id_pendaftaran' => $regId], 201);
    }

    // GET /api/registrations/my  (cek seminar apa aja yg udah didaftar)
    if ($method === 'GET' && $path === '/registrations/my') {
        $user = require_role('peserta');
        ok($registrationModel->getByPeserta((int) $user['id_user']));
    }

    // PUT /api/registrations/{id}/status   body: {"status_pendaftaran": "Terverifikasi"}  (acc / tolak peserta)
    if ($method === 'PUT' && preg_match('#^/registrations/(\d+)/status$#', $path, $m)) {
        $user   = require_role('penyelenggara');
        $in     = request_input();
        // Bisa kirim pake key 'status_pendaftaran' atau 'status' aja
        $status = trim((string) ($in['status_pendaftaran'] ?? $in['status'] ?? ''));

        if (!in_array($status, STATUS_PENDAFTARAN, true)) {
            fail('Status harus: ' . implode(', ', STATUS_PENDAFTARAN), 422);
        }
        $reg = $registrationModel->findById((int) $m[1]);
        if (!$reg) {
            fail('Pendaftaran tidak ditemukan', 404);
        }
        // Cek penyelenggaranya beneran yg punya seminar ini ga, kalo bukan bakalan ditolak
        $seminar = $seminarModel->findById((int) $reg['id_seminar']);
        if (!$seminar || (int) $seminar['id_penyelenggara'] !== (int) $user['id_user']) {
            fail('Bukan seminar Anda', 403);
        }
        $registrationModel->updateStatus((int) $m[1], $status);
        ok(['id_pendaftaran' => (int) $m[1], 'status_pendaftaran' => $status], 'Status diperbarui');
    }

    fail('Endpoint tidak ditemukan', 404);

} catch (PDOException $e) {
    error_log('API error: ' . $e->getMessage());
    fail('Terjadi kesalahan pada server', 500);
}
