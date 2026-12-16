<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/autoload.php';

$db = App\Core\Database::connect();
$result = $db->query(
    "SELECT stok_fisik, stok_terreservasi, stok_fisik - stok_terreservasi AS stok_tersedia,
        (SELECT COUNT(*) FROM mutasi_stok WHERE reservasi_id IN (109, 110) AND jenis = 'RESERVASI') AS mutasi_reservasi
     FROM modul WHERE id = 7"
)->fetch();
echo json_encode(array_map('intval', $result), JSON_THROW_ON_ERROR);
