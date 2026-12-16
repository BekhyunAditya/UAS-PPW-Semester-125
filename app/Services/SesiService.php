<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\HonorModel;
use App\Models\PengajuanModel;
use App\Models\SesiModel;
use App\Validators\DomainInput;
use PDO;

final class SesiService extends DomainService
{
    private readonly SesiModel $sessions;
    private readonly PengajuanModel $submissions;
    private readonly HonorModel $honors;

    public function __construct(PDO $db)
    {
        parent::__construct($db);
        $this->sessions = new SesiModel($db);
        $this->submissions = new PengajuanModel($db);
        $this->honors = new HonorModel($db);
    }

    public function listing(array $actor): array
    {
        self::role($actor, self::STUDENT, self::LECTURER, self::ADMIN);
        $student = $actor['peran'] === self::STUDENT ? (int) $actor['id'] : null;
        $mentor = $actor['peran'] === self::LECTURER ? (int) $actor['id'] : null;
        return array_map(fn(array $row): array => self::present($row, $actor['peran']), $this->sessions->listing($student, $mentor));
    }

    public function detail(array $actor, int $id): array
    {
        self::role($actor, self::STUDENT, self::LECTURER, self::ADMIN);
        $row = $this->sessions->detail($id) ?? self::missing('Sesi');
        $owner = match ($actor['peran']) {
            self::STUDENT => (int) $row['mahasiswa_id'],
            self::LECTURER => (int) $row['mentor_id'],
            default => (int) $actor['id'],
        };
        if ((int) $actor['id'] !== $owner) {
            self::forbidden('Akses sesi ditolak.');
        }
        return self::present($row, $actor['peran']);
    }

    public function mentors(): array
    {
        return $this->sessions->mentors();
    }

    public function transition(array $actor, int $id, array $input): array
    {
        self::role($actor, self::LECTURER, self::ADMIN);
        $action = DomainInput::choice($input, 'aksi', 'Aksi sesi', ['CATAT_TERLAKSANA', 'TUTUP_SESI']);
        self::role($actor, $action === 'CATAT_TERLAKSANA' ? self::LECTURER : self::ADMIN);

        return $this->transaction(function () use ($actor, $id, $input, $action): array {
            $submissionId = $this->sessions->submissionId($id) ?? self::missing('Sesi');
            $submission = $this->submissions->lock($submissionId) ?? self::missing('Pengajuan');
            $session = $this->sessions->lock($id) ?? self::missing('Sesi');
            $actorId = (int) $actor['id'];

            if ($action === 'CATAT_TERLAKSANA') {
                if ($actorId !== (int) $session['mentor_id']) {
                    self::forbidden('Akses sesi ditolak.');
                }
                return $this->record($actorId, $id, $submission, $session, $input);
            }
            return $this->close($actorId, $id, $submission, $session, $input);
        });
    }

    private function record(int $actor, int $id, array $submission, array $session, array $input): array
    {
        if ($submission['status'] !== 'TERJADWAL' || $session['status'] !== 'TERJADWAL') {
            self::conflict('Hanya sesi terjadwal yang dapat dicatat.');
        }
        if ($session['jadwal_mulai'] > self::nowSql()) {
            self::conflict('Pelaksanaan dapat dicatat setelah jam mulai tiba.');
        }

        $duration = DomainInput::integer($input, 'durasi_aktual_menit', 'Durasi aktual', 1, 240);
        $notes = DomainInput::text($input, 'catatan_sesi', 'Catatan sesi', 1000);
        $this->sessions->record($id, $duration, $notes);
        $this->submissions->event((int) $submission['id'], $actor, 'CATAT_TERLAKSANA',
            'TERJADWAL', 'TERJADWAL', 'TERJADWAL', 'TERLAKSANA');
        return ['id' => $id, 'status' => 'TERLAKSANA', 'status_pengajuan' => 'TERJADWAL'];
    }

    private function close(int $actor, int $id, array $submission, array $session, array $input): array
    {
        if ($session['status'] === 'SELESAI') {
            self::conflict('Sesi sudah ditutup.');
        }
        if ($submission['status'] !== 'TERJADWAL' || $session['status'] !== 'TERLAKSANA') {
            self::conflict('Sesi harus tercatat terlaksana sebelum ditutup.');
        }
        $minutes = (int) $session['durasi_aktual_menit'];
        if ($minutes < 1 || $minutes > 240 || !is_string($session['catatan_sesi']) || trim($session['catatan_sesi']) === '') {
            self::conflict('Catatan dan durasi aktual harus lengkap sebelum sesi ditutup.');
        }
        $factor = DomainInput::factorPercent($input);
        $type = $this->submissions->typeById((int) $submission['jenis_layanan_id'], true);
        $tariff = (int) ($type['tarif_per_jam'] ?? 0);
        if ($tariff <= 0) {
            self::conflict('Tarif jenis layanan belum tersedia.');
        }
        $nominal = HonorService::calculate($tariff, $minutes, $factor);
        $honor = $this->honors->create($id, $tariff, $factor === 125 ? '1.25' : '1.00', $nominal);
        $this->sessions->close($id);
        $application = (int) $submission['id'];
        $this->submissions->setStatus($application, 'SELESAI');
        $this->submissions->event($application, $actor, 'TUTUP_SESI', 'TERJADWAL', 'SELESAI', 'TERLAKSANA', 'SELESAI');

        return [
            'id' => $id,
            'status' => 'SELESAI',
            'status_pengajuan' => 'SELESAI',
            'honor' => ['id' => $honor, 'nominal_rupiah' => $nominal, 'status' => 'BELUM_DIBAYAR'],
        ];
    }

    private static function present(array $row, string $role): array
    {
        $start = $row['jadwal_mulai'];
        $scheduled = $row['status_pengajuan'] === 'TERJADWAL' && $row['status'] === 'TERJADWAL';
        $row['can_catat'] = $role === self::LECTURER && $scheduled && $start <= self::nowSql();
        $row['can_close'] = $role === self::ADMIN && $row['status'] === 'TERLAKSANA';
        $row['can_cancel'] = $scheduled && ($role === self::ADMIN || ($role === self::STUDENT && $start > self::nowSql()));
        $row['jadwal_mulai'] = self::jakartaTime($start);
        foreach (['id', 'pengajuan_id', 'mahasiswa_id', 'mentor_id', 'durasi_rencana_menit'] as $key) {
            $row[$key] = (int) $row[$key];
        }
        $row['durasi_aktual_menit'] = $row['durasi_aktual_menit'] === null ? null : (int) $row['durasi_aktual_menit'];
        if ($role === self::STUDENT) {
            unset($row['catatan_sesi']);
        }
        return $row;
    }
}
