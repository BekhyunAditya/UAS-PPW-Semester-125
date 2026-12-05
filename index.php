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
            $seminarController->store();
            exit;

        case 'store_registration':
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

    case 'data_peserta':
        $registrationController->seminarParticipants();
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