<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\HttpError;
use App\Services\RateLimiter;
use PDO;

final class Auth
{
    // Bcrypt dummy menggunakan cost yang sama dengan akun demo untuk akun yang tidak ditemukan.
    private const DUMMY_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    public function __construct(private readonly PDO $db)
    {
    }

    public function current(): ?array
    {
        if (!isset($_SESSION['actor_id'])) {
            return null;
        }
        $actor = $this->find('u.id', (int) $_SESSION['actor_id']);
        if (!$actor || !isset($_SESSION['auth_version']) || (int) $_SESSION['auth_version'] !== (int) $actor['auth_version']) {
            Session::invalidate();
            return null;
        }
        unset($actor['password_hash']);
        foreach (['id', 'aktif', 'auth_version'] as $key) { $actor[$key] = (int) $actor[$key]; }
        return $actor;
    }

    public function login(mixed $email, mixed $password): void
    {
        $email = is_string($email) ? strtolower(trim($email)) : '';
        $limits = new RateLimiter($this->db);
        $limits->hit(RateLimiter::requestKey('login-ip'), 40, 900);
        $limits->hit(RateLimiter::requestKey('login-identity', mb_substr($email, 0, 160)), 10, 900);
        $password = is_string($password) && strlen($password) <= 72 && !str_contains($password, "\0") ? $password : '';
        if (strlen($email) > 160 || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            throw new HttpError(422, 'INPUT_TIDAK_VALID', 'Periksa email dan kata sandi.', [
                'email' => 'Masukkan email yang valid dan kata sandi akun.',
            ]);
        }
        $actor = $this->find('u.email', $email);
        $valid = password_verify($password, $actor['password_hash'] ?? self::DUMMY_HASH);
        if (!$valid || !$actor) {
            throw new HttpError(422, 'INPUT_TIDAK_VALID', 'Email atau kata sandi salah.', [
                'password' => 'Email atau kata sandi salah.',
            ]);
        }
        Session::login((int) $actor['id'], (int) $actor['auth_version']);
    }

    public static function requireRole(?array $actor, array $roles = []): array
    {
        if ($actor === null) {
            throw new HttpError(401, 'PERLU_LOGIN', 'Masuk untuk melanjutkan.');
        }
        if ($roles !== [] && !in_array($actor['peran'], $roles, true)) {
            throw new HttpError(403, 'AKSES_DITOLAK', 'Peran Anda tidak memiliki akses ke halaman ini.');
        }
        return $actor;
    }

    private function find(string $column, int|string $value): array|false
    {
        // Nama kolom hanya diberikan oleh current() atau login().
        $statement = $this->db->prepare(
            "SELECT u.id, u.nama, u.email, u.nim, u.aktif, u.auth_version, u.password_hash, p.kode AS peran
             FROM pengguna u JOIN peran p ON p.id = u.peran_id WHERE $column = ? AND u.aktif = 1"
        );
        $statement->execute([$value]);
        return $statement->fetch();
    }
}
