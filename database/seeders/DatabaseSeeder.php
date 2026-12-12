<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Membuat akun mahasiswa contoh
        $user = User::firstOrCreate(
            ['email' => 'mahasiswa@example.com'],
            [
                'name' => 'Mahasiswa KuyFokus',
                'password' => Hash::make('password123'),
            ]
        );

        // Akun tambahan untuk pengujian API
        User::firstOrCreate(
            ['email' => 'hidayat@gmail.com'],
            [
                'name' => 'Hidayat',
                'password' => Hash::make('password123'),
            ]
        );

        User::firstOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('admin123'),
            ]
        );

        // 2. Membuat jadwal waktu luang mingguan
        $availabilities = [
            ['day_of_week' => 'Senin', 'start_time' => '15:00:00', 'end_time' => '17:00:00'],
            ['day_of_week' => 'Selasa', 'start_time' => '19:00:00', 'end_time' => '21:00:00'],
            ['day_of_week' => 'Rabu', 'start_time' => '15:00:00', 'end_time' => '17:00:00'],
            ['day_of_week' => 'Jumat', 'start_time' => '13:00:00', 'end_time' => '16:00:00'],
            ['day_of_week' => 'Sabtu', 'start_time' => '09:00:00', 'end_time' => '12:00:00'],
        ];

        foreach ($availabilities as $availability) {
            $user->availabilityWeeklies()->firstOrCreate([
                'day_of_week' => $availability['day_of_week'],
                'start_time'  => $availability['start_time'],
                'end_time'    => $availability['end_time'],
            ]);
        }

        // 3. Membuat contoh tugas
        $tasks = [
            [
                'title' => 'Laporan Basis Data',
                'course_name' => 'Basis Data',
                'deadline' => Carbon::now()->addDays(2),
                'estimated_minutes' => 120,
                'remaining_minutes' => 120,
                'work_type' => 'Sprint',
                'priority' => 'Tinggi',
                'notes' => 'Menyelesaikan laporan praktikum basis data.',
                'status' => 'Belum Terjadwal',
            ],
            [
                'title' => 'Tugas Pemrograman Web',
                'course_name' => 'Pemrograman Web',
                'deadline' => Carbon::now()->addDays(5),
                'estimated_minutes' => 150,
                'remaining_minutes' => 150,
                'work_type' => 'Flexible',
                'priority' => 'Sedang',
                'notes' => 'Mengerjakan fitur dan dokumentasi aplikasi.',
                'status' => 'Belum Terjadwal',
            ],
            [
                'title' => 'Makalah Rekayasa Perangkat Lunak',
                'course_name' => 'Rekayasa Perangkat Lunak',
                'deadline' => Carbon::now()->addDays(7),
                'estimated_minutes' => 200,
                'remaining_minutes' => 200,
                'work_type' => 'Flexible',
                'priority' => 'Sedang',
                'notes' => 'Menyusun makalah kelompok.',
                'status' => 'Belum Terjadwal',
            ],
            [
                'title' => 'Presentasi Analisis Sistem',
                'course_name' => 'Analisis Sistem',
                'deadline' => Carbon::now()->addDays(10),
                'estimated_minutes' => 90,
                'remaining_minutes' => 90,
                'work_type' => 'Sprint',
                'priority' => 'Rendah',
                'notes' => 'Menyiapkan materi presentasi.',
                'status' => 'Belum Terjadwal',
            ],
        ];

        foreach ($tasks as $task) {
            $user->tasks()->firstOrCreate(
                ['title' => $task['title']],
                $task
            );
        }
    }
}
