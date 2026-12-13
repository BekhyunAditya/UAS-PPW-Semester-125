-- Migrasi: menambahkan kolom alamat (jika belum ada) dan foto_profil pada tabel users
-- Jalankan jika database sudah dibuat sebelum pembaruan ini.

ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `alamat` varchar(255) DEFAULT NULL AFTER `no_hp`;

ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `foto_profil` varchar(255) DEFAULT NULL AFTER `alamat`;
