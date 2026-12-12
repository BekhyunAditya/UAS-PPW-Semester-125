<?php

/**
 * Runner migration database SIPENA.
 *
 * Pemakaian (jalankan dari folder SIPENA):
 *   php database/migrate.php             -> terapkan migration yang belum jalan
 *   php database/migrate.php --seed      -> migration + data demo
 *   php database/migrate.php --status    -> lihat status tanpa mengubah database
 *
 * Kredensial dibaca dari environment variable yang sama dengan
 * config/database.php: DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS.
 *
 * Kompatibel PHP 7.4 (XAMPP).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Migration hanya bisa dijalankan dari terminal (CLI).\n");
}

$argv = isset($_SERVER['argv']) ? $_SERVER['argv'] : [];
$args = array_slice($argv, 1);
$showHelp   = in_array('--help', $args, true) || in_array('-h', $args, true);
$statusOnly = in_array('--status', $args, true);
$runSeed    = in_array('--seed', $args, true);

if ($showHelp) {
    echo "Penggunaan: php database/migrate.php [--seed] [--status]\n";
    echo "  --seed    ikut menjalankan database/seed_demo.sql\n";
    echo "  --status  tampilkan migration yang sudah/belum jalan\n";
    exit(0);
}

$host     = getenv('DB_HOST') ?: 'localhost';
$port     = getenv('DB_PORT') ?: '3306';
$dbname   = getenv('DB_NAME') ?: 'sipena_db';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

$pdoOptions = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

echo "SIPENA database migration\n";
echo "Host: {$host}:{$port}  Database: {$dbname}\n\n";

try {
    $server = new PDO(
        "mysql:host={$host};port={$port};charset=utf8mb4",
        $username,
        $password,
        $pdoOptions
    );

    $checkDb = $server->prepare(
        'SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = :name'
    );
    $checkDb->execute([':name' => $dbname]);
    $dbExists = (bool) $checkDb->fetch();

    if (!$dbExists) {
        if ($statusOnly) {
            echo "Database `{$dbname}` belum ada.\n";
            echo "Jalankan: php database/migrate.php --seed\n";
            exit(0);
        }

        $server->exec(
            'CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '``', $dbname) . '`'
            . ' DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
        );
        echo "Database `{$dbname}` dibuat.\n\n";
    }
} catch (PDOException $e) {
    fwrite(STDERR, "Koneksi ke server database gagal: " . $e->getMessage() . "\n");
    fwrite(STDERR, "Cek DB_HOST, DB_PORT, DB_USER, dan DB_PASS.\n");
    exit(1);
}

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        $pdoOptions
    );
} catch (PDOException $e) {
    fwrite(STDERR, "Koneksi ke database `{$dbname}` gagal: " . $e->getMessage() . "\n");
    exit(1);
}

if (!$statusOnly) {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `schema_migrations` (
            `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
            `filename` varchar(255) NOT NULL,
            `applied_at` timestamp NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_schema_migrations_filename` (`filename`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

$migrationDir = __DIR__ . '/migrations';
$files = glob($migrationDir . '/*.sql');

if ($files === false) {
    $files = [];
}

sort($files, SORT_STRING);

$applied = [];
$migrationTable = $pdo->query("SHOW TABLES LIKE 'schema_migrations'");
if ($migrationTable !== false && $migrationTable->rowCount() > 0) {
    $applied = $pdo->query(
        'SELECT filename FROM schema_migrations ORDER BY filename'
    )->fetchAll(PDO::FETCH_COLUMN);
}

$pending = [];
foreach ($files as $file) {
    $name = basename($file);
    if (!in_array($name, $applied, true)) {
        $pending[] = $file;
    }
}

if ($statusOnly) {
    echo "Status migration:\n";
    foreach ($files as $file) {
        $name = basename($file);
        $mark = in_array($name, $applied, true) ? '[x]' : '[ ]';
        echo "  {$mark} {$name}\n";
    }

    if (empty($files)) {
        echo "  (belum ada file migration)\n";
    }

    echo "\n";
    check_schema($pdo);
    exit(0);
}

if (empty($pending)) {
    echo "Tidak ada migration baru.\n";
} else {
    foreach ($pending as $file) {
        $name = basename($file);
        $sql = file_get_contents($file);

        if ($sql === false) {
            fwrite(STDERR, "Gagal membaca {$name}.\n");
            exit(1);
        }

        echo "Menerapkan {$name} ... ";

        // Catatan: MySQL/MariaDB melakukan implicit commit untuk DDL.
        // Usahakan migration aman dijalankan ulang (IF NOT EXISTS / cek dulu).
        try {
            foreach (split_sql($sql) as $statement) {
                $pdo->exec($statement);
            }

            $stmt = $pdo->prepare(
                'INSERT INTO schema_migrations (filename) VALUES (:filename)'
            );
            $stmt->execute([':filename' => $name]);

            echo "OK\n";
        } catch (Throwable $e) {
            echo "GAGAL\n";
            fwrite(STDERR, "Error: " . $e->getMessage() . "\n");
            fwrite(STDERR, "Migration tidak dicatat. Perbaiki file lalu jalankan ulang.\n");
            exit(1);
        }
    }
}

if ($runSeed) {
    $seedFile = __DIR__ . '/seed_demo.sql';

    if (!is_file($seedFile)) {
        fwrite(STDERR, "File seed tidak ditemukan: {$seedFile}\n");
        exit(1);
    }

    echo "\nMenjalankan seed_demo.sql ... ";

    try {
        foreach (split_sql(file_get_contents($seedFile)) as $statement) {
            $pdo->exec($statement);
        }
        echo "OK\n";
    } catch (Throwable $e) {
        echo "GAGAL\n";
        fwrite(STDERR, "Error: " . $e->getMessage() . "\n");
        exit(1);
    }
}

echo "\n";
check_schema($pdo);
echo "\nSelesai.\n";

/**
 * Memecah isi file SQL menjadi statement per titik koma.
 * Mengabaikan komentar SQL di luar string.
 */
