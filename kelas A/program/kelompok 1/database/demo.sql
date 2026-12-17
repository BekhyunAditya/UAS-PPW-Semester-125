-- Data simulasi Academic Care. Impor sesudah skema.sql, pada skema demo kosong.
-- Password seluruh akun: DemoCare!2026. Hash dibuat dengan PHP password_hash.
USE academic_care_v2_demo;
SET NAMES utf8mb4;
SET time_zone = '+00:00';

START TRANSACTION;
SET @demo_now = UTC_TIMESTAMP();
SET @baru = @demo_now - INTERVAL 20 MINUTE;
SET @lama = @demo_now - INTERVAL 4 DAY;
SET @jadwal_lampau = @demo_now - INTERVAL 70 MINUTE;
SET @jadwal_mendatang = @demo_now + INTERVAL 1 DAY;
SET @jadwal_terlaksana = @demo_now - INTERVAL 5 HOUR;
SET @catat_terlaksana = @demo_now - INTERVAL 4 HOUR;
SET @jadwal_selesai = @demo_now - INTERVAL 2 DAY;
SET @catat_selesai = @jadwal_selesai + INTERVAL 55 MINUTE;
SET @tutup_selesai = @catat_selesai + INTERVAL 10 MINUTE;
SET @waktu_reservasi = @demo_now - INTERVAL 30 MINUTE;
SET @waktu_masuk = @demo_now - INTERVAL 10 DAY;
SET @hash_demo = '$2y$10$23Pz.JxDofO4nTX2yKfF5.6fOLjjAu69Siqg/jRUHDORH0pSPcluK';

INSERT INTO peran (id, kode, nama) VALUES
    (1, 'MAHASISWA', 'Mahasiswa'),
    (2, 'DOSEN', 'Dosen / Tutor'),
    (3, 'ADMIN_MASTER', 'Admin Master');

INSERT INTO pengguna (id, peran_id, nama, email, password_hash) VALUES
    (21, 1, 'Rani Demo', 'rani@academiccare.test', @hash_demo),
    (22, 1, 'Dimas Demo', 'dimas@academiccare.test', @hash_demo),
    (31, 2, 'Nara Demo', 'nara@academiccare.test', @hash_demo),
    (32, 2, 'Bima Demo', 'bima@academiccare.test', @hash_demo),
    (41, 3, 'Dira Admin Demo', 'operasional@academiccare.test', @hash_demo),
    (51, 3, 'Tania Admin Demo', 'keuangan@academiccare.test', @hash_demo);

-- Demo NIM strings only. Legacy real accounts without NIM stay NULL after upgrade.
UPDATE pengguna SET nim='001313625005' WHERE id=21;
UPDATE pengguna SET nim='001313625007' WHERE id=22;

INSERT INTO jenis_layanan (id, kode, nama, tarif_per_jam) VALUES
    (1, 'KONSULTASI', 'Konsultasi Akademik', 75000),
    (2, 'TUTORING', 'Tutoring Sebaya', 60000),
    (3, 'PAKET_MODUL', 'Paket Modul Cetak', NULL);

-- Example categories, not a claim about UNJ's official curriculum.
INSERT INTO semester (id, nomor, nama, aktif) VALUES
    (1,1,'Semester 1',1),(2,2,'Semester 2',1),(3,3,'Semester 3',1);
INSERT INTO mata_kuliah (id,semester_id,kode,nama,aktif) VALUES
    (1,3,'BD','Basis Data',1),(2,2,'ASD','Algoritma dan Struktur Data',1),
    (3,3,'PPW','Perancangan dan Pemrograman Web',1),(4,2,'MD','Matematika Diskrit',1),
    (5,1,'STA','Statistika Dasar',1),(6,1,'DP','Dasar Pemrograman',1);
INSERT INTO modul (id, kode, judul, mata_kuliah_id, deskripsi, pembuat_id, stok_fisik, stok_terreservasi, aktif) VALUES
    (7, 'BD-01', 'Dasar Basis Data', 1, 'Pemodelan relasional, normalisasi, dan latihan transaksi.',31,10,0,1),
    (8, 'AL-02', 'Algoritma dan Struktur Data',2,'Latihan struktur data dan penelusuran algoritma.',32,3,2,1),
    (9, 'WB-03', 'Dasar Pemrograman Web',3,'Dasar HTML, CSS, JavaScript, dan PHP.',31,7,0,1),
    (10, 'DM-04', 'Matematika Diskrit',4,'Logika, himpunan, relasi, dan graf.',32,0,0,1),
    (11, 'ST-05', 'Statistika Dasar',5,'Materi statistika untuk latihan mandiri.',31,0,0,0);

