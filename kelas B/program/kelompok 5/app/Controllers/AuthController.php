<?php

class AuthController
{
    private UserModel $userModel;

    // Simpen instance UserModel biar bisa dipake di method-method controller ini
    public function __construct(UserModel $userModel)
    {
        $this->userModel = $userModel;
    }

    // Nampilin halaman login; kalo udah login langsung dilempar ke dashboard/beranda sesuai role
    public function showLogin(): void
    {
        if (!empty($_SESSION['user'])) {
            $role = $_SESSION['user']['role'] ?? '';

            // Penyelenggara ke dashboard, selain itu ke beranda
            if ($role === 'penyelenggara') {
                header('Location: index.php?page=dashboard');
            } else {
                header('Location: index.php?page=beranda');
            }

            exit;
        }

        require __DIR__ . '/../Views/auth/login_peserta.php';
    }

    // Nampilin halaman daftar; kalo udah login langsung dialihin ke beranda
    public function showRegister(): void
    {
        if (!empty($_SESSION['user'])) {
            header('Location: index.php?page=beranda');
            exit;
        }

        require __DIR__ . '/../Views/auth/daftar.php';
    }

    // Ngurusin proses login dari form POST
    public function login(): void
    {
        // Kalo diakses bukan lewat POST, balikin aja ke halaman login
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=login');
            exit;
        }

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? '';

        // Cek dulu email sama password udah diisi belom
        if ($email === '' || $password === '') {
            $_SESSION['error'] = 'Email dan password wajib diisi.';
            header('Location: index.php?page=login');
            exit;
        }

        // Pastikan jenis akun (role) yg dipilih valid
        if (!in_array($role, ['peserta', 'penyelenggara'], true)) {
            $_SESSION['error'] = 'Silakan pilih jenis akun.';
            header('Location: index.php?page=login');
            exit;
        }

        // Cocokin email & password ke database
        $user = $this->userModel->authenticate($email, $password);

        if (!$user) {
            $_SESSION['error'] = 'Email atau password salah.';
            header('Location: index.php?page=login');
            exit;
        }

        // Kalo role di akun beda sama yg dipilih pas login, bakalan ditolak
        if ($user['role'] !== $role) {
            $_SESSION['error'] = 'Jenis akun tidak sesuai.';
            header('Location: index.php?page=login');
            exit;
        }

        // Bikin ID session baru abis login biar lebih aman
        session_regenerate_id(true);

        // Simpen data user yg berhasil login ke session
        $_SESSION['user'] = [
            'id_user'    => (int) $user['id_user'],
            'nama'       => $user['nama'],
            'email'      => $user['email'],
            'no_telepon' => $user['no_telepon'] ?? '',
            'nim_nip'    => $user['nim_nip'] ?? '',
            'instansi'   => $user['instansi'] ?? '',
            'role'       => $user['role']
        ];

        unset($_SESSION['error']);

        // Arahin ke halaman tujuan sesuai role
        if ($user['role'] === 'penyelenggara') {
            header('Location: index.php?page=dashboard');
        } else {
            header('Location: index.php?page=beranda');
        }

