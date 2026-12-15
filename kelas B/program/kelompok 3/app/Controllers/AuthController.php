<?php
class AuthController {
    private $userModel;

    public function __construct() {
        $db = (new Database())->getConnection();
        $this->userModel = new UserModel($db);
    }

    public function showLogin() {
        if (isset($_SESSION['user'])) {
            $target = ($_SESSION['user']['role'] === 'petugas') ? '/shelfthree/public/petugas/dashboard' : '/shelfthree/public/books';
            header("Location: " . $target);
            exit;
        }
        require_once __DIR__ . '/../Views/auth/login.php';
    }

    public function login() {
        $identifier = trim($_POST['nim_username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($identifier) || empty($password)) {
            $_SESSION['error'] = "NIM/Username dan password wajib diisi.";
            header("Location: /shelfthree/public/login");
            exit;
        }

        $user = $this->userModel->findByNimOrUsername($identifier);
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user'] = [
                'id' => $user['user_id'],
                'nim_username' => $user['nim_username'],
                'nama' => $user['nama'],
                'role' => $user['role']
            ];

            if ($user['role'] === 'petugas') {
                header("Location: /shelfthree/public/petugas/dashboard");
            } else {
                header("Location: /shelfthree/public/books");
            }
            exit;
        }

        $_SESSION['error'] = "NIM/Username atau password salah.";
        header("Location: /shelfthree/public/login");
        exit;
    }

    public function showRegister() {
        require_once __DIR__ . '/../Views/auth/register.php';
    }

    public function register() {
        $nim = trim($_POST['nim_username'] ?? '');
        $nama = trim($_POST['nama'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($nim) || empty($nama) || empty($password)) {
            $_SESSION['error'] = "Semua kolom pendaftaran wajib diisi.";
            header("Location: /shelfthree/public/register");
            exit;
        }

        if ($this->userModel->findByNimOrUsername($nim)) {
            $_SESSION['error'] = "NIM sudah terdaftar. Silakan langsung login.";
            header("Location: /shelfthree/public/register");
            exit;
        }

        $this->userModel->createMahasiswa($nim, $nama, $password);
        $_SESSION['success'] = "Registrasi berhasil! Silakan login menggunakan NIM Anda.";
        header("Location: /shelfthree/public/login");
        exit;
    }

    public function logout() {
        session_destroy();
        header("Location: /shelfthree/public/login");
        exit;
    }
}
