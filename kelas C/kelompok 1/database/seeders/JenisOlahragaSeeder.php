<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JenisOlahragaSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('jenis_olahraga')->insert([
            ['id_jenis' => 'JO001', 'nama_jenis' => 'Futsal', 'deskripsi' => 'Lapangan futsal indoor'],
            ['id_jenis' => 'JO002', 'nama_jenis' => 'Badminton', 'deskripsi' => 'Lapangan badminton indoor'],
            ['id_jenis' => 'JO003', 'nama_jenis' => 'Padel', 'deskripsi' => 'Lapangan padel'],
            ['id_jenis' => 'JO004', 'nama_jenis' => 'Mini Soccer', 'deskripsi' => 'Lapangan mini soccer outdoor'],
        ]);
    }
}
