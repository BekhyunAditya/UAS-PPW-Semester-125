-- Jalankan pada database Academic Care V2 yang digunakan aplikasi.
CREATE TABLE IF NOT EXISTS modul_pdf (
    record_id INT UNSIGNED NOT NULL,
    storage_key CHAR(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    mime VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    PRIMARY KEY (record_id),
    CONSTRAINT fk_modul_pdf_modul FOREIGN KEY (record_id) REFERENCES modul (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS honor_bukti (
    record_id INT UNSIGNED NOT NULL,
    storage_key CHAR(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    mime VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    PRIMARY KEY (record_id),
    CONSTRAINT fk_honor_bukti_honor FOREIGN KEY (record_id) REFERENCES honor (id) ON DELETE CASCADE
) ENGINE=InnoDB;
