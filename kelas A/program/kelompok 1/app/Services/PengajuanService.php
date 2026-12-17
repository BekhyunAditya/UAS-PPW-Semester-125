<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpError;
use App\Models\ModulModel;
use App\Models\PengajuanModel;
use App\Models\SesiModel;
use App\Validators\DomainInput;
use PDO;

final class PengajuanService extends DomainService
{
    private readonly PengajuanModel $submissions;
    private readonly SesiModel $sessions;
    private readonly ModulModel $modules;

    public function __construct(PDO $db)
    {
        parent::__construct($db);
        $this->submissions = new PengajuanModel($db);
        $this->sessions = new SesiModel($db);
        $this->modules = new ModulModel($db);
    }

    public function create(array $actor, array $input): array
    {
        self::role($actor, self::STUDENT);
        $kind = DomainInput::choice($input, 'jenis_layanan', 'Jenis layanan', ['KONSULTASI', 'TUTORING', 'PAKET_MODUL']);
        $topic = DomainInput::text($input, 'topik', 'Topik', 120);
        $notes = DomainInput::text($input, 'catatan', 'Catatan', 1000, false);
        $moduleId = null;
        $quantity = null;
        if ($kind === 'PAKET_MODUL') {
            $moduleId = DomainInput::integer($input, 'modul_id', 'Modul', 1, 4294967295);
            $quantity = DomainInput::integer($input, 'jumlah_modul', 'Jumlah modul', 1, 65535);
        } else {
            foreach (['modul_id', 'jumlah_modul'] as $key) {
                if (isset($input[$key]) && $input[$key] !== '') {
                    DomainInput::invalid($key, 'Isian modul hanya berlaku untuk paket modul.');
                }
            }
        }

        return $this->transaction(function () use ($actor, $kind, $topic, $notes, $moduleId, $quantity): array {
            $type = $this->submissions->type($kind);
            if ($type === null) {
                DomainInput::invalid('jenis_layanan', 'Jenis layanan sedang tidak tersedia.');
            }
            if ($moduleId !== null) {
                $module = $this->modules->lock($moduleId);
                if ($module === null || (int) $module['aktif'] !== 1 || (int)($module['kategori_aktif'] ?? 1) !== 1) {
                    DomainInput::invalid('modul_id', 'Pilih modul yang masih aktif.');
                }
            }
            $student = (int) $actor['id'];
            $id = $this->submissions->create($student, (int) $type['id'], $moduleId, $quantity, $topic, $notes);
            $this->submissions->event($id, $student, 'BUAT', null, 'DIAJUKAN');
            return ['id' => $id, 'jenis_layanan' => $kind, 'status' => 'DIAJUKAN'];
        });
    }

    public function listing(array $actor, ?string $status = null, ?string $search = null): array
    {
        self::role($actor, self::STUDENT, self::LECTURER, self::ADMIN);
        $student = $actor['peran'] === self::STUDENT ? (int) $actor['id'] : null;
        $mentor = $actor['peran'] === self::LECTURER ? (int) $actor['id'] : null;
        $rows = $this->submissions->listing($student, $mentor, $status, $search);
        return array_map(static function (array $row): array {
            unset($row['catatan_sesi']);
            if ($row['jadwal_mulai'] !== null) {
                $row['jadwal_mulai'] = self::jakartaTime($row['jadwal_mulai']);
            }
            return $row;
        }, $rows);
    }

    public function detail(array $actor, int $id): array
    {
        self::role($actor, self::STUDENT, self::LECTURER, self::ADMIN);
        return $this->transaction(function () use ($actor, $id): array {
            $row = $this->submissions->detail($id) ?? self::missing('Pengajuan');
            $owner = match ($actor['peran']) {
                self::STUDENT => (int) $row['mahasiswa_id'],
                self::LECTURER => $row['mentor_id'] === null ? null : (int) $row['mentor_id'],
                default => (int) $actor['id'],
            };
            if ((int) $actor['id'] !== $owner) {
                self::forbidden('Akses pengajuan ditolak.');
            }
            return $this->present($row, $actor['peran'], $this->submissions->history($id));
        });
    }

    public function transition(array $actor, int $id, array $input): array
    {
        self::role($actor, self::ADMIN, self::STUDENT);
        $action = DomainInput::choice($input, 'aksi', 'Aksi pengajuan', ['JADWALKAN', 'TOLAK', 'RESERVASI', 'SERAHKAN', 'BATALKAN']);
        if ($action !== 'BATALKAN') {
            self::role($actor, self::ADMIN);
        }

        return $this->transaction(function () use ($actor, $id, $input, $action): array {
            $submission = $this->submissions->lock($id) ?? self::missing('Pengajuan');
            if ($actor['peran'] === self::STUDENT && (int) $submission['mahasiswa_id'] !== (int) $actor['id']) {
                self::forbidden('Akses pengajuan ditolak.');
            }

            $actorId = (int) $actor['id'];
            return match ($action) {
                'JADWALKAN' => $this->schedule($id, $actorId, $submission, $input),
                'TOLAK' => $this->reject($id, $actorId, $submission, $input),
                'RESERVASI' => $this->reserve($id, $actorId, $submission),
                'SERAHKAN' => $this->finishReservation($id, $actorId, $submission, true),
                'BATALKAN' => $this->cancel($id, $actor, $submission, $input),
            };
        });
    }

