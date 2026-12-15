<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OprecSeeder extends Seeder
{
    public function run(): void
    {
        $divisi = DB::table('divisi')->pluck('id_divisi', 'nama_divisi');
        $persyaratan = "Mahasiswa aktif.\nBersedia mengikuti rapat rutin.\nMengunggah CV dan KRS.";

        $selesai = DB::table('periode_oprec')->insertGetId([
            'nama_periode' => 'Open Recruitment Gelombang 1 (Demo)',
            'tanggal_buka' => now()->subDays(120),
            'tanggal_tutup' => now()->subDays(100),
            'status' => 'DITUTUP',
            'persyaratan' => $persyaratan,
        ]);

        $dibuka = DB::table('periode_oprec')->insertGetId([
            'nama_periode' => 'Open Recruitment Gelombang 2 (Demo)',
            'tanggal_buka' => now()->subDays(7),
            'tanggal_tutup' => now()->addDays(14),
            'status' => 'DIBUKA',
            'persyaratan' => $persyaratan,
        ]);

        // Pendaftar yang LOLOS terhubung ke akun anggota; datanya diambil dari akun itu.
        $salsa = User::where('nim', '9990000010')->firstOrFail();
        $yoga = User::where('nim', '9990000011')->firstOrFail();

        // [periode, akun, nama, nim, divisi 1, divisi 2, status, catatan]
        $pendaftar = [
            [$selesai, $salsa, $salsa->name, $salsa->nim, 'Kewirausahaan', 'Media Kreatif', 'LOLOS', 'Diterima di pilihan pertama.'],
            [$selesai, $yoga, $yoga->name, $yoga->nim, 'Media Kreatif', 'Minat dan Bakat', 'LOLOS', 'Diterima di pilihan kedua.'],
            [$selesai, null, 'Bima Cakrawala', '9990000101', 'Akademik', null, 'DITOLAK', 'Berkas tidak lengkap sampai batas waktu.'],
            [$dibuka, null, 'Laras Ayudia', '9990000102', 'Sosial Masyarakat', 'Akademik', 'MENDAFTAR', null],
            [$dibuka, null, 'Rendra Mahesa', '9990000103', 'Media Kreatif', null, 'SELEKSI_BERKAS', 'Menunggu pemeriksaan berkas.'],
            [$dibuka, null, 'Citra Paramitha', '9990000104', 'Minat dan Bakat', 'Sosial Masyarakat', 'WAWANCARA', 'Jadwal wawancara sudah dikirim.'],
        ];

        foreach ($pendaftar as $i => [$periode, $akun, $nama, $nim, $pilihan1, $pilihan2, $status, $catatan]) {
            $nomor = $i + 1;
            $diterima = null;

            if ($status === 'LOLOS') {
                $diterima = $akun->id_divisi;
            }

            DB::table('pendaftaran')->insertGetId([
                'id_periode' => $periode,
                'id_divisi_1' => $divisi[$pilihan1],
                'id_divisi_2' => $pilihan2 === null ? null : $divisi[$pilihan2],
                'id_user' => $akun?->id,
                'nama' => $nama,
                'nim' => $nim,
                'email' => $akun?->email ?? "pendaftar{$nomor}@example.com",
                'no_whatsapp' => $akun?->no_whatsapp ?? sprintf('0812000000%02d', 30 + $nomor),
                'angkatan' => $akun?->angkatan ?? 2026,
                'alasan' => 'Ingin belajar berorganisasi dan berkontribusi di himpunan.',
                'berkas_cv' => "berkas/cv-demo-{$nomor}.pdf",
                'berkas_krs' => "berkas/krs-demo-{$nomor}.pdf",
                'status' => $status,
                'catatan_seleksi' => $catatan,
                'id_divisi_diterima' => $diterima,
                'created_at' => $periode === $selesai ? now()->subDays(110) : now()->subDays(4),
            ]);
        }
    }
}
