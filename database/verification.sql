-- Pemeriksaan baca-saja atas skema dan data Academic Care.
-- Setiap kolom jumlah pada hasil kedua harus bernilai 0.
-- Select the intended database in the client (for example --database=academic_care_v2_demo).
-- No USE here: upgrades may retain their original database name.
SET NAMES utf8mb4;
SET time_zone = '+00:00';

SELECT VERSION() AS versi_database, @@foreign_key_checks AS fk_aktif, @@time_zone AS zona_sesi;

SELECT 'FK yang berbeda dari RESTRICT/NO ACTION' AS pemeriksaan, COUNT(*) AS jumlah
FROM information_schema.REFERENTIAL_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND (UPDATE_RULE NOT IN ('RESTRICT', 'NO ACTION') OR DELETE_RULE NOT IN ('RESTRICT', 'NO ACTION'))
UNION ALL
SELECT 'Jumlah foreign key berbeda dari 27', ABS(CAST(COUNT(*) AS SIGNED) - 27)
FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE()
UNION ALL
SELECT 'Pengguna tanpa peran', COUNT(*)
FROM pengguna u LEFT JOIN peran r ON r.id = u.peran_id WHERE r.id IS NULL
UNION ALL
SELECT 'Pengajuan dengan referensi tidak lengkap', COUNT(*)
FROM pengajuan p
LEFT JOIN pengguna u ON u.id = p.mahasiswa_id
LEFT JOIN jenis_layanan j ON j.id = p.jenis_layanan_id
LEFT JOIN modul m ON m.id = p.modul_id
WHERE u.id IS NULL OR j.id IS NULL OR (p.modul_id IS NOT NULL AND m.id IS NULL)
UNION ALL
SELECT 'Sesi dengan referensi tidak lengkap', COUNT(*)
FROM sesi s LEFT JOIN pengajuan p ON p.id = s.pengajuan_id LEFT JOIN pengguna u ON u.id = s.mentor_id
WHERE p.id IS NULL OR u.id IS NULL
UNION ALL
SELECT 'Honor dengan referensi tidak lengkap', COUNT(*)
FROM honor h LEFT JOIN sesi s ON s.id = h.sesi_id LEFT JOIN pengguna u ON u.id = h.dicairkan_oleh_id
WHERE s.id IS NULL OR (h.dicairkan_oleh_id IS NOT NULL AND u.id IS NULL)
UNION ALL
SELECT 'Reservasi dengan referensi tidak lengkap', COUNT(*)
FROM reservasi_stok r LEFT JOIN pengajuan p ON p.id = r.pengajuan_id WHERE p.id IS NULL
UNION ALL
SELECT 'Mutasi dengan referensi tidak lengkap', COUNT(*)
FROM mutasi_stok x
LEFT JOIN pengguna u ON u.id = x.petugas_id
LEFT JOIN modul m ON m.id = x.modul_masuk_id
LEFT JOIN reservasi_stok r ON r.pengajuan_id = x.reservasi_id
WHERE u.id IS NULL OR (x.modul_masuk_id IS NOT NULL AND m.id IS NULL)
    OR (x.reservasi_id IS NOT NULL AND r.pengajuan_id IS NULL)
UNION ALL
SELECT 'Riwayat dengan referensi tidak lengkap', COUNT(*)
FROM riwayat_layanan r
LEFT JOIN pengajuan p ON p.id = r.pengajuan_id LEFT JOIN pengguna u ON u.id = r.aktor_id
WHERE p.id IS NULL OR u.id IS NULL
UNION ALL
SELECT 'Duplikasi honor', COUNT(*) FROM (
    SELECT sesi_id FROM honor GROUP BY sesi_id HAVING COUNT(*) > 1
) d
UNION ALL
SELECT 'Honor pada sesi tidak selesai atau sesi selesai tanpa honor', COUNT(*)
FROM sesi s LEFT JOIN honor h ON h.sesi_id = s.id
WHERE (s.status = 'SELESAI' AND h.id IS NULL) OR (s.status <> 'SELESAI' AND h.id IS NOT NULL)
UNION ALL
SELECT 'Pembayaran tidak sesuai metadata historis', COUNT(*)
FROM honor h WHERE (status='BELUM_DIBAYAR' AND (dicairkan_pada IS NOT NULL OR dicairkan_oleh_id IS NOT NULL))
    OR (status='SUDAH_DIBAYAR' AND (dicairkan_pada IS NULL OR dicairkan_oleh_id IS NULL))