INSERT INTO pengajuan
    (id, mahasiswa_id, jenis_layanan_id, modul_id, jumlah_modul, topik, catatan, status, dibuat_pada, diperbarui_pada)
VALUES
    (101, 21, 1, NULL, NULL, 'Normalisasi basis data', 'Saya ingin memahami perbedaan 2NF dan 3NF.', 'DIAJUKAN', @baru, @baru),
    (102, 21, 3, 7, 2, 'Latihan pemodelan data', 'Satu untuk saya dan satu untuk teman kelompok.', 'DIAJUKAN', @baru, @baru),
    (103, 21, 3, 7, 11, 'Bahan belajar kelompok', NULL, 'DIAJUKAN', @baru, @baru),
    (104, 21, 1, NULL, NULL, 'Memahami relasi dan kardinalitas', NULL, 'TERJADWAL', @lama, @jadwal_lampau - INTERVAL 1 DAY),
    (105, 22, 2, NULL, NULL, 'Parameter dan fungsi JavaScript', NULL, 'TERJADWAL', @lama, @baru),
    (106, 21, 1, NULL, NULL, 'Latihan transaksi dan JOIN', 'Butuh latihan untuk persiapan praktikum.', 'TERJADWAL', @lama, @jadwal_terlaksana - INTERVAL 1 DAY),
    (107, 22, 1, NULL, NULL, 'Memahami transaksi basis data', NULL, 'SELESAI', @lama, @tutup_selesai),
    (108, 21, 3, 8, 2, 'Referensi struktur data untuk praktikum', NULL, 'TERESERVASI', @lama, @waktu_reservasi),
    (109, 21, 3, 7, 6, 'Enam modul untuk kelompok A', NULL, 'DIAJUKAN', @baru, @baru),
    (110, 22, 3, 7, 6, 'Enam modul untuk kelompok B', NULL, 'DIAJUKAN', @baru, @baru),
    (111, 22, 2, NULL, NULL, 'Latihan pemrograman berorientasi objek', NULL, 'DIAJUKAN', @baru, @baru);

INSERT INTO sesi
    (id, pengajuan_id, mentor_id, jadwal_mulai, durasi_rencana_menit, status,
     durasi_aktual_menit, catatan_sesi, dicatat_pada, ditutup_pada)
VALUES
    (501, 104, 31, @jadwal_lampau, 60, 'TERJADWAL', NULL, NULL, NULL, NULL),
    (502, 105, 32, @jadwal_mendatang, 45, 'TERJADWAL', NULL, NULL, NULL, NULL),
    (503, 106, 31, @jadwal_terlaksana, 60, 'TERLAKSANA', 47, 'Mahasiswa berlatih INNER JOIN dan rollback transaksi.', @catat_terlaksana, NULL),
    (504, 107, 32, @jadwal_selesai, 60, 'SELESAI', 47, 'Mahasiswa menuntaskan latihan transaksi dan pembacaan hasil.', @catat_selesai, @tutup_selesai);

INSERT INTO honor
    (id, sesi_id, tarif_snapshot, faktor_snapshot, nominal_rupiah, status, dibuat_pada, dicairkan_pada, dicairkan_oleh_id)
VALUES
    (901, 504, 75000, 1.25, 73438, 'BELUM_DIBAYAR', @tutup_selesai, NULL, NULL);

INSERT INTO reservasi_stok (pengajuan_id, status, dibuat_pada, ditutup_pada) VALUES
    (108, 'AKTIF', @waktu_reservasi, NULL);

INSERT INTO mutasi_stok
    (reservasi_id, modul_masuk_id, jenis, jumlah, ref_masuk, petugas_id, terjadi_pada)
VALUES
    (NULL, 7, 'MASUK', 10, '3d3302d7-69a4-4776-8000-000000000007', 41, @waktu_masuk),
    (NULL, 8, 'MASUK',  3, '3d3302d7-69a4-4776-8000-000000000008', 41, @waktu_masuk),
    (NULL, 9, 'MASUK',  7, '3d3302d7-69a4-4776-8000-000000000009', 41, @waktu_masuk),
    (108, NULL, 'RESERVASI', 2, NULL, 41, @waktu_reservasi);

INSERT INTO riwayat_layanan
    (pengajuan_id, aktor_id, aksi, status_pengajuan_awal, status_pengajuan_akhir, status_sesi_awal, status_sesi_akhir, alasan, terjadi_pada)
SELECT id, mahasiswa_id, 'BUAT', NULL, 'DIAJUKAN', NULL, NULL, NULL, dibuat_pada FROM pengajuan ORDER BY id;

INSERT INTO riwayat_layanan
    (pengajuan_id, aktor_id, aksi, status_pengajuan_awal, status_pengajuan_akhir, status_sesi_awal, status_sesi_akhir, alasan, terjadi_pada)
