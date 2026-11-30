<?php

namespace App\Services;

use App\Models\ScheduleBlock;
use App\Models\Task;
use DateTimeImmutable;
use DateTimeInterface;

class DashboardService
{
    public function __construct( private PenjadwalanService $penjadwalanService, private SesiPomodoroService $sesiPomodoroService, private FilterTugasService $filterTugasService ) {}

    public function ringkasan(int $userId, array $filter = []): array
    {
        $sekarang = new DateTimeImmutable();

        // Sinkronkan status blok sebelum membaca jadwal terdekat.
        $this->penjadwalanService->daftarJadwal($userId);

        $semuaTugas = $this->filterTugasService->daftarTugasTerfilter( $userId, $filter );

        $tugasAktif = $semuaTugas->filter(fn (Task $tugas): bool => $tugas->status !== 'Selesai')->values();

        $tugasSelesai = $semuaTugas->filter(fn (Task $tugas): bool => $tugas->status === 'Selesai')->values();

        $tugasBerisiko = $tugasAktif->filter(function (Task $tugas) use ($sekarang): bool {
                if ($tugas->status === 'Berisiko') {
                    return true;
                }

                $deadline = $this->normalisasiDeadline($tugas->deadline);

                return $deadline !== null && $deadline < $sekarang;
            })->sortBy('deadline')->values();

        $jadwalMendatang = ScheduleBlock::query()->with('task')->where('user_id', $userId)->whereIn('block_status', ['Terjadwal', 'Berjalan'])
                                                 ->where('end_time', '>=', $sekarang)->orderBy('start_time')->limit(5)->get();

        $totalMenitFokus = $this->sesiPomodoroService->totalMenitFokus($userId);
        $menitFokusHariIni = $this->sesiPomodoroService->totalMenitFokusHariIni($userId);
        $jumlahSesiFokusHariIni = $this->sesiPomodoroService->jumlahSesiFokusHariIni($userId);

        $dataJadwal = $jadwalMendatang->map(fn (ScheduleBlock $blok): array => 
        [
            'id' => $blok->id,
            'task_id' => $blok->task_id,
            'task_title' => $blok->task?->title,
            'start_time' => $blok->start_time?->toDateTimeString(),
            'end_time' => $blok->end_time?->toDateTimeString(),
            'block_status' => $blok->block_status,
        ])->all();

        $dataTugasAktif = $tugasAktif->map( fn (Task $tugas): array => $this->formatTugas($tugas) )->all();

        $dataTugasSelesai = $tugasSelesai->map( fn (Task $tugas): array => $this->formatTugas($tugas) )->all();

        $dataTugasBerisiko = $tugasBerisiko->map( fn (Task $tugas): array => $this->formatTugas($tugas) )->all();

        return 
        [
            'ringkasanTugas' => 
            [
                'total' => $semuaTugas->count(),
                'aktif' => $tugasAktif->count(),
                'selesai' => $tugasSelesai->count(),
                'berisiko' => $tugasBerisiko->count(),
            ],
            'tugasAktif' => $dataTugasAktif,
            'tugasSelesai' => $dataTugasSelesai,
            'tugasBerisiko' => $dataTugasBerisiko,
            'jadwalTerdekat' => $dataJadwal[0] ?? null,
            'jadwalMendatang' => $dataJadwal,
            'totalMenitFokus' => $totalMenitFokus,
            'menitFokusHariIni' => $menitFokusHariIni,
            'jumlahSesiFokusHariIni' => $jumlahSesiFokusHariIni,
            'filterTugas' => $filter,
        ];
    }

    private function normalisasiDeadline(mixed $deadline): ?DateTimeImmutable
    {
        if (!$deadline instanceof DateTimeInterface && !is_string($deadline)) {
            return null;
        }

        $waktu = $deadline instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($deadline) : new DateTimeImmutable($deadline);

        return $waktu->format('H:i:s') === '00:00:00' ? $waktu->setTime(23, 59, 59) : $waktu;
    }

    private function formatTugas(Task $tugas): array
    {
        return 
        [
            'id' => $tugas->id,
            'title' => $tugas->title,
            'course_name' => $tugas->course_name,
            'deadline' => $this->normalisasiDeadline($tugas->deadline)?->format('Y-m-d H:i:s'),
            'estimated_minutes' => (int) $tugas->estimated_minutes,
            'remaining_minutes' => (int) $tugas->remaining_minutes,
            'work_type' => $tugas->work_type,
            'priority' => $tugas->priority,
            'notes' => $tugas->notes,
            'status' => $tugas->status,
        ];
    }
}
