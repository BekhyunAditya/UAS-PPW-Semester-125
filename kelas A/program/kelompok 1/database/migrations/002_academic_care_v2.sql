-- Academic Care V1 -> V2. One-way, non-destructive upgrade.
-- Supported baseline: original Academic Care deliverable dated 2026-11-29, ten tables.
-- BACK UP and stop web writes first. DDL auto-commits: restore backup after any failure.
-- Select the intended restored database with USE before importing. No hard-coded source database.
-- Required session flags (only after reviewing real administrator privilege merging):
-- SET @ac_v2_backup_confirmed=1; SET @ac_v2_admin_mapping_approved=1;
-- Prefer database/migrate_v2.php, which checks a real SQL backup and records its SHA-256.
SET NAMES utf8mb4;
SET time_zone='+00:00';
DROP PROCEDURE IF EXISTS ac_migrate_v2;
DELIMITER $$
CREATE PROCEDURE ac_migrate_v2()
BEGIN
    IF DATABASE() IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Select the intended database before migration.';
    END IF;
    IF COALESCE(@ac_v2_backup_confirmed,0)<>1 OR COALESCE(@ac_v2_admin_mapping_approved,0)<>1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Backup confirmation and reviewed administrator role mapping are required.';
    END IF;
    IF @@foreign_key_checks<>1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Foreign key checks must be enabled.';
    END IF;
    IF (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_type='BASE TABLE')<>10 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Expected the compatible ten-table V1 baseline; restore backup after a partial migration.';
    END IF;
    IF (SELECT COUNT(*) FROM peran WHERE (id=1 AND kode='MAHASISWA') OR (id=2 AND kode='MENTOR')
        OR (id=3 AND kode='ADMIN_OPERASIONAL') OR (id=4 AND kode='ADMIN_KEUANGAN'))<>4
        OR (SELECT COUNT(*) FROM peran)<>4 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Unexpected V1 role identities; manual review required.';
    END IF;
    IF (SELECT COUNT(*) FROM pengguna WHERE aktif=1 AND peran_id IN (3,4))=0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='At least one active reviewed administrator is required.';
    END IF;
    IF EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='pengguna' AND column_name='nim') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='V2 columns already exist; migration is not rerunnable.';
    END IF;
    IF GET_LOCK(CONCAT(DATABASE(),':ac_v2_migration'),0)<>1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Another migration is running.';
    END IF;
    SET @ac_drop_role=IF(LOCATE('MariaDB',VERSION())>0,
        'ALTER TABLE peran DROP CONSTRAINT ck_peran_kode','ALTER TABLE peran DROP CHECK ck_peran_kode');
    PREPARE ac_stmt FROM @ac_drop_role; EXECUTE ac_stmt; DEALLOCATE PREPARE ac_stmt;
    UPDATE pengguna SET peran_id=3 WHERE peran_id=4;
    DELETE FROM peran WHERE id=4;
    UPDATE peran SET kode='DOSEN',nama='Dosen / Tutor' WHERE id=2;
    UPDATE peran SET kode='ADMIN_MASTER',nama='Admin Master' WHERE id=3;
    ALTER TABLE peran ADD CONSTRAINT ck_peran_kode CHECK(kode IN ('MAHASISWA','DOSEN','ADMIN_MASTER'));
    ALTER TABLE pengguna ADD nim VARCHAR(32) NULL,
        ADD auth_version INT UNSIGNED NOT NULL DEFAULT 1,
        ADD UNIQUE KEY uq_pengguna_nim(nim),
        ADD CONSTRAINT ck_pengguna_auth_version CHECK(auth_version>0),
        ADD CONSTRAINT ck_pengguna_nim CHECK(nim IS NULL OR (CHAR_LENGTH(nim) BETWEEN 5 AND 32 AND nim NOT REGEXP '[^0-9]'));
    -- Invalidate all legacy authenticated sessions; never invent academic identities.
    UPDATE pengguna SET auth_version=auth_version+1;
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


    INSERT INTO semester(nomor,nama,aktif) VALUES(14,'Pemetaan warisan V1 (bukan kurikulum resmi)',1);
    SET @ac_legacy_semester=LAST_INSERT_ID();
    INSERT INTO mata_kuliah(semester_id,kode,nama,aktif)
        VALUES(@ac_legacy_semester,'LEGACY-V1','Modul warisan V1 - perlu klasifikasi',1);
    SET @ac_legacy_course=LAST_INSERT_ID();
    ALTER TABLE modul ADD mata_kuliah_id INT UNSIGNED NULL,
        ADD deskripsi TEXT NULL, ADD pembuat_id INT UNSIGNED NULL,
        ADD dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;
    UPDATE modul SET mata_kuliah_id=@ac_legacy_course;
    ALTER TABLE modul MODIFY mata_kuliah_id INT UNSIGNED NOT NULL,
        ADD KEY ix_modul_kategori_aktif(mata_kuliah_id,aktif), ADD KEY ix_modul_pembuat(pembuat_id),
        ADD CONSTRAINT fk_modul_mata_kuliah FOREIGN KEY(mata_kuliah_id) REFERENCES mata_kuliah(id) ON DELETE RESTRICT ON UPDATE RESTRICT,
        ADD CONSTRAINT fk_modul_pembuat FOREIGN KEY(pembuat_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE RESTRICT;
    SET @ac_drop_honor=IF(LOCATE('MariaDB',VERSION())>0,
        'ALTER TABLE honor DROP CONSTRAINT ck_honor_pencairan','ALTER TABLE honor DROP CHECK ck_honor_pencairan');
    PREPARE ac_stmt FROM @ac_drop_honor; EXECUTE ac_stmt; DEALLOCATE PREPARE ac_stmt;
    ALTER TABLE honor MODIFY status ENUM('BELUM_DICAIRKAN','DICAIRKAN','BELUM_DIBAYAR','SUDAH_DIBAYAR') NOT NULL,
        ADD catatan_pembayaran VARCHAR(500) NULL;
    UPDATE honor SET status=CASE status WHEN 'BELUM_DICAIRKAN' THEN 'BELUM_DIBAYAR' WHEN 'DICAIRKAN' THEN 'SUDAH_DIBAYAR' ELSE status END;
    ALTER TABLE honor MODIFY status ENUM('BELUM_DIBAYAR','SUDAH_DIBAYAR') NOT NULL,
        ADD CONSTRAINT ck_honor_pencairan CHECK(
            (status='BELUM_DIBAYAR' AND dicairkan_pada IS NULL AND dicairkan_oleh_id IS NULL)
            OR (status='SUDAH_DIBAYAR' AND dicairkan_pada IS NOT NULL AND dicairkan_oleh_id IS NOT NULL));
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

    INSERT INTO faq_kategori(nama) VALUES('Informasi Umum'),('Registrasi dan Akun'),('Konsultasi dan Tutoring'),
        ('Jadwal Pendampingan'),('Modul Pembelajaran'),('Biaya Layanan'),('Kendala Teknis');
    SET @ac_admin=(SELECT MIN(id) FROM pengguna WHERE peran_id=3 AND aktif=1);
    INSERT INTO faq(kategori_id,pembuat_id,diperbarui_oleh_id,pertanyaan,jawaban,status,urutan,dibuat_pada,diperbarui_pada)
        SELECT id,@ac_admin,@ac_admin,'Apakah layanan mahasiswa berbayar?',
        'Layanan Academic Care untuk mahasiswa gratis. Honor dosen atau tutor dikelola sebagai administrasi internal.',
        'PUBLIK',1,UTC_TIMESTAMP(),UTC_TIMESTAMP() FROM faq_kategori WHERE nama='Biaya Layanan';
    INSERT INTO audit_log(aktor_id,aksi,objek,detail,dibuat_pada)
        VALUES(NULL,'MIGRASI_V2','database',CONCAT('V1 administrator mapping reviewed; mentor-to-dosen mapping is simulation. Backup SHA256: ',COALESCE(@ac_v2_backup_sha256,'confirmed by operator')),UTC_TIMESTAMP());
    DO RELEASE_LOCK(CONCAT(DATABASE(),':ac_v2_migration'));
END$$
DELIMITER ;
CALL ac_migrate_v2();
DROP PROCEDURE ac_migrate_v2;
