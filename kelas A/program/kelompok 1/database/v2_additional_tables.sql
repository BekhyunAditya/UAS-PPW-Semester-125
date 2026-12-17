-- Shared V2 table definitions. Included verbatim in skema.sql and migration SQL.
CREATE TABLE IF NOT EXISTS audit_log (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    aktor_id INT UNSIGNED NULL,
    aksi VARCHAR(80) NOT NULL,
    objek VARCHAR(80) NOT NULL,
    objek_id INT UNSIGNED NULL,
    detail TEXT NULL,
    dibuat_pada DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY ix_audit_waktu (dibuat_pada, id),
    CONSTRAINT fk_audit_aktor FOREIGN KEY (aktor_id) REFERENCES pengguna (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limit (
    kunci CHAR(64) NOT NULL,
    percobaan INT UNSIGNED NOT NULL,
    mulai_pada DATETIME NOT NULL,
    PRIMARY KEY (kunci),
    KEY ix_rate_limit_waktu (mulai_pada)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_reset (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    pengguna_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL,
    kedaluwarsa_pada DATETIME NOT NULL,
    digunakan_pada DATETIME NULL,
    dibuat_oleh_id INT UNSIGNED NOT NULL,
    dibuat_pada DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_password_reset_token (token_hash),
    KEY ix_password_reset_pengguna (pengguna_id, digunakan_pada),
    CONSTRAINT fk_password_reset_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_password_reset_admin FOREIGN KEY (dibuat_oleh_id) REFERENCES pengguna (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS faq_kategori (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama VARCHAR(80) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_faq_kategori_nama (nama)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS faq (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kategori_id INT UNSIGNED NOT NULL,
    pembuat_id INT UNSIGNED NOT NULL,
    diperbarui_oleh_id INT UNSIGNED NOT NULL,
    pertanyaan VARCHAR(255) NOT NULL,
    jawaban TEXT NOT NULL,
    status ENUM('DRAFT', 'PUBLIK') NOT NULL DEFAULT 'DRAFT',
    urutan INT NOT NULL DEFAULT 0,
    dibuat_pada DATETIME NOT NULL,
    diperbarui_pada DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY ix_faq_publik (status, kategori_id, urutan),
    CONSTRAINT fk_faq_kategori FOREIGN KEY (kategori_id) REFERENCES faq_kategori (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_faq_pembuat FOREIGN KEY (pembuat_id) REFERENCES pengguna (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_faq_pembaruan FOREIGN KEY (diperbarui_oleh_id) REFERENCES pengguna (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tiket_bantuan (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    pengguna_id INT UNSIGNED NOT NULL,
    dosen_id INT UNSIGNED NULL,
    judul VARCHAR(160) NOT NULL,
    kategori VARCHAR(60) NOT NULL,
    deskripsi TEXT NOT NULL,
    status ENUM('TERBUKA', 'DIPROSES', 'MENUNGGU_PENGGUNA', 'SELESAI', 'DITUTUP') NOT NULL DEFAULT 'TERBUKA',
    dibuat_pada DATETIME NOT NULL,
    diperbarui_pada DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY ix_tiket_pemilik (pengguna_id, status),
    KEY ix_tiket_dosen (dosen_id, status),
    KEY ix_tiket_status_kategori (status, kategori),
    CONSTRAINT fk_tiket_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_tiket_dosen FOREIGN KEY (dosen_id) REFERENCES pengguna (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS balasan_tiket (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    tiket_id INT UNSIGNED NOT NULL,
    penulis_id INT UNSIGNED NOT NULL,
    isi TEXT NOT NULL,
    dibuat_pada DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY ix_balasan_tiket_waktu (tiket_id, dibuat_pada, id),
    CONSTRAINT fk_balasan_tiket FOREIGN KEY (tiket_id) REFERENCES tiket_bantuan (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_balasan_penulis FOREIGN KEY (penulis_id) REFERENCES pengguna (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