    private function schedule(int $id, int $actor, array $submission, array $input): array
    {
        self::expectStatus($submission['status'], 'DIAJUKAN');
        $type = $this->submissions->typeById((int) $submission['jenis_layanan_id']);
        if (!in_array($type['kode'] ?? null, ['KONSULTASI', 'TUTORING'], true)) {
            self::conflict('Hanya konsultasi dan tutoring yang dapat dijadwalkan.');
        }
        $mentorId = DomainInput::integer($input, 'mentor_id', 'Dosen', 1, 4294967295);
        $start = DomainInput::isoDate($input, 'jadwal_mulai');
        $duration = DomainInput::integer($input, 'durasi_rencana_menit', 'Durasi rencana', 1, 240);
        $end = $start->modify("+$duration minutes");
        if ((int) $end->format('Y') > 9999) {
            DomainInput::invalid('jadwal_mulai', 'Akhir sesi berada di luar rentang yang didukung.');
        }

        $mentor = $this->sessions->lockMentor($mentorId);
        if ($mentor === null || (int) $mentor['aktif'] !== 1 || $mentor['peran'] !== self::LECTURER) {
            DomainInput::invalid('mentor_id', 'Pilih akun dosen yang aktif.');
        }
        $startSql = $start->format('Y-m-d H:i:s');
        if ($startSql <= self::nowSql()) {
            DomainInput::invalid('jadwal_mulai', 'Jadwal harus berada di waktu mendatang.');
        }
        if ($this->sessions->overlaps($mentorId, $startSql, $end->format('Y-m-d H:i:s'))) {
            throw new HttpError(409, 'JADWAL_BENTROK', 'Dosen sudah memiliki sesi pada waktu tersebut.');
        }

        $session = $this->sessions->schedule($id, $mentorId, $startSql, $duration);
        $result = $this->apply($id, $actor, 'JADWALKAN', 'DIAJUKAN', 'TERJADWAL', null, 'TERJADWAL');
        return $result + ['sesi_id' => $session];
    }

    private function reject(int $id, int $actor, array $submission, array $input): array
    {
        self::expectStatus($submission['status'], 'DIAJUKAN');
        $reason = DomainInput::text($input, 'alasan', 'Alasan', 250);
        return $this->apply($id, $actor, 'TOLAK', 'DIAJUKAN', 'DITOLAK', reason: $reason);
    }

    private function reserve(int $id, int $actor, array $submission): array
    {
        self::expectStatus($submission['status'], 'DIAJUKAN');
        $type = $this->submissions->typeById((int) $submission['jenis_layanan_id']);
        if (($type['kode'] ?? null) !== 'PAKET_MODUL' || $submission['modul_id'] === null) {
            self::conflict('Reservasi hanya tersedia untuk paket modul.');
        }
        $moduleId = (int) $submission['modul_id'];
        $quantity = (int) $submission['jumlah_modul'];
        $module = $this->modules->lock($moduleId) ?? self::missing('Modul');
        if ((int) $module['aktif'] !== 1) {
            self::conflict('Modul sudah tidak aktif.');
        }
        if ((int) $module['stok_tersedia'] < $quantity) {
            throw new HttpError(409, 'STOK_KURANG', 'Stok modul tidak mencukupi.');
        }
        $this->modules->reserve($id, $moduleId, $quantity, $actor);
        return $this->apply($id, $actor, 'RESERVASI', 'DIAJUKAN', 'TERESERVASI') + ['status_reservasi' => 'AKTIF'];
    }

    private function finishReservation(int $id, int $actor, array $submission, bool $handover, ?string $reason = null): array
    {
        self::expectStatus($submission['status'], 'TERESERVASI');
        $moduleId = (int) $submission['modul_id'];
        $quantity = (int) $submission['jumlah_modul'];
        $module = $this->modules->lock($moduleId) ?? self::missing('Modul');
        $reservation = $this->modules->lockReservation($id);
        if (($reservation['status'] ?? null) !== 'AKTIF' || $quantity < 1
            || (int) $module['stok_terreservasi'] < $quantity || (int) $module['stok_fisik'] < $quantity) {
            self::conflict('Reservasi tidak aktif atau saldo reservasi tidak sesuai.');
        }
        $this->modules->finishReservation($id, $moduleId, $quantity, $actor, $handover);
        $action = $handover ? 'SERAHKAN' : 'BATALKAN';
        $status = $handover ? 'SELESAI' : 'DIBATALKAN';
        return $this->apply($id, $actor, $action, 'TERESERVASI', $status, reason: $reason)
            + ['status_reservasi' => $handover ? 'DISERAHKAN' : 'DILEPAS'];
    }

