<?php
declare(strict_types=1);

$host = getenv('AC_DB_HOST') ?: '127.0.0.1';
$port = getenv('AC_DB_PORT') ?: '3306';
$user = getenv('AC_DB_USER') ?: 'root';
$password = getenv('AC_DB_PASSWORD') ?: '';
$database = 'academic_care_demo';
$pdo = new PDO("mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4", $user, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

function check(bool $condition, string $name): void
{
    if (!$condition) {
        throw new RuntimeException($name);
    }
    echo "PASS $name", PHP_EOL;
}

function mustReject(PDO $pdo, string $statement, int $expectedError, string $name): void
{
    $pdo->beginTransaction();
    try {
        $pdo->exec($statement);
    } catch (PDOException $error) {
        check((int) $error->errorInfo[1] === $expectedError, $name);
        return;
    } finally {
        $pdo->rollBack();
    }
    check(false, $name);
}

$tables = $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND ENGINE = 'InnoDB'")->fetchColumn();
check((int) $tables === 12, 'twelve Academic Care tables use InnoDB');

$roleCount = $pdo->query('SELECT COUNT(*) FROM peran')->fetchColumn();
check((int) $roleCount === 4, 'four roles seeded');

$accounts = $pdo->query('SELECT password_hash FROM pengguna WHERE aktif = 1')->fetchAll(PDO::FETCH_COLUMN);
check(count($accounts) === 6, 'six active demo accounts seeded');
check(array_reduce($accounts, static fn (bool $valid, string $hash): bool =>
    $valid && password_verify('DemoCare!2026', $hash), true), 'six valid password hashes');

$stock = $pdo->query('SELECT stok_fisik, stok_terreservasi, stok_fisik - stok_terreservasi AS tersedia FROM modul WHERE id = 7')->fetch(PDO::FETCH_NUM);
check(array_map('intval', $stock) === [10, 0, 10], 'module #7 begins at 10 / 0 / 10');

$honor = $pdo->query('SELECT nominal_rupiah FROM honor WHERE id = 901')->fetchColumn();
check((int) $honor === 73438, 'pending honor #901 preserves the exact Rp73.438 example');

$sessions = $pdo->query(
    "SELECT
        (SELECT jadwal_mulai <= UTC_TIMESTAMP() AND status = 'TERJADWAL' FROM sesi WHERE id = 501),
        (SELECT jadwal_mulai > UTC_TIMESTAMP() AND status = 'TERJADWAL' FROM sesi WHERE id = 502),
        (SELECT status = 'TERLAKSANA' AND durasi_aktual_menit = 47 FROM sesi WHERE id = 503)"
)->fetch(PDO::FETCH_NUM);
check(array_map('intval', $sessions) === [1, 1, 1], 'past, future and close-ready session fixtures');

$checkError = str_contains((string) $pdo->getAttribute(PDO::ATTR_SERVER_VERSION), 'MariaDB') ? 4025 : 3819;
mustReject($pdo, 'UPDATE modul SET stok_terreservasi = 11 WHERE id = 7', $checkError, 'CHECK rejects negative availability');
mustReject($pdo, 'UPDATE pengajuan SET jumlah_modul = NULL WHERE id = 102', $checkError, 'CHECK rejects unpaired module fields');
mustReject($pdo, "UPDATE sesi SET status = 'TERLAKSANA' WHERE id = 501", $checkError, 'CHECK requires completed-session details');
mustReject($pdo, "UPDATE honor SET status = 'DICAIRKAN' WHERE id = 901", $checkError, 'CHECK requires payment officer and timestamp');
mustReject($pdo, 'UPDATE pengajuan SET mahasiswa_id = 99999 WHERE id = 101', 1452, 'foreign key rejects unknown owner');
mustReject($pdo, 'DELETE FROM modul WHERE id = 7', 1451, 'foreign key restricts deletion of referenced module');
mustReject(
    $pdo,
    'INSERT INTO honor (sesi_id, tarif_snapshot, faktor_snapshot, nominal_rupiah, status, dibuat_pada)
     SELECT sesi_id, tarif_snapshot, faktor_snapshot, nominal_rupiah, status, dibuat_pada FROM honor WHERE id = 901',
    1062,
    'unique constraint rejects a second honor for the same session',
);
mustReject(
    $pdo,
    "INSERT INTO mutasi_stok (reservasi_id, jenis, jumlah, petugas_id, terjadi_pada)
     VALUES (108, 'RESERVASI', 2, 41, UTC_TIMESTAMP())",
    1062,
    'unique constraint rejects a second reservation mutation',
);
mustReject(
    $pdo,
    "INSERT INTO mutasi_stok (modul_masuk_id, jenis, jumlah, ref_masuk, petugas_id, terjadi_pada)
     SELECT modul_masuk_id, jenis, jumlah, ref_masuk, petugas_id, terjadi_pada FROM mutasi_stok
     WHERE jenis = 'MASUK' AND modul_masuk_id = 7",
    1062,
    'unique constraint rejects reuse of an inbound-stock reference',
);

echo "Database contract OK", PHP_EOL;
