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

// Memastikan file hanya dijalankan melalui terminal, bukan browser.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Migration hanya bisa dijalankan dari terminal (CLI).\n");
}

// Mengambil argumen yang dimasukkan saat menjalankan perintah di terminal.
$argv = isset($_SERVER['argv']) ? $_SERVER['argv'] : [];
$args = array_slice($argv, 1);

// Mengecek apakah user meminta bantuan, melihat status, atau menjalankan seed.
$showHelp   = in_array('--help', $args, true) || in_array('-h', $args, true);
$statusOnly = in_array('--status', $args, true);
$runSeed    = in_array('--seed', $args, true);

// Menampilkan petunjuk penggunaan jika user menjalankan perintah --help.
if ($showHelp) {
    echo "Penggunaan: php database/migrate.php [--seed] [--status]\n";
    echo "  --seed    ikut menjalankan database/seed_demo.sql\n";
    echo "  --status  tampilkan migration yang sudah/belum jalan\n";
    exit(0);
}

// Mengambil konfigurasi database dari environment variable.
// Jika tidak tersedia, gunakan konfigurasi default XAMPP.
$host     = getenv('DB_HOST') ?: 'localhost';
$port     = getenv('DB_PORT') ?: '3306';
$dbname   = getenv('DB_NAME') ?: 'sipena_db';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

// Mengatur konfigurasi PDO untuk koneksi database.
$pdoOptions = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

// Menampilkan informasi proses migration di terminal.
echo "SIPENA database migration\n";
echo "Host: {$host}:{$port}  Database: {$dbname}\n\n";

