-- Jalankan sekali pada database lama jika tabel user sudah pernah dibuat.
ALTER TABLE user ADD COLUMN ROLE_USER VARCHAR(20) NOT NULL DEFAULT 'anggota';

-- Setelah itu, ubah akun petugas/admin secara manual sesuai kebutuhan:
-- UPDATE user SET ROLE_USER = 'admin' WHERE EMAIL_USER = 'admin@contoh.com';
-- UPDATE user SET ROLE_USER = 'petugas' WHERE EMAIL_USER = 'petugas@contoh.com';
