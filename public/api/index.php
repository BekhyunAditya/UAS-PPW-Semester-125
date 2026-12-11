<?php
declare(strict_types=1);

/**
 * PetRide REST API entry point.
 *
 * Requests use this endpoint with a route query parameter:
 *   /public/api/index.php?route=auth/login
 *
 * Send JSON request bodies with Content-Type: application/json.
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Allow: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    http_response_code(204);
    exit;
}

// The PHP session is shared with the normal PetRide pages on localhost.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../app/includes/remember_auth.php';

// Models
require_once __DIR__ . '/../../app/models/UserModel.php';
require_once __DIR__ . '/../../app/models/PetModel.php';
require_once __DIR__ . '/../../app/models/CourierModel.php';
require_once __DIR__ . '/../../app/models/ServiceModel.php';
require_once __DIR__ . '/../../app/models/OrderModel.php';
require_once __DIR__ . '/../../app/models/PaymentModel.php';

// Controllers
require_once __DIR__ . '/../../app/controllers/AuthController.php';
require_once __DIR__ . '/../../app/controllers/PetController.php';
require_once __DIR__ . '/../../app/controllers/CourierController.php';
require_once __DIR__ . '/../../app/controllers/ServiceController.php';
require_once __DIR__ . '/../../app/controllers/OrderController.php';
require_once __DIR__ . '/../../app/controllers/PaymentController.php';
require_once __DIR__ . '/../../app/controllers/DatabaseController.php';

/**
 * Send a controller response as a JSON HTTP response.
 *
 * @param array<string, mixed> $result
 */
function petRideApiRespond(array $result): void
{
    $status = (int) ($result['http_status'] ?? 200);
    http_response_code($status);

    $json = json_encode(
        $result,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );

    if ($json === false) {
        http_response_code(500);
        echo '{"http_status":500,"success":false,"message":"Could not encode the API response."}';
        exit;
    }

    echo $json;
    exit;
}

/**
 * Decode a JSON request body. Empty bodies become an empty input array.
 *
 * @return array<string, mixed>
 */
function petRideApiInput(): array
{
    $rawBody = file_get_contents('php://input');

    if ($rawBody === false || trim($rawBody) === '') {
        return $_POST;
    }

    $decoded = json_decode($rawBody, true);

    if (!is_array($decoded)) {
        petRideApiRespond([
            'http_status' => 400,
            'success' => false,
            'message' => 'Request body must contain a valid JSON object.',
        ]);
    }

    return $decoded;
}

/**
 * Parse a positive integer from a route segment.
 */
