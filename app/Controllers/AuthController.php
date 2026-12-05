<?php

class AuthController
{
    private $userModel;

    public function __construct(UserModel $userModel)
    {
        $this->userModel = $userModel;
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function showLogin()
    {
        require __DIR__ . '/../Views/auth/login_peserta.php';
    }

    public function login()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo "Method tidak diizinkan.";
            return;
        }

        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        $selectedRole = isset($_POST['role']) ? $_POST['role'] : '';

        if ($email === '' || $password === '' || !in_array($selectedRole, ['peserta', 'penyelenggara'], true)) {
            $error = "Email, password, dan jenis akun wajib dipilih.";
            require __DIR__ . '/../Views/auth/login_peserta.php';
            return;
        }

        $user = $this->userModel->authenticate($email, $password);

        if (!$user) {
            $error = "Email atau password salah.";
            require __DIR__ . '/../Views/auth/login_peserta.php';
            return;
        }

        if ($user['role'] !== $selectedRole) {
            $error = "Akun ini tidak terdaftar sebagai " . htmlspecialchars($selectedRole) . ".";
            require __DIR__ . '/../Views/auth/login_peserta.php';
            return;
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id_user'  => (int) $user['id_user'],
            'nama'     => $user['nama'],
            'email'    => $user['email'],
            'nim_nip'  => $user['nim_nip'],
            'instansi' => $user['instansi'],
            'role'     => $user['role'],
        ];

        if ($user['role'] === 'penyelenggara') {
            header('Location: index.php?page=dashboard');
        } else {
            header('Location: index.php?page=beranda');
        }
        exit;
    }

    public function showRegister()
    {
        require __DIR__ . '/../Views/auth/daftar.php';
    }

    public function register()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo "Method tidak diizinkan.";
            return;
        }

        $nama = isset($_POST['nama']) ? trim($_POST['nama']) : '';
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $noTelepon = isset($_POST['no_telepon']) ? trim($_POST['no_telepon']) : '';
        $nimNip = isset($_POST['nim_nip']) ? trim($_POST['nim_nip']) : '';
        $instansi = isset($_POST['instansi']) ? trim($_POST['instansi']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        $confirmPassword = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
        $inputRole = isset($_POST['role']) ? $_POST['role'] : '';
        $role = in_array($inputRole, ['peserta', 'penyelenggara'], true)
            ? $inputRole
            : 'peserta';

        if ($nama === '' || $email === '' || $noTelepon === '' || $password === '') {
            $error = "Nama lengkap, email, nomor HP, dan password wajib diisi.";
            require __DIR__ . '/../Views/auth/daftar.php';
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Format email tidak valid.";
            require __DIR__ . '/../Views/auth/daftar.php';
            return;
        }

        if (strlen($password) < 8) {
            $error = "Password minimal 8 karakter.";
            require __DIR__ . '/../Views/auth/daftar.php';
            return;
        }

        if ($confirmPassword !== '' && $password !== $confirmPassword) {
            $error = "Konfirmasi password tidak cocok.";
            require __DIR__ . '/../Views/auth/daftar.php';
            return;
        }

        if ($this->userModel->findByEmail($email)) {
            $error = "Email sudah terdaftar.";
            require __DIR__ . '/../Views/auth/daftar.php';
            return;
        }

        $userId = $this->userModel->create([
            'nama'       => $nama,
            'email'      => $email,
            'no_telepon' => $noTelepon,
            'nim_nip'    => $nimNip,
            'instansi'   => $instansi,
            'password'   => $password,
            'role'       => $role,
        ]);

        if (!$userId) {
            $error = "Gagal mendaftarkan akun. Silakan coba lagi.";
            require __DIR__ . '/../Views/auth/daftar.php';
            return;
        }

        header('Location: index.php?page=login&registered=1');
        exit;
    }

    public function logout()
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
        header('Location: index.php?page=login_peserta');
        exit;
    }
}