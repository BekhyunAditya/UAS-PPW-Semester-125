<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DivisiSeeder extends Seeder
{
    public function run(): void
    {
        $divisi = [
            'Akademik' => 'Mengelola kelompok belajar dan kegiatan keilmuan.',
            'Sosial Masyarakat' => 'Menjalankan kegiatan pengabdian dan kepedulian sosial.',
            'Media Kreatif' => 'Mengurus desain, dokumentasi, dan media sosial.',
            'Kewirausahaan' => 'Mengelola dana usaha dan penjualan produk.',
            'Minat dan Bakat' => 'Mewadahi kegiatan olahraga dan seni.',
        ];

        foreach ($divisi as $nama => $deskripsi) {
            DB::table('divisi')->insertGetId([
                'nama_divisi' => $nama,
                'deskripsi' => $deskripsi,
                'aktif' => true,
            ]);
        }
    }
}
