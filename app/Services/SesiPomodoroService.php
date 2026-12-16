<?php

namespace App\Services;

use App\Models\FocusSession;
use App\Models\Task;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SesiPomodoroService
{
    private const STATUS_SELESAI = 'Selesai';
    private const STATUS_BERJALAN = 'SedangBerlangsung';
    private const STATUS_BATAL = 'Batal';

    private const METODE_POMODORO = [
        'Micro' => 
        [
            'focus_minutes' => 15,
            'focus_range' => ['min' => 10, 'max' => 15],
            'short_break_minutes' => 5,
            'short_break_range' => ['min' => 2, 'max' => 5],
            'long_break_minutes' => 15,
            'long_break_range' => ['min' => 15, 'max' => 15],
            'long_break_after_cycles' => 4,
            'description' => 'Sesi singkat untuk mulai mengerjakan tugas dan menjaga energi.',
        ],
        'Klasik' => 
        [
            'focus_minutes' => 25,
            'focus_range' => ['min' => 25, 'max' => 25],
            'short_break_minutes' => 5,
            'short_break_range' => ['min' => 5, 'max' => 5],
            'long_break_minutes' => 20,
            'long_break_range' => ['min' => 15, 'max' => 30],
            'long_break_after_cycles' => 4,
            'description' => 'Pola seimbang untuk tugas harian dan menjaga konsistensi.',
        ],
        'Akademik' => 
        [
            'focus_minutes' => 45,
            'focus_range' => ['min' => 45, 'max' => 45],
            'short_break_minutes' => 15,
            'short_break_range' => ['min' => 15, 'max' => 15],
            'long_break_minutes' => 30,
            'long_break_range' => ['min' => 30, 'max' => 30],
            'long_break_after_cycles' => 4,
            'description' => 'Sesi panjang untuk memahami materi, membaca, dan mengerjakan soal.',
        ],
        'JamEfektif' => 
        [
            'focus_minutes' => 50,
            'focus_range' => ['min' => 50, 'max' => 50],
            'short_break_minutes' => 10,
            'short_break_range' => ['min' => 10, 'max' => 10],
            'long_break_minutes' => 25,
            'long_break_range' => ['min' => 20, 'max' => 30],
            'long_break_after_cycles' => 4,
            'description' => 'Sesi fokus menengah untuk pekerjaan yang membutuhkan ritme stabil.',
        ],
        'DeskTime' => 
        [
            'focus_minutes' => 52,
            'focus_range' => ['min' => 52, 'max' => 52],
            'short_break_minutes' => 17,
            'short_break_range' => ['min' => 17, 'max' => 17],
            'long_break_minutes' => 30,
            'long_break_range' => ['min' => 30, 'max' => 30],
            'long_break_after_cycles' => 4,
            'description' => 'Pola fokus untuk pekerjaan kreatif dan analitis.',
        ],
        'DeepWork' => 
        [
            'focus_minutes' => 90,
            'focus_range' => ['min' => 90, 'max' => 90],
            'short_break_minutes' => 25,
            'short_break_range' => ['min' => 20, 'max' => 30],
            'long_break_minutes' => 50,
            'long_break_range' => ['min' => 45, 'max' => 60],
            'long_break_after_cycles' => 4,
            'description' => 'Sesi panjang untuk coding, riset, dan pekerjaan yang kompleks.',
        ],
    ];

    public function __construct( private TugasService $tugasService, private PenjadwalanService $penjadwalanService, 
                                 private PenilaianTugasService $penilaianTugasService ) {}

    public function daftarMetodePomodoro(): array
    {
        return array_keys(self::METODE_POMODORO);
    }

    public function detailMetodePomodoro(string $method): array
    {
        if (!isset(self::METODE_POMODORO[$method])) {
            throw ValidationException::withMessages([
                'method' => 'Metode Pomodoro yang dipilih tidak valid.',
            ]);
        }

        return array_merge( ['method' => $method], self::METODE_POMODORO[$method] );
    }

    public function rekomendasiMetode(int $userId, array $taskIds = []): array
    {
        $query = Task::query()->where('user_id', $userId)->where('status', '!=', 'Selesai')->where('remaining_minutes', '>', 0);

        if ($taskIds !== []) {
            $taskIds = array_values(array_unique(array_map('strval', $taskIds)));
            $query->whereIn('id', $taskIds);
        }

        $daftarTugas = $query->orderBy('deadline')->get();

        if ($taskIds !== [] && $daftarTugas->count() !== count($taskIds)) {
            throw ValidationException::withMessages([ 'task_ids' => 'Satu atau lebih tugas tidak ditemukan, sudah selesai, atau bukan milik pengguna ini.', ]);
        }

        return $daftarTugas->map(function (Task $tugas) use ($userId): array {
            $penilaian = $this->penilaianTugasService->nilaiTugas($tugas, $userId);

            return [
                'task' => 
                [
                    'id' => $tugas->id,
                    'title' => $tugas->title,
                    'course_name' => $tugas->course_name,
                    'deadline' => $tugas->deadline?->toDateTimeString(),
                    'remaining_minutes' => (int) $tugas->remaining_minutes,
                    'work_type' => $tugas->work_type,
                    'priority' => $penilaian['priority'],
                    'load_ratio_percent' => $penilaian['load_ratio_percent'],
                    'available_minutes_until_deadline' => $penilaian['available_minutes_until_deadline'],
                ],
                'recommended_methods' => $this->susunRekomendasiMetode($tugas, $penilaian),
            ];
        })->all();
    }

    private function susunRekomendasiMetode(Task $tugas, array $penilaian): array
    {
        $skor = 
        [
            'Micro' => 10,
            'Klasik' => 35,
            'Akademik' => 10,
            'JamEfektif' => 10,
            'DeskTime' => 10,
            'DeepWork' => 10,
        ];

        $prioritas = $penilaian['priority'];
        $rasioBeban = (float) ($penilaian['load_ratio_percent'] ?? 0);
        $sisaMenit = (int) $tugas->remaining_minutes;
        $jenisPekerjaan = strtolower((string) $tugas->work_type);

        $deadline = $tugas->deadline instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($tugas->deadline) 
                    : new DateTimeImmutable((string) $tugas->deadline);

        if ($deadline->format('H:i:s') === '00:00:00') {
            $deadline = $deadline->setTime(23, 59, 59);
        }

        $hariTersisa = (int) floor( ($deadline->getTimestamp() - (new DateTimeImmutable())->getTimestamp()) / 86400 );

        $teksTugas = strtolower(implode(' ', [ (string) $tugas->title, (string) $tugas->course_name, (string) $tugas->notes, ]));

        if ($prioritas === 'Tinggi') {
            $skor['Micro'] += 25;
            $skor['Klasik'] += 15;
        } elseif ($prioritas === 'Sedang') {
            $skor['Klasik'] += 10;
            $skor['Akademik'] += 10;
        }

        if ($hariTersisa <= 2) {
            $skor['Micro'] += 25;
            $skor['Klasik'] += 20;
            $skor['DeepWork'] -= 15;
        } elseif ($hariTersisa <= 7) {
            $skor['Klasik'] += 10;
            $skor['JamEfektif'] += 10;
        } else {
            $skor['DeepWork'] += 10;
        }

        if ($rasioBeban >= 75) {
            $skor['Micro'] += 20;
            $skor['Klasik'] += 10;
        } elseif ($rasioBeban >= 40) {
            $skor['Akademik'] += 10;
            $skor['JamEfektif'] += 10;
        }

        if ($sisaMenit <= 25) {
            $skor['Micro'] += 20;
        } elseif ($sisaMenit >= 50) {
            $skor['JamEfektif'] += 20;
            $skor['DeskTime'] += 10;
            $skor['Akademik'] += 10;
        }

        if ($sisaMenit >= 90) {
            $skor['DeepWork'] += 25;
            $skor['DeskTime'] += 10;
        }

        if ($jenisPekerjaan === 'flexible') {
            $skor['Micro'] += 20;
            $skor['Klasik'] += 20;
        } else {
            $skor['JamEfektif'] += 10;
            $skor['DeepWork'] += 15;
        }

        if (trim((string) $tugas->course_name) !== '') {
            $skor['Akademik'] += 25;
        }

        if (preg_match('/(belajar|materi|membaca|buku|soal|ujian|kuis|makalah|praktikum)/', $teksTugas)) {
            $skor['Akademik'] += 25;
        }

        if (preg_match('/(coding|program|kode|debug|riset|research|algoritma|arsitektur)/', $teksTugas)) {
            $skor['DeepWork'] += 35;
        }

        if (preg_match('/(desain|design|analisis|analysis|artikel|menulis|konten|visual|prototype|ui|ux)/', $teksTugas)) {
            $skor['DeskTime'] += 35;
        }

        if ($jenisPekerjaan === 'flexible') {
            foreach ($skor as $method => $nilai) {
                if (self::METODE_POMODORO[$method]['focus_minutes'] > 25) {
                    unset($skor[$method]);
                }
            }
        }

        $rekomendasi = [];

        foreach ($skor as $method => $nilai) {
            $rekomendasi[] = array_merge( $this->detailMetodePomodoro($method),
                             [ 'score' => $nilai, 'reason' => $this->alasanRekomendasi( $method, $prioritas, $hariTersisa, $sisaMenit, $jenisPekerjaan ), ] );
        }

        usort( $rekomendasi, fn (array $a, array $b): int => $b['score'] <=> $a['score'] );

        return array_slice($rekomendasi, 0, 3);
    }

    private function alasanRekomendasi( string $method, string $prioritas, int $hariTersisa, int $sisaMenit, string $jenisPekerjaan ): string {
        return match ($method) {
            'Micro' => ($prioritas === 'Tinggi' || $hariTersisa <= 2) ? 'Deadline atau beban tugas cukup mendesak, sehingga sesi singkat lebih mudah disisipkan.'
                                                                      : 'Sesi singkat cocok untuk memulai tugas atau mengerjakannya secara bertahap.',
            'Klasik' => 'Pilihan seimbang untuk menjaga konsistensi pengerjaan tugas.',
            'Akademik' => 'Cocok untuk tugas perkuliahan yang membutuhkan waktu memahami materi dan mengerjakan soal.',
            'JamEfektif' => $sisaMenit >= 50 ? 'Sisa estimasi cukup panjang untuk dikerjakan dalam sesi fokus menengah.'
                                             : 'Memberikan waktu fokus yang stabil tanpa sesi terlalu panjang.',
            'DeskTime' => 'Cocok untuk pekerjaan kreatif, penulisan, desain, atau analisis.',
            'DeepWork' => $jenisPekerjaan === 'sprint' && $sisaMenit >= 90 ? 'Jenis Sprint dan sisa estimasi yang besar mendukung sesi fokus mendalam.'
                                                                           : 'Cocok untuk pekerjaan kompleks yang membutuhkan konsentrasi panjang.',
            default => 'Metode ini dapat digunakan untuk membantu mengatur waktu fokus.',
        };
    }

    public function daftarSesi(int $userId, int $jumlah = 50): array
    {
        return FocusSession::query()->with(['task', 'scheduleBlock'])->where('user_id', $userId)->latest('started_at')->limit($jumlah)->get()
                                    ->map(fn (FocusSession $sesi): array => $this->formatSesi($sesi))->all();
    }

    public function sesiBerjalan(int $userId): ?FocusSession
    {
        return FocusSession::query()->with(['task', 'scheduleBlock'])->where('user_id', $userId)->where('session_status', self::STATUS_BERJALAN)
                                    ->latest('started_at')->first();
    }

    public function dataSesiBerjalan(int $userId): ?array
    {
        $sesi = $this->sesiBerjalan($userId);

        return $sesi === null ? null : $this->formatSesi($sesi);
    }

    public function mulaiSesi( int $userId, int|string $taskId, int|string $blockId, string $method ): FocusSession {
        return DB::transaction(function () use ($userId, $taskId, $blockId, $method): FocusSession {
            if ($this->sesiBerjalan($userId) !== null) {
                throw ValidationException::withMessages([ 'focus_session' => 'Masih ada sesi fokus yang berjalan.', ]);
            }

            if (!isset(self::METODE_POMODORO[$method])) {
                throw ValidationException::withMessages([ 'method' => 'Metode Pomodoro yang dipilih tidak valid.', ]);
            }

            $tugas = $this->tugasService->cariTugas($userId, $taskId);

            if ($tugas === null) {
                throw ValidationException::withMessages([ 'task_id' => 'Tugas tidak ditemukan.', ]);
            }

            if ($tugas->status === 'Selesai' || (int) $tugas->remaining_minutes <= 0) {
                throw ValidationException::withMessages([ 'task_id' => 'Tugas selesai atau tidak memiliki sisa estimasi.', ]);
            }

            $penilaian = $this->penilaianTugasService->nilaiTugas($tugas, $userId);
            $metodeRekomendasi = array_column( $this->susunRekomendasiMetode($tugas, $penilaian), 'method' );

            if (!in_array($method, $metodeRekomendasi, true)) {
                throw ValidationException::withMessages([ 'method' => 'Pilih salah satu metode yang direkomendasikan untuk tugas ini.', ]);
            }

            $blok = $this->penjadwalanService->ambilBlokUntukTugas( $userId, $taskId, $blockId, false );

            if ($blok === null || $blok->start_time === null || $blok->end_time === null) {
                throw ValidationException::withMessages([ 'schedule_block_id' => 'Blok jadwal tidak ditemukan atau sudah selesai/terlewat. Silakan susun ulang jadwal terlebih dahulu.', ]);
            }

            $sekarang = new DateTimeImmutable();
            $waktuMulaiBlok = DateTimeImmutable::createFromInterface($blok->start_time);
            $waktuSelesaiBlok = DateTimeImmutable::createFromInterface($blok->end_time);
            $durasiFokus = self::METODE_POMODORO[$method]['focus_minutes'];

            if (strtolower((string) $tugas->work_type) === 'flexible' && $durasiFokus > 25) {
                throw ValidationException::withMessages([ 'method' => 'Tugas Flexible menggunakan blok fokus maksimal 25 menit. Pilih Micro atau Klasik.', ]);
            }

            if ($blok->block_status !== 'Berjalan') {
                $blok->block_status = 'Berjalan';
                $blok->save();
            }

            if (strtolower((string) $tugas->work_type) === 'sprint') {
                $sesiSebelumnya = FocusSession::query()->where('user_id', $userId)->where('schedule_block_id', $blok->id)->where('session_status', self::STATUS_SELESAI)
                                                       ->latest('ended_at')->first();

                if ($sesiSebelumnya !== null && $sesiSebelumnya->ended_at !== null) {
                    $istirahat = self::METODE_POMODORO[$sesiSebelumnya->method]['short_break_minutes'] ?? 5;

                    if ($sesiSebelumnya->ended_at->greaterThan(now()->subMinutes($istirahat))) {
                        throw ValidationException::withMessages([ 'focus_session' => 'Waktu istirahat dari sesi sebelumnya belum selesai.', ]);
                    }
                }
            }

            $sesi = new FocusSession();
            $sesi->user_id = $userId;
            $sesi->task_id = $tugas->id;
            $sesi->schedule_block_id = $blok->id;
            $sesi->started_at = $sekarang;
            $sesi->ended_at = null;
            $sesi->method = $method;
            $sesi->session_status = self::STATUS_BERJALAN;
            $sesi->save();

            return $sesi->refresh();
        });
    }

    public function selesaikanSesi(int $userId, int|string $sessionId): array
    {
        return DB::transaction(function () use ($userId, $sessionId): array {
            $sesi = FocusSession::query()->where('user_id', $userId)->whereKey($sessionId)->lockForUpdate()->first();

            if ($sesi === null) {
                throw ValidationException::withMessages([ 'focus_session' => 'Sesi fokus tidak ditemukan.', ]);
            }

            if ($sesi->session_status !== self::STATUS_BERJALAN || $sesi->ended_at !== null) {
                throw ValidationException::withMessages([ 'focus_session' => 'Sesi fokus ini tidak sedang berlangsung.', ]);
            }

            $waktuMulai = $sesi->started_at instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($sesi->started_at) 
                                                                         : new DateTimeImmutable((string) $sesi->started_at);

            $metode = self::METODE_POMODORO[$sesi->method] ?? self::METODE_POMODORO['Klasik'];
            $waktuSelesai = new DateTimeImmutable();
            $batasAkhirSesi = $waktuMulai->modify('+' . $metode['focus_minutes'] . ' minutes');
            $blok = $sesi->scheduleBlock;

            if ($waktuSelesai > $batasAkhirSesi) {
                $waktuSelesai = $batasAkhirSesi;
            }

            $durasi = (int) floor( ($waktuSelesai->getTimestamp() - $waktuMulai->getTimestamp()) / 60 );

            if ($durasi < 1) {
                throw ValidationException::withMessages([ 'focus_session' => 'Sesi perlu berjalan setidaknya satu menit sebelum diselesaikan.', ]);
            }

            $sesi->ended_at = $waktuSelesai;
            $sesi->session_status = self::STATUS_SELESAI;
            $sesi->save();

            $this->tugasService->kurangiSisaEstimasi( $userId, $sesi->task_id, $durasi, false );

            $tugasSetelahFokus = $this->tugasService->cariTugas( $userId, $sesi->task_id );

            if ($blok !== null) {
                $jenisPekerjaan = strtolower((string) $tugasSetelahFokus?->work_type);
                $sisaEstimasi = (int) $tugasSetelahFokus?->remaining_minutes;

                if ($sisaEstimasi <= 0) {
                    if ($blok->start_time !== null && $waktuSelesai >= DateTimeImmutable::createFromInterface($blok->start_time)) {
                        $blok->end_time = $waktuSelesai;
                    }
                    $blok->block_status = 'Selesai';
                    $blok->save();
                } elseif ($jenisPekerjaan === 'flexible') {
                    if ($blok->start_time !== null && $waktuSelesai >= DateTimeImmutable::createFromInterface($blok->start_time)) {
                        $akhirIstirahat = $waktuSelesai->modify( '+' . $metode['short_break_minutes'] . ' minutes' );

                        if ($akhirIstirahat > DateTimeImmutable::createFromInterface($blok->end_time)) {
                            $akhirIstirahat = DateTimeImmutable::createFromInterface($blok->end_time);
                        }

                        $blok->end_time = $akhirIstirahat;
                    }
                    $blok->block_status = 'Selesai';
                    $blok->save();
                } elseif ($blok->end_time <= now()) {
                    $blok->block_status = 'Terlewat';
                    $blok->save();
                }
            }

            $this->penjadwalanService->susunUlang($userId);

            return [ 'session' => $this->formatSesi($sesi->refresh()), 'duration_minutes' => $durasi, 'task' => $this->formatTugas( 
                    $this->tugasService->cariTugas($userId, $sesi->task_id) ), ];
        });
    }

    public function batalkanSesi(int $userId, int|string $sessionId): FocusSession
    {
        return DB::transaction(function () use ($userId, $sessionId): FocusSession {
            $sesi = FocusSession::query()->where('user_id', $userId)->whereKey($sessionId)->lockForUpdate()->first();

            if ( $sesi === null || $sesi->session_status !== self::STATUS_BERJALAN || $sesi->ended_at !== null ) {
                throw ValidationException::withMessages([ 'focus_session' => 'Sesi fokus yang sedang berlangsung tidak ditemukan.', ]);
            }

            $sesi->ended_at = now();
            $sesi->session_status = self::STATUS_BATAL;
            $sesi->save();

            $perluSusunUlang = false;

            if ($sesi->scheduleBlock !== null) {
                $sekarang = now();
                $blok = $sesi->scheduleBlock;

                if ($blok->end_time !== null && $blok->end_time <= $sekarang) {
                    $blok->block_status = 'Terlewat';
                    $perluSusunUlang = true;
                } else {
                    $blok->block_status = ($blok->start_time !== null && $blok->start_time <= $sekarang)
                        ? 'Berjalan'
                        : 'Terjadwal';
                }

                $blok->save();
            }

            if ($perluSusunUlang) {
                $this->penjadwalanService->susunUlang($userId);
            }

            return $sesi->refresh();
        });
    }

    public function hapusSesi(int $userId, int|string $sessionId): bool
    {
        return DB::transaction(function () use ($userId, $sessionId): bool {
            $sesi = FocusSession::query()->where('user_id', $userId)->whereKey($sessionId)->lockForUpdate()->first();

            if ($sesi === null) {
                return false;
            }

            if ($sesi->session_status === self::STATUS_BERJALAN || $sesi->ended_at === null) {
                throw ValidationException::withMessages([ 'focus_session' => 'Sesi yang sedang berjalan harus dibatalkan sebelum dihapus.', ]);
            }

            if ($sesi->session_status === self::STATUS_SELESAI) {
                $durasi = max(0, (int) floor( ($sesi->ended_at->getTimestamp() - $sesi->started_at->getTimestamp()) / 60 ));

                if ($durasi > 0) {
                    $this->tugasService->tambahkanKembaliSisaEstimasi( $userId, $sesi->task_id, $durasi, false );
                }
            }

            $blok = $sesi->scheduleBlock;
            $sesi->delete();

            if ($blok !== null && $blok->block_status === 'Selesai') {
                $blok->block_status = 'Terlewat';
                $blok->save();
            }

            $this->penjadwalanService->susunUlang($userId);

            return true;
        });
    }

    public function totalMenitFokus(int $userId): int
    {
        $sesiSelesai = FocusSession::query()->where('user_id', $userId)->where('session_status', self::STATUS_SELESAI)->whereNotNull('ended_at')
                                            ->get(['started_at', 'ended_at']);

        return $sesiSelesai->sum(function (FocusSession $sesi): int {
            if ($sesi->started_at === null || $sesi->ended_at === null) {
                return 0;
            }

            return max(0, (int) floor( ($sesi->ended_at->getTimestamp() - $sesi->started_at->getTimestamp()) / 60 ) );
        });
    }

    public function jumlahSesiFokusHariIni(int $userId): int
    {
        return FocusSession::query()->where('user_id', $userId)->where('session_status', self::STATUS_SELESAI)->whereNotNull('ended_at')
                                    ->whereDate('ended_at', today())->count();
    }

    public function totalMenitFokusHariIni(int $userId): int
    {
        $awalHari = now()->startOfDay();
        $akhirHari = now()->endOfDay();

        return FocusSession::query()->where('user_id', $userId)->where('session_status', self::STATUS_SELESAI)->whereNotNull('ended_at')
                                    ->whereBetween('ended_at', [$awalHari, $akhirHari])->get(['started_at', 'ended_at'])
                                    ->sum(function (FocusSession $sesi): int {
                if ($sesi->started_at === null || $sesi->ended_at === null) {
                    return 0;
                }

                return max(0, (int) floor( ( $sesi->ended_at->getTimestamp() - $sesi->started_at->getTimestamp()) / 60 ) );
            });
    }

    public function dataSesi(FocusSession $sesi): array
    {
        return $this->formatSesi($sesi);
    }

    private function formatSesi(FocusSession $sesi): array
    {
        $durasi = 0;

        if ( $sesi->session_status === self::STATUS_SELESAI && $sesi->started_at !== null && $sesi->ended_at !== null ) {
            $durasi = max(0, (int) floor( ( $sesi->ended_at->getTimestamp() - $sesi->started_at->getTimestamp()) / 60 ) );
        }

        return 
        [
            'id' => $sesi->id,
            'task_id' => $sesi->task_id,
            'task_title' => $sesi->task?->title,
            'schedule_block_id' => $sesi->schedule_block_id,
            'started_at' => $sesi->started_at?->toDateTimeString(),
            'ended_at' => $sesi->ended_at?->toDateTimeString(),
            'duration_minutes' => $durasi,
            'method' => $sesi->method,
            'session_status' => $sesi->session_status,
            'pomodoro' => $this->detailMetodePomodoro(
                isset(self::METODE_POMODORO[$sesi->method]) ? $sesi->method : 'Klasik'
            ),
        ];
    }

    private function formatTugas(?Task $tugas): ?array
    {
        if ($tugas === null) {
            return null;
        }

        return 
        [
            'id' => $tugas->id,
            'title' => $tugas->title,
            'remaining_minutes' => (int) $tugas->remaining_minutes,
            'status' => $tugas->status,
        ];
    }
}