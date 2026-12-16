<?php
declare(strict_types=1);
ob_start();
require dirname(__DIR__) . '/bootstrap.php';
require dirname(__DIR__, 2) . '/app/Helpers/view.php';

use App\Core\Database;
use App\Controllers\Web\AccountController;
use App\Middleware\Auth;
use App\Middleware\Session;
use App\Services\AccountService;
use App\Services\RateLimiter;

// Real MariaDB tests. Run only against the isolated V2 test database.
check(class_exists(AccountService::class), 'V2 account service exists');
$db = Database::connect();
$name = (string) $db->query('SELECT DATABASE()')->fetchColumn();
check(str_contains($name, 'v2') && getenv('ACADEMIC_CARE_ALLOW_TESTS') === '1', 'Isolated V2 database explicitly enabled');
$suffix = bin2hex(random_bytes(5));
$_SERVER['REMOTE_ADDR'] = '198.18.' . random_int(0, 255) . '.' . random_int(1, 254);
$ids = [];
$accounts = new AccountService($db);
$admin = $db->query("SELECT u.id, u.nama, u.email, u.nim, u.aktif, u.auth_version, p.kode AS peran FROM pengguna u JOIN peran p ON p.id=u.peran_id WHERE p.kode='ADMIN_MASTER' AND u.aktif=1 ORDER BY u.id LIMIT 1")->fetch();
check(is_array($admin), 'Active seed admin available');
try {
    $input = ['nama' => 'Akun Pengujian', 'email' => "account-$suffix@example.test", 'nim' => '00' . (string) random_int(10000000, 99999999), 'password' => 'SecurePass!42', 'password_confirmation' => 'SecurePass!42', 'peran' => 'ADMIN_MASTER', 'peran_id' => 3, 'aktif' => 0];
    $student = $accounts->register($input);
    $ids[] = $student['id'];
    check($student['peran'] === 'MAHASISWA' && $student['aktif'] === 1 && $student['nim'] === $input['nim'], 'Public registration forces active mahasiswa and preserves NIM');
    check(!isset($student['password_hash']) && !isset($student['password']), 'Registration response excludes credentials');
    $stored = $db->query('SELECT password_hash FROM pengguna WHERE id=' . (int) $student['id'])->fetchColumn();
    check($stored !== $input['password'] && password_verify($input['password'], $stored), 'Registration hashes password in storage');
    foreach (['DOSEN', 'ADMIN_MASTER'] as $managedRole) {
        $managed = $accounts->create($admin, array_replace($input, ['email' => strtolower($managedRole) . "-$suffix@example.test", 'peran' => $managedRole]));
        $ids[] = $managed['id'];
        check($managed['peran'] === $managedRole && $managed['nim'] === null && !isset($managed['password_hash']), "Admin creates safe $managedRole account");
    }
    $legacyInsert = $db->prepare('INSERT INTO pengguna (peran_id,nama,email,nim,password_hash,aktif,auth_version) VALUES (1,?,?,NULL,?,1,1)');
    $legacyInsert->execute(['Mahasiswa Lama', "legacy-$suffix@example.test", $stored]);
    $legacyId = (int) $db->lastInsertId(); $ids[] = $legacyId;
    $legacyUpdated = $accounts->update($admin, $legacyId, ['nama' => 'Mahasiswa Lama', 'email' => "legacy-$suffix@example.test", 'nim' => '', 'peran' => 'MAHASISWA', 'aktif' => 0]);
    check($legacyUpdated['nim'] === null && $legacyUpdated['aktif'] === 0, 'Admin can deactivate legacy student without inventing NIM');
    expectError(409, 'KONFLIK_STATUS', fn() => $accounts->register(array_replace($input, ['nim' => '9' . $input['nim']])), 'Duplicate email rejected');
    expectError(409, 'KONFLIK_STATUS', fn() => $accounts->register(array_replace($input, ['email' => "other-$suffix@example.test"])), 'Duplicate NIM rejected');
    foreach (['MAHASISWA', 'DOSEN'] as $role) {
        $denied = ['id' => $student['id'], 'peran' => $role];
        expectError(403, 'AKSES_DITOLAK', fn() => $accounts->listing($denied), "$role denied account listing");
        expectError(403, 'AKSES_DITOLAK', fn() => $accounts->update($denied, (int) $admin['id'], ['peran' => 'DOSEN']), "$role denied role changes");
    }
    if (session_status() !== PHP_SESSION_ACTIVE) { session_start(['use_cookies' => false, 'cache_limiter' => '']); }
    $auth = new Auth($db);
    $auth->login($input['email'], $input['password']);
    check(($auth->current()['id'] ?? null) === $student['id'], 'Newly registered account can log in');
    check($auth->current()['nim'] === $input['nim'] && !isset($auth->current()['password_hash']), 'Authenticated actor exposes NIM without password hash');
    $_POST = ['_csrf' => 'incorrect', 'nama' => 'Nama Tidak Sah', 'email' => $input['email']];
    expectError(403, 'CSRF_TIDAK_VALID', fn() => (new AccountController($db, $student))->updateProfile(), 'Profile POST rejects incorrect CSRF before mutation');
    $updated = $accounts->updateProfile($student, ['nama' => 'Nama Baru', 'email' => "profile-$suffix@example.test", 'nim' => '99999999', 'peran' => 'ADMIN_MASTER']);
    check($updated['nama'] === 'Nama Baru' && $updated['nim'] === $input['nim'] && $updated['peran'] === 'MAHASISWA', 'Profile ignores role and academic identity manipulation');
    expectError(422, 'INPUT_TIDAK_VALID', fn() => $accounts->changePassword($student, ['old_password' => 'wrong', 'password' => 'Replacement!42', 'password_confirmation' => 'Replacement!42']), 'Password change verifies old password');
    $accounts->changePassword($student, ['old_password' => $input['password'], 'password' => 'Replacement!42', 'password_confirmation' => 'Replacement!42']);
    check($auth->current() === null, 'Password change revokes the old session');
    $auth->login($updated['email'], 'Replacement!42');
    $beforeReset = $_SESSION;
    $reset = $accounts->issueReset($admin, $student['id'], ['verified_owner' => '1']);
    check(isset($reset['token']) && preg_match('/^[a-f0-9]{64}$/D', $reset['token']) === 1, 'Admin reset creates high-entropy handoff token');
    check($auth->current() === null, 'Issuing reset revokes existing sessions');
    $resetRow = $db->query('SELECT token_hash FROM password_reset WHERE pengguna_id=' . (int) $student['id'] . ' ORDER BY id DESC LIMIT 1')->fetchColumn();
    check($resetRow === hash('sha256', $reset['token']) && $resetRow !== $reset['token'], 'Only reset token hash persists');
    $db->prepare('UPDATE password_reset SET kedaluwarsa_pada=DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 SECOND) WHERE token_hash=?')->execute([$resetRow]);
    expectError(422, 'INPUT_TIDAK_VALID', fn() => $accounts->resetPassword(['token' => $reset['token'], 'password' => 'FinalPassword!42', 'password_confirmation' => 'FinalPassword!42']), 'Expired reset token rejected');
    $reset = $accounts->issueReset($admin, $student['id'], ['verified_owner' => '1']);
    $accounts->resetPassword(['token' => $reset['token'], 'password' => 'FinalPassword!42', 'password_confirmation' => 'FinalPassword!42']);
    expectError(422, 'INPUT_TIDAK_VALID', fn() => $accounts->resetPassword(['token' => $reset['token'], 'password' => 'AnotherPass!42', 'password_confirmation' => 'AnotherPass!42']), 'Reset token is single-use');
    $auth->login($updated['email'], 'FinalPassword!42');
    $accounts->update($admin, $student['id'], ['nama' => $updated['nama'], 'email' => $updated['email'], 'nim' => $input['nim'], 'peran' => 'DOSEN', 'aktif' => 1]);
    check($auth->current() === null, 'Role change revokes stale session');
    $auth->login($updated['email'], 'FinalPassword!42');
    $accounts->update($admin, $student['id'], ['nama' => $updated['nama'], 'email' => $updated['email'], 'peran' => 'DOSEN', 'aktif' => 0]);
    check($auth->current() === null, 'Account deactivation revokes existing session');
    expectError(422, 'INPUT_TIDAK_VALID', fn() => $auth->login($updated['email'], 'FinalPassword!42'), 'Inactive account cannot log in');
    expectError(422, 'INPUT_TIDAK_VALID', fn() => $accounts->issueReset($admin, $student['id'], []), 'Reset requires verified-owner handoff confirmation');
    $list = $accounts->listing($admin);
    check(!str_contains(json_encode($list), 'password_hash'), 'Admin account list excludes password hashes');
    $audit = $accounts->audit($admin);
    $serialized = json_encode($audit);
    check(!str_contains($serialized, $stored) && !str_contains($serialized, 'SecurePass!42') && !str_contains($serialized, $reset['token']), 'Audit never exposes password or reset credentials');
    $_SESSION = [];
    $_POST = array_replace($input, ['_csrf' => Session::token(), 'nama' => '', 'old_password' => 'DoNotPersist', 'arbitrary_secret' => 'DoNotPersistEither']);
    (new AccountController($db, null))->register();
    check(!isset($_SESSION['old']['password']) && !isset($_SESSION['old']['password_confirmation']) && !isset($_SESSION['old']['old_password']) && !isset($_SESSION['old']['arbitrary_secret']), 'Validation redirects preserve only safe form fields');
    $limiter = new RateLimiter($db);
    $key = 'test-' . $suffix;
    $limiter->hit($key, 2, 900); $limiter->hit($key, 2, 900);
    expectError(429, 'TERLALU_BANYAK_PERCOBAAN', fn() => $limiter->hit($key, 2, 900), 'Database-backed limiter blocks excess attempts');
    $_SERVER['REMOTE_ADDR'] = '198.19.' . random_int(0, 255) . '.' . random_int(1, 254);
    for ($attempt = 0; $attempt < 10; $attempt++) {
        expectError(422, 'INPUT_TIDAK_VALID', fn() => $auth->login("unknown-$suffix@example.test", 'IncorrectPassword'), 'Invalid login counts toward the identity limit');
    }
    expectError(429, 'TERLALU_BANYAK_PERCOBAAN', fn() => (new Auth($db))->login("unknown-$suffix@example.test", 'IncorrectPassword'), 'Login limit persists across Auth instances');
    $_SERVER['REMOTE_ADDR'] = '198.20.' . random_int(0, 255) . '.' . random_int(1, 254);
    for ($attempt = 0; $attempt < 10; $attempt++) {
        expectError(422, 'INPUT_TIDAK_VALID', fn() => $accounts->register(array_replace($input, ['nama' => ''])), 'Invalid registration counts toward the request limit');
    }
    expectError(429, 'TERLALU_BANYAK_PERCOBAAN', fn() => (new AccountService($db))->register(array_replace($input, ['nama' => ''])), 'Registration limit persists across AccountService instances');
    echo "ACCOUNT INTEGRATION TESTS COMPLETE\n";
} finally {
    foreach ($ids as $id) {
        $db->prepare('DELETE FROM password_reset WHERE pengguna_id=? OR dibuat_oleh_id=?')->execute([$id, $id]);
        $db->prepare('DELETE FROM audit_log WHERE objek=\'pengguna\' AND objek_id=?')->execute([$id]);
        $db->prepare('DELETE FROM audit_log WHERE aktor_id=?')->execute([$id]);
        $db->prepare('DELETE FROM pengguna WHERE id=?')->execute([$id]);
    }
}
ob_end_flush();
