-- Data simulasi Academic Care. Impor sesudah skema.sql, pada skema demo kosong.
-- Password seluruh akun: DemoCare!2026. Hash dibuat dengan PHP password_hash.
USE academic_care_demo;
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
    (2, 'MENTOR', 'Mentor / Tutor'),
    (3, 'ADMIN_OPERASIONAL', 'Admin Operasional'),
    (4, 'ADMIN_KEUANGAN', 'Admin Keuangan');

INSERT INTO pengguna (id, peran_id, nama, email, password_hash) VALUES
    (21, 1, 'Rani Demo', 'rani@academiccare.test', @hash_demo),
    (22, 1, 'Dimas Demo', 'dimas@academiccare.test', @hash_demo),
    (31, 2, 'Nara Demo', 'nara@academiccare.test', @hash_demo),
    (32, 2, 'Bima Demo', 'bima@academiccare.test', @hash_demo),
    (41, 3, 'Dira Operasional', 'operasional@academiccare.test', @hash_demo),
    (51, 4, 'Tania Keuangan', 'keuangan@academiccare.test', @hash_demo);

INSERT INTO jenis_layanan (id, kode, nama, tarif_per_jam) VALUES
    (1, 'KONSULTASI', 'Konsultasi Akademik', 75000),
    (2, 'TUTORING', 'Tutoring Sebaya', 60000),
    (3, 'PAKET_MODUL', 'Paket Modul Cetak', NULL);

INSERT INTO modul (id, kode, judul, stok_fisik, stok_terreservasi, aktif) VALUES
    (7, 'BD-01', 'Dasar Basis Data', 10, 0, 1),
    (8, 'AL-02', 'Algoritma dan Struktur Data', 3, 2, 1),
    (9, 'WB-03', 'Dasar Pemrograman Web', 7, 0, 1),
    (10, 'DM-04', 'Matematika Diskrit', 0, 0, 1),
    (11, 'ST-05', 'Statistika Dasar', 0, 0, 0);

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
    (901, 504, 75000, 1.25, 73438, 'BELUM_DICAIRKAN', @tutup_selesai, NULL, NULL);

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
COMMIT;