try {
    // Membuat koneksi ke server MySQL tanpa memilih database terlebih dahulu.
    // Koneksi ini digunakan untuk mengecek dan membuat database jika belum ada.
    $server = new PDO(
        "mysql:host={$host};port={$port};charset=utf8mb4",
        $username,
        $password,
        $pdoOptions
    );

    // Mengecek apakah database dengan nama yang ditentukan sudah tersedia.
    $checkDb = $server->prepare(
        'SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = :name'
    );
    $checkDb->execute([':name' => $dbname]);
    $dbExists = (bool) $checkDb->fetch();

    // Jika database belum ada, tentukan tindakan berdasarkan mode yang dipilih.
    if (!$dbExists) {
        if ($statusOnly) {
            echo "Database `{$dbname}` belum ada.\n";
            echo "Jalankan: php database/migrate.php --seed\n";
            exit(0);
        }

        // Membuat database baru dengan charset utf8mb4.
        $server->exec(
            'CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '``', $dbname) . '`'
            . ' DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
        );
        echo "Database `{$dbname}` dibuat.\n\n";
    }
} catch (PDOException $e) {
    // Menampilkan pesan jika koneksi ke server MySQL gagal.
    fwrite(STDERR, "Koneksi ke server database gagal: " . $e->getMessage() . "\n");
    fwrite(STDERR, "Cek DB_HOST, DB_PORT, DB_USER, dan DB_PASS.\n");
    exit(1);
}

try {
    // Membuat koneksi PDO ke database SIPENA yang sudah dipastikan tersedia.
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        $pdoOptions
    );
} catch (PDOException $e) {
    // Menampilkan pesan jika koneksi ke database SIPENA gagal.
    fwrite(STDERR, "Koneksi ke database `{$dbname}` gagal: " . $e->getMessage() . "\n");
    exit(1);
}

// Membuat tabel schema_migrations jika bukan hanya sedang melihat status.
// Tabel ini digunakan untuk mencatat file migration yang sudah dijalankan.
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

// Menentukan lokasi folder migrations dan mengambil semua file SQL di dalamnya.
$migrationDir = __DIR__ . '/migrations';
$files = glob($migrationDir . '/*.sql');

// Jika folder atau file migration tidak ditemukan, gunakan array kosong.
if ($files === false) {
    $files = [];
}

// Mengurutkan file migration berdasarkan nama agar dijalankan secara berurutan.
sort($files, SORT_STRING);

// Mengambil daftar nama file migration yang sudah pernah dijalankan.
$applied = [];
$migrationTable = $pdo->query("SHOW TABLES LIKE 'schema_migrations'");
if ($migrationTable !== false && $migrationTable->rowCount() > 0) {
    $applied = $pdo->query(
        'SELECT filename FROM schema_migrations ORDER BY filename'
    )->fetchAll(PDO::FETCH_COLUMN);
}

// Membandingkan semua file migration dengan daftar yang sudah dijalankan.
// File yang belum tercatat dimasukkan ke dalam array pending.
$pending = [];
foreach ($files as $file) {
    $name = basename($file);
    if (!in_array($name, $applied, true)) {
        $pending[] = $file;
    }
}

// Jika mode status aktif, tampilkan daftar migration tanpa menjalankan SQL.
if ($statusOnly) {
    echo "Status migration:\n";
    foreach ($files as $file) {
        $name = basename($file);
        $mark = in_array($name, $applied, true) ? '[x]' : '[ ]';
        echo "  {$mark} {$name}\n";
    }

    // Memberi informasi jika belum ada file migration.
    if (empty($files)) {
        echo "  (belum ada file migration)\n";
    }

    echo "\n";

    // Memeriksa apakah struktur tabel database sudah sesuai.
    check_schema($pdo);
    exit(0);
}

// Mengecek apakah masih ada migration yang belum dijalankan.
if (empty($pending)) {
    echo "Tidak ada migration baru.\n";
} else {
    // Mengulang setiap file migration yang belum pernah diterapkan.
    foreach ($pending as $file) {
        $name = basename($file);

        // Membaca isi file SQL yang akan dijalankan.
        $sql = file_get_contents($file);

        // Menghentikan proses jika file SQL gagal dibaca.
        if ($sql === false) {
            fwrite(STDERR, "Gagal membaca {$name}.\n");
            exit(1);
        }

        echo "Menerapkan {$name} ... ";

        // Catatan: MySQL/MariaDB melakukan implicit commit untuk DDL.
        // Usahakan migration aman dijalankan ulang (IF NOT EXISTS / cek dulu).
        try {
            // Memisahkan isi file SQL menjadi beberapa perintah.
            // Setiap perintah kemudian dijalankan satu per satu.
            foreach (split_sql($sql) as $statement) {
                $pdo->exec($statement);
            }

            // Mencatat nama file ke schema_migrations setelah berhasil dijalankan.
            // Prepared statement digunakan agar nilai filename diproses dengan aman.
            $stmt = $pdo->prepare(
                'INSERT INTO schema_migrations (filename) VALUES (:filename)'
            );
            $stmt->execute([':filename' => $name]);

            echo "OK\n";
        } catch (Throwable $e) {
            // Jika migration gagal, tampilkan error dan hentikan proses.
            echo "GAGAL\n";
            fwrite(STDERR, "Error: " . $e->getMessage() . "\n");
            fwrite(STDERR, "Migration tidak dicatat. Perbaiki file lalu jalankan ulang.\n");
            exit(1);
        }
    }
}

// Menjalankan data demo jika user menambahkan argumen --seed.
if ($runSeed) {
    // Menentukan lokasi file SQL yang berisi data demo.
    $seedFile = __DIR__ . '/seed_demo.sql';

    // Mengecek apakah file seed tersedia sebelum dijalankan.
    if (!is_file($seedFile)) {
        fwrite(STDERR, "File seed tidak ditemukan: {$seedFile}\n");
        exit(1);
    }

    echo "\nMenjalankan seed_demo.sql ... ";

    try {
        // Membaca dan menjalankan setiap perintah SQL dari file seed.
        foreach (split_sql(file_get_contents($seedFile)) as $statement) {
            $pdo->exec($statement);
        }
        echo "OK\n";
    } catch (Throwable $e) {
        // Menampilkan error jika proses memasukkan data demo gagal.
        echo "GAGAL\n";
        fwrite(STDERR, "Error: " . $e->getMessage() . "\n");
        exit(1);
    }
}

// Memeriksa kembali struktur database setelah proses migration selesai.
echo "\n";
check_schema($pdo);
echo "\nSelesai.\n";

/**
 * Memecah isi file SQL menjadi statement per titik koma.
 * Mengabaikan komentar SQL di luar string.
 */
function split_sql(string $sql): array
{
    // Menyiapkan variabel untuk menampung hasil dan kondisi pembacaan SQL.
    $statements = [];
    $buffer = '';
    $length = strlen($sql);
    $inQuote = false;
    $quoteChar = '';
    $inLineComment = false;
    $inBlockComment = false;

    // Membaca isi SQL satu karakter demi satu karakter.
    for ($i = 0; $i < $length; $i++) {
        $char = $sql[$i];
        $next = ($i + 1 < $length) ? $sql[$i + 1] : '';

        // Jika sedang berada di komentar satu baris, lewati sampai karakter newline.
        if ($inLineComment) {
            if ($char === "\n") {
                $inLineComment = false;
                $buffer .= "\n";
            }
            continue;
        }

        // Jika sedang berada di komentar blok, lewati sampai ditemukan penutup komentar.
        if ($inBlockComment) {
            if ($char === '*' && $next === '/') {
                $inBlockComment = false;
                $buffer .= ' ';
                $i++;
            }
            continue;
        }

        // Jika sedang membaca isi string atau identifier, jangan pisahkan berdasarkan titik koma.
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

            // Mengecek apakah tanda kutip sudah ditutup.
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

        // Mendeteksi komentar SQL yang diawali dengan tanda --.
        if ($char === '-' && $next === '-') {
            $after = ($i + 2 < $length) ? $sql[$i + 2] : '';
            if ($after === '' || ctype_space($after)) {
                $inLineComment = true;
                $i++;
                continue;
            }
        }

        // Mendeteksi komentar SQL yang diawali dengan tanda #.
        if ($char === '#') {
            $inLineComment = true;
            continue;
        }

        // Mendeteksi komentar SQL blok yang diawali dengan /*.
        if ($char === '/' && $next === '*') {
            $inBlockComment = true;
            $buffer .= ' ';
            $i++;
            continue;
        }

        // Mendeteksi awal string atau identifier yang menggunakan tanda kutip.
        if ($char === "'" || $char === '"' || $char === '`') {
            $inQuote = true;
            $quoteChar = $char;
            $buffer .= $char;
            continue;
        }

        // Jika menemukan titik koma di luar string, berarti satu perintah SQL selesai.
        if ($char === ';') {
            $statement = trim($buffer);
            if ($statement !== '') {
                $statements[] = $statement;
            }
            $buffer = '';
            continue;
        }

        // Menambahkan karakter yang sedang dibaca ke penampung SQL.
        $buffer .= $char;
    }

    // Memasukkan sisa perintah SQL jika tidak diakhiri titik koma.
    $statement = trim($buffer);
    if ($statement !== '') {
        $statements[] = $statement;
    }

    // Mengembalikan seluruh perintah SQL yang sudah dipisahkan.
    return $statements;
}

