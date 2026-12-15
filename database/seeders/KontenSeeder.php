<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KontenSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'ADMIN')->firstOrFail()->id;

        $this->pengumuman($admin);
        $this->programKerja($admin);
        $this->profil();
        $this->kritikSaran();
    }

    private function pengumuman(int $admin): void
    {
        // [judul, isi, kategori, status, visibilitas, tanggal publikasi]
        $data = [
            ['Open Recruitment Gelombang 2 Dibuka', 'Pendaftaran anggota baru sudah dibuka. Siapkan CV dan KRS.', 'OPEN_RECRUITMENT', 'AKTIF', 'PUBLIK', now()->subDays(7)],
            ['Jadwal Piket Sekretariat', 'Jadwal piket bulan ini sudah diperbarui, mohon dicek.', 'KEGIATAN', 'AKTIF', 'INTERNAL', now()->subDays(3)],
            ['Rencana Malam Keakraban', 'Konsep acara masih disusun oleh panitia.', 'KEGIATAN', 'DRAFT', 'INTERNAL', null],
        ];

        foreach ($data as [$judul, $isi, $kategori, $status, $visibilitas, $publikasi]) {
            DB::table('pengumuman')->insertGetId([
                'dibuat_oleh' => $admin,
                'judul' => $judul,
                'isi' => $isi,
                'kategori' => $kategori,
                'status' => $status,
                'visibilitas' => $visibilitas,
                'tanggal_publikasi' => $publikasi,
            ]);
        }
    }

    private function programKerja(int $admin): void
    {
        // [judul, ringkasan, kategori, status, tanggal pelaksanaan]
        $data = [
            ['Kelas Belajar Bersama', 'Pendampingan belajar menjelang ujian.', 'AKADEMIK', 'AKTIF', now()->addDays(20)],
            ['Bakti Sosial Lingkungan Kampus', 'Kerja bakti dan donasi buku.', 'SOSIAL', 'AKTIF', now()->addDays(35)],
            ['Festival Karya Mahasiswa', 'Pameran desain, foto, dan video.', 'KREATIF', 'DRAFT', null],
            ['Seminar Persiapan Magang', 'Berbagi pengalaman mencari tempat magang.', 'AKADEMIK', 'ARSIP', now()->subDays(60)],
        ];

        foreach ($data as [$judul, $ringkasan, $kategori, $status, $tanggal]) {
            DB::table('program_kerja')->insertGetId([
                'dibuat_oleh' => $admin,
                'judul' => $judul,
                'ringkasan' => $ringkasan,
                'deskripsi' => $ringkasan.' Terbuka untuk seluruh mahasiswa program studi.',
                'kategori' => $kategori,
                'status' => $status,
                'tanggal_pelaksanaan' => $tanggal?->toDateString(),
            ]);
        }
    }

    private function profil(): void
    {
        DB::table('profil_bemp')->insert([
            'id_profil' => 1,
            'nama_organisasi' => 'BEM Program Studi Contoh',
            'deskripsi' => 'Organisasi mahasiswa fiktif untuk keperluan demo aplikasi.',
            'visi' => 'Menjadi wadah mahasiswa yang aktif, kolaboratif, dan bermanfaat.',
            'misi' => "Menampung aspirasi mahasiswa.\nMenyelenggarakan program kerja yang berdampak.\nMembangun kerja sama antar anggota.",
            'email' => 'bemp@example.com',
            'alamat' => 'Sekretariat Gedung Contoh, Lantai 1',
            'instagram' => 'https://example.com/instagram/bemp-demo',
            'tiktok' => 'https://example.com/tiktok/bemp-demo',
            'youtube' => 'https://example.com/youtube/bemp-demo',
        ]);
    }

    private function kritikSaran(): void
    {
        // [nama, email, subjek, kategori, pesan, status]
        $data = [
            ['Wira Dananjaya', 'wira@example.com', 'Informasi rapat', 'KRITIK', 'Informasi rapat sering terlambat dibagikan.', 'DIBACA'],
            ['Sinta Larasati', 'sinta@example.com', 'Menu danus', 'SARAN', 'Tambahkan pilihan minuman tanpa gula.', 'BARU'],
            [null, null, 'Kegiatan olahraga', 'MASUKAN', 'Kegiatan olahraga bisa diadakan dua minggu sekali.', 'SELESAI'],
            ['Arya Bimantara', 'arya@example.com', 'Kerja sama', 'LAINNYA', 'Apakah komunitas luar boleh ikut bakti sosial?', 'BARU'],
        ];

        foreach ($data as [$nama, $email, $subjek, $kategori, $pesan, $status]) {
            DB::table('kritik_saran')->insertGetId([
                'nama' => $nama,
                'email' => $email,
                'subjek' => $subjek,
                'kategori' => $kategori,
                'pesan' => $pesan,
                'status' => $status,
            ]);
        }
    }
}
