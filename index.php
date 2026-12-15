<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

//Konfigurasi URL Asset
require_once __DIR__ . '/config/app.php';

//Start Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

//Koneksi Database
require_once __DIR__ . '/config/database.php';

//Load model
require_once __DIR__ . '/app/Models/UserModel.php';
require_once __DIR__ . '/app/Models/SeminarModel.php';
require_once __DIR__ . '/app/Models/RegistrationModel.php';

//Load Controller
require_once __DIR__ . '/app/Controllers/AuthController.php';
require_once __DIR__ . '/app/Controllers/SeminarController.php';
require_once __DIR__ . '/app/Controllers/RegistrationController.php';

//Inisialisasi Model
$userModel = new UserModel($pdo);
$seminarModel = new SeminarModel($pdo);
$registrationModel = new RegistrationModel($pdo);

//Inisiasi Controller
$authController = new AuthController($userModel);
$seminarController = new SeminarController($seminarModel);
$registrationController = new RegistrationController($registrationModel, $seminarModel);

//Parameter Route
$page = isset($_GET['page']) ? trim($_GET['page']) : 'landing_page';
$action = isset($_POST['action']) ? trim($_POST['action']) : (isset($_GET['action']) ? trim($_GET['action']) : '');
$role = isset($_SESSION['user']['role']) ? $_SESSION['user']['role'] : '';
$isOrganizer = !empty($_SESSION['user']) && $role === 'penyelenggara';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($action) {
        case 'login':
            $authController->login();
            exit;

        case 'register':
            $authController->register();
            exit;

        case 'logout':
            $authController->logout();
            exit;

        case 'store_seminar':
            if (!$isOrganizer) {
                header('Location: index.php?page=login');
                exit;
            }
            $seminarController->store();
            exit;

        case 'update_seminar':
            if (!$isOrganizer) {
                header('Location: index.php?page=login');
                exit;
            }
            if (method_exists($seminarController, 'update')) {
                $seminarController->update();
            } else {
                http_response_code(405);
                echo "Aksi update seminar tidak tersedia.";
            }
            exit;

        case 'delete_seminar':
            if (!$isOrganizer) {
                header('Location: index.php?page=login');
                exit;
            }
            if (method_exists($seminarController, 'delete')) {
                $seminarController->delete();
            } elseif (method_exists($seminarController, 'destroy')) {
                $seminarController->destroy();
            } else {
                http_response_code(405);
                echo "Aksi hapus seminar tidak tersedia.";
            }
            exit;

        case 'update_profile':
            if (method_exists($authController, 'updateProfile')) {
                $authController->updateProfile();
            } else {
                header('Location: index.php?page=profile');
            }
            exit;

        case 'store_registration':
        case 'register_seminar':
            $registrationController->store();
            exit;

        case 'update_registration_status':
            $registrationController->updateStatus();
            exit;

        case 'send_recovery':
            $authController->sendRecovery();
            exit;

        default:
            header('Location: index.php');
            exit;
    }
}

