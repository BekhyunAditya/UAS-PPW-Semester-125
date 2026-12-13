-- migrasi_alamat.sql
-- Jalankan SEKALI jika database `kleanly` sudah terlanjur dibuat dari schema.sql versi lama.
USE kleanly;

ALTER TABLE users
    ADD COLUMN alamat VARCHAR(255) NULL AFTER no_hp;
