<?php
// PetRide database setup
// Run from the project root: C:\\php\\php.exe database/setup.php

$databasePath = __DIR__ . '/petride.sqlite';
$schemaPath = __DIR__ . '/schema.sql';

if (!file_exists($schemaPath)) {
    exit("Error: schema.sql was not found.\n");
}

try {
    $pdo = new PDO('sqlite:' . $databasePath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Enable foreign-key enforcement for this connection.
    $pdo->exec('PRAGMA foreign_keys = ON');

    $schema = file_get_contents($schemaPath);
    $pdo->exec($schema);

    // Add booking detail columns to databases created before this update.
    $orderColumns = $pdo->query("PRAGMA table_info(pesanan)")->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('waktu_penjemputan', $orderColumns, true)) {
        $pdo->exec('ALTER TABLE pesanan ADD COLUMN waktu_penjemputan TEXT');
    }
    if (!in_array('catatan_pesanan', $orderColumns, true)) {
        $pdo->exec('ALTER TABLE pesanan ADD COLUMN catatan_pesanan TEXT');
    }

    echo "PetRide database created or updated successfully!\\n";
    echo "Database location: {$databasePath}\n";
} catch (PDOException $e) {
    exit("Database setup failed: " . $e->getMessage() . "\n");
}
