<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\HttpError;

final class Session
{
    public static function start(string $base): void
    {
        if (!session_start([
            'name' => 'ACADEMIC_CARE',
            'use_strict_mode' => 1,
            'use_only_cookies' => 1,
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'cookie_secure' => isset($_SERVER['HTTPS']) && in_array(strtolower($_SERVER['HTTPS']), ['on', '1'], true),
            'cookie_path' => $base === '' ? '/' : $base . '/',
            'cache_limiter' => '',
        ])) {
            throw new \RuntimeException('Sesi tidak dapat dibuka.');
        }
    }

    public static function token(): string
    {
        return $_SESSION['_csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function verify(mixed $token): void
    {
        if (!is_string($token) || !hash_equals(self::token(), $token)) {
            throw new HttpError(403, 'CSRF_TIDAK_VALID', 'Token keamanan tidak valid. Muat ulang halaman dan coba kembali.');
        }
    }

    public static function login(int $id, int $authVersion = 1): void
    {
        session_regenerate_id(true);
        $_SESSION = ['actor_id' => $id, 'auth_version' => $authVersion];
        self::token();
    }

    public static function invalidate(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) { session_regenerate_id(true); }
        self::token();
    }

    public static function logout(): void
    {
        $_SESSION = [];
        $cookie = session_get_cookie_params();
        unset($cookie['lifetime']);
        $cookie['expires'] = time() - 3600;
        setcookie(session_name(), '', $cookie);
        session_destroy();
    }
}
