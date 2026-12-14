-- PetRide database schema
-- SQLite version
-- Run this file once to create the database tables.

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
    id_user INTEGER PRIMARY KEY AUTOINCREMENT,
    nama TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password TEXT NOT NULL,
    no_telepon TEXT,
    alamat TEXT,
    role TEXT NOT NULL DEFAULT 'customer'
);

CREATE TABLE IF NOT EXISTS hewan (
    id_hewan INTEGER PRIMARY KEY AUTOINCREMENT,
    id_user INTEGER NOT NULL,
    nama_hewan TEXT NOT NULL,
    jenis_hewan TEXT NOT NULL,
    ras TEXT,
    umur INTEGER,
    catatan_khusus TEXT,
    FOREIGN KEY (id_user) REFERENCES users(id_user)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS kurir (
    id_kurir INTEGER PRIMARY KEY AUTOINCREMENT,
    id_user INTEGER NOT NULL UNIQUE,
    status_ketersediaan TEXT NOT NULL DEFAULT 'available',
    FOREIGN KEY (id_user) REFERENCES users(id_user)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS layanan (
    id_layanan INTEGER PRIMARY KEY AUTOINCREMENT,
    nama_layanan TEXT NOT NULL,
    deskripsi TEXT,
    harga REAL NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS pesanan (
    id_pesanan INTEGER PRIMARY KEY AUTOINCREMENT,
    id_user INTEGER NOT NULL,
    id_hewan INTEGER NOT NULL,
    id_kurir INTEGER,
    id_layanan INTEGER NOT NULL,
    lokasi_penjemputan TEXT NOT NULL,
    lokasi_tujuan TEXT NOT NULL,
    tanggal_penjemputan TEXT NOT NULL,
    waktu_penjemputan TEXT,
    catatan_pesanan TEXT,
    status_pesanan TEXT NOT NULL DEFAULT 'pending',
    total_harga REAL NOT NULL DEFAULT 0,
    FOREIGN KEY (id_user) REFERENCES users(id_user)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    FOREIGN KEY (id_hewan) REFERENCES hewan(id_hewan)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    FOREIGN KEY (id_kurir) REFERENCES kurir(id_kurir)
        ON UPDATE CASCADE
        ON DELETE SET NULL,
    FOREIGN KEY (id_layanan) REFERENCES layanan(id_layanan)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS pembayaran (
    id_pembayaran INTEGER PRIMARY KEY AUTOINCREMENT,
    id_pesanan INTEGER NOT NULL UNIQUE,
    metode_pembayaran TEXT NOT NULL,
    tanggal_pembayaran TEXT,
    jumlah_pembayaran REAL NOT NULL DEFAULT 0,
    status_pembayaran TEXT NOT NULL DEFAULT 'pending',
    FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);


-- Remember-me credentials are revocable and expire automatically.
-- Only a SHA-256 hash of each random validator is stored.
CREATE TABLE IF NOT EXISTS remember_tokens (
    id_token INTEGER PRIMARY KEY AUTOINCREMENT,
    id_user INTEGER NOT NULL,
    selector TEXT NOT NULL UNIQUE,
    token_hash TEXT NOT NULL,
    expires_at TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_remember_tokens_user
    ON remember_tokens(id_user);
