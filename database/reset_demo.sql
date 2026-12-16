-- PERINGATAN: semua data simulasi pada academic_care_demo akan dihapus.
-- Jalankan hanya pada server pengujian. Impor demo.sql kembali sesudahnya.
-- Nama database ditulis lengkap untuk menghindari penghapusan pada database lain.

START TRANSACTION;
DELETE FROM academic_care_demo.riwayat_layanan;
DELETE FROM academic_care_demo.mutasi_stok;
DELETE FROM academic_care_demo.reservasi_stok;
DELETE FROM academic_care_demo.honor;
DELETE FROM academic_care_demo.sesi;
DELETE FROM academic_care_demo.pengajuan;
DELETE FROM academic_care_demo.modul;
DELETE FROM academic_care_demo.jenis_layanan;
DELETE FROM academic_care_demo.pengguna;
DELETE FROM academic_care_demo.peran;
COMMIT;
