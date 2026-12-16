# Panduan demonstrasi UAS

Gunakan paket penuh, akun simulasi dan basis data demo yang baru diimpor. Jalankan Apache dan MariaDB terlebih dahulu. Buka beranda, login, dan alat Postman sebelum presentasi. Jadwal fixture mengikuti waktu impor. Jika alur pernah dijalankan, gunakan fixture baru atau lakukan reset skema demo lalu impor ulang data demo sesuai README.

## Pembagian tanggung jawab resmi Kelompok 1

| Anggota | Peran akademik | Berkas dan poin yang dipahami |
| --- | --- | --- |
| Muhammad Pasha Putra Rahmadan | Model dan Integrasi Data | `app/Models/`, `app/Core/Database.php`, `ModulModel`, `PengajuanModel` dan `tests/integration/domain.php`. Jelaskan parameter PDO, penguncian baris dan rekonsiliasi saldo. |
| Sami Azizur Rachman | Front-End Developer | `app/Views/`, `public/css/academic-care.css`, `public/js/academic-care.js`. Jelaskan navigasi per peran, form bersyarat, riwayat dan desain responsif. |
| Cakra Wibowo | QA dan Dokumentasi | `docs/TEST_REPORT.md`, `docs/BUG_REPORT.md`, `tests/` dan `evidence/`. Tunjukkan perbedaan hasil yang diharapkan dan teramati serta bukti uji ulang. |
| Rheifan Jordan Reynara | PIC Basis Data | `database/skema.sql`, `demo.sql`, `verification.sql` dan `docs/DATABASE.md`. Jelaskan ERD, 3NF, PK, FK, CHECK dan keunikan. Perannya didemonstrasikan pada mata kuliah Basis Data. |
| Feanor Rama Putra | REST API Developer | `routes/api.php`, `ApiController` dan `postman/`. Jelaskan cookie, token CSRF, empat endpoint, dan respons berhasil atau konflik. |
| Alvian Robby Fajri | Koordinator dan Integrator | `README.md`, `public/index.php`, `routes/` dan `docs/INTEGRATION_GUIDE.md`. Jelaskan tujuan, alur akses, instalasi, dan paket sumber. |
| Muhammad Irsyad Firdaus | Back-End dan Logika Bisnis | `PengajuanService`, `SesiService`, `HonorService` dan `ModulService`. Jelaskan T1–T11, transaksi, kondisi waktu sesi dan perhitungan honor bulat. |

Tabel mengikuti pembagian dari blueprint dan dipakai sebagai panduan belajar serta latihan demo. Catat kontribusi yang benar-benar dikerjakan masing-masing anggota pada logbook.

## Urutan demonstrasi PPW

1. **Masalah dan pengguna.** Alvian membuka beranda, menjelaskan layanan kampus dan memperkenalkan empat peran. Sami memakai `rani@academiccare.test` untuk membuka Mentoring Hub, membuat Konsultasi atau Tutoring dan menunjukkan Pengajuan Saya, Sesi Saya serta riwayat.
2. **Alur sesi dan honor.** Irsyad memakai `operasional@academiccare.test` untuk menjadwalkan pengajuan baru dengan waktu mendatang dan mentor yang tersedia. Pakai sesi demo #501 yang sudah melewati jam mulai untuk memperagakan tahap berikutnya. Masuk sebagai `nara@academiccare.test`, catat 47 menit dan hasil belajar. Sebagai Admin Operasional, buka kembali sesi #501 dan pilih Lanjutan (1,25). Perlihatkan sesi dan pengajuan `SELESAI`. Sebagai `keuangan@academiccare.test`, buka honor Rp73.438 untuk #501 lalu catat pencairan. Perlihatkan waktu, petugas dan status `DICAIRKAN`.
3. **Alur modul cetak.** Pasha memperlihatkan modul #7 dengan saldo awal 10 fisik, 0 terreservasi, 10 tersedia. Reservasi pengajuan #102 untuk dua unit. Tunjukkan 10/2/8, lalu konfirmasi serah penuh dan tunjukkan 8/0/8. Untuk cabang lepas, gunakan #108 di modul #8 atau jalankan #102 pada fixture yang baru diimpor. Coba #103 yang meminta 11 unit dan perlihatkan bahwa saldo serta status awal bertahan ketika stok kurang.
4. **Kode dan pengujian.** Pasha menelusuri controller, service dan query PDO pada aksi yang baru dilakukan. Feanor menjalankan Collection Postman dengan fixture yang baru diimpor agar langkah web sebelumnya tidak mengubah kondisi uji. Perlihatkan kasus berhasil dan gagal untuk keempat endpoint. Cakra memperlihatkan laporan pengujian, catatan bug nyata dan bukti uji ulang.

Kata sandi enam akun simulasi tercantum di README. Gunakan satu browser dengan logout ketika berganti peran, atau profil browser berbeda untuk mempercepat pilihan akun. Peran mahasiswa kedua dan mentor kedua dipakai untuk menunjukkan batas kepemilikan.

## Demonstrasi mata kuliah Basis Data

Rheifan membuka ERD dan menunjukkan relasi pengajuan–sesi serta sesi–honor. Jelaskan pemisahan peran, pengguna, jenis layanan, sesi, riwayat dan honor dalam 3NF. Buka `database/verification.sql` untuk JOIN, pemeriksaan saldo dan integritas. Tunjukkan mengapa penguncian modul mencegah dua reservasi enam unit sama-sama berhasil dari sepuluh unit. Tunjukkan satu honor per sesi lewat unique constraint pada `honor.sesi_id`.

## Persiapan akademik

Siapkan source code, README, bukti Postman atau hasil request/respons, screenshot ketiga alur inti, catatan kontribusi dan slide demo. Blueprint juga mencantumkan laporan akhir PDF Bab IV implementasi, Bab V pengujian, Bab VI penutup, daftar pustaka dan lampiran. Ikuti format laporan akhir, logbook dan deklarasi pemakaian AI yang ditetapkan dosen.
