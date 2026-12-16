<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\HttpError;
use App\Core\Input;
use App\Core\Response;
use App\Middleware\Auth;
use App\Middleware\Session;
use App\Services\HonorService;
use App\Services\ModulService;
use App\Services\PdfAttachmentService;
use App\Services\PengajuanService;
use App\Services\SesiService;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

final class WebController
{
    private const STUDENT = 'MAHASISWA';
    private const MENTOR = 'MENTOR';
    private const OPS = 'ADMIN_OPERASIONAL';
    private const FINANCE = 'ADMIN_KEUANGAN';
    private const SERVICES = [self::STUDENT, self::MENTOR, self::OPS];
    private readonly PengajuanService $applications;
    private readonly SesiService $sessions;
    private readonly ModulService $modules;
    private readonly HonorService $honors;
    private readonly PdfAttachmentService $pdf;

    public function __construct(PDO $db, private readonly Auth $auth, private readonly ?array $actor)
    {
        $this->applications = new PengajuanService($db);
        $this->sessions = new SesiService($db);
        $this->modules = new ModulService($db);
        $this->honors = new HonorService($db);
        $this->pdf = new PdfAttachmentService($db);
    }

    public function home(): void
    {
        $this->show('home', 'Beranda', ['modules' => array_slice($this->modules->listing(), 0, 3)]);
    }

    public function hub(): void
    {
        $this->show('hub', 'Mentoring Hub');
    }

    public function catalog(): void
    {
        $canDownload = in_array($this->actor['peran'] ?? null, self::SERVICES, true);
        $this->show('catalog', 'Katalog Modul', [
            'modules' => $this->modules->listing(),
            'modulePdfIds' => $canDownload ? $this->pdf->moduleIds() : [],
        ]);
    }

    public function help(): void
    {
        $this->show('help', 'Bantuan Pengguna');
    }

    public function loginForm(): void
    {
        if ($this->actor !== null) {
            Response::redirect('/dashboard', 302);
            return;
        }
        $this->show('login', 'Masuk');
    }

    public function login(): void
    {
        $this->submit('/masuk', fn(array $data) => $this->auth->login($data['email'] ?? null, $data['password'] ?? null),
            '/dashboard', 'Selamat datang di Academic Care.');
    }

    public function logout(): void
    {
        $this->access();
        Session::verify($_POST['_csrf'] ?? null);
        Session::logout();
        Response::redirect('/masuk');
    }

    public function dashboard(): void
    {
        $actor = $this->access();
        $role = $actor['peran'];
        $this->show('dashboard', 'Dasbor', [
            'applications' => in_array($role, [self::STUDENT, self::OPS], true) ? $this->applications->listing($actor) : [],
            'sessions' => in_array($role, self::SERVICES, true) ? $this->sessions->listing($actor) : [],
            'modules' => $role === self::OPS ? $this->modules->listing(false) : [],
            'honors' => $role === self::FINANCE ? $this->honors->listing($actor) : [],
        ]);
    }

    public function applications(): void
    {
        $actor = $this->access([self::STUDENT, self::OPS]);
        $status = Input::query('status', 16);
        $search = Input::query('q');
        $applications = $this->applications->listing($actor, $status ?: null, $search ?: null);
        $this->show('applications', $actor['peran'] === self::STUDENT ? 'Pengajuan Saya' : 'Pengajuan', compact('applications', 'status', 'search'));
    }

    public function applicationForm(): void
    {
        $this->access([self::STUDENT]);
        $type = Input::query('jenis', 20);
        $defaultType = in_array($type, ['KONSULTASI', 'TUTORING', 'PAKET_MODUL'], true) ? $type : '';
        $module = Input::query('modul_id', 10) ?? Input::query('modul', 10);
        $defaultModule = $module !== null && ctype_digit($module) ? (int) $module : null;
        $modules = $this->modules->listing();
        $this->show('application-form', 'Buat Pengajuan', compact('modules', 'defaultType', 'defaultModule'));
    }

