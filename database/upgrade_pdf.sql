-- Jalankan setelah skema awal Academic Care terpasang. Aman dijalankan ulang.
USE academic_care_demo;

CREATE TABLE IF NOT EXISTS modul_pdf (
    modul_id INT UNSIGNED NOT NULL,
    storage_key CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    nama_file VARCHAR(160) NOT NULL,
    ukuran_byte INT UNSIGNED NOT NULL,
    diunggah_pada DATETIME NOT NULL,
    diunggah_oleh_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (modul_id),
    CONSTRAINT ck_modul_pdf_ukuran CHECK (ukuran_byte BETWEEN 1 AND 5242880),
    CONSTRAINT fk_modul_pdf_modul FOREIGN KEY (modul_id) REFERENCES modul (id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT fk_modul_pdf_pengunggah FOREIGN KEY (diunggah_oleh_id) REFERENCES pengguna (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS honor_bukti_pdf (
    honor_id INT UNSIGNED NOT NULL,
    storage_key CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    nama_file VARCHAR(160) NOT NULL,
    ukuran_byte INT UNSIGNED NOT NULL,
    diunggah_pada DATETIME NOT NULL,
    diunggah_oleh_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (honor_id),
    CONSTRAINT ck_honor_bukti_pdf_ukuran CHECK (ukuran_byte BETWEEN 1 AND 5242880),
    CONSTRAINT fk_honor_bukti_pdf_honor FOREIGN KEY (honor_id) REFERENCES honor (id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT fk_honor_bukti_pdf_pengunggah FOREIGN KEY (diunggah_oleh_id) REFERENCES pengguna (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
