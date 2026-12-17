<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';

use App\Middleware\Auth;
use App\Middleware\Session;
use App\Services\AccountService;

// Regressions: accepting privileged fields, malformed identity/password data, or stale session versions.
check(class_exists(AccountService::class), 'V2 account service exists');
$identity = AccountService::validateIdentity(['nama' => '  Nara Putri  ', 'email' => 'NARA@EXAMPLE.TEST', 'nim' => '00123456'], true);
check($identity === ['nama' => 'Nara Putri', 'email' => 'nara@example.test', 'nim' => '00123456'], 'Identity keeps NIM leading zero and normalizes email');
foreach ([['nama' => ''], ['nama' => '<script>alert(1)</script>'], ['email' => 'bad'], ['nim' => '12a345'], ['nim' => '1234'], ['nim' => str_repeat('1', 33)]] as $bad) {
    expectError(422, 'INPUT_TIDAK_VALID', fn() => AccountService::validateIdentity(array_replace($identity, $bad), true), 'Invalid account identity rejected');
}
$hash = AccountService::hashNewPassword(['password' => 'LongerPass!9', 'password_confirmation' => 'LongerPass!9']);
check($hash !== 'LongerPass!9' && password_verify('LongerPass!9', $hash), 'Password stored with a verifiable one-way hash');
foreach ([['password' => 'short', 'password_confirmation' => 'short'], ['password' => 'LongerPass!9', 'password_confirmation' => 'different'], ['password' => str_repeat('x', 73), 'password_confirmation' => str_repeat('x', 73)], ['password' => "Longer\0Pass", 'password_confirmation' => "Longer\0Pass"], ['password' => [], 'password_confirmation' => []]] as $bad) {
    expectError(422, 'INPUT_TIDAK_VALID', fn() => AccountService::hashNewPassword($bad), 'Invalid new password rejected');
}
expectError(403, 'AKSES_DITOLAK', fn() => Auth::requireRole(['id' => 2, 'peran' => 'DOSEN'], ['ADMIN_MASTER']), 'Dosen cannot administer accounts');
$_SESSION = [];
$token = Session::token();
Session::verify($token);
expectError(403, 'CSRF_TIDAK_VALID', fn() => Session::verify('incorrect'), 'Incorrect CSRF rejected');
expectError(403, 'CSRF_TIDAK_VALID', fn() => Session::verify([]), 'Nonscalar CSRF rejected');
echo "ACCOUNT UNIT TESTS COMPLETE\n";
