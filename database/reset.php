<?php
// Permanently reset the local PetRide SQLite database.
// Run from the project root: C:\php\php.exe database\reset.php

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Error: This reset script can only be run from the command line.\n");
    exit(1);
}

$databasePath = __DIR__ . '/petride.sqlite';
$filesToRemove = [
    $databasePath . '-wal',
    $databasePath . '-shm',
    $databasePath . '-journal',
    $databasePath,
];

echo "WARNING: This will permanently delete ALL data in the PetRide database.\n";
echo "This includes administrator, customer, and courier accounts; pets; services;\n";
echo "bookings; payment records; and remember-me sessions.\n";
echo "The database will then be recreated with empty tables.\n\n";
echo "Before continuing, stop the PHP development server and close any program\n";
echo "that may currently be using the database.\n\n";
echo "Type RESET (uppercase) to continue: ";

$confirmation = trim(fgets(STDIN));

if ($confirmation !== 'RESET') {
    echo "Reset cancelled. No database files were changed.\n";
    exit(0);
}

foreach ($filesToRemove as $file) {
    if (file_exists($file) && !unlink($file)) {
        fwrite(STDERR, "Error: Could not remove {$file}. Make sure the database is not in use, then try again.\n");
        exit(1);
    }
}

echo "\nPrevious database files removed. Recreating an empty PetRide database...\n";

require __DIR__ . '/setup.php';

try {
    $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $tokenCount = (int) $pdo->query('SELECT COUNT(*) FROM remember_tokens')->fetchColumn();

    if ($userCount !== 0 || $tokenCount !== 0) {
        throw new RuntimeException(
            "The new database is not empty (users: {$userCount}, remember tokens: {$tokenCount})."
        );
    }

    echo "Reset verification: 0 user accounts and 0 remember-me sessions found.\\n";
    echo "Database ready: " . (realpath($databasePath) ?: $databasePath) . "\\n";
} catch (Throwable $error) {
    fwrite(STDERR, "Database reset verification failed: " . $error->getMessage() . "\\n");
    exit(1);
}