    public function createApplication(): void
    {
        $actor = $this->access([self::STUDENT]);
        $this->submit('/pengajuan/buat', fn(array $data): array => $this->applications->create($actor, $data),
            static fn(array $result): string => '/pengajuan/' . $result['id'], 'Pengajuan berhasil dikirim.');
    }

    public function application(string $rawId): void
    {
        $actor = $this->access(self::SERVICES);
        $application = $this->applications->detail($actor, Input::id($rawId));
        $mentors = $actor['peran'] === self::OPS ? $this->sessions->mentors() : [];
        $this->show('application', 'Detail Pengajuan', compact('application', 'mentors'));
    }

    public function transitionApplication(string $rawId): void
    {
        $actor = $this->access([self::STUDENT, self::OPS]);
        $id = Input::id($rawId);
        $path = '/pengajuan/' . $id;
        $this->submit($path, function (array $data) use ($actor, $id): array {
            $action = $data['aksi'] ?? '';
            if ($actor['peran'] === self::STUDENT && $action !== 'BATALKAN') {
                throw new HttpError(403, 'AKSES_DITOLAK', 'Aksi ini hanya untuk Admin Operasional.');
            }
            if ($action === 'JADWALKAN') {
                $data['jadwal_mulai'] = $this->parseLocalSchedule($data['jadwal_mulai'] ?? '');
            }
            if ($action === 'SERAHKAN' && ($data['konfirmasi_serah'] ?? '') !== '1') {
                throw new HttpError(422, 'INPUT_TIDAK_VALID', 'Konfirmasi penyerahan modul diperlukan.', [
                    'konfirmasi_serah' => 'Centang konfirmasi setelah semua unit diserahkan.',
                ]);
            }
            return $this->applications->transition($actor, $id, $data);
        }, $path, 'Status pengajuan diperbarui.');
    }

    public function sessions(): void
    {
        $actor = $this->access(self::SERVICES);
        $this->show('sessions', $actor['peran'] === self::OPS ? 'Sesi' : 'Sesi Saya', ['sessions' => $this->sessions->listing($actor)]);
    }

    public function session(string $rawId): void
    {
        $actor = $this->access(self::SERVICES);
        $this->show('session', 'Detail Sesi', ['session' => $this->sessions->detail($actor, Input::id($rawId))]);
    }

    public function transitionSession(string $rawId): void
    {
        $actor = $this->access([self::MENTOR, self::OPS]);
        $id = Input::id($rawId);
        $path = '/sesi/' . $id;
        $this->submit($path, fn(array $data): array => $this->sessions->transition($actor, $id, $data),
            $path, 'Status sesi diperbarui.');
    }

    public function modules(): void
    {
        $this->access([self::OPS]);
        $this->show('modules', 'Modul dan Stok', ['modules' => $this->modules->listing(false)]);
    }

    public function module(string $rawId): void
    {
        $this->access([self::OPS]);
        $id = Input::id($rawId);
        $module = $this->modules->detail($id);
        $modulePdf = $this->pdf->moduleInfo($id);
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $stockRef = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
        $this->show('module', 'Detail Modul', compact('module', 'stockRef', 'modulePdf'));
    }

    public function uploadModulePdf(string $rawId): void
    {
        $actor = $this->access([self::OPS]);
        $id = Input::id($rawId);
        $path = '/modul/' . $id;
        $this->submit($path, fn() => $this->pdf->saveModule($id, (int) $actor['id'], $_FILES['pdf'] ?? []),
            $path, 'PDF modul sudah disimpan.');
    }

    public function downloadModulePdf(string $rawId): void
    {
        $actor = $this->access(self::SERVICES);
        $attachment = $this->pdf->moduleDownload(Input::id($rawId), $actor['peran'] !== self::OPS);
        Response::pdfAttachment($attachment, 'modul.pdf');
    }

    public function createModule(): void
    {
        $actor = $this->access([self::OPS]);
        $this->submit('/modul', fn(array $data): array => $this->modules->create($actor, $data),
            static fn(array $result): string => '/modul/' . $result['id'], 'Modul berhasil ditambahkan.');
    }

