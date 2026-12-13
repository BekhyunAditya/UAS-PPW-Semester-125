<?php
declare(strict_types=1);

/**
 * List PetRide accounts from the command line.
 *
 * Run from the project root:
 *   C:\php\php.exe database\list_users.php
 *
 * This script is CLI-only. It displays account IDs, names, email addresses,
 * and roles. It never selects or displays password hashes.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not found.\n");
}

try {
    require_once __DIR__ . '/../config/database.php';

    $statement = $pdo->query(
        'SELECT id_user, nama, email, role
         FROM users
         ORDER BY role ASC, nama COLLATE NOCASE ASC, id_user ASC'
    );
    $users = $statement->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $error) {
    fwrite(STDERR, "Could not read PetRide accounts. Make sure the database has been initialized.\n");
    fwrite(STDERR, "Details: " . $error->getMessage() . PHP_EOL);
    exit(1);
}

/**
 * Keep each account on one terminal line.
 */
function accountCell(mixed $value): string
{
    return str_replace(
        ["\t", "\r", "\n"],
        ' ',
        (string) ($value ?? '')
    );
}

fwrite(STDOUT, "=== PetRide account directory ===\n");
fwrite(STDOUT, "Passwords are not displayed. PetRide stores one-way password hashes, so original passwords cannot be recovered.\n\n");

if ($users === []) {
    fwrite(STDOUT, "No user accounts were found.\n");
    exit(0);
}

fwrite(STDOUT, "ID\tNAME\tEMAIL\tROLE\n");
fwrite(STDOUT, str_repeat('-', 90) . "\n");

foreach ($users as $user) {
    fwrite(
        STDOUT,
        accountCell($user['id_user']) . "\t" .
        accountCell($user['nama']) . "\t" .
        accountCell($user['email']) . "\t" .
        accountCell($user['role']) . "\n"
    );
}

fwrite(STDOUT, "\nTotal accounts: " . count($users) . "\n");
