-- migrasi_google.sql
-- Jalankan SEKALI jika database `kleanly` sudah terlanjur dibuat dari schema.sql versi lama
-- (sebelum login Google). Database baru dari schema.sql terbaru TIDAK perlu file ini.
USE kleanly;

ALTER TABLE users
    MODIFY password_hash VARCHAR(255) NULL,
    MODIFY no_hp         VARCHAR(32)  NULL,
    ADD COLUMN google_id VARCHAR(64)  NULL AFTER no_hp,
    ADD UNIQUE KEY google_id (google_id);