/**
 * Cek kolom wajib supaya database lama yang sudah terlanjur beda
 * bisa dideteksi, bukan cuma diam-diam dianggap benar.
 */
function check_schema(PDO $pdo): void
{
    // Menentukan daftar tabel dan kolom yang wajib tersedia di database SIPENA.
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

    // Menampung pesan peringatan jika ada tabel atau kolom yang tidak sesuai.
    $warnings = [];

    // Memeriksa setiap tabel dan kolom yang sudah ditentukan.
    foreach ($expected as $table => $columns) {
        try {
            // Mengambil daftar kolom yang tersedia pada tabel saat ini.
            $rows = $pdo->query("SHOW COLUMNS FROM `{$table}`")->fetchAll();
        } catch (PDOException $e) {
            // Jika tabel tidak ditemukan, simpan peringatannya dan lanjut ke tabel berikutnya.
            $warnings[] = "Tabel `{$table}` belum ada.";
            continue;
        }

        // Mengambil nama kolom yang sudah tersedia dan membandingkannya dengan kolom wajib.
        $existing = array_column($rows, 'Field');
        $missing = array_diff($columns, $existing);

        // Jika ada kolom wajib yang belum tersedia, masukkan ke daftar peringatan.
        if (!empty($missing)) {
            $warnings[] = "Tabel `{$table}` kurang kolom: " . implode(', ', $missing) . '.';
        }
    }

    // Jika tidak ada peringatan, berarti struktur dasar database sudah sesuai.
    if (empty($warnings)) {
        echo "Skema dasar sesuai.\n";
        return;
    }

    // Menampilkan semua peringatan mengenai struktur database.
    echo "Peringatan skema:\n";
    foreach ($warnings as $warning) {
        echo "  ! {$warning}\n";
    }
    echo "  Backup data, lalu samakan skema atau reset database sebelum lanjut.\n";
}