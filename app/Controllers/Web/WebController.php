<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\AttachmentFile;
use App\Core\HttpError;
use App\Core\Input;
use App\Core\Response;
use App\Middleware\Auth;
use App\Middleware\Session;
use App\Models\AttachmentModel;
use App\Services\HonorService;
use App\Services\ModulService;
use App\Services\PengajuanService;
use App\Services\SesiService;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

final class WebController
{
    private const STUDENT = 'MAHASISWA';
    private const LECTURER = 'DOSEN';
    private const ADMIN = 'ADMIN_MASTER';
    private const SERVICES = [self::STUDENT, self::LECTURER, self::ADMIN];
    private readonly PengajuanService $applications;
    private readonly SesiService $sessions;
    private readonly ModulService $modules;
    private readonly HonorService $honors;
    private readonly AttachmentModel $attachments;

    public function __construct(private readonly PDO $db, private readonly Auth $auth, private readonly ?array $actor)
    {
        $this->applications = new PengajuanService($db);
        $this->sessions = new SesiService($db);
        $this->modules = new ModulService($db);
        $this->honors = new HonorService($db);
        $this->attachments = new AttachmentModel($db);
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
        $this->show('catalog', 'Katalog Modul', ['modules' => $this->modules->listing()]);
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
            'applications' => in_array($role, [self::STUDENT, self::ADMIN], true) ? $this->applications->listing($actor) : [],
            'sessions' => in_array($role, self::SERVICES, true) ? $this->sessions->listing($actor) : [],
            'modules' => in_array($role,[self::ADMIN,self::LECTURER],true) ? $this->modules->listing(false,$actor) : [],
            'honors' => in_array($role,[self::ADMIN,self::LECTURER],true) ? $this->honors->listing($actor) : [],
        ]);
    }

    public function applications(): void
    {
        $actor = $this->access([self::STUDENT, self::ADMIN]);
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
        $mentors = $actor['peran'] === self::ADMIN ? $this->sessions->mentors() : [];
        $this->show('application', 'Detail Pengajuan', compact('application', 'mentors'));
    }

    public function transitionApplication(string $rawId): void
    {
        $actor = $this->access([self::STUDENT, self::ADMIN]);
        $id = Input::id($rawId);
        $path = '/pengajuan/' . $id;
        $this->submit($path, function (array $data) use ($actor, $id): array {
            $action = $data['aksi'] ?? '';
            if ($actor['peran'] === self::STUDENT && $action !== 'BATALKAN') {
                throw new HttpError(403, 'AKSES_DITOLAK', 'Aksi ini hanya untuk Admin Master.');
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
        $this->show('sessions', $actor['peran'] === self::ADMIN ? 'Sesi' : 'Sesi Saya', ['sessions' => $this->sessions->listing($actor)]);
    }

    public function session(string $rawId): void
    {
        $actor = $this->access(self::SERVICES);
        $this->show('session', 'Detail Sesi', ['session' => $this->sessions->detail($actor, Input::id($rawId))]);
    }

    public function transitionSession(string $rawId): void
    {
        $actor = $this->access([self::LECTURER, self::ADMIN]);
        $id = Input::id($rawId);
        $path = '/sesi/' . $id;
        $this->submit($path, fn(array $data): array => $this->sessions->transition($actor, $id, $data),
            $path, 'Status sesi diperbarui.');
    }

    public function modules(): void
    {
        $actor=$this->access([self::ADMIN,self::LECTURER]);
        $this->show('modules', 'Modul dan Stok', ['modules' => $this->modules->listing(false,$actor), 'courses'=>(new \App\Services\CatalogService($this->db))->courses(false)]);
    }

    public function module(string $rawId): void
    {
        $actor=$this->access([self::ADMIN,self::LECTURER]);
        $module = $this->modules->detail(Input::id($rawId),$actor);
        $courses=(new \App\Services\CatalogService($this->db))->courses(false);
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $stockRef = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
        $hasPdf = $this->attachments->find(AttachmentModel::MODULE, $module['id']) !== null;
        $this->show('module', 'Detail Modul', compact('module', 'stockRef', 'courses', 'hasPdf'));
    }

    public function downloadModulePdf(string $rawId): void
    {
        $actor = $this->access([self::ADMIN, self::LECTURER]);
        $id = Input::id($rawId);
        $this->modules->detail($id, $actor);
        AttachmentFile::download($this->attachments->find(AttachmentModel::MODULE, $id), 'modul-' . $id, Input::query('lihat', 1) === '1');
    }

    public function createModule(): void
    {
        $actor = $this->access([self::ADMIN,self::LECTURER]);
        $this->submit('/modul', fn(array $data): array => $this->modules->create($actor, $data, AttachmentFile::fromRequest('pdf_modul')),
            static fn(array $result): string => '/modul/' . $result['id'], 'Modul berhasil ditambahkan.');
    }

    public function updateModule(string $rawId): void
    {
        $actor = $this->access([self::ADMIN,self::LECTURER]);
        $id = Input::id($rawId);
        $path = '/modul/' . $id;
        $this->submit($path, fn(array $data): array => $this->modules->update($actor, $id, $data, AttachmentFile::fromRequest('pdf_modul')),
            $path, 'Data modul diperbarui.');
    }

    public function deleteModule(string $rawId): void
    {
        $actor = $this->access([self::ADMIN,self::LECTURER]);
        $id = Input::id($rawId);
        $this->submit('/modul/' . $id, fn() => $this->modules->delete($actor, $id), '/modul', 'Modul berhasil dihapus.');
    }

    public function receiveStock(string $rawId): void
    {
        $actor = $this->access([self::ADMIN,self::LECTURER]);
        $id = Input::id($rawId);
        $path = '/modul/' . $id;
        $this->submit($path, fn(array $data): array => $this->modules->receive($actor, $id, $data),
            $path, 'Penerimaan stok dicatat.');
    }

    public function honors(): void
    {
        $actor = $this->access([self::ADMIN,self::LECTURER]);
        $status = Input::query('status', 20);
        $filters=['dosen_id'=>Input::query('dosen_id',10),'dari'=>Input::query('dari',10),'sampai'=>Input::query('sampai',10)];
        $honors = $this->honors->listing($actor, $status ?: null,$filters);
        $honorProofIds = $this->attachments->existingIds(AttachmentModel::HONOR, array_column($honors, 'id'));
        $teachers=$actor['peran']===self::ADMIN ? $this->sessions->mentors() : [];
        $this->show('honors', 'Rekap Honor', compact('honors', 'status','filters','teachers','honorProofIds'));
    }

    public function honor(string $rawId): void
    {
        $actor = $this->access([self::ADMIN,self::LECTURER]);
        $id = Input::id($rawId);
        $honor = $this->honors->detail($actor, $id);
        $hasProof = $this->attachments->find(AttachmentModel::HONOR, $id) !== null;
        $this->show('honor', 'Detail Honor', compact('honor', 'hasProof'));
    }

    public function downloadHonorProof(string $rawId): void
    {
        $actor = $this->access([self::ADMIN, self::LECTURER]);
        $id = Input::id($rawId);
        $this->honors->detail($actor, $id);
        AttachmentFile::download($this->attachments->find(AttachmentModel::HONOR, $id), 'bukti-honor-' . $id, Input::query('lihat', 1) === '1');
    }

    public function payHonor(string $rawId): void
    {
        $actor = $this->access([self::ADMIN]);
        $id = Input::id($rawId);
        $path = '/honor/' . $id;
        $this->submit($path,
            fn(array $data): array => $this->honors->pay($actor, $id, $data, AttachmentFile::fromRequest('bukti_transaksi', true)),
            $path, 'Pembayaran honor dicatat.');
    }

    public function uploadHonorProof(string $rawId): void
    {
        $actor = $this->access([self::ADMIN]);
        $id = Input::id($rawId);
        $path = '/honor/' . $id;
        $this->submit($path,
            fn() => $this->honors->uploadProof($actor, $id, AttachmentFile::fromRequest('bukti_transaksi', true, true)),
            $path, 'Bukti transaksi disimpan.');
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
            $oldKeys=['email','nama','nim','jenis_layanan','topik','catatan','modul_id','jumlah_modul','aksi','alasan','mentor_id','jadwal_mulai','durasi_rencana_menit','konfirmasi_serah','durasi_aktual_menit','catatan_sesi','faktor_kesulitan','kode','judul','aktif','mata_kuliah_id','deskripsi','jumlah','ref_masuk','catatan_pembayaran'];
            $_SESSION['old'] = array_filter(array_intersect_key($data,array_flip($oldKeys)), 'is_scalar');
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
