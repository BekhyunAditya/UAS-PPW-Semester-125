<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\HttpError;
use App\Core\Input;
use App\Core\Response;
use App\Middleware\Auth;
use App\Middleware\Session;
use App\Models\AttachmentModel;
use App\Services\AccountService;
use PDO;

final class AccountController
{
    private readonly AccountService $accounts;
    private readonly AttachmentModel $attachments;

    public function __construct(PDO $db, private readonly ?array $actor)
    {
        $this->accounts = new AccountService($db);
        $this->attachments = new AttachmentModel($db);
    }

    public function registerForm(): void
    {
        if ($this->actor !== null) { Response::redirect('/dashboard', 302); return; }
        $this->show('register', 'Daftar Mahasiswa');
    }

    public function register(): void
    {
        if ($this->actor !== null) { Response::redirect('/dashboard'); return; }
        $this->submit('/daftar', fn(array $data) => $this->accounts->register($data), '/masuk', 'Akun mahasiswa berhasil dibuat. Silakan masuk.');
    }

    public function profile(): void
    {
        $actor = Auth::requireRole($this->actor);
        $this->show('profile', 'Profil Saya', ['profile' => $this->accounts->profile($actor)]);
    }

    public function updateProfile(): void
    {
        $actor = Auth::requireRole($this->actor);
        $this->submit('/profil', fn(array $data) => $this->accounts->updateProfile($actor, $data), '/profil', 'Informasi profil diperbarui.');
    }

    public function changePassword(): void
    {
        $actor = Auth::requireRole($this->actor);
        $this->submit('/profil', function (array $data) use ($actor): void {
            $this->accounts->changePassword($actor, $data);
            Session::invalidate();
        }, '/masuk', 'Kata sandi diperbarui dan semua sesi lama diakhiri. Silakan masuk kembali.');
    }

    public function users(): void
    {
        $actor = Auth::requireRole($this->actor, ['ADMIN_MASTER']);
        $filters = ['q' => Input::query('q') ?? '', 'peran' => Input::query('peran', 20) ?? '', 'aktif' => Input::query('aktif', 1) ?? ''];
        $this->show('users', 'Manajemen Pengguna', ['users' => $this->accounts->listing($actor, $filters), 'filters' => $filters]);
    }

    public function user(string $rawId): void
    {
        $actor = Auth::requireRole($this->actor, ['ADMIN_MASTER']);
        $this->show('user', 'Detail Pengguna', ['user' => $this->accounts->detail($actor, Input::id($rawId))]);
    }

    public function createUser(): void
    {
        $actor = Auth::requireRole($this->actor, ['ADMIN_MASTER']);
        $this->submit('/pengguna', fn(array $data) => $this->accounts->create($actor, $data), fn(array $user) => '/pengguna/' . $user['id'], 'Akun berhasil dibuat. Serahkan kredensial awal langsung kepada pemilik terverifikasi.');
    }

    public function updateUser(string $rawId): void
    {
        $actor = Auth::requireRole($this->actor, ['ADMIN_MASTER']);
        $id = Input::id($rawId);
        $this->submit('/pengguna/' . $id, fn(array $data) => $this->accounts->update($actor, $id, $data), '/pengguna/' . $id, 'Akun diperbarui. Perubahan peran atau status mengakhiri sesi lama.');
    }

    public function issueReset(string $rawId): void
    {
        $actor = Auth::requireRole($this->actor, ['ADMIN_MASTER']);
        Session::verify($_POST['_csrf'] ?? null);
        $id = Input::id($rawId);
        $user = $this->accounts->detail($actor, $id);
        try {
            $handoff = $this->accounts->issueReset($actor, $id, $_POST);
        } catch (HttpError $error) {
            if (!in_array($error->status, [409, 422], true)) { throw $error; }
            $_SESSION['errors'] = $error->fields;
            $_SESSION['flash'] = ['type' => 'error', 'message' => $error->getMessage()];
            Response::redirect('/pengguna/' . $id);
            return;
        }
        // Deliberately render once, without storing this bearer token in session flash/old/audit.
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        $this->show('user', 'Tautan Pemulihan Akun', ['user' => $user, 'resetHandoff' => $handoff]);
    }

    public function resetForm(): void
    {
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        $token = Input::query('token', 128) ?? '';
        $this->show('reset-password', 'Atur Ulang Kata Sandi', ['resetToken' => $token]);
    }

    public function resetPassword(): void
    {
        Session::verify($_POST['_csrf'] ?? null);
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        try {
            $this->accounts->resetPassword($_POST);
        } catch (HttpError $error) {
            if (!in_array($error->status, [409, 422], true)) { throw $error; }
            $_SESSION['errors'] = $error->fields;
            $_SESSION['flash'] = ['type' => 'error', 'message' => $error->getMessage()];
            $token = is_string($_POST['token'] ?? null) ? $_POST['token'] : '';
            $this->show('reset-password', 'Atur Ulang Kata Sandi', ['resetToken' => $token]);
            return;
        }
        Session::invalidate();
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Kata sandi berhasil diatur ulang. Silakan masuk dengan kata sandi baru.'];
        Response::redirect('/masuk');
    }

    public function audit(): void
    {
        $actor = Auth::requireRole($this->actor, ['ADMIN_MASTER']);
        $entries = $this->accounts->audit($actor);
        $honorIds = array_column(array_filter($entries, static fn(array $entry): bool =>
            $entry['objek'] === 'honor'), 'objek_id');
        $honorProofIds = $this->attachments->existingIds(AttachmentModel::HONOR, $honorIds);
        $this->show('audit', 'Audit Log', compact('entries', 'honorProofIds'));
    }

    private function show(string $view, string $title, array $data = []): void
    {
        Response::view($view, $title, $data, $this->actor);
    }

    private function submit(string $returnTo, callable $operation, string|callable $successTo, string $message): void
    {
        Session::verify($_POST['_csrf'] ?? null);
        try { $result = $operation($_POST); } catch (HttpError $error) {
            if (!in_array($error->status, [409, 422], true)) { throw $error; }
            // Explicit allowlist: never preserve any password, confirmation, token, or arbitrary submitted key.
            $_SESSION['old'] = array_filter(array_intersect_key($_POST, array_flip(['nama', 'email', 'nim', 'peran', 'aktif'])), 'is_scalar');
            $_SESSION['errors'] = $error->fields;
            $_SESSION['flash'] = ['type' => 'error', 'message' => $error->getMessage()];
            Response::redirect($returnTo);
            return;
        }
        $_SESSION['flash'] = ['type' => 'success', 'message' => $message];
        Response::redirect(is_string($successTo) ? $successTo : $successTo($result));
    }
}
