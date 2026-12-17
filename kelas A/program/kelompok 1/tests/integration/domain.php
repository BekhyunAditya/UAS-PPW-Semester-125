<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Services\HonorService;
use App\Services\ModulService;
use App\Services\PengajuanService;
use App\Services\SesiService;

$database = getenv('AC_TEST_DB');
if (!$database || !preg_match('/^[a-zA-Z0-9_]+$/D', $database)) {
    fwrite(STDERR, "Tentukan nama database uji pada AC_TEST_DB dan impor skema serta data demo sebelum menjalankan tes.\n");
    exit(2);
}
$db = new PDO(
    'mysql:host=' . (getenv('AC_DB_HOST') ?: '127.0.0.1')
    . ';port=' . (getenv('AC_DB_PORT') ?: '3306')
    . ';dbname=' . $database . ';charset=utf8mb4',
    getenv('AC_DB_USER') ?: 'root',
    getenv('AC_DB_PASSWORD') ?: '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);
$accounts = $db->query('SELECT u.id,u.nama,p.kode AS peran FROM pengguna u JOIN peran p ON p.id=u.peran_id WHERE u.aktif=1 ORDER BY u.id')->fetchAll();
$byRole = [];
foreach ($accounts as $account) {
    $byRole[$account['peran']][] = $account;
}
check(isset($byRole['MAHASISWA'][1], $byRole['DOSEN'][1], $byRole['ADMIN_MASTER'][0], $byRole['ADMIN_MASTER'][1]), 'Database demo contains the fixtures for all three active roles');
[$student, $otherStudent] = $byRole['MAHASISWA'];
[$mentor, $otherMentor] = $byRole['DOSEN'];
$operations = $byRole['ADMIN_MASTER'][0];
$finance = $byRole['ADMIN_MASTER'][1];
$suffix = bin2hex(random_bytes(5));
$submission = new PengajuanService($db);
$session = new SesiService($db);
$module = new ModulService($db);
$honor = new HonorService($db);
check(class_exists(PengajuanService::class), 'Submission service available');

$fee = (int) $db->query("SELECT tarif_per_jam FROM jenis_layanan WHERE kode='KONSULTASI'")->fetchColumn();
check($fee === 75000, 'Consultation demo tariff is Rp75.000');

$createSession = fn(string $kind = 'KONSULTASI') => $submission->create($student, ['jenis_layanan' => $kind, 'topik' => 'Basis data ' . $suffix]);
$sendAction = fn(int $id, string $action, array $extra = []) => $submission->transition($operations, $id, ['aksi' => $action] + $extra);
$created = $createSession();
$scheduledAt = new DateTimeImmutable('+112 days 09:00:00', new DateTimeZone('Asia/Jakarta'));
$plan = ['mentor_id' => $mentor['id'], 'jadwal_mulai' => $scheduledAt->format(DATE_ATOM), 'durasi_rencana_menit' => 60];
$proposalId = $created['id'];
check($created['status'] === 'DIAJUKAN', 'T1 creates a submitted consultation');
expectError(403, 'AKSES_DITOLAK', fn() => $submission->detail($otherStudent, $proposalId), 'Another student cannot view the submission');
expectError(403, 'AKSES_DITOLAK', fn() => $submission->detail($otherMentor, $proposalId), 'Unassigned dosen cannot view the submission');
$scheduled = $sendAction($proposalId, 'JADWALKAN', $plan);
$sessionId = $scheduled['sesi_id'];
check($scheduled['status'] === 'TERJADWAL', 'T3 assigns and schedules one session');
expectError(403, 'AKSES_DITOLAK', fn() => $submission->detail($otherMentor, $proposalId), 'A mentor cannot read an unassigned submission');

$second = $createSession('TUTORING')['id'];
expectError(409, 'JADWAL_BENTROK', fn() => $sendAction($second, 'JADWALKAN', $plan), 'A second overlapping session is rejected');
$nextPlan = $plan;
$nextPlan['jadwal_mulai'] = $scheduledAt->modify('+60 minutes')->format(DATE_ATOM);
$next = $sendAction($second, 'JADWALKAN', $nextPlan);
check($next['status'] === 'TERJADWAL', 'Adjacent schedules do not overlap');
check($submission->transition($student, $second, ['aksi'=>'BATALKAN','alasan'=>'Peserta berhalangan.'])['status'] === 'DIBATALKAN', 'T7 cancels a future session for its student');
check($session->detail($mentor, $next['sesi_id'])['status'] === 'DIBATALKAN', 'T7 also cancels the session');

$record = ['aksi' => 'CATAT_TERLAKSANA','durasi_aktual_menit' => 47,'catatan_sesi' => 'Latihan notasi & model.'];
expectError(409, 'KONFLIK_STATUS', fn() => $session->transition($mentor, $sessionId, $record), 'T9 rejects a recording before the session starts');
$backdate = $db->prepare('UPDATE sesi SET jadwal_mulai=DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 HOUR) WHERE id=?');
$backdate->execute([$sessionId]);
expectError(409, 'KONFLIK_STATUS', fn() => $submission->transition($student, $proposalId, ['aksi'=>'BATALKAN','alasan'=>'Telat.']), 'T7 rejects student cancellation after the scheduled time');
expectError(403, 'AKSES_DITOLAK', fn() => $session->transition($otherMentor, $sessionId, $record), 'T9 rejects another mentor');
$actual = $session->transition($mentor, $sessionId, $record);
check($actual['status'] === 'TERLAKSANA' && $actual['status_pengajuan'] === 'TERJADWAL', 'T9 records actual details without closing the submission');
check(!array_key_exists('catatan_sesi', $submission->detail($student, $proposalId)['sesi']), 'Students cannot read internal session notes');
check($submission->detail($mentor, $proposalId)['sesi']['catatan_sesi'] === $record['catatan_sesi'], 'Assigned mentor may read internal notes');
expectError(409, 'KONFLIK_STATUS', fn() => $sendAction($proposalId, 'BATALKAN', ['alasan'=>'Tidak dapat diproses.']), 'T7 cannot cancel a recorded session');

$close = ['aksi'=>'TUTUP_SESI','faktor_kesulitan'=>1.25];
$closed = $session->transition($operations, $sessionId, $close);
check($closed['honor']['nominal_rupiah'] === 73438 && $closed['status_pengajuan'] === 'SELESAI', 'T10 closes both records and creates Rp73.438 honor');
expectError(409, 'KONFLIK_STATUS', fn() => $session->transition($operations, $sessionId, $close), 'T10 rejects repeated closure');
check(array_column($submission->detail($student, $proposalId)['riwayat'], 'aksi') === ['BUAT','JADWALKAN','CATAT_TERLAKSANA','TUTUP_SESI'], 'T1/T3/T9/T10 history is chronological and complete');
$honorId = $closed['honor']['id'];
$tariffUpdate = $db->prepare("UPDATE jenis_layanan SET tarif_per_jam=? WHERE kode='KONSULTASI'");
try {
    $tariffUpdate->execute([90000]);
    $snapshot = $honor->detail($finance, $honorId);
    check($snapshot['tarif_snapshot'] === 75000 && $snapshot['nominal_rupiah'] === 73438, 'Historical honor survives a master tariff change');
} finally {
    $tariffUpdate->execute([$fee]);
}
expectError(403, 'AKSES_DITOLAK', fn() => $honor->pay($mentor, $honorId), 'Dosen cannot mark a payment');
$paid = $honor->pay($finance, $honorId);
check($paid['status'] === 'SUDAH_DIBAYAR' && (int)$paid['dicairkan_oleh_id'] === (int)$finance['id'], 'T11 records the finance actor');
expectError(409, 'KONFLIK_STATUS', fn() => $honor->pay($finance, $honorId), 'T11 rejects a second payment');
check($honor->detail($finance, $honorId)['dicairkan_pada'] === $paid['dicairkan_pada'], 'A repeated payment preserves the original timestamp');

$rejectId = $createSession()['id'];
expectError(422, 'INPUT_TIDAK_VALID', fn() => $sendAction($rejectId, 'TOLAK'), 'T2 requires a reason');
check($sendAction($rejectId, 'TOLAK', ['alasan'=>'Di luar lingkup.'])['status'] === 'DITOLAK', 'T2 rejects submitted applications');
$rejectionHistory = $submission->detail($student, $rejectId)['riwayat'][1];
check($rejectionHistory['alasan'] === 'Di luar lingkup.' && $rejectionHistory['aktor_nama'] === $operations['nama'], 'Owner history includes the reason and actor for a decision');
$cancelId = $createSession()['id'];
check($submission->transition($student, $cancelId, ['aksi'=>'BATALKAN','alasan'=>'Pengajuan keliru.'])['status'] === 'DIBATALKAN', 'T6 cancels an unprocessed submission');

$master = $module->create($operations, ['mata_kuliah_id'=>1,'kode'=>'UJI-'.$suffix,'judul'=>'Modul uji','aktif'=>'1']);
$moduleId = $master['id'];
check($master['stok_fisik'] === 0, 'A created master module starts with zero on hand');
check($module->update($operations, $moduleId, ['mata_kuliah_id'=>1,'kode'=>$master['kode'],'judul'=>'Modul uji revisi','aktif'=>'1'])['judul'] === 'Modul uji revisi', 'The master title can be updated');
$empty = $module->create($operations, ['mata_kuliah_id'=>1,'kode'=>'DEL-'.$suffix,'judul'=>'Modul uji hapus','aktif'=>'1']);
$module->delete($operations, $empty['id']);
expectError(404, 'DATA_TIDAK_DITEMUKAN', fn() => $module->detail($empty['id']), 'An unused and empty module can be deleted');
$ref = substr($suffix,0,8).'-'.substr($suffix,6,4).'-4c00-9c00-'.substr(hash('sha256',$suffix),0,12);
$receipt = ['jumlah'=>10,'ref_masuk'=>$ref];
$module->receive($operations, $moduleId, $receipt);
expectError(409, 'KONFLIK_STATUS', fn() => $module->receive($operations, $moduleId, $receipt), 'Repeated stock receipt does not add stock twice');

$pack = fn(int $amount) => $submission->create($student, ['jenis_layanan'=>'PAKET_MODUL','topik'=>'Latihan modul','modul_id'=>$moduleId,'jumlah_modul'=>$amount])['id'];
$insufficient = $pack(11);
expectError(409, 'STOK_KURANG', fn() => $sendAction($insufficient, 'RESERVASI'), 'T4 rejects insufficient stock atomically');
check($submission->detail($student, $insufficient)['status'] === 'DIAJUKAN' && $module->detail($moduleId,$operations)['stok_tersedia'] === 10, 'Failed T4 leaves status and balances unchanged');
$package = $pack(2);
check($sendAction($package, 'RESERVASI')['status_reservasi'] === 'AKTIF', 'T4 creates an active reservation');
expectError(409, 'KONFLIK_STATUS', fn() => $module->update($operations, $moduleId, ['mata_kuliah_id'=>1,'kode'=>$master['kode'],'judul'=>$master['judul'],'aktif'=>'0']), 'A module with an active submission cannot be disabled');
check($submission->transition($student, $package, ['aksi'=>'BATALKAN','alasan'=>'Sudah dipinjam.'])['status_reservasi'] === 'DILEPAS', 'T8 releases the unserved reservation');
check($module->detail($moduleId,$operations)['stok_tersedia'] === 10, 'T8 restores sellable stock without consuming physical units');

$package = $pack(2);
$sendAction($package, 'RESERVASI');
check($sendAction($package, 'SERAHKAN')['status_reservasi'] === 'DISERAHKAN', 'T5 hands over the full reservation');
expectError(409, 'KONFLIK_STATUS', fn() => $sendAction($package, 'SERAHKAN'), 'T5 rejects repeated handover');
$balance = $module->detail($moduleId,$operations);
check($balance['stok_fisik'] === 8 && $balance['stok_terreservasi'] === 0, 'T5 reduces physical and reserved balances together');
check(array_count_values(array_column($balance['mutasi'], 'jenis')) === ['SERAH'=>1,'RESERVASI'=>2,'LEPAS'=>1,'MASUK'=>1], 'Each stock mutation is written once');