UNION ALL
SELECT 'Honor tidak sesuai snapshot', COUNT(*)
FROM honor h JOIN sesi s ON s.id = h.sesi_id
WHERE h.nominal_rupiah <> ROUND(h.tarif_snapshot * s.durasi_aktual_menit * h.faktor_snapshot / 60, 0)
UNION ALL
SELECT 'Stok negatif atau reservasi di atas fisik', COUNT(*)
FROM modul WHERE stok_fisik < 0 OR stok_terreservasi < 0 OR stok_terreservasi > stok_fisik
UNION ALL
SELECT 'Saldo modul berbeda dari buku mutasi', COUNT(*)
FROM modul m
LEFT JOIN (
    SELECT COALESCE(x.modul_masuk_id, p.modul_id) AS modul_id,
           SUM(CASE x.jenis WHEN 'MASUK' THEN CAST(x.jumlah AS SIGNED) WHEN 'SERAH' THEN -CAST(x.jumlah AS SIGNED) ELSE 0 END) AS fisik,
           SUM(CASE x.jenis WHEN 'RESERVASI' THEN CAST(x.jumlah AS SIGNED) WHEN 'LEPAS' THEN -CAST(x.jumlah AS SIGNED)
                            WHEN 'SERAH' THEN -CAST(x.jumlah AS SIGNED) ELSE 0 END) AS terreservasi
    FROM mutasi_stok x LEFT JOIN pengajuan p ON p.id = x.reservasi_id
    GROUP BY COALESCE(x.modul_masuk_id, p.modul_id)
) saldo ON saldo.modul_id = m.id
WHERE m.stok_fisik <> COALESCE(saldo.fisik, 0) OR m.stok_terreservasi <> COALESCE(saldo.terreservasi, 0)
UNION ALL
SELECT 'Saldo terreservasi berbeda dari paket aktif', COUNT(*)
FROM modul m
LEFT JOIN (
    SELECT p.modul_id, SUM(p.jumlah_modul) AS terreservasi
    FROM reservasi_stok r JOIN pengajuan p ON p.id = r.pengajuan_id
    WHERE r.status = 'AKTIF' GROUP BY p.modul_id
) saldo ON saldo.modul_id = m.id
WHERE m.stok_terreservasi <> COALESCE(saldo.terreservasi, 0)
UNION ALL
SELECT 'Duplikasi mutasi reservasi atau referensi masuk', COUNT(*)
FROM (
    SELECT reservasi_id, jenis FROM mutasi_stok WHERE reservasi_id IS NOT NULL
    GROUP BY reservasi_id, jenis HAVING COUNT(*) > 1
    UNION ALL
    SELECT NULL, 'MASUK' FROM mutasi_stok WHERE ref_masuk IS NOT NULL GROUP BY ref_masuk HAVING COUNT(*) > 1
) d
UNION ALL
SELECT 'Reservasi tidak cocok dengan jumlah dan mutasi penutupan', COUNT(*)
FROM reservasi_stok r JOIN pengajuan p ON p.id = r.pengajuan_id
LEFT JOIN mutasi_stok mulai ON mulai.reservasi_id = r.pengajuan_id AND mulai.jenis = 'RESERVASI'
LEFT JOIN mutasi_stok lepas ON lepas.reservasi_id = r.pengajuan_id AND lepas.jenis = 'LEPAS'
LEFT JOIN mutasi_stok serah ON serah.reservasi_id = r.pengajuan_id AND serah.jenis = 'SERAH'
WHERE mulai.id IS NULL OR p.jumlah_modul IS NULL OR mulai.jumlah <> p.jumlah_modul
    OR (r.status = 'AKTIF' AND (lepas.id IS NOT NULL OR serah.id IS NOT NULL))
    OR (r.status = 'DILEPAS' AND (lepas.id IS NULL OR lepas.jumlah <> p.jumlah_modul OR serah.id IS NOT NULL))
    OR (r.status = 'DISERAHKAN' AND (serah.id IS NULL OR serah.jumlah <> p.jumlah_modul OR lepas.id IS NOT NULL))
