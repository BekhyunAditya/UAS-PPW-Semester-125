<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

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

$registrationController = new RegistrationController(
    $registrationModel,
    $seminarModel
);

// ==========================================
// 7. AMBIL ROUTE
// ==========================================

$page = $_GET['page'] ?? 'landing_page';

$action = $_POST['action']
    ?? $_GET['action']
    ?? '';

// ==========================================
// 8. PROSES POST
// ==========================================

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
            $seminarController->store();
            exit;

        case 'update_seminar':
            if (method_exists($seminarController, 'update')) {
                $seminarController->update();
            } else {
                header('Location: index.php?page=kelola_seminar');
            }
            exit;

        case 'delete_seminar':
            if (method_exists($seminarController, 'delete')) {
                $seminarController->delete();
            } elseif (method_exists($seminarController, 'destroy')) {
                $seminarController->destroy();
            } else {
                header('Location: index.php?page=kelola_seminar');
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
    // LANDING PAGE
    // --------------------------------------

    case 'landing_page':
        require __DIR__ . '/app/Views/landing_page.php';
        break;

    // --------------------------------------
    // BERANDA PESERTA
    // --------------------------------------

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

        require __DIR__ . '/app/Views/seminars/formulir_pendaftaran.php';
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

        $seminars = method_exists($seminarModel, 'getAll') ? $seminarModel->getAll() : [];
        $registrations = method_exists($registrationModel, 'getAll') ? $registrationModel->getAll() : [];

        $totalSeminar = is_array($seminars) ? count($seminars) : 0;
        $totalPendaftaran = is_array($registrations) ? count($registrations) : 0;

        $pendaftarAktif = 0;
        if (is_array($registrations)) {
            foreach ($registrations as $reg) {
                $st = strtolower(trim($reg['status_pendaftaran'] ?? ($reg['status'] ?? '')));
                if (in_array($st, ['terverifikasi', 'diterima', 'disetujui', 'aktif', 'ok', 'verified', 'approved'], true)) {
                    $pendaftarAktif++;
                }
            }
        }

        if (file_exists(__DIR__ . '/app/Views/organizers/dashboard_panitia.php')) {
            require __DIR__ . '/app/Views/organizers/dashboard_panitia.php';
        } else {
            require __DIR__ . '/app/Views/admin/dashboard.php';
        }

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

        $seminars = method_exists($seminarModel, 'getAll') ? $seminarModel->getAll() : [];

        if (file_exists(__DIR__ . '/app/Views/organizers/KelolaSeminar.php')) {
            require __DIR__ . '/app/Views/organizers/KelolaSeminar.php';
        } else {
            require __DIR__ . '/app/Views/admin/kelola_seminar.php';
        }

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

        $registrations = method_exists($registrationModel, 'getAll') ? $registrationModel->getAll() : [];

        if (file_exists(__DIR__ . '/app/Views/organizers/KelolaPendaftaran.php')) {
            require __DIR__ . '/app/Views/organizers/KelolaPendaftaran.php';
        } else {
            $registrationController->seminarParticipants();
        }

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

        require __DIR__ . '/app/Views/seminars/profile.php';
        break;

    // --------------------------------------
    // HALAMAN TIDAK DITEMUKAN
    // --------------------------------------

    default:
        http_response_code(404);
        echo 'Halaman tidak ditemukan.';
        break;
}