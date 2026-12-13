<?php
namespace App\Core;

/**
 * Auth — sesi login, peran, dan token CSRF di satu tempat.
 */
class Auth
{
    /** Memulai sesi dengan cookie yang lebih aman. Dipanggil sekali di public/index.php. */
    public static function mulai(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            $savePath = (string) session_save_path();
            $dir = strpos($savePath, ';') !== false ? substr($savePath, strrpos($savePath, ';') + 1) : $savePath;
            $bisaTulis = false;
            if ($dir !== '' && is_dir($dir)) {
                $probe = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . '.kl_probe_' . bin2hex(random_bytes(4));
                $fp = @fopen($probe, 'xb');
                if ($fp !== false) {
                    fclose($fp);
                    @unlink($probe);
                    $bisaTulis = true;
                }
            }
            if (!$bisaTulis) {
                $fallback = defined('BASE_PATH')
                    ? BASE_PATH . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'sessions'
                    : sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'kleanly_sessions';
                if (!is_dir($fallback)) {
                    @mkdir($fallback, 0700, true);
                }
                if (is_dir($fallback)) {
                    session_save_path($fallback);
                }
            }
            session_set_cookie_params([
                'httponly' => true,     // cookie tidak bisa dibaca JavaScript
                'samesite' => 'Lax',    // mengurangi risiko CSRF dari situs lain
            ]);
            session_start();
        }
    }

    /** Menandai pengguna sudah login. ID sesi diganti untuk mencegah session fixation. */
    public static function masuk(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['pengguna'] = [
            'id'          => (int) $user['id'],
            'nama'        => $user['nama'],
            'role'        => $user['role'],
            'foto_profil' => $user['foto_profil'] ?? null,
        ];
    }

    /** Menyegarkan nama di sesi setelah profil diubah. */
    public static function perbaruiNama(string $nama): void
    {
        if (isset($_SESSION['pengguna'])) {
            $_SESSION['pengguna']['nama'] = $nama;
        }
    }

    /** Menyegarkan foto profil di sesi setelah foto diubah. */
    public static function perbaruiFoto(?string $foto): void
    {
        if (isset($_SESSION['pengguna'])) {
            $_SESSION['pengguna']['foto_profil'] = $foto;
        }
    }

    public static function keluar(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public static function pengguna(): ?array
    {
        return $_SESSION['pengguna'] ?? null;
    }

    /** True jika pengguna login dan perannya termasuk salah satu dari daftar. */
    public static function punyaPeran(array $peran): bool
    {
        $user = self::pengguna();
        return $user !== null && in_array($user['role'], $peran, true);
    }

    /** Halaman tujuan setelah login, menurut peran. Server yang menentukan, bukan frontend. */
    public static function halamanUtama(?string $role): string
    {
        return match ($role) {
            'admin'     => '/admin/dashboard',
            'petugas'   => '/petugas/tugas',
            'pelanggan' => '/beranda',
            default     => '/masuk',
        };
    }

    public static function tokenCsrf(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function cekCsrf(?string $token): bool
    {
        return $token !== null
            && isset($_SESSION['csrf'])
            && hash_equals($_SESSION['csrf'], $token);
    }
}