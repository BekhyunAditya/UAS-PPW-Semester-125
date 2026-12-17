<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpError;
use App\Middleware\Auth;
use PDO;
use PDOException;
use Throwable;

final class AccountService
{
    private const ROLES = ['MAHASISWA' => 1, 'DOSEN' => 2, 'ADMIN_MASTER' => 3];
    private const SAFE_SELECT = 'u.id, u.nama, u.email, u.nim, u.aktif, u.auth_version, p.kode AS peran';
    private readonly AuditService $auditLog;

    public function __construct(private readonly PDO $db)
    {
        $this->auditLog = new AuditService($db);
    }

    public static function validateIdentity(array $input, bool $requireNim): array
    {
        $name = $input['nama'] ?? null;
        if (!is_string($name) || !mb_check_encoding($name, 'UTF-8') || ($name = trim($name)) === '' || mb_strlen($name) > 100 || preg_match('/[<>\x00-\x1F\x7F]/u', $name)) {
            self::invalid('nama', 'Isi nama lengkap, maksimal 100 karakter, tanpa markup.');
        }
        $email = $input['email'] ?? null;
        if (!is_string($email) || strlen($email = strtolower(trim($email))) > 160 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            self::invalid('email', 'Masukkan alamat email yang valid, maksimal 160 karakter.');
        }
        $nim = $requireNim ? ($input['nim'] ?? null) : null;
        // No official institution-specific NIM format was supplied: preserve a 5–32 digit string.
        if ($requireNim && (!is_string($nim) || !preg_match('/^[0-9]{5,32}$/D', $nim))) {
            self::invalid('nim', 'NIM harus berupa 5–32 digit angka. Angka nol di awal tetap disimpan.');
        }
        return ['nama' => $name, 'email' => $email, 'nim' => $nim];
    }

