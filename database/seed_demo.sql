-- ============================================================
-- SIPENA — Data demo KARANGAN untuk testing.
--
-- Aman dijalankan berulang kali (idempoten):
--   php database/migrate.php --seed
--
-- Atau lewat phpMyAdmin setelah import database/sipena_db.sql.
-- Password akun demo: password
-- Tidak ada data pribadi asli di file ini.
-- ============================================================

-- Akun panitia dipastikan ada, supaya seed tetap jalan di database
-- baru yang hanya dibuat lewat migration.
INSERT IGNORE INTO `users`
  (`nama`, `email`, `password`, `no_telepon`, `nim_nip`, `instansi`, `role`)
VALUES
  ('Panitia SIPENA', 'panitia@sipena.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '081234567890', NULL, 'FMIPA UNJ', 'penyelenggara');

-- Peserta demo.
INSERT IGNORE INTO `users`
  (`nama`, `email`, `password`, `no_telepon`, `nim_nip`, `instansi`, `role`)
VALUES
  ('Peserta Demo Satu', 'demo1@sipena.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '081200000001', '1300000001', 'FMIPA UNJ', 'peserta'),
  ('Peserta Demo Dua', 'demo2@sipena.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '081200000002', '1300000002', 'FMIPA UNJ', 'peserta');

-- Seminar demo (dicek berdasarkan nama, bukan id).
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
    SELECT 1 FROM `seminars` s
    WHERE s.nama_seminar = 'Seminar Inovasi Digital dalam Pelayanan Publik'
  );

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
    SELECT 1 FROM `seminars` s
    WHERE s.nama_seminar = 'Seminar Lingkungan dan Pembangunan Berkelanjutan'
  );

-- Pendaftaran demo. INSERT IGNORE menjaga agar tidak dobel
-- (ada UNIQUE KEY id_peserta + id_seminar).
INSERT IGNORE INTO `registrations`
  (`id_peserta`, `id_seminar`, `status_pendaftaran`)
SELECT u.id_user, MIN(s.id_seminar), 'Menunggu'
FROM `users` u
JOIN `seminars` s
  ON s.nama_seminar = 'Seminar Inovasi Digital dalam Pelayanan Publik'
WHERE u.email = 'demo1@sipena.test'
GROUP BY u.id_user;

INSERT IGNORE INTO `registrations`
  (`id_peserta`, `id_seminar`, `status_pendaftaran`)
SELECT u.id_user, MIN(s.id_seminar), 'Terverifikasi'
FROM `users` u
JOIN `seminars` s
  ON s.nama_seminar = 'Seminar Inovasi Digital dalam Pelayanan Publik'
WHERE u.email = 'demo2@sipena.test'
GROUP BY u.id_user;

INSERT IGNORE INTO `registrations`
  (`id_peserta`, `id_seminar`, `status_pendaftaran`)
SELECT u.id_user, MIN(s.id_seminar), 'Menunggu'
FROM `users` u
JOIN `seminars` s
  ON s.nama_seminar = 'Seminar Lingkungan dan Pembangunan Berkelanjutan'
WHERE u.email = 'demo2@sipena.test'
GROUP BY u.id_user;
