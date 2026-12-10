<?php
// Verify that all PetRide tables were created successfully.

require_once __DIR__ . '/../config/database.php';

$sql = "SELECT name
        FROM sqlite_master
        WHERE type = 'table'
          AND name NOT LIKE 'sqlite_%'
        ORDER BY name";

$tables = $pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN);

echo "PetRide tables found: " . count($tables) . PHP_EOL;

foreach ($tables as $table) {
    echo "- " . $table . PHP_EOL;
}
