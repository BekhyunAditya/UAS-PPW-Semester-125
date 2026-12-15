<?php

namespace Database\Seeders;

use App\Models\AcademicSchedule;
use App\Models\BookingRequest;
use App\Models\Lecturer;
use App\Models\Pj;
use App\Models\Room;
use App\Models\ScheduleOccurrence;
use App\Models\Subject;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Seeder demo hanya untuk lokal/pengujian.');
        }

        $today = CarbonImmutable::now(config('app.timezone'))->startOfDay();

        // --- Ruang & lab (kode memakai tanda hubung karena validasi alpha_dash) ---
        $rooms = [
            ['SIM-LAB-01', 'Lab Komputer', 'Gedung Simulasi Alfa', 1, 24],
            ['SIM-LAB-02', 'Lab Komputer', 'Gedung Simulasi Alfa', 1, 26],
            ['SIM-LAB-03', 'Lab Komputer', 'Gedung Simulasi Alfa', 1, 32],
            ['SIM-LAB-04', 'Lab Komputer', 'Gedung Simulasi Alfa', 2, 20],
            ['SIM-LAB-05', 'Lab Komputer', 'Gedung Simulasi Alfa', 2, 28],
            ['SIM-KLS-01', 'Ruang Kelas', 'Gedung Simulasi Beta', 1, 36],
            ['SIM-KLS-02', 'Ruang Kelas', 'Gedung Simulasi Beta', 1, 42],
            ['SIM-KLS-03', 'Ruang Kelas', 'Gedung Simulasi Beta', 1, 48],
            ['SIM-KLS-04', 'Ruang Kelas', 'Gedung Simulasi Beta', 2, 34],
            ['SIM-KLS-05', 'Ruang Kelas', 'Gedung Simulasi Beta', 2, 44],
        ];
        foreach ($rooms as [$code, $type, $building, $floor, $capacity]) {
            Room::updateOrCreate(['room_code' => $code], [
                'type' => $type,
                'building' => $building,
                'floor' => $floor,
                'capacity' => $capacity,
                'facilities' => $type === 'Lab Komputer'
                    ? ['Komputer', 'AC', 'Wi-Fi', 'Proyektor']
                    : ['Smart TV', 'AC', 'Wi-Fi'],
            ]);
        }

        // --- Mata kuliah dummy (non-sensitif, ilustrasi Prodi Ilmu Komputer) ---
        $subjects = [
            'CS-101' => 'Interaksi Manusia dan Komputer',
            'CS-102' => 'Teknologi dan Masyarakat',
            'CS-103' => 'Pemrograman Berorientasi Objek',
            'CS-104' => 'Perancangan dan Pemrograman Web',
            'CS-105' => 'Metode Numerik',
            'CS-106' => 'Basis Data',
            'CS-107' => 'Pengantar Kecerdasan Buatan',
            'CS-108' => 'Etika Profesi TI',
        ];
        foreach ($subjects as $code => $name) {
            Subject::updateOrCreate(['subject_code' => $code], ['name' => $name]);
        }

        // --- Dosen dummy (nama fiktif untuk keperluan demo/QA) ---
        $lecturers = [
            'DSN-01' => 'Dr. Adi Nugroho',
            'DSN-02' => 'Rina Kusuma, M.Kom.',
            'DSN-03' => 'Budi Santoso, M.T.',
            'DSN-04' => 'Siti Rahmawati, M.Kom.',
            'DSN-05' => 'Hendra Wijaya, Ph.D.',
            'DSN-06' => 'Dewi Lestari, M.Cs.',
        ];
        foreach ($lecturers as $code => $name) {
            Lecturer::updateOrCreate(['lecturer_code' => $code], ['name' => $name]);
        }

        // --- Akun PJ & penugasan ---
        $pj1 = $this->pjUser('pj1@matra.test', 'PJ Demo Satu');
        $pj2 = $this->pjUser('pj2@matra.test', 'PJ Demo Dua');
        $assign = [
            ['PJ-001', $pj1, 'CS-104'], // Perancangan dan Pemrograman Web
            ['PJ-002', $pj1, 'CS-102'], // Teknologi dan Masyarakat
            ['PJ-003', $pj2, 'CS-106'], // Basis Data
        ];
        foreach ($assign as [$code, $user, $subject]) {
            Pj::updateOrCreate(['pj_code' => $code], [
                'user_id' => $user->id,
                'subject_code' => $subject,
                'effective_from' => $today->subMonth()->toDateString(),
                'effective_to' => null,
            ]);
        }

        // --- Jadwal mingguan demo (8 pekan ke depan) ---
        if (AcademicSchedule::query()->exists()) {
            return; // jadwal sudah pernah dibuat; hindari duplikasi pada seed ulang
        }

        $weekly = [
            // subject_code, lecturer_code, room_code, hari (1=Senin..5=Jumat), mulai, selesai

            // === Senin (1) ===
            ['CS-103', 'DSN-01', 'SIM-LAB-03', 1, '10:15', '12:45'], // Pemrograman Berorientasi Objek
            ['CS-106', 'DSN-02', 'SIM-LAB-02', 1, '13:15', '15:45'], // Basis Data

            // === Selasa (2) ===
            ['CS-107', 'DSN-04', 'SIM-LAB-02', 2, '07:45', '10:15'], // Pengantar Kecerdasan Buatan
            ['CS-105', 'DSN-02', 'SIM-LAB-03', 2, '10:15', '12:45'], // Metode Numerik

            // === Rabu (3) ===
            ['CS-104', 'DSN-03', 'SIM-LAB-04', 3, '07:45', '10:15'], // Perancangan dan Pemrograman Web
            ['CS-102', 'DSN-04', 'SIM-KLS-02', 3, '13:30', '15:10'], // Teknologi dan Masyarakat

            // === Kamis (4) ===
            ['CS-101', 'DSN-05', 'SIM-LAB-04', 4, '07:45', '10:15'], // Interaksi Manusia dan Komputer
        ];

        $created = [];
        foreach ($weekly as [$subject, $lecturer, $room, $dow, $start, $end]) {
            $created[] = $this->schedule($subject, $lecturer, $room, $dow, $start.':00', $end.':00', $today);
        }

        // Contoh alur peminjaman: satu pertemuan CS-102 dilepas PJ 1 -> tersedia untuk diajukan,
        // lalu PJ 2 mengajukan peminjaman CS-106 (status PENDING untuk Admin).
        $sampleSchedule = collect($created)->firstWhere('subject_code', 'CS-102') ?? $created[0];
        $released = $sampleSchedule->occurrences()->orderBy('occurrence_date')
            ->where('occurrence_date', '>', $today->toDateString())->skip(1)->first();
        if ($released) {
            $released->update(['status' => ScheduleOccurrence::STATUS_AVAILABLE]);
            BookingRequest::create([
                'occurrence_id' => $released->id,
                'subject_code' => 'CS-106',
                'requested_by' => $pj2->id,
                'purpose' => 'Kelas pengganti Basis Data (data contoh).',
                'status' => BookingRequest::STATUS_PENDING,
            ]);
        }
    }

    private function pjUser(string $email, string $name): User
    {
        $user = User::firstOrNew(['email' => $email]);
        if ($user->exists) {
            if (! $user->isPj()) {
                throw new \RuntimeException('Email demo sudah digunakan oleh role lain.');
            }
            return $user;
        }
        $user->forceFill([
            'name' => $name,
            'role' => User::ROLE_PJ,
            'password' => env('SEED_PJ_PASSWORD', 'Pj#123456'),
        ])->save();

        return $user;
    }

    private function schedule(string $subject, string $lecturer, string $room, int $dow, string $start, string $end, CarbonImmutable $today): AcademicSchedule
    {
        $from = $today->addDay();
        $to = $from->addWeeks(8);
        $schedule = AcademicSchedule::create([
            'subject_code' => $subject,
            'lecturer_code' => $lecturer,
            'room_code' => $room,
            'day_of_week' => $dow,
            'start_time' => $start,
            'end_time' => $end,
            'effective_from' => $from->toDateString(),
            'effective_to' => $to->toDateString(),
        ]);

        $first = $from->addDays(($dow - $from->dayOfWeekIso + 7) % 7);
        $now = CarbonImmutable::now(config('app.timezone'));
        for ($date = $first; $date->lte($to); $date = $date->addWeek()) {
            $deadline = $date->subDay()->endOfDay()->startOfSecond();
            $schedule->occurrences()->create([
                'room_code' => $room,
                'occurrence_date' => $date->toDateString(),
                'start_time' => $start,
                'end_time' => $end,
                'confirmation_deadline' => $deadline,
                'status' => $deadline->lt($now)
                    ? ScheduleOccurrence::STATUS_AVAILABLE
                    : ScheduleOccurrence::STATUS_PENDING_CONFIRMATION,
            ]);
        }

        return $schedule;
    }
}
