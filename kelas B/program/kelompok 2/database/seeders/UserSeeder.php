<?php



namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $divisi = DB::table('divisi')->pluck('id_divisi', 'nama_divisi');

        // [nim, nama, email, role, divisi, jabatan]
        $akun = [
            ['9990000001', 'Admin Demo', 'admin', 'ADMIN', 'Media Kreatif', 'Administrator Sistem'],
            ['9990000002', 'Kirana Lestari Wening', 'kirana', 'SEKRETARIS', 'Akademik', 'Sekretaris'],
            ['9990000003', 'Bagas Arunika', 'bagas', 'BENDAHARA', 'Kewirausahaan', 'Bendahara'],
            ['9990000004', 'Nadira Sembada', 'nadira', 'STAFF', 'Akademik', 'Ketua Divisi'],
            ['9990000005', 'Raka Samudra', 'raka', 'STAFF', 'Akademik', 'Anggota'],
            ['9990000006', 'Tiara Anjani', 'tiara', 'STAFF', 'Sosial Masyarakat', 'Ketua Divisi'],
            ['9990000007', 'Danu Prakoso', 'danu', 'STAFF', 'Sosial Masyarakat', 'Anggota'],
            ['9990000008', 'Mira Kusuma', 'mira', 'STAFF', 'Media Kreatif', 'Ketua Divisi'],
            ['9990000009', 'Galih Nuswantara', 'galih', 'STAFF', 'Media Kreatif', 'Anggota'],
            ['9990000010', 'Salsa Pramesti', 'salsa', 'STAFF', 'Kewirausahaan', 'Anggota'],
            ['9990000011', 'Yoga Adiwangsa', 'yoga', 'STAFF', 'Minat dan Bakat', 'Anggota'],
            ['9990000012', 'Intan Maharani', 'intan', 'STAFF', null, 'Anggota'],
            ['9990000013', 'Fajar Kelana', 'fajar', 'STAFF', 'Minat dan Bakat', 'Anggota'],
        ];

        $password = Hash::make('password');

        foreach ($akun as $i => [$nim, $nama, $email, $role, $namaDivisi, $jabatan]) {
            // forceFill karena role dan status tidak termasuk atribut fillable.
            (new User)->forceFill([
                'name' => $nama,
                'email' => $email.'@example.com',
                'email_verified_at' => now(),
                'password' => $password,
                'nim' => $nim,
                'no_whatsapp' => sprintf('0812000000%02d', $i + 1),
                'angkatan' => 2024 + ($i % 3),
                'id_divisi' => $namaDivisi === null ? null : $divisi[$namaDivisi],
                'role' => $role,
                'status' => 'AKTIF',
                'must_change_password' => false,
                'jabatan' => $jabatan,
            ])->save();
        }
    }
}