    public function updateModule(string $rawId): void
    {
        $actor = $this->access([self::OPS]);
        $id = Input::id($rawId);
        $path = '/modul/' . $id;
        $this->submit($path, fn(array $data): array => $this->modules->update($actor, $id, $data),
            $path, 'Data modul diperbarui.');
    }

    public function deleteModule(string $rawId): void
    {
        $actor = $this->access([self::OPS]);
        $id = Input::id($rawId);
        $this->submit('/modul/' . $id, fn() => $this->modules->delete($actor, $id), '/modul', 'Modul berhasil dihapus.');
    }

    public function receiveStock(string $rawId): void
    {
        $actor = $this->access([self::OPS]);
        $id = Input::id($rawId);
        $path = '/modul/' . $id;
        $this->submit($path, fn(array $data): array => $this->modules->receive($actor, $id, $data),
            $path, 'Penerimaan stok dicatat.');
    }

    public function honors(): void
    {
        $actor = $this->access([self::FINANCE]);
        $status = Input::query('status', 20);
        $honors = $this->honors->listing($actor, $status ?: null);
        $this->show('honors', 'Honor Mentor', compact('honors', 'status'));
    }

    public function honor(string $rawId): void
    {
        $actor = $this->access([self::FINANCE]);
        $id = Input::id($rawId);
        $honor = $this->honors->detail($actor, $id);
        $receiptPdf = $this->pdf->receiptInfo($id);
        $this->show('honor', 'Detail Honor', compact('honor', 'receiptPdf'));
    }

    public function uploadReceiptPdf(string $rawId): void
    {
        $actor = $this->access([self::FINANCE]);
        $id = Input::id($rawId);
        $path = '/honor/' . $id;
        $this->submit($path, fn() => $this->pdf->saveReceipt($id, (int) $actor['id'], $_FILES['pdf'] ?? []),
            $path, 'PDF bukti pembayaran sudah disimpan.');
    }

    public function downloadReceiptPdf(string $rawId): void
    {
        $this->access([self::FINANCE]);
        Response::pdfAttachment($this->pdf->receiptDownload(Input::id($rawId)), 'bukti-pembayaran.pdf');
    }

    public function payHonor(string $rawId): void
    {
        $actor = $this->access([self::FINANCE]);
        $id = Input::id($rawId);
        $path = '/honor/' . $id;
        $this->submit($path, fn(): array => $this->honors->pay($actor, $id), $path, 'Pencairan simulasi dicatat.');
    }

    private function access(array $roles = []): array
    {
        return Auth::requireRole($this->actor, $roles);
    }

    private function show(string $view, string $title, array $data = []): void
    {
        Response::view($view, $title, $data, $this->actor);
    }

    private function submit(string $returnTo, callable $operation, string|callable $successTo, string $message): void
    {
        Session::verify($_POST['_csrf'] ?? null);
        $data = $_POST;
        unset($data['_csrf']);
        try {
            $result = $operation($data);
        } catch (HttpError $error) {
            if (!in_array($error->status, [409, 422], true)) {
                throw $error;
            }
            unset($data['password']);
            $_SESSION['old'] = array_filter($data, 'is_scalar');
            $_SESSION['errors'] = $error->fields;
            $_SESSION['flash'] = ['type' => 'error', 'message' => $error->getMessage()];
            Response::redirect($returnTo);
            return;
        }
        $_SESSION['flash'] = ['type' => 'success', 'message' => $message];
        Response::redirect(is_string($successTo) ? $successTo : $successTo($result));
    }

    private function parseLocalSchedule(mixed $input): string
    {
        $zone = new DateTimeZone('Asia/Jakarta');
        $date = is_string($input) && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D', $input)
            ? DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $input, $zone)
            : false;
        if (!$date || $date->format('Y-m-d\TH:i') !== $input) {
            throw new HttpError(422, 'INPUT_TIDAK_VALID', 'Periksa isian.', [
                'jadwal_mulai' => 'Masukkan tanggal dan jam mulai dalam WIB.',
            ]);
        }
        return $date->format(DATE_ATOM);
    }
}
