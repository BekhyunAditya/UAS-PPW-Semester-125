<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LapanganSeeder extends Seeder
{
    public function run(): void
    {

        DB::table('lapangan')->insert([
            ['id_lapangan' => 'LP001', 'id_jenis' => 'JO001', 'nama_lapangan' => 'Lapangan Futsal A', 'harga_per_jam' => 150000, 'lokasi' => 'Cabang 1', 'status' => 'tersedia'],
            ['id_lapangan' => 'LP002', 'id_jenis' => 'JO001', 'nama_lapangan' => 'Lapangan Futsal B', 'harga_per_jam' => 150000, 'lokasi' => 'Cabang 2', 'status' => 'tersedia'],
            ['id_lapangan' => 'LP003', 'id_jenis' => 'JO002', 'nama_lapangan' => 'Lapangan Badminton 1', 'harga_per_jam' => 50000, 'lokasi' => 'Cabang 1', 'status' => 'tersedia'],
            ['id_lapangan' => 'LP004', 'id_jenis' => 'JO002', 'nama_lapangan' => 'Lapangan Badminton 2', 'harga_per_jam' => 50000, 'lokasi' => 'Cabang 2', 'status' => 'tersedia'],
            ['id_lapangan' => 'LP005', 'id_jenis' => 'JO003', 'nama_lapangan' => 'Lapangan Padel 1', 'harga_per_jam' => 200000, 'lokasi' => 'Cabang 1', 'status' => 'tersedia'],
            ['id_lapangan' => 'LP006', 'id_jenis' => 'JO003', 'nama_lapangan' => 'Lapangan Padel 2', 'harga_per_jam' => 200000, 'lokasi' => 'Cabang 2', 'status' => 'tersedia'],
            ['id_lapangan' => 'LP007', 'id_jenis' => 'JO004', 'nama_lapangan' => 'Lapangan Mini Soccer A', 'harga_per_jam' => 300000, 'lokasi' => 'Cabang 1', 'status' => 'tersedia'],
            ['id_lapangan' => 'LP008', 'id_jenis' => 'JO004', 'nama_lapangan' => 'Lapangan Mini Soccer B', 'harga_per_jam' => 300000, 'lokasi' => 'Cabang 2', 'status' => 'tersedia'],
        ]);
    }
}