function petRideApiId(string $value): int
{
    $id = filter_var($value, FILTER_VALIDATE_INT);

    if ($id === false || $id <= 0) {
        petRideApiRespond([
            'http_status' => 400,
            'success' => false,
            'message' => 'The requested ID must be a positive whole number.',
        ]);
    }

    return $id;
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$route = trim((string) ($_GET['route'] ?? ''), '/');
$segments = $route === '' ? [] : explode('/', $route);
$input = petRideApiInput();

// Build the application objects once for this request.
$userModel = new UserModel($pdo);
$rememberTokenModel = new RememberTokenModel($pdo);
petRideRestoreRememberedSession($userModel, $rememberTokenModel);
$actor = $_SESSION['user'] ?? [];
$petModel = new PetModel($pdo);
$courierModel = new CourierModel($pdo);
$serviceModel = new ServiceModel($pdo);
$orderModel = new OrderModel($pdo);
$paymentModel = new PaymentModel($pdo);

$authController = new AuthController($userModel);
$petController = new PetController($petModel);
$courierController = new CourierController($courierModel, $userModel);
$serviceController = new ServiceController($serviceModel);
$orderController = new OrderController($orderModel, $courierModel, $pdo);
$paymentController = new PaymentController($paymentModel, $orderModel);
$databaseController = new DatabaseController($pdo);

try {
    // Authentication
    if ($segments === ['auth', 'register'] && $method === 'POST') {
        petRideApiRespond($authController->register($input));
    }

    if ($segments === ['auth', 'register-courier'] && $method === 'POST') {
        petRideApiRespond($authController->registerCourier($input));
    }

    if ($segments === ['auth', 'login'] && $method === 'POST') {
        $loginResult = $authController->login($input);

        if (!empty($loginResult['success'])) {
            $userId = (int) ($loginResult['data']['user']['id_user'] ?? 0);
            if (!empty($input['remember_me']) && $userId > 0) {
                petRideIssueRememberCookie($rememberTokenModel, $userId);
            } else {
                petRideClearRememberCookie($rememberTokenModel);
            }
        }

        petRideApiRespond($loginResult);
    }

    if ($segments === ['auth', 'logout'] && $method === 'POST') {
        petRideClearRememberCookie($rememberTokenModel);
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $cookie = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $cookie['path'],
                'domain' => $cookie['domain'],
                'secure' => $cookie['secure'],
                'httponly' => $cookie['httponly'],
                'samesite' => $cookie['samesite'] ?? 'Lax',
            ]);
        }

        session_destroy();

        petRideApiRespond([
            'http_status' => 200,
            'success' => true,
            'message' => 'You have been logged out.',
        ]);
    }

    if ($segments === ['auth', 'me'] && $method === 'GET') {
        $userId = filter_var($actor['id_user'] ?? null, FILTER_VALIDATE_INT);

        if ($userId === false || $userId === null || $userId <= 0) {
            petRideApiRespond([
                'http_status' => 401,
                'success' => false,
                'message' => 'You are not logged in.',
            ]);
        }

        $currentUser = $userModel->findById((int) $userId);

        if ($currentUser === null) {
            $_SESSION = [];
            session_destroy();

            petRideApiRespond([
                'http_status' => 401,
                'success' => false,
                'message' => 'Your account could not be found. Please log in again.',
            ]);
        }

        petRideApiRespond([
            'http_status' => 200,
            'success' => true,
            'message' => 'Current user retrieved successfully.',
            'data' => ['user' => $currentUser],
        ]);
    }

    // Public service catalogue and admin service management.
    if ($segments === ['services'] && $method === 'GET') {
        petRideApiRespond($serviceController->getAll());
    }

    if ($segments === ['services'] && $method === 'POST') {
        petRideApiRespond($serviceController->create($actor, $input));
    }

    if (count($segments) === 2 && $segments[0] === 'services') {
        $serviceId = petRideApiId($segments[1]);

        if (in_array($method, ['PUT', 'PATCH'], true)) {
            petRideApiRespond($serviceController->update($actor, $serviceId, $input));
        }

        if ($method === 'DELETE') {
            petRideApiRespond($serviceController->delete($actor, $serviceId));
        }
    }

    // Customer pet management.
    if ($segments === ['pets'] && $method === 'GET') {
        petRideApiRespond($petController->listMine($actor));
    }

    if ($segments === ['pets'] && $method === 'POST') {
        petRideApiRespond($petController->create($actor, $input));
    }

    if (count($segments) === 2 && $segments[0] === 'pets') {
        $petId = petRideApiId($segments[1]);

        if (in_array($method, ['PUT', 'PATCH'], true)) {
            petRideApiRespond($petController->update($actor, $petId, $input));
        }

        if ($method === 'DELETE') {
            petRideApiRespond($petController->delete($actor, $petId));
        }
    }

    // Administrator customer directory.
    if ($segments === ['customers'] && $method === 'GET') {
        petRideApiRespond($databaseController->getCustomerDirectory($actor));
    }

    // Courier profiles and availability.
    if ($segments === ['couriers'] && $method === 'GET') {
        petRideApiRespond($courierController->listAll($actor));
    }

    if ($segments === ['couriers'] && $method === 'POST') {
        petRideApiRespond($courierController->create($actor, $input));
    }

    if ($segments === ['courier', 'me'] && $method === 'GET') {
        petRideApiRespond($courierController->myProfile($actor));
    }

    if (count($segments) === 3 && $segments[0] === 'couriers' && $segments[2] === 'availability' && $method === 'PATCH') {
        $courierId = petRideApiId($segments[1]);
        petRideApiRespond($courierController->updateAvailability($actor, $courierId, $input));
    }

    if (count($segments) === 2 && $segments[0] === 'couriers' && $method === 'DELETE') {
        $courierId = petRideApiId($segments[1]);
        petRideApiRespond($courierController->delete($actor, $courierId));
    }

    // Transportation orders.
    if ($segments === ['orders'] && $method === 'GET') {
        $status = isset($_GET['status']) ? trim((string) $_GET['status']) : null;
        petRideApiRespond($orderController->listAll($actor, $status));
    }

    if ($segments === ['orders'] && $method === 'POST') {
        petRideApiRespond($orderController->create($actor, $input));
    }

    if ($segments === ['orders', 'mine'] && $method === 'GET') {
        petRideApiRespond($orderController->myOrders($actor));
    }

    if ($segments === ['orders', 'assigned'] && $method === 'GET') {
        petRideApiRespond($orderController->assignedToMe($actor));
    }

    if (count($segments) === 3 && $segments[0] === 'orders' && $segments[2] === 'assign' && $method === 'POST') {
        $orderId = petRideApiId($segments[1]);
        $courierId = petRideApiId((string) ($input['courier_id'] ?? ''));
        petRideApiRespond($orderController->assignCourier($actor, $orderId, $courierId));
    }

    if (count($segments) === 3 && $segments[0] === 'orders' && $segments[2] === 'status' && in_array($method, ['PATCH', 'PUT'], true)) {
        $orderId = petRideApiId($segments[1]);
        $status = trim((string) ($input['status'] ?? ''));
        petRideApiRespond($orderController->updateStatus($actor, $orderId, $status));
    }

    // One payment record is associated with each order.
    if (count($segments) === 3 && $segments[0] === 'orders' && $segments[2] === 'payment') {
        $orderId = petRideApiId($segments[1]);

        if ($method === 'GET') {
            petRideApiRespond($paymentController->showForOrder($actor, $orderId));
        }

        if ($method === 'POST') {
            petRideApiRespond($paymentController->createForOrder($actor, $orderId, $input));
        }
    }

    if ($segments === ['payments'] && $method === 'GET') {
        $status = isset($_GET['status']) ? trim((string) $_GET['status']) : null;
        petRideApiRespond($paymentController->listAll($actor, $status));
    }

    if (count($segments) === 3 && $segments[0] === 'payments' && $segments[2] === 'status' && in_array($method, ['PATCH', 'PUT'], true)) {
        $paymentId = petRideApiId($segments[1]);
        $status = trim((string) ($input['status'] ?? ''));
        petRideApiRespond($paymentController->updateStatus($actor, $paymentId, $status));
    }

    // Admin database viewer and guarded record deletion. DatabaseController enforces access and table allowlists.
    if ($segments === ['database'] && $method === 'GET') {
        petRideApiRespond($databaseController->getOverview($actor));
    }

    if (count($segments) === 2 && $segments[0] === 'database' && $method === 'GET') {
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = $page === false ? 1 : max(1, $page);
        petRideApiRespond($databaseController->getTableData($actor, $segments[1], $page));
    }

    if (count($segments) === 3 && $segments[0] === 'database' && $method === 'DELETE') {
        $recordId = petRideApiId($segments[2]);
        petRideApiRespond($databaseController->deleteRecord($actor, $segments[1], $recordId));
    }

    petRideApiRespond([
        'http_status' => 404,
        'success' => false,
        'message' => 'API route not found. Check the route and HTTP method.',
    ]);
} catch (Throwable $error) {
    error_log('PetRide API error: ' . $error->getMessage());

    petRideApiRespond([
        'http_status' => 500,
        'success' => false,
        'message' => 'An unexpected server error occurred.',
    ]);
}
