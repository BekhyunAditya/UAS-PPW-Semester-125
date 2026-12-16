<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';

use App\Core\Database;
use App\Core\HttpError;
use App\Services\AccountService;

// This destructive fixture scenario is confined to its own separately imported database.
$db = Database::connect();
$database = $db->query('SELECT DATABASE()')->fetchColumn();
if ($database !== 'academic_care_v2_adminrace' || getenv('ACADEMIC_CARE_ALLOW_TESTS') !== '1') {
    throw new RuntimeException('Only the explicitly enabled academic_care_v2_adminrace fixture database is allowed.');
}
$loadActor = static function (int $id) use ($db): array {
    $statement = $db->prepare('SELECT u.id,u.nama,u.email,u.nim,u.aktif,u.auth_version,p.kode AS peran FROM pengguna u JOIN peran p ON p.id=u.peran_id WHERE u.id=?');
    $statement->execute([$id]);
    return $statement->fetch();
};
if (($argv[1] ?? '') === 'worker') {
    $id = (int) ($argv[2] ?? 0);
    $directory = $argv[3] ?? '';
    $actor = $loadActor($id);
    file_put_contents($directory . '/ready-' . $id, 'ready');
    $deadline = microtime(true) + 15;
    while (!is_file($directory . '/start')) {
        if (microtime(true) > $deadline) { throw new RuntimeException('Timed out awaiting race start.'); }
        usleep(10000);
    }
    try {
        (new AccountService($db))->update($actor, $id, ['nama' => $actor['nama'], 'email' => $actor['email'], 'peran' => 'ADMIN_MASTER', 'aktif' => 0]);
        echo json_encode(['result' => 'success', 'actor_id' => $id]);
    } catch (HttpError $error) {
        echo json_encode(['result' => 'rejected', 'status' => $error->status, 'code' => $error->errorCode, 'actor_id' => $id]);
    }
    exit;
}

check(true, 'Last-admin race uses its own isolated database');
// Safe repeatability: the exact database-name guard above prevents shared or production data resets.
$db->exec('UPDATE pengguna SET aktif=1,peran_id=3,auth_version=auth_version+1 WHERE id IN (41,51)');
check((int) $db->query('SELECT COUNT(*) FROM pengguna WHERE peran_id=3 AND aktif=1')->fetchColumn() === 2, 'Race begins with exactly two active admins');
$directory = sys_get_temp_dir() . '/academic-admin-race-' . bin2hex(random_bytes(6));
mkdir($directory, 0700);
$processes = [];
try {
    foreach ([41,51] as $id) {
        $process = proc_open([PHP_BINARY, __FILE__, 'worker', (string) $id, $directory], [0 => ['pipe','r'], 1 => ['pipe','w'], 2 => ['pipe','w']], $pipes, dirname(__DIR__, 2));
        if (!is_resource($process)) { throw new RuntimeException('Could not start race worker.'); }
        fclose($pipes[0]);
        $processes[] = [$process, $pipes];
    }
    $deadline = microtime(true) + 15;
    while (!is_file($directory . '/ready-41') || !is_file($directory . '/ready-51')) {
        if (microtime(true) > $deadline) { throw new RuntimeException('Timed out awaiting both race workers.'); }
        usleep(10000);
    }
    file_put_contents($directory . '/start', 'start');
    $results = [];
    foreach ($processes as [$process,$pipes]) {
        $output = stream_get_contents($pipes[1]); $errors = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        $code = proc_close($process);
        check($code === 0 && $errors === '', 'Concurrent worker exits cleanly');
        $results[] = json_decode($output, true, 8, JSON_THROW_ON_ERROR);
    }
    $successes = array_filter($results, static fn(array $result): bool => $result['result'] === 'success');
    $rejections = array_filter($results, static fn(array $result): bool => $result['result'] === 'rejected' && in_array($result['status'], [401,409], true));
    check(count($successes) === 1 && count($rejections) === 1, 'Concurrent self-deactivation allows exactly one and rejects the other');
    check((int) $db->query('SELECT COUNT(*) FROM pengguna WHERE peran_id=3 AND aktif=1')->fetchColumn() === 1, 'One active Admin Master survives concurrent requests');
    $remaining = (int) $db->query('SELECT id FROM pengguna WHERE peran_id=3 AND aktif=1')->fetchColumn();
    $actor = $loadActor($remaining);
    $accounts = new AccountService($db);
    expectError(409, 'KONFLIK_STATUS', fn() => $accounts->update($actor, $remaining, ['nama' => $actor['nama'], 'email' => $actor['email'], 'peran' => 'DOSEN', 'aktif' => 1]), 'Final active admin cannot be demoted');
    expectError(409, 'KONFLIK_STATUS', fn() => $accounts->update($actor, $remaining, ['nama' => $actor['nama'], 'email' => $actor['email'], 'peran' => 'ADMIN_MASTER', 'aktif' => 0]), 'Final active admin cannot be deactivated');
    echo 'Race outcomes: ' . json_encode($results, JSON_UNESCAPED_SLASHES) . "\n";
    echo "LAST ADMIN CONCURRENCY TESTS COMPLETE\n";
} finally {
    foreach (glob($directory . '/*') ?: [] as $file) { unlink($file); }
    rmdir($directory);
}
