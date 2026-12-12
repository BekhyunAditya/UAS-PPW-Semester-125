-- migrasi_karyawan_mandiri.sql
-- Jalankan file ini jika Anda SUDAH terlanjur mengimpor schema.sql versi sebelumnya.
-- Memisahkan tabel karyawan dari akun login users (hanya butuh akun admin & pelanggan).
USE kleanly;

ALTER TABLE `karyawan`
  MODIFY `user_id` int(11) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `nama` varchar(64) NOT NULL DEFAULT '' AFTER `user_id`,
  ADD COLUMN IF NOT EXISTS `no_hp` varchar(32) DEFAULT NULL AFTER `nama`;

-- Salin nama & no_hp dari users jika sebelumnya sempat terisi lewat user_id
UPDATE `karyawan` k
  JOIN `users` u ON u.id = k.user_id
   SET k.nama = CASE WHEN k.nama = '' THEN u.nama ELSE k.nama END,
       k.no_hp = COALESCE(k.no_hp, u.no_hp);
