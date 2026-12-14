<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/RememberTokenModel.php';

const PETRIDE_REMEMBER_COOKIE = 'petride_remember';
const PETRIDE_REMEMBER_DAYS = 30;

function petRideRememberCookieOptions(int $expires): array
{
    return [
        'expires' => $expires,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

function petRideReadRememberCookie(): ?array
{
    $value = $_COOKIE[PETRIDE_REMEMBER_COOKIE] ?? '';
    if (!is_string($value) || substr_count($value, ':') !== 1) return null;

    [$selector, $validator] = explode(':', $value, 2);
    if (!preg_match('/^[a-f0-9]{24}$/', $selector)
        || !preg_match('/^[a-f0-9]{64}$/', $validator)) return null;

    return ['selector' => $selector, 'validator' => $validator];
}

function petRideClearRememberCookie(RememberTokenModel $tokens): void
{
    $remember = petRideReadRememberCookie();
    if ($remember !== null) {
        $record = $tokens->findBySelector($remember['selector']);
        if ($record !== null
            && hash_equals((string) $record['token_hash'], hash('sha256', $remember['validator']))) {
            $tokens->deleteById((int) $record['id_token']);
        }
    }
    setcookie(PETRIDE_REMEMBER_COOKIE, '', petRideRememberCookieOptions(time() - 3600));
    unset($_COOKIE[PETRIDE_REMEMBER_COOKIE]);
}

function petRideIssueRememberCookie(RememberTokenModel $tokens, int $userId): void
{
    // Revoke any prior remembered account without sending two competing
    // Set-Cookie headers for the same cookie name in this response.
    $previous = petRideReadRememberCookie();
    if ($previous !== null) {
        $oldRecord = $tokens->findBySelector($previous['selector']);
        if ($oldRecord !== null
            && hash_equals((string) $oldRecord['token_hash'], hash('sha256', $previous['validator']))) {
            $tokens->deleteById((int) $oldRecord['id_token']);
        }
    }

    $record = $tokens->createForUser($userId, PETRIDE_REMEMBER_DAYS);
    $expires = strtotime($record['expires_at'] . ' UTC');
    setcookie(
        PETRIDE_REMEMBER_COOKIE,
        $record['selector'] . ':' . $record['validator'],
        petRideRememberCookieOptions($expires !== false ? $expires : time() + 2592000)
    );
    $_COOKIE[PETRIDE_REMEMBER_COOKIE] = $record['selector'] . ':' . $record['validator'];
}

function petRideRestoreRememberedSession(UserModel $users, RememberTokenModel $tokens): bool
{
    // A PHP session can outlive a database reset or account deletion.
    // Never trust the session snapshot without confirming the account still exists.
    $currentUser = $_SESSION['user'] ?? null;
    if (is_array($currentUser) && !empty($currentUser['id_user'])) {
        $databaseUser = $users->findById((int) $currentUser['id_user']);

        if ($databaseUser !== null) {
            // Refresh the safe session profile in case the account details or role changed.
            $_SESSION['user'] = [
                'id_user' => (int) $databaseUser['id_user'],
                'nama' => (string) $databaseUser['nama'],
                'email' => (string) $databaseUser['email'],
                'role' => (string) $databaseUser['role'],
            ];

            return true;
        }
    }

    // The session refers to a deleted or invalid account. Drop that identity
    // before considering a separate, still-valid remember-me cookie.
    if (array_key_exists('user', $_SESSION)) {
        unset($_SESSION['user']);

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    $remember = petRideReadRememberCookie();
    if ($remember === null) return false;

    $record = $tokens->findBySelector($remember['selector']);
    if ($record === null) {
        petRideClearRememberCookie($tokens);
        return false;
    }

    $expires = strtotime((string) $record['expires_at'] . ' UTC');
    $valid = $expires !== false && $expires > time()
        && hash_equals((string) $record['token_hash'], hash('sha256', $remember['validator']));
    if (!$valid) {
        $tokens->deleteById((int) $record['id_token']);
        petRideClearRememberCookie($tokens);
        return false;
    }

    $user = $users->findById((int) $record['id_user']);
    if ($user === null) {
        $tokens->deleteById((int) $record['id_token']);
        petRideClearRememberCookie($tokens);
        return false;
    }

    $validator = bin2hex(random_bytes(32));
    $expiresAt = gmdate('Y-m-d H:i:s', time() + (PETRIDE_REMEMBER_DAYS * 86400));
    $tokens->rotate((int) $record['id_token'], $validator, $expiresAt);
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id_user' => (int) $user['id_user'],
        'nama' => (string) $user['nama'],
        'email' => (string) $user['email'],
        'role' => (string) $user['role'],
    ];

    $cookieExpires = strtotime($expiresAt . ' UTC');
    setcookie(
        PETRIDE_REMEMBER_COOKIE,
        $remember['selector'] . ':' . $validator,
        petRideRememberCookieOptions($cookieExpires !== false ? $cookieExpires : time() + 2592000)
    );
    $_COOKIE[PETRIDE_REMEMBER_COOKIE] = $remember['selector'] . ':' . $validator;
    return true;
}
