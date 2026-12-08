-- Data demo KARANGAN untuk testing. Jalankan SETELAH import sipena_db.sql:
--   sudo mysql sipena_db < database/seed_demo.sql
-- Password akun demo disalin dari akun panitia@sipena.test (bukan data asli siapa pun).
-- INSERT IGNORE membuat skrip ini aman dijalankan ulang tanpa error duplicate key.
INSERT IGNORE INTO users (nama, email, password, no_telepon, nim_nip, instansi, role)
SELECT 'Peserta Demo Satu', 'demo1@sipena.test', password, '081200000001', '1300000001', 'FMIPA UNJ', 'peserta'
FROM users WHERE email = 'panitia@sipena.test';

INSERT IGNORE INTO users (nama, email, password, no_telepon, nim_nip, instansi, role)
SELECT 'Peserta Demo Dua', 'demo2@sipena.test', password, '081200000002', '1300000002', 'FMIPA UNJ', 'peserta'
FROM users WHERE email = 'panitia@sipena.test';

INSERT IGNORE INTO registrations (id_peserta, id_seminar, status_pendaftaran)
SELECT id_user, 1, 'Menunggu'      FROM users WHERE email = 'demo1@sipena.test';
INSERT IGNORE INTO registrations (id_peserta, id_seminar, status_pendaftaran)
SELECT id_user, 1, 'Terverifikasi' FROM users WHERE email = 'demo2@sipena.test';
INSERT IGNORE INTO registrations (id_peserta, id_seminar, status_pendaftaran)
SELECT id_user, 2, 'Menunggu'      FROM users WHERE email = 'demo2@sipena.test';
