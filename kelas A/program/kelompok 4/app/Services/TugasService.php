<?php

namespace App\Services;

use App\Models\FocusSession;
use App\Models\ScheduleBlock;
use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TugasService
{
    public function __construct( private PenilaianTugasService $penilaianTugasService, private PenjadwalanService $penjadwalanService)
    {}

    private const STATUS_BELUM_TERJADWAL = 'Belum Terjadwal';
    private const STATUS_TERJADWAL = 'Terjadwal';
    private const STATUS_BERISIKO = 'Berisiko';
    private const STATUS_SELESAI = 'Selesai';
    private const STATUS_TERLEWAT = 'Terlewat';

    public function daftarTugas(int $userId): Collection
    {
        $daftarTugas = Task::query()->where('user_id', $userId)->orderBy('deadline')->get();

        foreach ($daftarTugas as $tugas) {
            if ($tugas->status === self::STATUS_SELESAI) {
                continue;
            }

            $penilaian = $this->penilaianTugasService->nilaiTugas($tugas,$userId);

            if ($penilaian['status'] === self::STATUS_TERLEWAT) {
                $tugas->status = self::STATUS_TERLEWAT;
                $tugas->save();
            }
        }

        return $daftarTugas;
    }

    public function cariTugas(int $userId, int|string $id): ?Task
    {
        return Task::query()->where('user_id', $userId)->whereKey($id)->first();
    }

    public function buatTugas(int $userId, array $data): Task
    {
        $estimasiAwal = (int) $data['estimated_minutes'];

        $penilaian = $this->penilaianTugasService->nilaiDataTugas(
            [
                'deadline' => $data['deadline'],
                'estimated_minutes' => $estimasiAwal,
                'remaining_minutes' => $estimasiAwal,
                'status' => self::STATUS_BELUM_TERJADWAL,
            ], $userId);

        $tugas = new Task();
        $tugas->title = $data['title'];
        $tugas->course_name = $data['course_name'];
        $tugas->deadline = $data['deadline'];
        $tugas->estimated_minutes = $estimasiAwal;
        $tugas->remaining_minutes = $estimasiAwal;
        $tugas->work_type = $this->normalisasiJenisPekerjaan($data['work_type']);
        $tugas->priority = $penilaian['priority'];
        $tugas->notes = $data['notes'] ?? null;
        $tugas->status = $penilaian['status'];

        $tugas->user_id = $userId;
        $tugas->save();

        $this->penjadwalanService->susunUlang($userId);

        return $tugas->refresh();
    }

    public function perbaruiTugas( int $userId, int|string $id, array $data ): ?Task {
        $tugas = $this->cariTugas($userId, $id);

        if ($tugas === null) {
            return null;
        }

        if (array_key_exists('status', $data)) {
            $statusBaru = $this->normalisasiStatus($data['status']);

            if ($statusBaru === self::STATUS_SELESAI) {
                return $this->tandaiSelesai($userId, $id);
            }

            throw ValidationException::withMessages([ 'status' => 'Status penjadwalan ditentukan oleh Backend. Penyelesaian tugas harus dilakukan melalui aksi tandai selesai.', ]
            );
        }

        if (array_key_exists('priority', $data)) {
            throw ValidationException::withMessages([ 'priority' => 'Prioritas dihitung otomatis oleh Backend dan tidak dapat diubah melalui request.', ]
            );
        }

        $mengubahPenjadwalan = array_key_exists('deadline', $data) || array_key_exists('estimated_minutes', $data) || array_key_exists('work_type', $data);

        if ($mengubahPenjadwalan) {
            $this->pastikanTugasTidakSedangBerjalan($userId, $id);
        }

        $statusLama = $this->normalisasiStatus($tugas->status);
        $estimasiLama = (int) $tugas->estimated_minutes;
        $sisaLama = (int) $tugas->remaining_minutes;

        $estimasiBaru = (int) (
            $data['estimated_minutes'] ?? $tugas->estimated_minutes
        );

        $sisaUntukDinilai = $sisaLama;

        if (array_key_exists('estimated_minutes', $data)) {
            $sisaUntukDinilai = min( $estimasiBaru, max(0, $sisaLama + ($estimasiBaru - $estimasiLama)) );
        }

        $penilaian = $this->penilaianTugasService->nilaiDataTugas(
            [
                'task_id' => $tugas->id,
                'deadline' => $data['deadline'] ?? $tugas->deadline,
                'estimated_minutes' => $estimasiBaru,
                'remaining_minutes' => $sisaUntukDinilai,
                'status' => $statusLama,
            ], $userId);

        if (array_key_exists('estimated_minutes', $data)) {
            $tugas->estimated_minutes = $estimasiBaru;
            $tugas->remaining_minutes = $sisaUntukDinilai;
        }

        foreach (['title', 'course_name', 'deadline', 'notes'] as $atribut) {
            if (array_key_exists($atribut, $data)) {
                $tugas->{$atribut} = $data[$atribut];
            }
        }

        if (array_key_exists('work_type', $data)) {
            $tugas->work_type = $this->normalisasiJenisPekerjaan($data['work_type']);
        }

        if ($statusLama === self::STATUS_SELESAI) {
            $tugas->status = self::STATUS_SELESAI;
            $tugas->remaining_minutes = 0;
        } else {
            $tugas->status = $penilaian['status'];
        }

        $tugas->priority = $penilaian['priority'];
        $tugas->save();

        ScheduleBlock::query()
            ->where('user_id', $userId)
            ->where('task_id', $tugas->id)
            ->where('block_status', 'Berjalan')
            ->whereDoesntHave('focusSessions', fn ($q) => $q->where('session_status', 'SedangBerlangsung'))
            ->update(['block_status' => 'Terjadwal']);

        $this->penjadwalanService->susunUlang($userId);

        return $tugas->refresh();
    }

    public function tandaiSelesai(int $userId, int|string $id): ?Task
    {
        return DB::transaction(function () use ($userId, $id): ?Task {
            $tugas = Task::query()->where('user_id', $userId)->whereKey($id)->lockForUpdate()->first();

            if ($tugas === null) {
                return null;
            }

            $this->pastikanTugasTidakSedangBerjalan($userId, $id);

            $tugas->status = self::STATUS_SELESAI;
            $tugas->remaining_minutes = 0;
            $tugas->save();

            ScheduleBlock::query()
                ->where('user_id', $userId)
                ->where('task_id', $tugas->id)
                ->whereIn('block_status', ['Terjadwal', 'Berjalan'])
                ->whereDoesntHave('focusSessions', fn ($q) => $q->where('session_status', 'SedangBerlangsung'))
                ->update(['block_status' => 'Selesai']);

            $this->penjadwalanService->susunUlang($userId);

            return $tugas->refresh();
        });
    }

    public function hapusTugas(int $userId, int|string $id): ?Task
    {
        $tugas = $this->cariTugas($userId, $id);

        if ($tugas === null) {
            return null;
        }

        return DB::transaction(function () use ($tugas, $userId, $id): Task {
            $this->pastikanTugasTidakSedangBerjalan($userId, $id);

            $tugas->focusSessions()->delete();
            $tugas->scheduleBlocks()->delete();
            $tugas->delete();

            $this->penjadwalanService->susunUlang((int) $tugas->user_id);

            return $tugas;
        });
    }

    public function hitungPenilaian( array $data, ?int $menitTersedia ): array {
        return $this->penilaianTugasService->nilaiDenganKapasitas( $data, $menitTersedia );
    }

    public function perbaruiPenilaian( int $userId, int|string $id, array $penilaian, bool $aturUlangStatus = false ): ?Task {
        $tugas = $this->cariTugas($userId, $id);

        if ($tugas === null) {
            return null;
        }

        if ($this->normalisasiStatus($tugas->status) === self::STATUS_SELESAI) {
            return $tugas;
        }

        if (isset($penilaian['priority'])) {
            $tugas->priority = $penilaian['priority'];
        }

        if ($aturUlangStatus) {
            $tugas->status = $penilaian['status'] ?? self::STATUS_BELUM_TERJADWAL;
        } elseif (($penilaian['status'] ?? null) === self::STATUS_BERISIKO) {
            $tugas->status = self::STATUS_BERISIKO;
        }

        $tugas->save();

        return $tugas->refresh();
    }

    public function kurangiSisaEstimasi( int $userId, int|string $id, int $durasiMenit, bool $susunUlangJadwal = true ): Task {
        $tugas = $this->cariTugas($userId, $id);

        if ($tugas === null) {
            throw ValidationException::withMessages([ 'task_id' => 'Tugas tidak ditemukan.', ]);
        }

        if ($this->normalisasiStatus($tugas->status) === self::STATUS_SELESAI) {
            throw ValidationException::withMessages([ 'task_id' => 'Tugas yang sudah selesai tidak menerima sesi fokus baru.', ]);
        }

        if ($durasiMenit < 1) {
            throw ValidationException::withMessages([ 'duration_minutes' => 'Durasi fokus harus lebih dari 0 menit.', ]);
        }

        $tugas->remaining_minutes = max( 0, (int) $tugas->remaining_minutes - $durasiMenit );

        $tugas->save();
        $tugas->refresh();

        if ($susunUlangJadwal) {
            $this->penjadwalanService->susunUlang($userId);

            return $tugas->refresh();
        }

        return $tugas;
    }

    public function tambahkanKembaliSisaEstimasi( int $userId, int|string $id, int $durasiMenit, bool $susunUlangJadwal = true ): ?Task {
        $tugas = $this->cariTugas($userId, $id);

        if ( $tugas === null || $this->normalisasiStatus($tugas->status) === self::STATUS_SELESAI ) {
            return $tugas;
        }

        $tugas->remaining_minutes = min( (int) $tugas->estimated_minutes, (int) $tugas->remaining_minutes + max(0, $durasiMenit) );
        $tugas->save();
        $tugas->refresh();

        if ($susunUlangJadwal) {
            $this->penjadwalanService->susunUlang($userId);

            return $tugas->refresh();
        }

        return $tugas;
    }

    public function perbaruiStatusPenjadwalan( int $userId, int|string $id, string $status ): ?Task {
        $tugas = $this->cariTugas($userId, $id);

        if ( $tugas === null || $this->normalisasiStatus($tugas->status) === self::STATUS_SELESAI ) {
            return $tugas;
        }

        $tugas->status = $this->normalisasiStatus($status);
        $tugas->save();

        return $tugas->refresh();
    }

    private function pastikanTugasTidakSedangBerjalan( int $userId, int|string $taskId ): void {
        $adaSesiBerjalan = FocusSession::query()
            ->where('user_id', $userId)
            ->where('task_id', $taskId)
            ->where('session_status', 'SedangBerlangsung')
            ->exists();

        if ($adaSesiBerjalan) {
            throw ValidationException::withMessages([ 'task' => 'Tugas tidak dapat diubah, dihapus, atau ditandai selesai saat sesi fokus Pomodoro sedang berlangsung. Selesaikan atau batalkan sesi terlebih dahulu.', ]);
        }
    }

    public function normalisasiStatus(mixed $status): string
    {
        $nilai = strtolower(trim((string) $status));
        $nilai = str_replace(['_', '-'], ' ', $nilai);
        $nilai = preg_replace('/\s+/', ' ', $nilai);

        return match ($nilai) { 'belum terjadwal', 'belum terjadwalkan' => self::STATUS_BELUM_TERJADWAL, 'terjadwal' => self::STATUS_TERJADWAL, 'berisiko', 'berisiko deadline' => self::STATUS_BERISIKO, 'selesai' => self::STATUS_SELESAI,
           'terlewat' => self::STATUS_TERLEWAT, default => throw ValidationException::withMessages([ 'status' => 'Status tugas yang dipilih tidak valid.', ]),
        };
    }

    public function normalisasiJenisPekerjaan(mixed $jenis): string
    {
        return match (strtolower(trim((string) $jenis))) {
            'sprint' => 'Sprint',
            'flexible' => 'Flexible',
            default => throw ValidationException::withMessages(['work_type' => 'Jenis pekerjaan harus Sprint atau Flexible.', ]),
        };
    }

}