<?php

class AuthController extends Controller
{
    public function showLogin(): void
    {
        $this->render('auth/login', [
            'title' => 'Masuk - SantapIn',
            'sukses' => self::ambilFlash('sukses'),
        ]);
    }

    public function showRegister(): void
    {
        $this->render('auth/register', [
            'title'  => 'Daftar Akun - SantapIn',
            'errors' => self::ambilFlash('errors') ?? [],
            'old'    => self::ambilFlash('old') ?? [],
        ]);
    }

    public function register(): void
    {
        $nama    = trim($_POST['nama'] ?? '');
        $nim     = trim($_POST['nim'] ?? '');
        $email   = strtolower(trim($_POST['email'] ?? ''));
        $pw      = $_POST['password'] ?? '';
        $konfirm = $_POST['password_confirm'] ?? '';

        $errors = [];

        if ($nama === '' || mb_strlen($nama) > 100) {
            $errors['nama'] = 'Nama lengkap wajib diisi (maksimal 100 karakter).';
        }
        if (!preg_match('/^\d{6,20}$/', $nim)) {
            $errors['nim'] = 'NIM harus berupa angka (6-20 digit).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) {
            $errors['email'] = 'Format email tidak valid.';
        }
        if (strlen($pw) < 8) {
            $errors['password'] = 'Kata sandi minimal 8 karakter.';
        }
        if ($pw !== $konfirm) {
            $errors['password_confirm'] = 'Konfirmasi kata sandi tidak sama.';
        }

      
        if (!isset($errors['nim']) && UserModel::cariByNim($nim)) {
            $errors['nim'] = 'NIM ini sudah terdaftar.';
        }
        if (!isset($errors['email']) && UserModel::cariByEmail($email)) {
            $errors['email'] = 'Email ini sudah terdaftar.';
        }

        if ($errors) {
            $_SESSION['flash']['errors'] = $errors;
            $_SESSION['flash']['old']    = ['nama' => $nama, 'nim' => $nim, 'email' => $email];
            header('Location: ' . url('/register'));
            exit;
        }

        try {
            UserModel::buat($nama, $nim, $email, $pw);
        } catch (PDOException $ex) {
            $_SESSION['flash']['errors'] = ['email' => 'Gagal menyimpan ke database. Coba lagi.'];
            $_SESSION['flash']['old']    = ['nama' => $nama, 'nim' => $nim, 'email' => $email];
            header('Location: ' . url('/register'));
            exit;
        }

        $_SESSION['flash']['sukses'] = 'Akun berhasil dibuat. Silakan masuk.';
        header('Location: ' . url('/login'));
        exit;
    }

    public function login(): void
    {
        $identitas = trim($_POST['identitas'] ?? '');
        $pw        = $_POST['password'] ?? '';

        $user = $identitas !== '' ? UserModel::cariByIdentitas($identitas) : null;

        if ($user === null || !password_verify($pw, $user['password'])) {
            $this->render('auth/login', [
                'title'  => 'Masuk - SantapIn',
                'sukses' => null,
                'error'  => 'NIM/email atau kata sandi salah.',
                'old'    => $identitas,
            ]);
            return;
        }

        session_regenerate_id(true);
        $_SESSION['pengguna'] = ['user_id' => $user['user_id'], 'nama' => $user['full_name']];
        header('Location: ' . url('/beranda'));
        exit;
    }

    public function logout(): void
    {
        unset($_SESSION['pengguna'], $_SESSION['keranjang']);
        header('Location: ' . url('/login'));
        exit;
    }

    private static function ambilFlash(string $kunci)
    {
        $nilai = $_SESSION['flash'][$kunci] ?? null;
        unset($_SESSION['flash'][$kunci]);
        return $nilai;
    }
}