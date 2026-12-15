<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StrukturSeeder extends Seeder
{
    public function run(): void
    {
        $struktur = [
            ['nama' => 'Muhammad Fabio Usama', 'jabatan' => 'Ketua BEMP', 'urutan' => 1],
            ['nama' => 'Fujiono Nur Ikhsan', 'jabatan' => 'Wakil Ketua', 'urutan' => 2],
            ['nama' => 'Faiz Rifat Praditama', 'jabatan' => 'Sekretaris', 'urutan' => 3],
            ['nama' => 'Kaila Anindya Premono', 'jabatan' => 'Bendahara', 'urutan' => 4],
        ];

        foreach ($struktur as $item) {
            DB::table('struktur')->insertGetId([
                ...$item,
                'foto' => null,
            ]);
        }
    }
}
