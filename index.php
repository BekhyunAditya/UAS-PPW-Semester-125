<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Koneksi database ($pdo)
require_once __DIR__ . '/config/database.php';

// 2. Muat semua Model & Controller
require_once __DIR__ . '/app/Models/UserModel.php';
require_once __DIR__ . '/app/Models/SeminarModel.php';
require_once __DIR__ . '/app/Models/RegistrationModel.php';

require_once __DIR__ . '/app/Controllers/AuthController.php';
require_once __DIR__ . '/app/Controllers/SeminarController.php';
require_once __DIR__ . '/app/Controllers/RegistrationController.php';

// 3. Inisialisasi Model & Controller
$userModel = new UserModel($pdo);
$seminarModel = new SeminarModel($pdo);
$registrationModel = new RegistrationModel($pdo);

$authController = new AuthController($userModel);
$seminarController = new SeminarController($seminarModel);
$registrationController = new RegistrationController($registrationModel, $seminarModel);

// 4. Tangkap parameter route
$page = isset($_GET['page']) ? trim($_GET['page']) : 'landing_page';
$action = isset($_POST['action']) ? trim($_POST['action']) : (isset($_GET['action']) ? trim($_GET['action']) : '');
$role = isset($_SESSION['user']['role']) ? $_SESSION['user']['role'] : '';
$isOrganizer = !empty($_SESSION['user']) && $role === 'penyelenggara';

// 5. Proses aksi POST terlebih dahulu (jika ada)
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

        case 'store_registration':
        case 'register_seminar':
            $registrationController->store();
            exit;

        case 'update_registration_status':
            $registrationController->updateStatus();
            exit;
    }
}

// 6. Routing halaman (GET)
switch ($page) {
    case 'landing_page':
        require __DIR__ . '/app/Views/landing_page.php';
        break;

    case 'beranda':
        require __DIR__ . '/app/Views/seminars/beranda.php';
        break;

    case 'seminars':
        $seminarController->index();
        break;

    case 'detail_seminar':
        $seminarController->detail();
        break;

    case 'formulir_pendaftaran':
        if (method_exists($registrationController, 'create')) {
            $registrationController->create();
        } else {
            $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
            $seminar = ($id > 0) ? ($seminarModel->findById($id) ?? []) : [];
            require __DIR__ . '/app/Views/seminars/formulir_pendaftaran.php';
        }
        break;

    case 'login':
        $authController->showLogin();
        break;

    case 'register':
        $authController->showRegister();
        break;

    case 'logout':
        $authController->logout();
        break;

    case 'status_saya':
        $registrationController->myRegistrations();
        break;

    case 'dashboard':
        $role = isset($_SESSION['user']['role']) ? $_SESSION['user']['role'] : '';
        if (empty($_SESSION['user']) || $role !== 'penyelenggara') {
            header('Location: index.php?page=login');
            exit;
        }
        $seminars = $seminarModel->getAll();
        if (file_exists(__DIR__ . '/app/Views/organizers/dashboard_panitia.php')) {
            require __DIR__ . '/app/Views/organizers/dashboard_panitia.php';
        } else {
            require __DIR__ . '/app/Views/admin/dashboard.php';
        }
        break;

    case 'kelola_seminar':
        $role = isset($_SESSION['user']['role']) ? $_SESSION['user']['role'] : '';
        if (empty($_SESSION['user']) || $role !== 'penyelenggara') {
            header('Location: index.php?page=login');
            exit;
        }
        $seminars = $seminarModel->getAll();
        if (file_exists(__DIR__ . '/app/Views/organizers/KelolaSeminar.php')) {
            require __DIR__ . '/app/Views/organizers/KelolaSeminar.php';
        } else {
            require __DIR__ . '/app/Views/admin/kelola_seminar.php';
        }
        break;

    case 'tambah_seminar':
        $role = isset($_SESSION['user']['role']) ? $_SESSION['user']['role'] : '';
        if (empty($_SESSION['user']) || $role !== 'penyelenggara') {
            header('Location: index.php?page=login');
            exit;
        }
        if (method_exists($seminarController, 'create')) {
            $seminarController->create();
        } elseif (file_exists(__DIR__ . '/app/Views/organizers/tambah_seminar.php')) {
            require __DIR__ . '/app/Views/organizers/tambah_seminar.php';
        } else {
            require __DIR__ . '/app/Views/admin/seminars.php';
        }
        break;

    case 'edit_seminar':
        $role = isset($_SESSION['user']['role']) ? $_SESSION['user']['role'] : '';
        if (empty($_SESSION['user']) || $role !== 'penyelenggara') {
            header('Location: index.php?page=login');
            exit;
        }
        if (method_exists($seminarController, 'edit')) {
            $seminarController->edit();
        } else {
            $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
            $seminar = ($id > 0) ? ($seminarModel->findById($id) ?? []) : [];
            if (file_exists(__DIR__ . '/app/Views/organizers/tambah_seminar.php')) {
                require __DIR__ . '/app/Views/organizers/tambah_seminar.php';
            } else {
                require __DIR__ . '/app/Views/admin/seminars.php';
            }
        }
        break;

    case 'data_peserta':
    case 'kelola_pendaftaran':
        $role = isset($_SESSION['user']['role']) ? $_SESSION['user']['role'] : '';
        if (empty($_SESSION['user']) || $role !== 'penyelenggara') {
            header('Location: index.php?page=login');
            exit;
        }
        if (method_exists($registrationController, 'seminarParticipants')) {
            $registrationController->seminarParticipants();
        } else {
            require __DIR__ . '/app/Views/organizers/KelolaPendaftaran.php';
        }
        break;

    case 'profile':
        if (empty($_SESSION['user'])) {
            header('Location: index.php?page=login');
            exit;
        }
        $userProfile = $userModel->findById((int) $_SESSION['user']['id_user']);
        require __DIR__ . '/app/Views/seminars/profile.php';
        break;

    default:
        http_response_code(404);
        echo "Halaman tidak ditemukan.";
        break;
}