        exit;
    }

    // Ngurusin proses daftar akun baru dari form POST
    public function register(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=register');
            exit;
        }

        $nama = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        // Support dua nama field konfirmasi password biar fleksibel sama form
        $konfirmasiPassword =
            $_POST['konfirmasi_password']
            ?? $_POST['confirm_password']
            ?? '';

        $noTelepon = trim($_POST['no_telepon'] ?? '');
        $nimNip = trim($_POST['nim_nip'] ?? '');
        $instansi = trim($_POST['instansi'] ?? '');
        $role = $_POST['role'] ?? 'peserta';

        // Cek field wajib jgn sampe ada yg kosong
        if (
            $nama === '' ||
            $email === '' ||
            $password === '' ||
            $noTelepon === ''
        ) {
            $_SESSION['error'] = 'Mohon lengkapi seluruh data wajib.';
            header('Location: index.php?page=register');
            exit;
        }

        // Cek format email beneran valid ga
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = 'Format email tidak valid.';
            header('Location: index.php?page=register');
            exit;
        }

        // Pastikan password sama konfirmasinya kembar
        if ($password !== $konfirmasiPassword) {
            $_SESSION['error'] = 'Konfirmasi password tidak sesuai.';
            header('Location: index.php?page=register');
            exit;
        }

        if (!in_array($role, ['peserta', 'penyelenggara'], true)) {
            $_SESSION['error'] = 'Jenis akun tidak valid.';
            header('Location: index.php?page=register');
            exit;
        }

        // Kalo email udah dipake akun lain, langsung mental
        if ($this->userModel->findByEmail($email)) {
            $_SESSION['error'] = 'Email sudah terdaftar.';
            header('Location: index.php?page=register');
            exit;
        }

        // Simpen user baru ke DB
        $idUser = $this->userModel->create([
            'nama'       => $nama,
            'email'      => $email,
            'password'   => $password,
            'no_telepon' => $noTelepon,
            'nim_nip'    => $nimNip,
            'instansi'   => $instansi,
            'role'       => $role
        ]);

        if (!$idUser) {
            $_SESSION['error'] = 'Registrasi gagal. Silakan coba lagi.';
            header('Location: index.php?page=register');
            exit;
        }

        $_SESSION['success'] = 'Registrasi berhasil. Silakan login.';
        header('Location: index.php?page=login');
        exit;
    }

    // Ngurusin update data profil (termasuk upload foto profil kalo ada)
    public function updateProfile(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=profile');
            exit;
        }

        // Harus login dulu baru bisa edit profil
        if (empty($_SESSION['user']['id_user'])) {
            header('Location: index.php?page=login');
            exit;
        }

        $idUser = (int) $_SESSION['user']['id_user'];

        $nama = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $noTelepon = trim($_POST['no_telepon'] ?? ($_POST['no_hp'] ?? ''));
        $nimNip = trim($_POST['nim_nip'] ?? ($_POST['nim'] ?? ''));
        $instansi = trim($_POST['instansi'] ?? '');

        if ($nama === '' || $email === '' || $noTelepon === '') {
            $_SESSION['error'] = 'Nama, email, dan nomor telepon wajib diisi.';
            header('Location: index.php?page=profile');
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = 'Format email tidak valid.';
            header('Location: index.php?page=profile');
            exit;
        }

        // Cek email dipake user lain ga; kalo dipake user yg sama sih aman
        $existingUser = $this->userModel->findByEmail($email);

        if (
            $existingUser &&
            (int) $existingUser['id_user'] !== $idUser
        ) {
            $_SESSION['error'] = 'Email sudah digunakan akun lain.';
            header('Location: index.php?page=profile');
            exit;
        }

        // Proses upload foto profil kalo user milih file baru
        $fotoBaru = $_SESSION['user']['foto'] ?? '';
        if (!empty($_FILES['foto']['name']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $uploadDir = __DIR__ . '/../../public/uploads/';
                // Bikin folder upload dulu kalo belom ada
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0775, true);
                }
                // Kasih nama file unik biar ga bentrok sama file orang lain
                $namaFile = 'profile_' . $idUser . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['foto']['tmp_name'], $uploadDir . $namaFile)) {
                    $fotoBaru = $namaFile;
                }
            } else {
                $_SESSION['error'] = 'Format foto harus JPG, PNG, atau WEBP.';
                header('Location: index.php?page=profile');
                exit;
            }
        }

        try {
            $updated = $this->userModel->updateProfile($idUser, [
                'nama'       => $nama,
                'email'      => $email,
                'no_telepon' => $noTelepon,
                'nim_nip'    => $nimNip,
                'instansi'   => $instansi
            ]);

            if (!$updated) {
                $_SESSION['error'] = 'Profil gagal diperbarui.';
                header('Location: index.php?page=profile');
                exit;
            }

            // Update juga data di session biar tampilan langsung ngikutin perubahan
            $_SESSION['user']['nama'] = $nama;
            $_SESSION['user']['email'] = $email;
            $_SESSION['user']['no_telepon'] = $noTelepon;
            $_SESSION['user']['nim_nip'] = $nimNip;
            $_SESSION['user']['instansi'] = $instansi;
            if ($fotoBaru !== '') {
                $_SESSION['user']['foto'] = $fotoBaru;
            }

            $_SESSION['success'] = 'Profil berhasil diperbarui.';

        } catch (PDOException $e) {
            $_SESSION['error'] = 'Gagal memperbarui profil. Silakan coba lagi.';
        }

        header('Location: index.php?page=profile');
        exit;
    }

    // Ngurusin logout: bersihin session, apus cookie session, terus balikin ke login
    public function logout(): void
    {
        $_SESSION = [];

        // Kalo session pake cookie, matiin cookie-nya sekalian biar beneran ke-reset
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

        header('Location: index.php?page=login');
        exit;
    }

    // Nampilin halaman lupa password
    public function showRecovery()
    {
        $error = '';
        require __DIR__ . '/../Views/auth/lupa_password.php';
    }

    // Nerima email pemulihan password abis form disubmit
    public function sendRecovery()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo "Method tidak diizinkan.";
            return;
        }

        $error = '';
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Masukkan alamat email yang valid.';
            require __DIR__ . '/../Views/auth/lupa_password.php';
            return;
        }

        // Simpen email ke session buat ditampilin di halaman konfirmasi terkirim
        $_SESSION['recovery_email'] = $email;

        header('Location: index.php?page=link_pemulihan_terkirim');
        exit;
    }

    // Nampilin halaman info link pemulihan udah dikirim
    public function showRecoverySent()
    {
        $recoveryEmail = isset($_SESSION['recovery_email']) ? $_SESSION['recovery_email'] : '';
        require __DIR__ . '/../Views/auth/link_pemulihan_terkirim.php';
    }
}