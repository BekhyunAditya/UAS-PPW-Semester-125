<?php
declare(strict_types=1);

// Run from the project root:
// C:\\php\\php.exe tests/test_user_model.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/models/UserModel.php';

$userModel = new UserModel($pdo);

// All test changes are rolled back, so no test account stays in the database.
$pdo->beginTransaction();

try {
    $uniqueEmail = 'model-test-' . bin2hex(random_bytes(4)) . '@example.test';
    $testPassword = 'PetRideTest123!';

    // 1. Create a user.
    $newUserId = $userModel->create(
        'PetRide Model Test',
        $uniqueEmail,
        $testPassword,
        '081234567890'
    );

    if ($newUserId <= 0) {
        throw new RuntimeException('User creation did not return a valid ID.');
    }
    echo "[PASS] User can be created.\n";

    // 2. Check whether the email exists.
    if (!$userModel->emailExists($uniqueEmail)) {
        throw new RuntimeException('emailExists() did not find the new email.');
    }
    echo "[PASS] Email existence check works.\n";

    // 3. Find the user by email and verify the stored password hash.
    $userByEmail = $userModel->findByEmail($uniqueEmail);

    if ($userByEmail === null) {
        throw new RuntimeException('findByEmail() could not find the new user.');
    }

    if (!password_verify($testPassword, $userByEmail['password'])) {
        throw new RuntimeException('Stored password hash could not be verified.');
    }
    echo "[PASS] Email lookup and password hash verification work.\n";

    // 4. Find the user by ID and make sure the password hash is not returned.
    $userById = $userModel->findById($newUserId);

    if ($userById === null || isset($userById['password'])) {
        throw new RuntimeException('findById() failed or exposed the password hash.');
    }
    echo "[PASS] ID lookup returns a profile without the password hash.\n";

    // Undo the test user insertion.
    $pdo->rollBack();

    echo "\nAll UserModel tests passed. No test account was saved.\n";
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    fwrite(STDERR, "UserModel test failed: " . $error->getMessage() . PHP_EOL);
    exit(1);
}