    public static function hashNewPassword(array $input): string
    {
        $password = $input['password'] ?? null;
        $confirmation = $input['password_confirmation'] ?? null;
        if (!is_string($password) || !mb_check_encoding($password, 'UTF-8') || mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
            self::invalid('password', 'Gunakan minimal 8 karakter dan maksimal 72 byte, tanpa karakter NUL.');
        }
        if (!is_string($confirmation) || !hash_equals($password, $confirmation)) {
            self::invalid('password_confirmation', 'Konfirmasi kata sandi harus sama.');
        }
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public function register(array $input): array
    {
        (new RateLimiter($this->db))->hit(RateLimiter::requestKey('register'), 10, 3600);
        $identity = self::validateIdentity($input, true);
        $hash = self::hashNewPassword($input);
        return $this->unique(function () use ($identity, $hash): array {
            return $this->transaction(function () use ($identity, $hash): array {
                $statement = $this->db->prepare('INSERT INTO pengguna (peran_id, nama, email, nim, password_hash, aktif, auth_version) VALUES (1, ?, ?, ?, ?, 1, 1)');
                $statement->execute([$identity['nama'], $identity['email'], $identity['nim'], $hash]);
                $id = (int) $this->db->lastInsertId();
                $this->auditLog->record(null, 'REGISTRASI_MAHASISWA', 'pengguna', $id);
                return $this->find($id);
            });
        });
    }

    public function profile(array $actor): array
    {
        return $this->activeActor($actor);
    }

    public function updateProfile(array $actor, array $input): array
    {
        $identity = self::validateIdentity($input, false);
        return $this->unique(fn() => $this->transaction(function () use ($actor, $identity): array {
            $current = $this->activeActor($actor, true);
            $this->db->prepare('UPDATE pengguna SET nama=?, email=? WHERE id=?')->execute([$identity['nama'], $identity['email'], $current['id']]);
            $this->auditLog->record($current, 'PROFIL_DIUBAH', 'pengguna', $current['id'], ['changed_fields' => ['nama', 'email']]);
            return $this->find($current['id']);
        }));
    }

    public function changePassword(array $actor, array $input): void
    {
        $hash = self::hashNewPassword($input);
        $this->transaction(function () use ($actor, $input, $hash): void {
            $current = $this->activeActor($actor, true);
            $statement = $this->db->prepare('SELECT password_hash FROM pengguna WHERE id=?');
            $statement->execute([$current['id']]);
            $old = $input['old_password'] ?? null;
            if (!is_string($old) || strlen($old) > 72 || str_contains($old, "\0") || !password_verify($old, $statement->fetchColumn())) {
                self::invalid('old_password', 'Kata sandi lama tidak sesuai.');
            }
            $this->db->prepare('UPDATE pengguna SET password_hash=?, auth_version=auth_version+1 WHERE id=?')->execute([$hash, $current['id']]);
            $this->db->prepare('UPDATE password_reset SET digunakan_pada=UTC_TIMESTAMP() WHERE pengguna_id=? AND digunakan_pada IS NULL')->execute([$current['id']]);
            $this->auditLog->record($current, 'KATA_SANDI_DIUBAH', 'pengguna', $current['id']);
        });
    }

    public function listing(array $actor, array $filters = []): array
    {
        $this->admin($actor);
        $where = []; $values = [];
        $query = $filters['q'] ?? '';
        if (is_string($query) && $query !== '') {
            $where[] = '(u.nama LIKE ? OR u.email LIKE ? OR u.nim LIKE ?)';
            $needle = '%' . mb_substr($query, 0, 120) . '%';
            array_push($values, $needle, $needle, $needle);
        }
        if (isset(self::ROLES[$filters['peran'] ?? ''])) { $where[] = 'p.kode=?'; $values[] = $filters['peran']; }
        if (isset($filters['aktif']) && in_array($filters['aktif'], ['0', '1', 0, 1], true)) { $where[] = 'u.aktif=?'; $values[] = (int) $filters['aktif']; }
        $statement = $this->db->prepare('SELECT ' . self::SAFE_SELECT . ' FROM pengguna u JOIN peran p ON p.id=u.peran_id' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY u.id DESC LIMIT 500');
        $statement->execute($values);
        return array_map(self::present(...), $statement->fetchAll());
    }

    public function detail(array $actor, int $id): array
    {
        $this->admin($actor);
        return $this->find($id);
    }

    public function create(array $actor, array $input): array
    {
        $this->admin($actor);
        $role = self::roleInput($input);
        $identity = self::validateIdentity($input, $role === 'MAHASISWA');
        $hash = self::hashNewPassword($input);
        return $this->unique(fn() => $this->transaction(function () use ($actor, $role, $identity, $hash): array {
            $current = $this->lockAdminSet($actor);
            $statement = $this->db->prepare('INSERT INTO pengguna (peran_id,nama,email,nim,password_hash,aktif,auth_version) VALUES (?,?,?,?,?,1,1)');
            $statement->execute([self::ROLES[$role], $identity['nama'], $identity['email'], $identity['nim'], $hash]);
            $id = (int) $this->db->lastInsertId();
            $this->auditLog->record($current, 'AKUN_DIBUAT', 'pengguna', $id, ['peran' => $role]);
            return $this->find($id);
        }));
    }

    public function update(array $actor, int $id, array $input): array
    {
        $this->admin($actor);
        $role = self::roleInput($input);
        $active = $input['aktif'] ?? null;
        if (!in_array($active, ['0', '1', 0, 1], true)) { self::invalid('aktif', 'Pilih status akun yang valid.'); }
        return $this->unique(fn() => $this->transaction(function () use ($actor, $id, $role, $input, $active): array {
            $current = $this->lockAdminSet($actor);
            $target = $this->find($id, true);
            $legacyMissingNim = $target['peran'] === 'MAHASISWA' && $target['nim'] === null && ($input['nim'] ?? '') === '';
            $identity = self::validateIdentity($input, $role === 'MAHASISWA' && !$legacyMissingNim);
            if ($target['peran'] === 'ADMIN_MASTER' && $target['aktif'] === 1 && ($role !== 'ADMIN_MASTER' || (int) $active !== 1)) {
                $count = (int) $this->db->query('SELECT COUNT(*) FROM pengguna WHERE peran_id=3 AND aktif=1')->fetchColumn();
                if ($count <= 1) { throw new HttpError(409, 'KONFLIK_STATUS', 'Admin Master aktif terakhir tidak dapat dinonaktifkan atau diturunkan perannya.'); }
            }
            $revoke = $target['peran'] !== $role || $target['aktif'] !== (int) $active;
            $statement = $this->db->prepare('UPDATE pengguna SET peran_id=?, nama=?, email=?, nim=?, aktif=?, auth_version=auth_version+? WHERE id=?');
            $statement->execute([self::ROLES[$role], $identity['nama'], $identity['email'], $identity['nim'], (int) $active, $revoke ? 1 : 0, $id]);
            // A reset issued for an earlier role/activation state must not survive an administrative change.
            if ($revoke) { $this->db->prepare('UPDATE password_reset SET digunakan_pada=UTC_TIMESTAMP() WHERE pengguna_id=? AND digunakan_pada IS NULL')->execute([$id]); }
            $this->auditLog->record($current, 'AKUN_DIUBAH', 'pengguna', $id, ['previous_role' => $target['peran'], 'peran' => $role, 'aktif' => (int) $active, 'changed_fields' => ['nama', 'email', 'nim', 'peran', 'aktif']]);
            return $this->find($id);
        }));
    }

    public function issueReset(array $actor, int $id, array $input): array
    {
        $this->admin($actor);
        if (($input['verified_owner'] ?? null) !== '1') { self::invalid('verified_owner', 'Verifikasi identitas pemilik sebelum membuat tautan pemulihan.'); }
        return $this->transaction(function () use ($actor, $id): array {
            $current = $this->lockAdminSet($actor);
            $target = $this->find($id, true);
            if ($target['aktif'] !== 1) { throw new HttpError(409, 'KONFLIK_STATUS', 'Aktifkan akun sebelum membuat tautan pemulihan.'); }
            $token = bin2hex(random_bytes(32));
            $expires = gmdate('Y-m-d H:i:s', time() + 1800);
            $this->db->prepare('UPDATE password_reset SET digunakan_pada=UTC_TIMESTAMP() WHERE pengguna_id=? AND digunakan_pada IS NULL')->execute([$id]);
            $this->db->prepare('INSERT INTO password_reset (pengguna_id, token_hash, kedaluwarsa_pada, dibuat_oleh_id, dibuat_pada) VALUES (?, ?, ?, ?, UTC_TIMESTAMP())')->execute([$id, hash('sha256', $token), $expires, $current['id']]);
            $this->db->prepare('UPDATE pengguna SET auth_version=auth_version+1 WHERE id=?')->execute([$id]);
            $this->auditLog->record($current, 'RESET_DITERBITKAN', 'pengguna', $id, ['expires_at' => $expires]);
            return ['token' => $token, 'expires_at' => $expires];
        });
    }

    public function resetPassword(array $input): void
    {
        (new RateLimiter($this->db))->hit(RateLimiter::requestKey('reset-password'), 15, 900);
        $token = $input['token'] ?? null;
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) { self::invalid('token', 'Tautan pemulihan tidak valid atau sudah kedaluwarsa.'); }
        $hash = self::hashNewPassword($input);
        $this->transaction(function () use ($token, $hash): void {
            // Match the account first, then lock account before token, matching reset issuance lock order.
            $lookup = $this->db->prepare('SELECT pengguna_id FROM password_reset WHERE token_hash=?');
            $lookup->execute([hash('sha256', $token)]);
            $id = $lookup->fetchColumn();
            if ($id === false) { self::invalid('token', 'Tautan pemulihan tidak valid atau sudah kedaluwarsa.'); }
            $target = $this->find((int) $id, true);
            $statement = $this->db->prepare('SELECT id FROM password_reset WHERE token_hash=? AND digunakan_pada IS NULL AND kedaluwarsa_pada>UTC_TIMESTAMP() FOR UPDATE');
            $statement->execute([hash('sha256', $token)]);
            if ($target['aktif'] !== 1 || !$statement->fetchColumn()) { self::invalid('token', 'Tautan pemulihan tidak valid atau sudah kedaluwarsa.'); }
            $this->db->prepare('UPDATE pengguna SET password_hash=?, auth_version=auth_version+1 WHERE id=?')->execute([$hash, $target['id']]);
            $this->db->prepare('UPDATE password_reset SET digunakan_pada=UTC_TIMESTAMP() WHERE pengguna_id=? AND digunakan_pada IS NULL')->execute([$target['id']]);
            $this->auditLog->record($target, 'RESET_DIGUNAKAN', 'pengguna', $target['id']);
        });
    }

    public function audit(array $actor, array $filters = []): array
    {
        $this->admin($actor);
        $statement = $this->db->query('SELECT a.id,a.aktor_id,u.nama AS aktor_nama,a.aksi,a.objek,a.objek_id,a.detail,a.dibuat_pada FROM audit_log a LEFT JOIN pengguna u ON u.id=a.aktor_id ORDER BY a.id DESC LIMIT 250');
        return $statement->fetchAll();
    }

    private function activeActor(array $actor, bool $lock = false): array
    {
        Auth::requireRole($actor);
        $current = $this->find((int) $actor['id'], $lock);
        if ($current['aktif'] !== 1 || $current['peran'] !== ($actor['peran'] ?? '') || (isset($actor['auth_version']) && $current['auth_version'] !== (int) $actor['auth_version'])) {
            throw new HttpError(401, 'PERLU_LOGIN', 'Sesi telah berakhir. Masuk kembali untuk melanjutkan.');
        }
        return $current;
    }

    private function admin(array $actor): array
    {
        Auth::requireRole($actor, ['ADMIN_MASTER']);
        return $this->activeActor($actor);
    }

    private function lockAdminSet(array $actor): array
    {
        // The stable role row serializes create/update/reset operations, including two simultaneous demotions.
        $this->db->query('SELECT id FROM peran WHERE id=3 FOR UPDATE')->fetchAll();
        $this->db->query('SELECT id FROM pengguna WHERE peran_id=3 AND aktif=1 ORDER BY id FOR UPDATE')->fetchAll();
        $current = $this->activeActor($actor, true);
        Auth::requireRole($current, ['ADMIN_MASTER']);
        return $current;
    }

    private function find(int $id, bool $lock = false): array
    {
        $statement = $this->db->prepare('SELECT ' . self::SAFE_SELECT . ' FROM pengguna u JOIN peran p ON p.id=u.peran_id WHERE u.id=?' . ($lock ? ' FOR UPDATE' : ''));
        $statement->execute([$id]);
        $row = $statement->fetch();
        if (!$row) { throw new HttpError(404, 'DATA_TIDAK_DITEMUKAN', 'Akun tidak ditemukan.'); }
        return self::present($row);
    }

    private static function present(array $row): array
    {
        foreach (['id', 'aktif', 'auth_version'] as $key) { $row[$key] = (int) $row[$key]; }
        return $row;
    }

    private static function roleInput(array $input): string
    {
        $role = $input['peran'] ?? null;
        if (!is_string($role) || !isset(self::ROLES[$role])) { self::invalid('peran', 'Pilih salah satu dari tiga peran yang tersedia.'); }
        return $role;
    }

    private static function invalid(string $field, string $message): never
    {
        throw new HttpError(422, 'INPUT_TIDAK_VALID', 'Periksa isian.', [$field => $message]);
    }

    private function unique(callable $action): mixed
    {
        try { return $action(); } catch (PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) === 1062) { throw new HttpError(409, 'KONFLIK_STATUS', 'Email atau NIM sudah digunakan. Periksa identitas akun.'); }
            throw $error;
        }
    }

    private function transaction(callable $action): mixed
    {
        for ($attempt = 0; ; $attempt++) {
            $this->db->beginTransaction();
            try {
                $result = $action();
                $this->db->commit();
                return $result;
            } catch (Throwable $error) {
                if ($this->db->inTransaction()) { $this->db->rollBack(); }
                if ($error instanceof PDOException && in_array((int) ($error->errorInfo[1] ?? 0), [1205,1213], true)) {
                    if ($attempt === 0) { continue; }
                    throw new HttpError(409, 'KONFLIK_STATUS', 'Data sedang diproses. Muat ulang dan coba kembali.');
                }
                throw $error;
            }
        }
    }
}
