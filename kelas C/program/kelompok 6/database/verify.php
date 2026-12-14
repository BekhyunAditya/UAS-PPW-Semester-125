<?php
// Verify PetRide's active SQLite database, schema, and account counts.

require_once __DIR__ . '/../config/database.php';

$sql = "SELECT name
        FROM sqlite_master
        WHERE type = 'table'
          AND name NOT LIKE 'sqlite_%'
        ORDER BY name";

$tables = $pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN);
$userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$rememberCount = (int) $pdo->query('SELECT COUNT(*) FROM remember_tokens')->fetchColumn();
$roleCounts = $pdo->query(
    'SELECT role, COUNT(*) AS total FROM users GROUP BY role ORDER BY role'
)->fetchAll(PDO::FETCH_ASSOC);
$integrity = (string) $pdo->query('PRAGMA integrity_check')->fetchColumn();

echo "Database file: " . (realpath($databasePath) ?: $databasePath) . PHP_EOL;
echo "PetRide tables found: " . count($tables) . PHP_EOL;

foreach ($tables as $table) {
    echo "- " . $table . PHP_EOL;
}

echo PHP_EOL . "User accounts: " . $userCount . PHP_EOL;
foreach ($roleCounts as $row) {
    echo "  " . $row['role'] . ": " . $row['total'] . PHP_EOL;
}
echo "Remember-me sessions: " . $rememberCount . PHP_EOL;
echo "SQLite integrity check: " . $integrity . PHP_EOL;
