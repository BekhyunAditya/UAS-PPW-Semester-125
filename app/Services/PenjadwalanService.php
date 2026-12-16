<?php

namespace App\Services;

use App\Models\FocusSession;
use App\Models\ScheduleBlock;
use App\Models\Task;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class PenjadwalanService
{
    private const STATUS_TERJADWAL = 'Terjadwal';
    private const STATUS_BERJALAN = 'Berjalan';
    private const STATUS_SELESAI = 'Selesai';
    private const STATUS_BERISIKO = 'Berisiko';
    private const STATUS_TERLEWAT = 'Terlewat';

    public function __construct( private KetersediaanService $ketersediaanService, private PenilaianTugasService $penilaianTugasService) 
    {}

    public function daftarJadwal(int $userId): array
    {
        if ($this->sinkronkanStatusBlok($userId)) {
            $this->susunUlang($userId);
        }

        return ScheduleBlock::query()->with('task')->where('user_id', $userId)->orderBy('start_time')->get()
                ->map(fn (ScheduleBlock $blok): array => $this->formatBlok($blok))
                ->all();
    }

    public function susunUlang(int $userId): array
    {
        return DB::transaction(function () use ($userId): array {
            $this->sinkronkanStatusBlok($userId);

            $daftarTugas = Task::query()->where('user_id', $userId)->where('status', '!=', self::STATUS_SELESAI)->get();

            foreach ($daftarTugas as $tugas) {
                $penilaian = $this->penilaianTugasService->nilaiTugas( $tugas,
                    $userId
                );

                if ($penilaian['status'] === self::STATUS_TERLEWAT) {
                    $tugas->status = self::STATUS_TERLEWAT;
                    $tugas->save();
                }
            }

            $blokTerkunci = ScheduleBlock::query()
                ->where('user_id', $userId)
                ->where(function ($query): void {
                    $query->where('block_status', self::STATUS_SELESAI)
                        ->orWhere(function ($q): void {
                            $q->where('block_status', self::STATUS_BERJALAN)
                                ->whereHas('focusSessions', fn ($fs) => $fs->where('session_status', 'SedangBerlangsung'));
                        });
                })
                ->get()
                ->all();

            $idBlokTerkunci = array_map(fn (ScheduleBlock $blok) => $blok->id, $blokTerkunci);

            ScheduleBlock::query()
                ->where('user_id', $userId)
                ->when($idBlokTerkunci !== [], fn ($q) => $q->whereNotIn('id', $idBlokTerkunci))
                ->whereDoesntHave('focusSessions')
                ->delete();

            ScheduleBlock::query()
                ->where('user_id', $userId)
                ->when($idBlokTerkunci !== [], fn ($q) => $q->whereNotIn('id', $idBlokTerkunci))
                ->whereIn('block_status', [self::STATUS_TERJADWAL, self::STATUS_BERJALAN])
                ->where('end_time', '<=', now())
                ->whereHas('focusSessions')
                ->update(['block_status' => self::STATUS_TERLEWAT]);

            Task::query()->where('user_id', $userId)->whereNotIn('status', [self::STATUS_SELESAI,self::STATUS_TERLEWAT,])->where('remaining_minutes', '<=', 0)->update(['status' => 'Belum Terjadwal',]);

            $tugasAktif = Task::query()->where('user_id', $userId)->whereNotIn('status', [self::STATUS_SELESAI,self::STATUS_TERLEWAT,])->where('remaining_minutes', '>', 0)->get();

            foreach ($tugasAktif as $tugas) {
                $tugas->status = 'Belum Terjadwal';
                $this->penilaianTugasService->perbaruiPrioritas($tugas, $userId);
            }

            $peringkatPrioritas = ['Tinggi' => 3, 'Sedang' => 2, 'Rendah' => 1];
            $tugasAktif = $tugasAktif->sort(function (Task $a, Task $b) use ($peringkatPrioritas): int {
                $prioritasA = $peringkatPrioritas[$a->priority] ?? 1;
                $prioritasB = $peringkatPrioritas[$b->priority] ?? 1;

                if ($prioritasA !== $prioritasB) {
                    return $prioritasB <=> $prioritasA;
                }

                return $a->deadline <=> $b->deadline;
            })->values();

            $blokBaru = [];
            $hasilTugas = [];
            $tanggalMulai = new DateTimeImmutable(date('Y-m-d'));

            foreach ($tugasAktif as $tugas) {
                $penilaian = $this->penilaianTugasService->nilaiTugas( $tugas, $userId );

                $remaining = (int) $tugas->remaining_minutes;
                $jenisPekerjaan = strtolower((string) $tugas->work_type);

                $blokBerjalanTugas = array_values(array_filter( $blokTerkunci, fn (ScheduleBlock $blok): bool => (string) $blok->task_id === (string) $tugas->id
                                    && $blok->block_status === self::STATUS_BERJALAN ));

                $alokasiBerjalan = 0;
                if ($jenisPekerjaan === 'flexible') {
                    foreach ($blokBerjalanTugas as $blokBerjalan) {
                        $alokasiBerjalan += $this->durasiBlokMenit($blokBerjalan);
                    }
                    $alokasiBerjalan = min($remaining, $alokasiBerjalan);
                }

                if ($jenisPekerjaan === 'sprint' && $blokBerjalanTugas !== []) {
                    $tugas->status = self::STATUS_TERJADWAL;
                    $tugas->save();

                    $hasilTugas[] = 
                    [
                        'task_id' => $tugas->id,
                        'status' => self::STATUS_TERJADWAL,
                        'scheduled_minutes' => $remaining,
                        'remaining_minutes' => 0,
                    ];
                    continue;
                }

                $sisaUntukDijadwalkan = max(0, $remaining - $alokasiBerjalan);

                if ($sisaUntukDijadwalkan === 0) {
                    $tugas->status = self::STATUS_TERJADWAL;
                    $tugas->save();

                    $hasilTugas[] = [
                        'task_id' => $tugas->id,
                        'status' => self::STATUS_TERJADWAL,
                        'scheduled_minutes' => $alokasiBerjalan,
                        'remaining_minutes' => 0,
                    ];
                    continue;
                }

                $deadline = new DateTimeImmutable((string) $tugas->deadline);

                if ($deadline->format('H:i:s') === '00:00:00') {
                    $deadline = $deadline->setTime(23, 59, 59);
                }

                $slotTerpilih = [];
                $tanggalAkhir = new DateTimeImmutable($deadline->format('Y-m-d'));

                for ( $tanggal = $tanggalMulai; $tanggal <= $tanggalAkhir; $tanggal = $tanggal->modify('+1 day') ) {
                    $slotTerpilih = array_merge( $slotTerpilih, $this->ketersediaanService->ambilSlotHarian( $userId, $tanggal->format('Y-m-d'),
                                    array_merge($blokTerkunci, $blokBaru) )
                    );
                }

                if (strtolower((string) $tugas->work_type) === 'sprint') {
                    $alokasi = $this->jadwalkanSprint( $userId,$tugas,$slotTerpilih,$deadline,$sisaUntukDijadwalkan,$blokBaru);
                } else {
                    $alokasi = $this->jadwalkanFlexible( $userId,$tugas,$slotTerpilih,$deadline,$sisaUntukDijadwalkan,$blokBaru );
                }

                if ($tugas->priority === 'Tinggi' && ($alokasi < $sisaUntukDijadwalkan)) {
                    $sisaBelumTerjadwal = $sisaUntukDijadwalkan - $alokasi;
                    $slotPrioritasTinggi = [];

                    for ( $tanggal = $tanggalMulai; $tanggal <= $tanggalAkhir; $tanggal = $tanggal->modify('+1 day') ) {
                        $slotPrioritasTinggi = array_merge(
                            $slotPrioritasTinggi,
                            $this->ketersediaanService->ambilSlotHarian(
                                $userId,
                                $tanggal->format('Y-m-d'),
                                array_merge($blokTerkunci, $blokBaru),
                                true
                            )
                        );
                    }

                    if (strtolower((string) $tugas->work_type) === 'sprint') {
                        $alokasi += $this->jadwalkanSprint( $userId, $tugas, $slotPrioritasTinggi, $deadline, $sisaBelumTerjadwal, $blokBaru );
                    } else {
                        $alokasi += $this->jadwalkanFlexible( $userId, $tugas, $slotPrioritasTinggi, $deadline, $sisaBelumTerjadwal, $blokBaru );
                    }
                }

                $totalAlokasi = $alokasiBerjalan + $alokasi;
                $seluruhnyaTerjadwal = $totalAlokasi >= $remaining;

                $tugas->status = $seluruhnyaTerjadwal ? self::STATUS_TERJADWAL : self::STATUS_BERISIKO; $tugas->save();

                $hasilTugas[] = 
                [
                    'task_id' => $tugas->id,
                    'status' => $tugas->status,
                    'scheduled_minutes' => $totalAlokasi,
                    'remaining_minutes' => max(0, $remaining - $totalAlokasi),
                ];
            }

            $semuaBlok = ScheduleBlock::query()->with('task')->where('user_id', $userId)->orderBy('start_time')->get()
                        ->map(fn (ScheduleBlock $blok): array => $this->formatBlok($blok))
                        ->all();

            return 
            [
                'message' => 'Penyusunan ulang jadwal selesai.',
                'blocks_created' => count($blokBaru),
                'tasks' => $hasilTugas,
                'data' => $semuaBlok,
            ];
        });
    }

    private function sinkronkanStatusBlok(int $userId): bool
    {
        $sekarang = new DateTimeImmutable();
        $berubah = false;

        $idSesiBerjalan = FocusSession::query()->where('user_id', $userId)->where('session_status', 'SedangBerlangsung')->whereNotNull('schedule_block_id')->pluck('schedule_block_id')
                            ->map(fn ($id): string => (string) $id)
                            ->all();

        $daftarBlok = ScheduleBlock::query()->where('user_id', $userId)->whereIn('block_status', [ self::STATUS_TERJADWAL, self::STATUS_BERJALAN, ]) ->get();

        foreach ($daftarBlok as $blok) {
            if ($blok->start_time === null || $blok->end_time === null) {
                continue;
            }

            if ($blok->end_time <= $sekarang) {
                if (in_array((string) $blok->id, $idSesiBerjalan, true)) {
                    continue;
                }

                if ($blok->block_status !== 'Terlewat') {
                    $blok->block_status = 'Terlewat';
                    $blok->save();
                    $berubah = true;
                }
            } elseif ( $blok->block_status === self::STATUS_TERJADWAL && $blok->start_time <= $sekarang ) {
                $blok->block_status = self::STATUS_BERJALAN;
                $blok->save();
                $berubah = true;
            }
        }

        return $berubah;
    }

    public function tandaiBlokTerlewat(int $userId, int|string $blockId): ?ScheduleBlock
    {
        $blok = ScheduleBlock::query()->where('user_id', $userId)->whereKey($blockId)->first();

        if ($blok === null) {
            return null;
        }

        if ($blok->block_status !== self::STATUS_SELESAI) {
            $blok->block_status = 'Terlewat';
            $blok->save();
        }

        return $blok->refresh();
    }

    public function ambilBlokUntukTugas( int $userId, int|string $taskId, int|string|null $blockId = null, bool $harusBerjalan = false ): ?ScheduleBlock {
        if ($this->sinkronkanStatusBlok($userId)) {
            $this->susunUlang($userId);
        }

        $query = ScheduleBlock::query()->where('user_id', $userId)->where('task_id', $taskId);

        if ($blockId !== null) {
            $query->whereKey($blockId);
        }

        if ($harusBerjalan) {
            $query->where('block_status', self::STATUS_BERJALAN);
        } else {
            $query->whereIn('block_status', [ self::STATUS_TERJADWAL, self::STATUS_BERJALAN, ]);
        }

        return $query->orderBy('start_time')->first();
    }

    public function tandaiBlokSelesai(int $userId, int|string $blockId): ?ScheduleBlock
    {
        $blok = ScheduleBlock::query()->where('user_id', $userId)->whereKey($blockId)->first();

        if ($blok === null) {
            return null;
        }

        $blok->block_status = self::STATUS_SELESAI;
        $blok->save();

        return $blok->refresh();
    }

    public function hapusBlokTerlewat(int $userId, int|string $blockId): bool
    {
        $blok = ScheduleBlock::query()
            ->where('user_id', $userId)
            ->whereKey($blockId)
            ->where('block_status', self::STATUS_TERLEWAT)
            ->first();

        if ($blok === null) {
            return false;
        }

        return (bool) $blok->delete();
    }

    private function jadwalkanSprint( int $userId, Task $tugas, array $slot, DateTimeImmutable $deadline, int $durasi, array &$blokBaru ): int {

        $durasiBlok = $this->hitungDurasiBlokSprint($durasi);

        foreach ($slot as $waktu) {
            $mulai = $waktu['start'];
            $selesai = $mulai->modify('+' . $durasiBlok . ' minutes');

            if ($selesai > $waktu['end'] || $selesai > $deadline) {
                continue;
            }

            $blok = $this->buatBlok($userId, $tugas, $mulai, $selesai);
            $blokBaru[] = $blok;

            return $durasi;
        }

        return 0;
    }

    private function jadwalkanFlexible(int $userId, Task $tugas, array $slot, DateTimeImmutable $deadline, int $sisa, array &$blokBaru): int {
        $terjadwal = 0;

        foreach ($slot as $waktu) {
            if ($sisa <= 0) {
                break;
            }

            $mulai = $waktu['start'];

            while ($sisa > 0) {
                $durasi = min(25, $sisa);
                $selesai = $mulai->modify('+' . $durasi . ' minutes');

                if ($selesai > $waktu['end'] || $selesai > $deadline) {
                    break;
                }

                $blokBaru[] = $this->buatBlok($userId, $tugas, $mulai, $selesai);
                $sisa -= $durasi;
                $terjadwal += $durasi;

                $mulai = $selesai->modify('+5 minutes');
            }
        }

        return $terjadwal;
    }

    private function buatBlok( int $userId, Task $tugas, DateTimeImmutable $mulai, DateTimeImmutable $selesai ): ScheduleBlock {
        $blok = new ScheduleBlock();
        $blok->user_id = $userId;
        $blok->task_id = $tugas->id;
        $blok->start_time = $mulai;
        $blok->end_time = $selesai;
        $blok->block_status = self::STATUS_TERJADWAL;
        $blok->save();

        return $blok->refresh();
    }

    private function hitungDurasiBlokSprint(int $durasiFokus): int
    {
        if ($durasiFokus <= 0) {
            return 0;
        }

        $jumlahSesi = (int) ceil($durasiFokus / 25);
        $jumlahJeda = max(0, $jumlahSesi - 1);

        return $durasiFokus + ($jumlahJeda * 5);
    }

    private function durasiBlokMenit(ScheduleBlock $blok): int
    {
        if ($blok->start_time === null || $blok->end_time === null) {
            return 0;
        }

        return max(0,(int) floor(($blok->end_time->getTimestamp() - $blok->start_time->getTimestamp()) / 60));
    }

    private function formatBlok(ScheduleBlock $blok): array
    {
        return 
        [
            'id' => $blok->id,
            'task_id' => $blok->task_id,
            'task_title' => $blok->task?->title,
            'start_time' => $blok->start_time?->toDateTimeString(),
            'end_time' => $blok->end_time?->toDateTimeString(),
            'block_status' => $blok->block_status,
        ];
    }
}
