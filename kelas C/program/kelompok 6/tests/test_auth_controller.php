<?php
declare(strict_types=1);

// Run from the project root:
// C:\\php\\php.exe tests/test_auth_controller.php

// Buffer output so the controller can start a session during the test.
ob_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/models/UserModel.php';
require_once __DIR__ . '/../app/controllers/AuthController.php';

$controller = new AuthController(new UserModel($pdo));
$pdo->beginTransaction();
$passed = [];

try {
    $email = 'auth-test-' . bin2hex(random_bytes(4)) . '@example.test';
    $password = 'PetRideTest123!';

    // Registration should create an account.
    $registration = $controller->register([
        'full_name' => 'PetRide Auth Test',
        'email' => $email,
        'phone' => '081234567890',
        'password' => $password,
        'confirm_password' => $password,
    ]);

    if (($registration['http_status'] ?? 0) !== 201 || empty($registration['success'])) {
        throw new RuntimeException('Valid registration was not accepted.');
    }
    $passed[] = '[PASS] Valid registration.';

    // Duplicate email should be rejected.
    $duplicate = $controller->register([
        'full_name' => 'Another Test',
        'email' => $email,
        'phone' => '081234567891',
        'password' => $password,
        'confirm_password' => $password,
    ]);

    if (($duplicate['http_status'] ?? 0) !== 409) {
        throw new RuntimeException('Duplicate email was not rejected.');
    }
    $passed[] = '[PASS] Duplicate email is rejected.';

    // Mismatched passwords should be rejected.
    $mismatch = $controller->register([
        'full_name' => 'Mismatch Test',
        'email' => 'mismatch-' . bin2hex(random_bytes(4)) . '@example.test',
        'phone' => '081234567892',
        'password' => $password,
        'confirm_password' => 'DifferentPassword123!',
    ]);

    if (($mismatch['http_status'] ?? 0) !== 422) {
        throw new RuntimeException('Mismatched passwords were not rejected.');
    }
    $passed[] = '[PASS] Password confirmation is checked.';

    // Courier registration creates a courier role and a linked profile.
    $courierEmail = 'courier-auth-test-' . bin2hex(random_bytes(4)) . '@example.test';
    $courierRegistration = $controller->registerCourier([
        'full_name' => 'PetRide Courier Test',
        'email' => $courierEmail,
        'phone' => '081234567893',
        'password' => $password,
        'confirm_password' => $password,
    ]);
    if (($courierRegistration['http_status'] ?? 0) !== 201 || empty($courierRegistration['success'])) {
        throw new RuntimeException('Valid courier registration was not accepted.');
    }

    $courierUserModel = new UserModel($pdo);
    $courierRecord = $courierUserModel->findByEmail($courierEmail);
    $courierStatusStatement = $pdo->prepare(
        'SELECT status_ketersediaan FROM kurir WHERE id_user = :id_user'
    );
    $courierStatusStatement->execute([':id_user' => (int) ($courierRecord['id_user'] ?? 0)]);
    $courierStatus = $courierStatusStatement->fetchColumn();
    if ($courierRecord === null || $courierRecord['role'] !== 'courier' || $courierStatus !== 'unavailable') {
        throw new RuntimeException('Courier user and unavailable courier profile were not created together.');
    }
    $passed[] = '[PASS] Courier registration creates a linked unavailable courier profile.';

    // The courier portal must reject customer credentials before creating a session.
    $blockedCourierLogin = $controller->login([
        'email' => $email,
        'password' => $password,
        'expected_role' => 'courier',
    ]);
    if (($blockedCourierLogin['http_status'] ?? 0) !== 403 || isset($_SESSION['user'])) {
        throw new RuntimeException('The courier portal did not reject a customer account.');
    }
    $passed[] = '[PASS] Courier login rejects non-courier accounts.';

    // Valid credentials should establish a login session.
    $login = $controller->login([
        'email' => $email,
        'password' => $password,
    ]);

    if (($login['http_status'] ?? 0) !== 200 || empty($login['success'])) {
        throw new RuntimeException('Valid login was not accepted.');
    }

    if (isset($login['data']['user']['password']) || !isset($_SESSION['user']['id_user'])) {
        throw new RuntimeException('Login session is missing or exposed password data.');
    }
    $passed[] = '[PASS] Valid login creates a safe session.';

    // A courier account can authenticate through the courier-only portal.
    $courierLogin = $controller->login([
        'email' => $courierEmail,
        'password' => $password,
        'expected_role' => 'courier',
    ]);
    if (
        ($courierLogin['http_status'] ?? 0) !== 200
        || ($courierLogin['data']['user']['role'] ?? '') !== 'courier'
    ) {
        throw new RuntimeException('A courier account could not log in through the courier portal.');
    }
    $passed[] = '[PASS] Courier accounts can log in through the courier portal.';

    // Wrong password should be rejected.
    $wrongPassword = $controller->login([
        'email' => $email,
        'password' => 'WrongPassword123!',
    ]);

    if (($wrongPassword['http_status'] ?? 0) !== 401) {
        throw new RuntimeException('Wrong password was not rejected.');
    }
    $passed[] = '[PASS] Incorrect password is rejected.';

    $pdo->rollBack();

    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION = [];
        session_destroy();
    }

    ob_end_clean();

    foreach ($passed as $message) {
        echo $message . PHP_EOL;
    }
    echo PHP_EOL . 'All AuthController tests passed. No test account was saved.' . PHP_EOL;
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION = [];
        session_destroy();
    }

    ob_end_clean();

    fwrite(STDERR, 'AuthController test failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