    private function cancel(int $id, array $actor, array $submission, array $input): array
    {
        $current = $submission['status'];
        if (!in_array($current, ['DIAJUKAN', 'TERJADWAL', 'TERESERVASI'], true)) {
            self::conflict('Pengajuan sudah ditutup dan tidak dapat dibatalkan.');
        }
        $actorId = (int) $actor['id'];
        $reason = DomainInput::text($input, 'alasan', 'Alasan', 250);
        if ($current === 'TERESERVASI') {
            return $this->finishReservation($id, $actorId, $submission, false, $reason);
        }
        if ($current === 'TERJADWAL') {
            $session = $this->sessions->lockBySubmission($id);
            if (($session['status'] ?? null) !== 'TERJADWAL') {
                self::conflict('Hanya sesi yang masih terjadwal dapat dibatalkan.');
            }
            if ($actor['peran'] === self::STUDENT && $session['jadwal_mulai'] <= self::nowSql()) {
                self::conflict('Mahasiswa hanya dapat membatalkan sebelum sesi dimulai.');
            }
            $this->sessions->cancel((int) $session['id']);
            return $this->apply($id, $actorId, 'BATALKAN', 'TERJADWAL', 'DIBATALKAN', 'TERJADWAL', 'DIBATALKAN', $reason)
                + ['sesi_id' => (int) $session['id']];
        }

        return $this->apply($id, $actorId, 'BATALKAN', 'DIAJUKAN', 'DIBATALKAN', reason: $reason);
    }

    private static function expectStatus(string $current, string $expected): void
    {
        if ($current !== $expected) {
            self::conflict();
        }
    }

    private function apply(int $id, int $actor, string $action, string $previous, string $next,
        ?string $previousSession = null, ?string $nextSession = null, ?string $reason = null): array
    {
        $this->submissions->setStatus($id, $next);
        $this->submissions->event($id, $actor, $action, $previous, $next, $previousSession, $nextSession, $reason);
        return ['id' => $id, 'status' => $next];
    }

    private function present(array $row, string $role, array $history): array
    {
        $session = null;
        $module = null;
        $canManage = in_array($role, [self::STUDENT, self::ADMIN], true);
        $canCancel = $canManage && in_array($row['status'], ['DIAJUKAN', 'TERESERVASI'], true);
        if ($row['sesi_id'] !== null) {
            $started = $row['jadwal_mulai'] <= self::nowSql();
            $scheduled = $row['status'] === 'TERJADWAL' && $row['status_sesi'] === 'TERJADWAL';
            $canCancel = $canManage && $scheduled && (!$started || $role === self::ADMIN);
            $session = [
                'id' => (int) $row['sesi_id'], 'status' => $row['status_sesi'], 'mentor_id' => (int) $row['mentor_id'],
                'mentor_nama' => $row['mentor_nama'], 'jadwal_mulai' => self::jakartaTime($row['jadwal_mulai']),
                'durasi_rencana_menit' => (int) $row['durasi_rencana_menit'],
                'durasi_aktual_menit' => $row['durasi_aktual_menit'] === null ? null : (int) $row['durasi_aktual_menit'],
                'dicatat_pada' => $row['dicatat_pada'], 'ditutup_pada' => $row['ditutup_pada'],
                'can_cancel' => $canCancel, 'can_catat' => $role === self::LECTURER && $scheduled && $started,
            ];
            if ($role !== self::STUDENT) {
                $session['catatan_sesi'] = $row['catatan_sesi'];
            }
        }
        if ($row['modul_id'] !== null) {
            $module = [
                'id' => (int) $row['modul_id'], 'kode' => $row['modul_kode'], 'judul' => $row['modul_judul'],
                'jumlah_modul' => (int) $row['jumlah_modul'], 'status_reservasi' => $row['status_reservasi'],
            ];
        }
        return [
            'id' => (int) $row['id'], 'mahasiswa_id' => (int) $row['mahasiswa_id'], 'mahasiswa_nama' => $row['mahasiswa_nama'],
            'jenis_layanan' => $row['jenis_layanan'], 'jenis_nama' => $row['jenis_nama'],
            'topik' => $row['topik'], 'catatan' => $row['catatan'], 'status' => $row['status'],
            'dibuat_pada' => $row['dibuat_pada'], 'diperbarui_pada' => $row['diperbarui_pada'],
            'sesi' => $session, 'modul' => $module, 'riwayat' => $history, 'can_cancel' => $canCancel,
        ];
    }
}
