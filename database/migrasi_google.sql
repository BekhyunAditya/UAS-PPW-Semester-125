-- migrasi_google.sql — jalankan SEKALI jika database 'kleanly' sudah dibuat dari schema_awal.sql versi lama.
-- (Database baru dari schema_awal.sql terbaru tidak perlu menjalankan file ini.)
USE kleanly;

ALTER TABLE users
    MODIFY password_hash VARCHAR(255) NULL,
    ADD COLUMN google_id VARCHAR(64) NULL UNIQUE AFTER no_hp;
