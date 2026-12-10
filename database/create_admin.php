<?php
declare(strict_types=1);

/**
 * Create the first PetRide administrator account.
 *
 * Run from the project root:
 *   C:\php\php.exe database/create_admin.php
 *
 * This script is CLI-only and refuses to create another administrator if
 * one already exists. Password input is visible in the terminal.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not found.\n");
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/models/UserModel.php';

$userModel = new UserModel($pdo);

$adminCount = (int) $pdo
    ->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")
    ->fetchColumn();

if ($adminCount > 0) {
    fwrite(STDOUT, "A PetRide administrator account already exists. No changes were made.\n");
    exit(0);
}

/**
 * Read one line from the terminal.
 */
function readAdminInput(string $label): string
{
    fwrite(STDOUT, $label);
    $value = fgets(STDIN);

    return $value === false ? '' : trim($value);
}

fwrite(STDOUT, "=== Create the first PetRide administrator ===\n");
fwrite(STDOUT, "Password input is visible in this terminal. Keep it private.\n\n");

$name = readAdminInput("Administrator name: ");
$email = strtolower(readAdminInput("Administrator email: "));
$password = readAdminInput("Password (at least 8 characters): ");
$confirmPassword = readAdminInput("Confirm password: ");

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Name and a valid email address are required.\n");
    exit(1);
}

if (strlen($password) < 8) {
    fwrite(STDERR, "Password must be at least 8 characters.\n");
    exit(1);
}

if ($password !== $confirmPassword) {
    fwrite(STDERR, "The passwords do not match.\n");
    exit(1);
}

if ($userModel->emailExists($email)) {
    fwrite(STDERR, "That email address already belongs to an account. No changes were made.\n");
    exit(1);
}

try {
    $pdo->beginTransaction();

    $userId = $userModel->create(
        $name,
        $email,
        $password
    );

    $statement = $pdo->prepare(
        "UPDATE users SET role = 'admin' WHERE id_user = :id_user"
    );
    $statement->execute([':id_user' => $userId]);

    $pdo->commit();

    fwrite(STDOUT, "\nAdministrator account created successfully.\n");
    fwrite(STDOUT, "User ID: " . $userId . "\n");
    fwrite(STDOUT, "You can now log in through the PetRide login page after frontend authentication is connected.\n");
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    fwrite(STDERR, "Could not create administrator account: " . $error->getMessage() . PHP_EOL);
    exit(1);
}