VALUES
    (104, 41, 'JADWALKAN', 'DIAJUKAN', 'TERJADWAL', NULL, 'TERJADWAL', NULL, @jadwal_lampau - INTERVAL 1 DAY),
    (105, 41, 'JADWALKAN', 'DIAJUKAN', 'TERJADWAL', NULL, 'TERJADWAL', NULL, @baru),
    (106, 41, 'JADWALKAN', 'DIAJUKAN', 'TERJADWAL', NULL, 'TERJADWAL', NULL, @jadwal_terlaksana - INTERVAL 1 DAY),
    (106, 31, 'CATAT_TERLAKSANA', 'TERJADWAL', 'TERJADWAL', 'TERJADWAL', 'TERLAKSANA', NULL, @catat_terlaksana),
    (107, 41, 'JADWALKAN', 'DIAJUKAN', 'TERJADWAL', NULL, 'TERJADWAL', NULL, @jadwal_selesai - INTERVAL 1 DAY),
    (107, 32, 'CATAT_TERLAKSANA', 'TERJADWAL', 'TERJADWAL', 'TERJADWAL', 'TERLAKSANA', NULL, @catat_selesai),
    (107, 41, 'TUTUP_SESI', 'TERJADWAL', 'SELESAI', 'TERLAKSANA', 'SELESAI', NULL, @tutup_selesai),
    (108, 41, 'RESERVASI', 'DIAJUKAN', 'TERESERVASI', NULL, NULL, NULL, @waktu_reservasi);
INSERT INTO faq_kategori (id,nama) VALUES
    (1,'Informasi Umum'),(2,'Registrasi dan Akun'),(3,'Konsultasi dan Tutoring'),
    (4,'Jadwal Pendampingan'),(5,'Modul Pembelajaran'),(6,'Biaya Layanan'),(7,'Kendala Teknis');
INSERT INTO faq (kategori_id,pembuat_id,diperbarui_oleh_id,pertanyaan,jawaban,status,urutan,dibuat_pada,diperbarui_pada) VALUES
    (6,41,41,'Apakah layanan Academic Care berbayar?','Seluruh layanan mahasiswa gratis. Honor dosen atau tutor merupakan administrasi internal pengelola.','PUBLIK',1,@demo_now,@demo_now),
    (2,41,41,'Bagaimana cara membuat akun mahasiswa?','Buka Daftar, isi nama, email, NIM, dan kata sandi. Setelah berhasil, masuk dengan email dan kata sandi Anda.','PUBLIK',2,@demo_now,@demo_now),
    (3,31,31,'Bagaimana mengajukan konsultasi atau tutoring?','Masuk sebagai mahasiswa, buka Pengajuan Saya, lalu pilih Buat Pengajuan. Pantau jadwal dan tindak lanjut pada detail pengajuan.','PUBLIK',3,@demo_now,@demo_now),
    (4,31,31,'Kapan sesi dapat dibatalkan?','Pemilik dapat membatalkan sesi yang masih terjadwal sebelum waktu mulai, dengan alasan. Hubungi pengelola bila batas waktu telah lewat.','PUBLIK',4,@demo_now,@demo_now),
    (5,32,32,'Bagaimana mencari modul pembelajaran?','Buka Katalog Modul, pilih semester dan mata kuliah. Periksa ketersediaan lalu ajukan paket modul cetak secara gratis.','PUBLIK',5,@demo_now,@demo_now),
    (2,41,41,'Saya lupa kata sandi. Apa yang harus dilakukan?','Hubungi Admin Master melalui pengelola Academic Care untuk verifikasi kepemilikan dan memperoleh tautan reset sekali pakai. Tidak ada pengiriman email otomatis.','PUBLIK',6,@demo_now,@demo_now),
    (1,31,31,'Catatan FAQ yang belum diterbitkan','Ini data draft untuk memeriksa pemisahan konten publik dan pengelolaan.','DRAFT',7,@demo_now,@demo_now);
INSERT INTO tiket_bantuan (id,pengguna_id,dosen_id,judul,kategori,deskripsi,status,dibuat_pada,diperbarui_pada) VALUES
    (1,21,31,'Materi latihan basis data','Modul pembelajaran','Saya membutuhkan panduan memilih materi latihan normalisasi.','DIPROSES',@baru,@demo_now),
    (2,22,NULL,'Konfirmasi data akun','Akun dan login','Saya ingin mengetahui prosedur koreksi identitas akademik.','TERBUKA',@baru,@baru);
INSERT INTO balasan_tiket (tiket_id,penulis_id,isi,dibuat_pada) VALUES
    (1,31,'Silakan mulai dari modul Dasar Basis Data di Semester 3. Jelaskan bagian yang masih sulit agar saya dapat membantu.',@demo_now);
COMMIT;
