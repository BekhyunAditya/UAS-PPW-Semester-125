<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

// ==========================================
// 0. KONFIGURASI URL ASET
// ==========================================

require_once __DIR__ . '/config/app.php';

// ==========================================
// 1. SESSION
// ==========================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ==========================================
// 2. KONEKSI DATABASE
// ==========================================

require_once __DIR__ . '/config/database.php';

// ==========================================
// 3. LOAD MODEL
// ==========================================

require_once __DIR__ . '/app/Models/UserModel.php';
require_once __DIR__ . '/app/Models/SeminarModel.php';
require_once __DIR__ . '/app/Models/RegistrationModel.php';

// ==========================================
// 4. LOAD CONTROLLER
// ==========================================

require_once __DIR__ . '/app/Controllers/AuthController.php';
require_once __DIR__ . '/app/Controllers/SeminarController.php';
require_once __DIR__ . '/app/Controllers/RegistrationController.php';

// ==========================================
// 5. INISIALISASI MODEL
// ==========================================

$userModel = new UserModel($pdo);
$seminarModel = new SeminarModel($pdo);
$registrationModel = new RegistrationModel($pdo);

// ==========================================
// 6. INISIALISASI CONTROLLER
// ==========================================

$authController = new AuthController($userModel);
$seminarController = new SeminarController($seminarModel);
$registrationController = new RegistrationController($registrationModel, $seminarModel);

// 4. Tangkap parameter route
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

// ==========================================
// 9. ROUTING HALAMAN GET
// ==========================================

switch ($page) {

    // --------------------------------------
    // BERANDA / LANDING PAGE (DESAIN A)
    // --------------------------------------

    case 'landing_page':
    case 'beranda':
        require __DIR__ . '/app/Views/seminars/beranda.php';
        break;

    // --------------------------------------
    // DAFTAR SEMINAR
    // --------------------------------------

    case 'seminars':
        $seminarController->index();
        break;

    // --------------------------------------
    // DETAIL SEMINAR
    // --------------------------------------

    case 'detail_seminar':
        $seminarController->detail();
        break;

    // --------------------------------------
    // FORM PENDAFTARAN
    // --------------------------------------

    case 'formulir_pendaftaran':

        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

        $seminar = $id > 0
            ? $seminarModel->findById($id)
            : [];

        require __DIR__ . '/app/Views/registration/formulir_pendaftaran.php';
        break;

    // --------------------------------------
    // LOGIN
    // --------------------------------------

    case 'login':
        $authController->showLogin();
        break;

    // --------------------------------------
    // REGISTER
    // --------------------------------------

    case 'register':
        $authController->showRegister();
        break;

    // --------------------------------------
    // LUPA PASSWORD / PEMULIHAN AKUN
    // --------------------------------------

    case 'pemulihan_akun':
        $authController->showRecovery();
        break;

    case 'link_pemulihan_terkirim':
        $authController->showRecoverySent();
        break;

    // --------------------------------------
    // LOGOUT
    // --------------------------------------

    case 'logout':
        $authController->logout();
        break;

    // --------------------------------------
    // STATUS PENDAFTARAN
    // --------------------------------------

    case 'status_saya':
        $registrationController->myRegistrations();
        break;

// --------------------------------------
    // DASHBOARD PENYELENGGARA
    // --------------------------------------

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

// --------------------------------------
    // KELOLA SEMINAR
    // --------------------------------------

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

    // --------------------------------------
    // DATA PESERTA
    // --------------------------------------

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

    // --------------------------------------
    // TAMBAH SEMINAR
    // --------------------------------------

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

    // --------------------------------------
    // EDIT SEMINAR
    // --------------------------------------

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

    // --------------------------------------
    // DATA PESERTA
    // --------------------------------------

    case 'data_peserta':

        if (
            empty($_SESSION['user']) ||
            ($_SESSION['user']['role'] ?? '') !== 'penyelenggara'
        ) {
            header('Location: index.php?page=login');
            exit;
        }

        $seminars = method_exists($seminarModel, 'getAll') ? $seminarModel->getAll() : [];

        $seminarId = isset($_GET['seminar_id']) ? (int) $_GET['seminar_id'] : 0;
        if ($seminarId > 0 && method_exists($registrationModel, 'getBySeminar')) {
            $registrations = $registrationModel->getBySeminar($seminarId);
        } elseif (method_exists($registrationModel, 'getAll')) {
            $registrations = $registrationModel->getAll();
        } else {
            $registrations = [];
        }

        if (file_exists(__DIR__ . '/app/Views/admin/data_peserta.php')) {
            require __DIR__ . '/app/Views/admin/data_peserta.php';
        } elseif (file_exists(__DIR__ . '/app/Views/organizers/data_peserta.php')) {
            require __DIR__ . '/app/Views/organizers/data_peserta.php';
        } else {
            $registrationController->seminarParticipants();
        }

        break;

// --------------------------------------
    // KELOLA PENDAFTARAN
    // --------------------------------------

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

    // --------------------------------------
    // PROFILE
    // --------------------------------------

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

    // --------------------------------------
    // HALAMAN TIDAK DITEMUKAN
    // --------------------------------------

    default:
        http_response_code(404);
        echo 'Halaman tidak ditemukan.';
        break;
}