UNION ALL
SELECT 'Status reservasi berbeda dari pengajuan', COUNT(*)
FROM pengajuan p JOIN jenis_layanan j ON j.id = p.jenis_layanan_id
LEFT JOIN reservasi_stok r ON r.pengajuan_id = p.id
WHERE (j.kode <> 'PAKET_MODUL' AND r.pengajuan_id IS NOT NULL)
    OR (j.kode = 'PAKET_MODUL' AND p.status = 'TERESERVASI' AND (r.status IS NULL OR r.status <> 'AKTIF'))
    OR (j.kode = 'PAKET_MODUL' AND p.status = 'SELESAI' AND (r.status IS NULL OR r.status <> 'DISERAHKAN'))
    OR (p.status = 'DIBATALKAN' AND r.pengajuan_id IS NOT NULL AND r.status <> 'DILEPAS')
    OR (p.status IN ('DIAJUKAN', 'DITOLAK', 'TERJADWAL') AND r.pengajuan_id IS NOT NULL)
UNION ALL
SELECT 'Jenis atau relasi modul yang salah pada pengajuan dan sesi', COUNT(*)
FROM pengajuan p
JOIN pengguna u ON u.id = p.mahasiswa_id JOIN peran r ON r.id = u.peran_id
JOIN jenis_layanan j ON j.id = p.jenis_layanan_id
LEFT JOIN sesi s ON s.pengajuan_id = p.id LEFT JOIN pengguna mentor ON mentor.id = s.mentor_id
LEFT JOIN peran rm ON rm.id = mentor.peran_id
WHERE (s.id IS NOT NULL AND j.kode = 'PAKET_MODUL')
    OR (j.kode = 'PAKET_MODUL' AND (p.modul_id IS NULL OR p.jumlah_modul IS NULL))
    OR (j.kode <> 'PAKET_MODUL' AND (p.modul_id IS NOT NULL OR p.jumlah_modul IS NOT NULL))
UNION ALL
SELECT 'Status sesi tidak sesuai pengajuan', COUNT(*)
FROM pengajuan p JOIN jenis_layanan j ON j.id = p.jenis_layanan_id
LEFT JOIN sesi s ON s.pengajuan_id = p.id
WHERE (p.status = 'TERJADWAL' AND (s.status IS NULL OR s.status NOT IN ('TERJADWAL', 'TERLAKSANA')))
    OR (p.status = 'SELESAI' AND j.kode <> 'PAKET_MODUL' AND (s.status IS NULL OR s.status <> 'SELESAI'))
    OR (p.status = 'DIBATALKAN' AND s.id IS NOT NULL AND s.status <> 'DIBATALKAN')
    OR (p.status IN ('DIAJUKAN', 'DITOLAK', 'TERESERVASI') AND s.id IS NOT NULL)
