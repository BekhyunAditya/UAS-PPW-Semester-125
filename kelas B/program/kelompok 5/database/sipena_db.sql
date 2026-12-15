-- ============================================================
-- SIPENA — Skema + akun/seminar contoh untuk import manual
-- (phpMyAdmin / mysql CLI).
--
-- Cara yang disarankan (tanpa drop database):
--   php database/migrate.php --seed
--
-- File ini aman diimpor berulang kali:
--   - tabel memakai CREATE TABLE IF NOT EXISTS
--   - akun memakai INSERT IGNORE (email unik)
--   - seminar dicek dengan NOT EXISTS
--
-- Sumber utama skema ada di database/migrations/.
-- Untuk perubahan skema berikutnya, buat file migration baru,
-- jangan mengandalkan file ini saja.
-- ============================================================

-- Membuat database sipena_db jika belum tersedia.
-- Menggunakan charset utf8mb4 agar mendukung berbagai karakter.
CREATE DATABASE IF NOT EXISTS `sipena_db`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

-- Memilih database sipena_db agar perintah berikutnya dijalankan di database ini.
USE `sipena_db`;

-- Mengatur charset koneksi SQL menjadi utf8mb4.
SET NAMES utf8mb4;

-- Tabel users
-- Membuat tabel users untuk menyimpan data akun peserta dan penyelenggara.
CREATE TABLE IF NOT EXISTS `users` (
  `id_user` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_telepon` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nim_nip` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `instansi` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role` enum('peserta','penyelenggara') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'peserta',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- id_user menjadi primary key dan AUTO_INCREMENT agar nilainya bertambah otomatis.
-- Email dibuat UNIQUE supaya satu email tidak bisa digunakan oleh beberapa akun.
-- Role membedakan akun peserta dan penyelenggara.

-- Tabel seminars
-- Membuat tabel seminars untuk menyimpan informasi seminar yang dibuat penyelenggara.
CREATE TABLE IF NOT EXISTS `seminars` (
  `id_seminar` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_penyelenggara` int(10) UNSIGNED NOT NULL,
  `nama_seminar` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal` date NOT NULL,
  `waktu` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `lokasi` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kuota` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `status` enum('Aktif','Selesai') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_seminar`),
  KEY `fk_seminars_penyelenggara` (`id_penyelenggara`),
  CONSTRAINT `fk_seminars_penyelenggara`
    FOREIGN KEY (`id_penyelenggara`) REFERENCES `users` (`id_user`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- id_seminar menjadi primary key untuk membedakan setiap seminar.
-- id_penyelenggara menjadi foreign key yang menghubungkan seminar dengan akun penyelenggara.
-- ON DELETE CASCADE berarti seminar ikut terhapus jika akun penyelenggaranya dihapus.
-- ON UPDATE CASCADE berarti perubahan id_user akan diterapkan pada foreign key terkait.

-- Tabel registrations
-- Membuat tabel registrations untuk menyimpan data pendaftaran peserta ke seminar.
CREATE TABLE IF NOT EXISTS `registrations` (
  `id_pendaftaran` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_peserta` int(10) UNSIGNED NOT NULL,
  `id_seminar` int(10) UNSIGNED NOT NULL,
  `tanggal_pendaftaran` datetime NOT NULL DEFAULT current_timestamp(),
  `status_pendaftaran` enum('Menunggu','Terverifikasi','Ditolak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Menunggu',
  PRIMARY KEY (`id_pendaftaran`),
  UNIQUE KEY `uq_peserta_seminar` (`id_peserta`,`id_seminar`),
  KEY `fk_registrations_seminar` (`id_seminar`),
  CONSTRAINT `fk_registrations_peserta`
    FOREIGN KEY (`id_peserta`) REFERENCES `users` (`id_user`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_registrations_seminar`
    FOREIGN KEY (`id_seminar`) REFERENCES `seminars` (`id_seminar`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- id_pendaftaran menjadi primary key untuk setiap data pendaftaran.
-- id_peserta dan id_seminar menjadi foreign key yang menghubungkan tiga tabel.
-- UNIQUE KEY mencegah peserta mendaftar seminar yang sama lebih dari satu kali.
-- Status pendaftaran dapat berupa Menunggu, Terverifikasi, atau Ditolak.

-- Akun contoh. Password semuanya: password
-- Memasukkan akun panitia dan dua akun peserta sebagai data contoh.
-- INSERT IGNORE mencegah data dengan email yang sudah ada dimasukkan kembali.
INSERT IGNORE INTO `users`
  (`nama`, `email`, `password`, `no_telepon`, `nim_nip`, `instansi`, `role`)
VALUES
  ('Panitia SIPENA', 'panitia@sipena.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '081234567890', NULL, 'FMIPA UNJ', 'penyelenggara'),
  ('Anggun Dyah', 'anggun@sipena.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '089567835672', '1313625065', 'FMIPA UNJ', 'peserta'),
  ('Peserta Contoh Tiga', 'peserta3@sipena.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '081200000003', '1300000003', 'FMIPA UNJ', 'peserta');

-- Seminar contoh (hanya ditambah kalau belum ada)
-- Memasukkan seminar pertama menggunakan SELECT dari tabel users.
-- id_user milik panitia digunakan sebagai id_penyelenggara.
-- NOT EXISTS mengecek apakah seminar dengan nama yang sama sudah tersedia.
INSERT INTO `seminars`
  (`id_penyelenggara`, `nama_seminar`, `deskripsi`, `tanggal`, `waktu`, `lokasi`, `kuota`, `status`)
SELECT
  u.id_user,
  'Seminar Inovasi Digital dalam Pelayanan Publik',
  'Seminar membahas perkembangan teknologi, inovasi digital, dan penerapannya di dunia pendidikan serta industri.',
  '2026-11-25',
  '08.00 - 12.00 WIB',
  'Aula Kampus A UNJ',
  100,
  'Selesai'
FROM `users` u
WHERE u.email = 'panitia@sipena.test'
  AND NOT EXISTS (
    -- Mengecek tabel seminars untuk memastikan seminar belum pernah dimasukkan.
    SELECT 1 FROM `seminars` s
    WHERE s.nama_seminar = 'Seminar Inovasi Digital dalam Pelayanan Publik'
  );

-- Memasukkan seminar kedua jika belum ada seminar dengan nama yang sama.
INSERT INTO `seminars`
  (`id_penyelenggara`, `nama_seminar`, `deskripsi`, `tanggal`, `waktu`, `lokasi`, `kuota`, `status`)
SELECT
  u.id_user,
  'Seminar Lingkungan dan Pembangunan Berkelanjutan',
  'Membahas isu keberlanjutan lingkungan dan peran civitas akademika.',
  '2026-12-01',
  '13.00 - 14.00 WIB',
  'Aula Latief GDS',
  150,
  'Aktif'
FROM `users` u
WHERE u.email = 'panitia@sipena.test'
  AND NOT EXISTS (
    -- Mengecek apakah seminar kedua sudah tersimpan di database.
    SELECT 1 FROM `seminars` s
    WHERE s.nama_seminar = 'Seminar Lingkungan dan Pembangunan Berkelanjutan'
  );