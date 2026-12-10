-- schema_awal.sql — hanya tabel yang dipakai prototipe (users, layanan).
-- Skema lengkap (21 tabel) dipegang Anggota F; samakan nama kolom dengan versi finalnya.

CREATE DATABASE IF NOT EXISTS kleanly CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kleanly;

CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama          VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NULL,           -- NULL untuk akun yang hanya masuk lewat Google
    no_hp         VARCHAR(20)  NULL,
    google_id     VARCHAR(64)  NULL UNIQUE,    -- 'sub' dari Google, diisi saat login Google
    role          ENUM('pelanggan','admin','petugas') NOT NULL DEFAULT 'pelanggan',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS layanan (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama          VARCHAR(100) NOT NULL,
    jenis_tempat  ENUM('rumah','kantor','acara') NOT NULL,
    metode_hitung ENUM('paket','per_area','per_m2','per_jam_orang') NOT NULL,
    tarif_dasar   INT UNSIGNED NULL,          -- kosong untuk per_area
    durasi_menit  INT UNSIGNED NULL,
    deskripsi     TEXT NULL,
    aktif         TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- Urutan id mengikuti contoh request di dokumen (id 4 = sebagian rumah, id 5 = kantor)
INSERT INTO layanan (nama, jenis_tempat, metode_hitung, tarif_dasar) VALUES
('Bersih Seluruh Rumah, tipe kecil',  'rumah',  'paket',         350000),
('Bersih Seluruh Rumah, tipe sedang', 'rumah',  'paket',         550000),
('Bersih Seluruh Rumah, tipe besar',  'rumah',  'paket',         800000),
('Bersih Sebagian Rumah',             'rumah',  'per_area',      NULL),
('Bersih Kantor dan Gedung',          'kantor', 'per_m2',        3000),
('Bersih Pasca-Acara',                'acara',  'per_jam_orang', 35000);