UNION ALL
SELECT 'Riwayat tanpa satu aksi BUAT', COUNT(*)
FROM pengajuan p LEFT JOIN (
    SELECT pengajuan_id, COUNT(*) AS jumlah FROM riwayat_layanan WHERE aksi = 'BUAT' GROUP BY pengajuan_id
) r ON r.pengajuan_id = p.id WHERE COALESCE(r.jumlah, 0) <> 1
UNION ALL
SELECT 'Status terakhir berbeda dari riwayat', COUNT(*)
FROM pengajuan p LEFT JOIN sesi s ON s.pengajuan_id = p.id
WHERE NOT (p.status <=> (
    SELECT r.status_pengajuan_akhir FROM riwayat_layanan r WHERE r.pengajuan_id = p.id
    ORDER BY r.terjadi_pada DESC, r.id DESC LIMIT 1
)) OR NOT (s.status <=> (
    SELECT r.status_sesi_akhir FROM riwayat_layanan r
    WHERE r.pengajuan_id = p.id AND r.status_sesi_akhir IS NOT NULL
    ORDER BY r.terjadi_pada DESC, r.id DESC LIMIT 1
))
UNION ALL
SELECT 'Jumlah tabel berbeda dari 19', ABS(CAST(COUNT(*) AS SIGNED)-19)
FROM information_schema.tables WHERE table_schema=DATABASE() AND table_type='BASE TABLE'
UNION ALL
SELECT 'Struktur tiga peran tidak cocok', ABS(CAST(COUNT(*) AS SIGNED)-3)+COALESCE(SUM(kode NOT IN ('MAHASISWA','DOSEN','ADMIN_MASTER')),0) FROM peran
UNION ALL
SELECT 'NIM nonmahasiswa atau format NIM tidak valid', COUNT(*) FROM pengguna u JOIN peran r ON r.id=u.peran_id
WHERE u.nim IS NOT NULL AND (r.kode<>'MAHASISWA' OR CHAR_LENGTH(u.nim) NOT BETWEEN 5 AND 32 OR u.nim REGEXP '[^0-9]')
UNION ALL
SELECT 'Versi autentikasi tidak valid', COUNT(*) FROM pengguna WHERE auth_version<1
UNION ALL
SELECT 'Hierarki akademik tidak lengkap', COUNT(*) FROM modul m LEFT JOIN mata_kuliah k ON k.id=m.mata_kuliah_id
LEFT JOIN semester s ON s.id=k.semester_id WHERE k.id IS NULL OR s.id IS NULL
UNION ALL
SELECT 'FAQ dengan referensi tidak lengkap', COUNT(*) FROM faq f LEFT JOIN faq_kategori k ON k.id=f.kategori_id
LEFT JOIN pengguna u ON u.id=f.pembuat_id LEFT JOIN pengguna x ON x.id=f.diperbarui_oleh_id
WHERE k.id IS NULL OR u.id IS NULL OR x.id IS NULL
UNION ALL
SELECT 'Tiket nonakademik memiliki penugasan dosen', COUNT(*) FROM tiket_bantuan
WHERE dosen_id IS NOT NULL AND kategori NOT IN ('Konsultasi dan tutoring','Jadwal pendampingan','Modul pembelajaran')
UNION ALL
SELECT 'Balasan tiket dengan referensi tidak lengkap', COUNT(*) FROM balasan_tiket b LEFT JOIN tiket_bantuan t ON t.id=b.tiket_id
LEFT JOIN pengguna u ON u.id=b.penulis_id WHERE t.id IS NULL OR u.id IS NULL
UNION ALL
SELECT 'Token reset atau kunci pembatas bukan hash SHA256',
(SELECT COUNT(*) FROM password_reset WHERE token_hash REGEXP '[^0-9a-f]' OR CHAR_LENGTH(token_hash)<>64)
 +(SELECT COUNT(*) FROM rate_limit WHERE kunci REGEXP '[^0-9a-f]' OR CHAR_LENGTH(kunci)<>64);

-- JOIN 1: pengajuan, pemilik, jenis layanan, mentor, dan honor.
SELECT p.id AS pengajuan, mahasiswa.nama AS pemilik, j.kode AS layanan, p.status AS status_pengajuan,
       s.id AS sesi, mentor.nama AS mentor, s.jadwal_mulai AS jadwal_utc, s.status AS status_sesi,
       h.nominal_rupiah, h.status AS status_honor
FROM pengajuan p
JOIN pengguna mahasiswa ON mahasiswa.id = p.mahasiswa_id
JOIN jenis_layanan j ON j.id = p.jenis_layanan_id
LEFT JOIN sesi s ON s.pengajuan_id = p.id
LEFT JOIN pengguna mentor ON mentor.id = s.mentor_id
LEFT JOIN honor h ON h.sesi_id = s.id
ORDER BY p.id;

-- JOIN 2: saldo dan reservasi, beserta mutasi terhubung.
SELECT m.id, m.kode, m.stok_fisik, m.stok_terreservasi,
       m.stok_fisik - m.stok_terreservasi AS stok_tersedia,
       p.id AS pengajuan_reservasi, r.status AS status_reservasi, x.jenis AS mutasi, x.jumlah
FROM modul m
LEFT JOIN pengajuan p ON p.modul_id = m.id AND EXISTS (
    SELECT 1 FROM reservasi_stok ar WHERE ar.pengajuan_id = p.id
)
LEFT JOIN reservasi_stok r ON r.pengajuan_id = p.id
LEFT JOIN mutasi_stok x ON x.reservasi_id = r.pengajuan_id
ORDER BY m.kode, p.id, x.terjadi_pada, x.id;

-- JOIN 3: jejak audit dan pelaku.
SELECT r.pengajuan_id, r.aksi, u.nama AS aktor, r.status_pengajuan_awal, r.status_pengajuan_akhir,
       r.status_sesi_awal, r.status_sesi_akhir, r.alasan, r.terjadi_pada AS terjadi_utc
FROM riwayat_layanan r JOIN pengguna u ON u.id = r.aktor_id
ORDER BY r.pengajuan_id, r.terjadi_pada, r.id;
