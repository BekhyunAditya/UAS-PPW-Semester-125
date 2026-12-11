<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RapatSeeder extends Seeder
{
    public function run(): void
    {
        $sekretaris = User::where('role', 'SEKRETARIS')->firstOrFail()->id;

        // 9990000013 sengaja tidak punya absensi sama sekali.
        $anggota = User::where('nim', '<>', '9990000013')->orderBy('id')->pluck('id');

        // [agenda, lokasi, waktu mulai, status]
        $rapat = [
            ['Rapat Pleno Awal Kepengurusan', 'Ruang Serbaguna Lantai 2', now()->subDays(45)->setTime(15, 0), 'SELESAI'],
            ['Evaluasi Program Kerja Bulanan', 'Ruang Kelas A-101', now()->subDays(28)->setTime(16, 0), 'SELESAI'],
            ['Persiapan Danus Akhir Tahun', 'Sekretariat', now()->subDays(14)->setTime(15, 30), 'SELESAI'],
            ['Koordinasi Open Recruitment', 'Ruang Kelas A-102', now()->subHour(), 'BERLANGSUNG'],
        ];

        foreach ($rapat as $i => [$agenda, $lokasi, $mulai, $status]) {
            $berlangsung = $status === 'BERLANGSUNG';

            $idRapat = DB::table('rapat')->insertGetId([
                'id_divisi' => null,
                'dibuat_oleh' => $sekretaris,
                'agenda' => $agenda,
                'deskripsi' => "Pembahasan: {$agenda}.",
                'lokasi' => $lokasi,
                'mulai' => $mulai,
                'selesai' => $mulai->copy()->addHours(2),
                'status' => $status,
                // Kode absensi demo untuk rapat yang sedang berlangsung: 123456
                'kode_absensi_hash' => $berlangsung ? Hash::make('123456') : null,
                'absensi_dibuka_pada' => $mulai,
                'absensi_ditutup_pada' => $berlangsung ? null : $mulai->copy()->addMinutes(30),
                'sesi_absensi_aktif' => $berlangsung,
            ]);

            foreach ($anggota as $j => $idUser) {
                // Sebagian anggota tidak tercatat di tiap rapat.
                if (($i + $j) % 6 === 5) {
                    continue;
                }

                $kehadiran = match (($i * 3 + $j) % 7) {
                    5 => 'IZIN',
                    6 => 'ALPA',
                    default => 'HADIR',
                };

                // Selama sesi masih terbuka, belum ada yang bisa dinyatakan alpa.
                if ($berlangsung && $kehadiran === 'ALPA') {
                    continue;
                }

                DB::table('absensi')->insertGetId([
                    'id_rapat' => $idRapat,
                    'id_user' => $idUser,
                    'status' => $kehadiran,
                    'waktu_absen' => $kehadiran === 'HADIR' ? $mulai->copy()->addMinutes($j) : null,
                    'dicatat_oleh' => $sekretaris,
                    'keterangan' => $kehadiran === 'IZIN' ? 'Ada jadwal kuliah pengganti.' : null,
                ]);
            }
        }
    }
}
