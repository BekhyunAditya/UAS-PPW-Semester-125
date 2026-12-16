-- Academic Care / Kelompok 1 UNJ
-- Jalankan sebagai pengguna yang boleh membuat database dan tabel.
CREATE DATABASE IF NOT EXISTS academic_care_v2_demo
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE academic_care_v2_demo;

CREATE TABLE IF NOT EXISTS peran (
    id TINYINT UNSIGNED NOT NULL,
    kode VARCHAR(24) NOT NULL,
    nama VARCHAR(40) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_peran_kode (kode),
    CONSTRAINT ck_peran_kode CHECK (kode IN ('MAHASISWA', 'DOSEN', 'ADMIN_MASTER'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pengguna (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    peran_id TINYINT UNSIGNED NOT NULL,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(160) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    nim VARCHAR(32) NULL,
    auth_version INT UNSIGNED NOT NULL DEFAULT 1,
    aktif TINYINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_pengguna_email (email),
    UNIQUE KEY uq_pengguna_nim (nim),
    CONSTRAINT ck_pengguna_auth_version CHECK (auth_version > 0),
    CONSTRAINT ck_pengguna_nim CHECK (nim IS NULL OR (CHAR_LENGTH(nim) BETWEEN 5 AND 32 AND nim NOT REGEXP '[^0-9]')),
    CONSTRAINT ck_pengguna_aktif CHECK (aktif IN (0, 1)),
    CONSTRAINT ck_pengguna_email_lower CHECK (BINARY email = BINARY LOWER(email)),
    CONSTRAINT fk_pengguna_peran FOREIGN KEY (peran_id) REFERENCES peran (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS jenis_layanan (
    id TINYINT UNSIGNED NOT NULL,
    kode VARCHAR(20) NOT NULL,
    nama VARCHAR(50) NOT NULL,
    tarif_per_jam DECIMAL(10,0) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_jenis_layanan_kode (kode),
    CONSTRAINT ck_jenis_layanan_tarif CHECK (
        (kode IN ('KONSULTASI', 'TUTORING') AND tarif_per_jam IS NOT NULL AND tarif_per_jam > 0)
        OR (kode = 'PAKET_MODUL' AND tarif_per_jam IS NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Academic categories are demo examples, not an official university curriculum.
CREATE TABLE IF NOT EXISTS semester (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nomor TINYINT UNSIGNED NOT NULL,
    nama VARCHAR(60) NOT NULL,
    aktif TINYINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_semester_nomor (nomor),
    CONSTRAINT ck_semester_nomor CHECK (nomor BETWEEN 1 AND 14),
    CONSTRAINT ck_semester_aktif CHECK (aktif IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mata_kuliah (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    semester_id INT UNSIGNED NOT NULL,
    kode VARCHAR(24) NOT NULL,
    nama VARCHAR(120) NOT NULL,
    aktif TINYINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_mata_kuliah_kode (kode),
    KEY ix_mata_kuliah_semester (semester_id, aktif),
    CONSTRAINT ck_mata_kuliah_aktif CHECK (aktif IN (0, 1)),
    CONSTRAINT fk_mata_kuliah_semester FOREIGN KEY (semester_id) REFERENCES semester (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS modul (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kode VARCHAR(24) NOT NULL,
    judul VARCHAR(120) NOT NULL,
    mata_kuliah_id INT UNSIGNED NOT NULL,
    deskripsi TEXT NULL,
    pembuat_id INT UNSIGNED NULL,
    dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    stok_fisik INT UNSIGNED NOT NULL DEFAULT 0,
    stok_terreservasi INT UNSIGNED NOT NULL DEFAULT 0,
    aktif TINYINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_modul_kode (kode),
    CONSTRAINT ck_modul_saldo CHECK (stok_terreservasi <= stok_fisik),
    KEY ix_modul_kategori_aktif (mata_kuliah_id, aktif),
    KEY ix_modul_pembuat (pembuat_id),
    CONSTRAINT ck_modul_aktif CHECK (aktif IN (0, 1)),
    CONSTRAINT fk_modul_mata_kuliah FOREIGN KEY (mata_kuliah_id) REFERENCES mata_kuliah (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_modul_pembuat FOREIGN KEY (pembuat_id) REFERENCES pengguna (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pengajuan (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    mahasiswa_id INT UNSIGNED NOT NULL,
    jenis_layanan_id TINYINT UNSIGNED NOT NULL,
    modul_id INT UNSIGNED NULL,
    jumlah_modul SMALLINT UNSIGNED NULL,
    topik VARCHAR(120) NOT NULL,
    catatan TEXT NULL,
    status ENUM('DIAJUKAN', 'TERJADWAL', 'TERESERVASI', 'SELESAI', 'DITOLAK', 'DIBATALKAN') NOT NULL,
    dibuat_pada DATETIME NOT NULL,
    diperbarui_pada DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY ix_pengajuan_mahasiswa_status (mahasiswa_id, status),
    CONSTRAINT ck_pengajuan_modul CHECK (
        (modul_id IS NULL AND jumlah_modul IS NULL)
        OR (modul_id IS NOT NULL AND jumlah_modul IS NOT NULL AND jumlah_modul > 0)
    ),
    CONSTRAINT fk_pengajuan_mahasiswa FOREIGN KEY (mahasiswa_id) REFERENCES pengguna (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_pengajuan_jenis FOREIGN KEY (jenis_layanan_id) REFERENCES jenis_layanan (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_pengajuan_modul FOREIGN KEY (modul_id) REFERENCES modul (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sesi (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    pengajuan_id INT UNSIGNED NOT NULL,
    mentor_id INT UNSIGNED NOT NULL,
    jadwal_mulai DATETIME NOT NULL,
    durasi_rencana_menit SMALLINT UNSIGNED NOT NULL,
    status ENUM('TERJADWAL', 'TERLAKSANA', 'SELESAI', 'DIBATALKAN') NOT NULL,
    durasi_aktual_menit SMALLINT UNSIGNED NULL,
    catatan_sesi TEXT NULL,
    dicatat_pada DATETIME NULL,
    ditutup_pada DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_sesi_pengajuan (pengajuan_id),
    KEY ix_sesi_mentor_waktu (mentor_id, jadwal_mulai),
    CONSTRAINT ck_sesi_durasi_rencana CHECK (durasi_rencana_menit BETWEEN 1 AND 240),
    CONSTRAINT ck_sesi_durasi_aktual CHECK (durasi_aktual_menit IS NULL OR durasi_aktual_menit BETWEEN 1 AND 240),
    CONSTRAINT ck_sesi_catatan CHECK (catatan_sesi IS NULL OR CHAR_LENGTH(TRIM(catatan_sesi)) BETWEEN 1 AND 1000),
    CONSTRAINT ck_sesi_pelaksanaan CHECK (
        (status IN ('TERLAKSANA', 'SELESAI') AND durasi_aktual_menit IS NOT NULL AND catatan_sesi IS NOT NULL AND dicatat_pada IS NOT NULL)
        OR (status IN ('TERJADWAL', 'DIBATALKAN') AND durasi_aktual_menit IS NULL AND catatan_sesi IS NULL AND dicatat_pada IS NULL)
    ),
    CONSTRAINT ck_sesi_penutupan CHECK (
        (status = 'SELESAI' AND ditutup_pada IS NOT NULL) OR (status <> 'SELESAI' AND ditutup_pada IS NULL)
    ),
    CONSTRAINT fk_sesi_pengajuan FOREIGN KEY (pengajuan_id) REFERENCES pengajuan (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_sesi_mentor FOREIGN KEY (mentor_id) REFERENCES pengguna (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS honor (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    sesi_id INT UNSIGNED NOT NULL,
    tarif_snapshot DECIMAL(10,0) NOT NULL,
    faktor_snapshot DECIMAL(4,2) NOT NULL,
    nominal_rupiah DECIMAL(12,0) NOT NULL,
    status ENUM('BELUM_DIBAYAR', 'SUDAH_DIBAYAR') NOT NULL,
    dibuat_pada DATETIME NOT NULL,
    dicairkan_pada DATETIME NULL,
    dicairkan_oleh_id INT UNSIGNED NULL,
    catatan_pembayaran VARCHAR(500) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_honor_sesi (sesi_id),
    CONSTRAINT ck_honor_tarif CHECK (tarif_snapshot > 0),
    CONSTRAINT ck_honor_faktor CHECK (faktor_snapshot IN (1.00, 1.25)),
    CONSTRAINT ck_honor_nominal CHECK (nominal_rupiah >= 0),
    CONSTRAINT ck_honor_pencairan CHECK (
        (status = 'BELUM_DIBAYAR' AND dicairkan_pada IS NULL AND dicairkan_oleh_id IS NULL)
        OR (status = 'SUDAH_DIBAYAR' AND dicairkan_pada IS NOT NULL AND dicairkan_oleh_id IS NOT NULL)
    ),
    CONSTRAINT fk_honor_sesi FOREIGN KEY (sesi_id) REFERENCES sesi (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_honor_petugas FOREIGN KEY (dicairkan_oleh_id) REFERENCES pengguna (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reservasi_stok (
    pengajuan_id INT UNSIGNED NOT NULL,
    status ENUM('AKTIF', 'DILEPAS', 'DISERAHKAN') NOT NULL,
    dibuat_pada DATETIME NOT NULL,
    ditutup_pada DATETIME NULL,
    PRIMARY KEY (pengajuan_id),
    CONSTRAINT ck_reservasi_penutupan CHECK (
        (status = 'AKTIF' AND ditutup_pada IS NULL) OR (status IN ('DILEPAS', 'DISERAHKAN') AND ditutup_pada IS NOT NULL)
    ),
    CONSTRAINT fk_reservasi_pengajuan FOREIGN KEY (pengajuan_id) REFERENCES pengajuan (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mutasi_stok (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    reservasi_id INT UNSIGNED NULL,
    modul_masuk_id INT UNSIGNED NULL,
    jenis ENUM('MASUK', 'RESERVASI', 'LEPAS', 'SERAH') NOT NULL,
    jumlah INT UNSIGNED NOT NULL,
    ref_masuk CHAR(36) NULL,
    petugas_id INT UNSIGNED NOT NULL,
    terjadi_pada DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_mutasi_reservasi_jenis (reservasi_id, jenis),
    UNIQUE KEY uq_mutasi_ref_masuk (ref_masuk),
    CONSTRAINT ck_mutasi_jumlah CHECK (jumlah > 0),
    CONSTRAINT ck_mutasi_sumber CHECK (
        (jenis = 'MASUK' AND reservasi_id IS NULL AND modul_masuk_id IS NOT NULL AND ref_masuk IS NOT NULL)
        OR (jenis IN ('RESERVASI', 'LEPAS', 'SERAH') AND reservasi_id IS NOT NULL AND modul_masuk_id IS NULL AND ref_masuk IS NULL)
    ),
    CONSTRAINT fk_mutasi_reservasi FOREIGN KEY (reservasi_id) REFERENCES reservasi_stok (pengajuan_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_mutasi_modul FOREIGN KEY (modul_masuk_id) REFERENCES modul (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_mutasi_petugas FOREIGN KEY (petugas_id) REFERENCES pengguna (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS riwayat_layanan (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    pengajuan_id INT UNSIGNED NOT NULL,
    aktor_id INT UNSIGNED NOT NULL,
    aksi ENUM('BUAT', 'TOLAK', 'JADWALKAN', 'RESERVASI', 'SERAHKAN', 'BATALKAN', 'CATAT_TERLAKSANA', 'TUTUP_SESI') NOT NULL,
    status_pengajuan_awal ENUM('DIAJUKAN', 'TERJADWAL', 'TERESERVASI', 'SELESAI', 'DITOLAK', 'DIBATALKAN') NULL,
    status_pengajuan_akhir ENUM('DIAJUKAN', 'TERJADWAL', 'TERESERVASI', 'SELESAI', 'DITOLAK', 'DIBATALKAN') NOT NULL,
    status_sesi_awal ENUM('TERJADWAL', 'TERLAKSANA', 'SELESAI', 'DIBATALKAN') NULL,
    status_sesi_akhir ENUM('TERJADWAL', 'TERLAKSANA', 'SELESAI', 'DIBATALKAN') NULL,
    alasan VARCHAR(250) NULL,
    terjadi_pada DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY ix_riwayat_pengajuan_waktu (pengajuan_id, terjadi_pada, id),
    CONSTRAINT ck_riwayat_status_awal CHECK (
        (aksi = 'BUAT' AND status_pengajuan_awal IS NULL) OR (aksi <> 'BUAT' AND status_pengajuan_awal IS NOT NULL)
    ),
    CONSTRAINT ck_riwayat_alasan CHECK (
        (aksi IN ('TOLAK', 'BATALKAN') AND alasan IS NOT NULL AND CHAR_LENGTH(TRIM(alasan)) > 0)
        OR (aksi NOT IN ('TOLAK', 'BATALKAN') AND alasan IS NULL)
    ),
    CONSTRAINT fk_riwayat_pengajuan FOREIGN KEY (pengajuan_id) REFERENCES pengajuan (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_riwayat_aktor FOREIGN KEY (aktor_id) REFERENCES pengguna (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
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

