<?php
// Reusable PDO connection to the PetRide SQLite database.

$databasePath = dirname(__DIR__) . '/database/petride.sqlite';

if (!file_exists($databasePath)) {
    throw new RuntimeException(
        'PetRide database was not found. Run database/setup.php first.'
    );
}

try {
    $pdo = new PDO('sqlite:' . $databasePath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // SQLite foreign-key checks must be enabled for each connection.
    $pdo->exec('PRAGMA foreign_keys = ON');
} catch (PDOException $e) {
    throw new RuntimeException(
        'Could not connect to the PetRide database.',
        0,
        $e
    );
}
