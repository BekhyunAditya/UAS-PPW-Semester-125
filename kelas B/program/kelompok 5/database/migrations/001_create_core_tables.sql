-- ============================================================
-- SIPENA — Skema dasar (baseline)
--
-- File ini dijalankan otomatis oleh database/migrate.php.
-- Aman dijalankan pada database kosong maupun yang sudah punya
-- tabel dengan nama sama (memakai CREATE TABLE IF NOT EXISTS).
--
-- Perubahan skema berikutnya JANGAN edit file ini. Buat file baru
-- di folder database/migrations/ dengan nomor urut berikutnya,
-- misalnya 002_tambah_kolom_poster.sql.
-- ============================================================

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
