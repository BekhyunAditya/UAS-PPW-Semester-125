<?php
require_once __DIR__ . '/../Models/User.php';

class AuthController {
    public function register(): void {
        $nama = trim($_POST['nama'] ?? '');
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
        $password = $_POST['password'] ?? '';

        if ($nama === '' || !$email || strlen($password) < 8) {
            http_response_code(422);
            echo 'Nama wajib diisi, email harus valid, dan password minimal 8 karakter.';
            return;
        }

        $user = new User();
        if ($user->findByEmail($email)) {
            http_response_code(409);
            echo 'Email sudah terdaftar.';
            return;
        }

        $user->create([
            'nama' => $nama, 'email' => $email, 'password' => $password,
            'alamat' => trim($_POST['alamat'] ?? ''),
            'telepon' => trim($_POST['telepon'] ?? '')
        ]);
        echo 'Registrasi berhasil.';
    }

    public function login(): void {
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
        $password = $_POST['password'] ?? '';
        if (!$email || $password === '') {
            http_response_code(422); echo 'Email dan password wajib diisi.'; return;
        }

        $user = (new User())->findByEmail($email);
        if (!$user || !password_verify($password, $user['PASSWORD_USER'])) {
            http_response_code(401); echo 'Email atau password salah.'; return;
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int)$user['ID_USER'],
            'nama' => $user['NAMA_USER'],
            'email' => $user['EMAIL_USER'],
            'role' => $user['ROLE_USER'] ?? 'anggota'
        ];
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => true, 'message' => 'Login berhasil.', 'user' => $_SESSION['user']]);
    }

    public function logout(): void {
        $_SESSION = [];
        session_destroy();
        echo 'Anda berhasil logout.';
    }
}