function split_sql(string $sql): array
{
    $statements = [];
    $buffer = '';
    $length = strlen($sql);
    $inQuote = false;
    $quoteChar = '';
    $inLineComment = false;
    $inBlockComment = false;

    for ($i = 0; $i < $length; $i++) {
        $char = $sql[$i];
        $next = ($i + 1 < $length) ? $sql[$i + 1] : '';

        if ($inLineComment) {
            if ($char === "\n") {
                $inLineComment = false;
                $buffer .= "\n";
            }
            continue;
        }

        if ($inBlockComment) {
            if ($char === '*' && $next === '/') {
                $inBlockComment = false;
                $buffer .= ' ';
                $i++;
            }
            continue;
        }

        if ($inQuote) {
            $buffer .= $char;

            // Backslash escape hanya berlaku di string, bukan identifier.
            if ($char === '\\' && $quoteChar !== '`') {
                if ($next !== '') {
                    $buffer .= $next;
                    $i++;
                }
                continue;
            }

            if ($char === $quoteChar) {
                if ($next === $quoteChar) {
                    $buffer .= $next;
                    $i++;
                } else {
                    $inQuote = false;
                    $quoteChar = '';
                }
            }
            continue;
        }

        if ($char === '-' && $next === '-') {
            $after = ($i + 2 < $length) ? $sql[$i + 2] : '';
            if ($after === '' || ctype_space($after)) {
                $inLineComment = true;
                $i++;
                continue;
            }
        }

        if ($char === '#') {
            $inLineComment = true;
            continue;
        }

        if ($char === '/' && $next === '*') {
            $inBlockComment = true;
            $buffer .= ' ';
            $i++;
            continue;
        }

        if ($char === "'" || $char === '"' || $char === '`') {
            $inQuote = true;
            $quoteChar = $char;
            $buffer .= $char;
            continue;
        }

        if ($char === ';') {
            $statement = trim($buffer);
            if ($statement !== '') {
                $statements[] = $statement;
            }
            $buffer = '';
            continue;
        }

        $buffer .= $char;
    }

    $statement = trim($buffer);
    if ($statement !== '') {
        $statements[] = $statement;
    }

    return $statements;
}

/**
 * Cek kolom wajib supaya database lama yang sudah terlanjur beda
 * bisa dideteksi, bukan cuma diam-diam dianggap benar.
 */
function check_schema(PDO $pdo): void
{
    $expected = [
        'users' => [
            'id_user', 'nama', 'email', 'password', 'no_telepon',
            'nim_nip', 'instansi', 'role', 'created_at',
        ],
        'seminars' => [
            'id_seminar', 'id_penyelenggara', 'nama_seminar', 'deskripsi',
            'tanggal', 'waktu', 'lokasi', 'kuota', 'status', 'created_at',
        ],
        'registrations' => [
            'id_pendaftaran', 'id_peserta', 'id_seminar',
            'tanggal_pendaftaran', 'status_pendaftaran',
        ],
    ];

    $warnings = [];

    foreach ($expected as $table => $columns) {
        try {
            $rows = $pdo->query("SHOW COLUMNS FROM `{$table}`")->fetchAll();
        } catch (PDOException $e) {
            $warnings[] = "Tabel `{$table}` belum ada.";
            continue;
        }

        $existing = array_column($rows, 'Field');
        $missing = array_diff($columns, $existing);

        if (!empty($missing)) {
            $warnings[] = "Tabel `{$table}` kurang kolom: " . implode(', ', $missing) . '.';
        }
    }

    if (empty($warnings)) {
        echo "Skema dasar sesuai.\n";
        return;
    }

    echo "Peringatan skema:\n";
    foreach ($warnings as $warning) {
        echo "  ! {$warning}\n";
    }
    echo "  Backup data, lalu samakan skema atau reset database sebelum lanjut.\n";
}