//Routing Halaman Get
switch ($page) {
    //Beranda/Landing Page
    case 'landing_page':
    case 'beranda':
        require __DIR__ . '/app/Views/seminars/beranda.php';
        break;
    
    //Daftar Seminar
    case 'seminars':
        $seminarController->index();
        break;

    //Detail Seminar
    case 'detail_seminar':
        $seminarController->detail();
        break;

    //Form Pendaftaran
    case 'formulir_pendaftaran':
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $seminar = $id > 0
            ? $seminarModel->findById($id)
            : [];

        require __DIR__ . '/app/Views/registration/formulir_pendaftaran.php';
        break;

    //Halaman Login
    case 'login':
        $authController->showLogin();
        break;

    //Halaman Daftar
    case 'register':
        $authController->showRegister();
        break;

    //Lupa Password/Pemulihan Akun
    case 'pemulihan_akun':
        $authController->showRecovery();
        break;

    case 'link_pemulihan_terkirim':
        $authController->showRecoverySent();
        break;

    // Logout
    case 'logout':
        $authController->logout();
        break;

    //Status Pendaftaran
    case 'status_saya':
        $registrationController->myRegistrations();
        break;

    //Dashboard Data Penyelenggara
    case 'dashboard':
        if (
            empty($_SESSION['user']) ||
            ($_SESSION['user']['role'] ?? '') !== 'penyelenggara'
        ) {
            header('Location: index.php?page=login');
            exit;
        }

        $organizerId = (int) ($_SESSION['user']['id_user'] ?? 0);
        $seminars = $seminarModel->getAll('', '', $organizerId);

        $allowedSeminarIds = array_map(
            static fn($row) => (int) ($row['id_seminar'] ?? 0),
            $seminars
        );

        $allRegs = method_exists($registrationModel, 'getAll') ? $registrationModel->getAll() : [];
        $registrations = array_values(array_filter(
            is_array($allRegs) ? $allRegs : [],
            static fn($reg) => in_array((int) ($reg['id_seminar'] ?? ($reg['seminar_id'] ?? 0)), $allowedSeminarIds, true)
        ));

        $totalSeminar = count($seminars);
        $totalPendaftaran = count($registrations);

        $pendaftarAktif = 0;
        foreach ($registrations as $reg) {
            $st = strtolower(trim($reg['status_pendaftaran'] ?? ($reg['status'] ?? '')));
            if (in_array($st, ['terverifikasi', 'diterima', 'disetujui', 'aktif', 'ok', 'verified', 'approved'], true)) {
                $pendaftarAktif++;
            }
        }

        require __DIR__ . '/app/Views/organizers/dashboard_panitia.php';
        break;

    //Kelola Seminar
    case 'kelola_seminar':
        if (
            empty($_SESSION['user']) ||
            ($_SESSION['user']['role'] ?? '') !== 'penyelenggara'
        ) {
            header('Location: index.php?page=login');
            exit;
        }

        $organizerId = (int) ($_SESSION['user']['id_user'] ?? 0);
        $seminars = $seminarModel->getAll('', '', $organizerId);

        require __DIR__ . '/app/Views/organizers/KelolaSeminar.php';
        break;

    //Data Peserta
    case 'data_peserta':
        if (
            empty($_SESSION['user']) ||
            ($_SESSION['user']['role'] ?? '') !== 'penyelenggara'
        ) {
            header('Location: index.php?page=login');
            exit;
        }

        $organizerId = (int) ($_SESSION['user']['id_user'] ?? 0);
        $seminars = $seminarModel->getAll('', '', $organizerId);

        $allowedSeminarIds = array_map(
            static fn($row) => (int) ($row['id_seminar'] ?? 0),
            $seminars
        );

        $seminarId = isset($_GET['seminar_id']) ? (int) $_GET['seminar_id'] : 0;
        if ($seminarId > 0 && in_array($seminarId, $allowedSeminarIds, true) && method_exists($registrationModel, 'getBySeminar')) {
            $registrations = $registrationModel->getBySeminar($seminarId);
        } elseif (method_exists($registrationModel, 'getAll')) {
            $allRegs = $registrationModel->getAll();
            $registrations = array_values(array_filter(
                is_array($allRegs) ? $allRegs : [],
                static fn($reg) => in_array((int) ($reg['id_seminar'] ?? ($reg['seminar_id'] ?? 0)), $allowedSeminarIds, true)
            ));
        } else {
            $registrations = [];
        }

        require __DIR__ . '/app/Views/organizers/data_peserta.php';
        break;

    // Tambah Seminar
    case 'tambah_seminar':
        if (
            empty($_SESSION['user']) ||
            ($_SESSION['user']['role'] ?? '') !== 'penyelenggara'
        ) {
            header('Location: index.php?page=login');
            exit;
        }

        if (method_exists($seminarController, 'create')) {
            $seminarController->create();
        } else {
            require __DIR__ . '/app/Views/organizers/tambah_seminar.php';
        }

        break;

    //Edit Seminar
    case 'edit_seminar':
        if (
            empty($_SESSION['user']) ||
            ($_SESSION['user']['role'] ?? '') !== 'penyelenggara'
        ) {
            header('Location: index.php?page=login');
            exit;
        }

        if (method_exists($seminarController, 'edit')) {
            $seminarController->edit();
        } else {
            $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
            $seminar = $id > 0 ? $seminarModel->findById($id) : [];

            require __DIR__ . '/app/Views/organizers/tambah_seminar.php';
        }
        break;

    //Kelola Pendaftaran
    case 'kelola_pendaftaran':
        if (
            empty($_SESSION['user']) ||
            ($_SESSION['user']['role'] ?? '') !== 'penyelenggara'
        ) {
            header('Location: index.php?page=login');
            exit;
        }

        $organizerId = (int) ($_SESSION['user']['id_user'] ?? 0);
        $mySeminars = $seminarModel->getAll('', '', $organizerId);

        $allowedSeminarIds = array_map(
            static fn($row) => (int) ($row['id_seminar'] ?? 0),
            $mySeminars
        );

        $allRegs = method_exists($registrationModel, 'getAll') ? $registrationModel->getAll() : [];
        $registrations = array_values(array_filter(
            is_array($allRegs) ? $allRegs : [],
            static fn($reg) => in_array((int) ($reg['id_seminar'] ?? ($reg['seminar_id'] ?? 0)), $allowedSeminarIds, true)
        ));
        require __DIR__ . '/app/Views/organizers/KelolaPendaftaran.php';
        break;

    //Profile (Peserta & Penyelenggara)
    case 'profile':
        if (empty($_SESSION['user'])) {
            header('Location: index.php?page=login');
            exit;
        }

        $userProfile = $userModel->findById(
            (int) $_SESSION['user']['id_user']
        );

        if (($_SESSION['user']['role'] ?? '') === 'penyelenggara') {
            require __DIR__ . '/app/Views/organizers/profile_panitia.php';
        } else {
            require __DIR__ . '/app/Views/seminars/profile.php';
        }
        break;

    //Default halaman tidak ditemukan
    default:
        http_response_code(404);
        echo 'Halaman tidak ditemukan.';
        break;
}