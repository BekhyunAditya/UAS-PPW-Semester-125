USE perpustakaan_nusantara;

-- Jalankan satu kali pada database yang sudah digunakan.
-- TANGGAL_KEMBALI kosong selama permintaan masih menunggu konfirmasi.
ALTER TABLE pengembalian
  MODIFY TANGGAL_KEMBALI DATE NULL,
  ADD COLUMN TANGGAL_AJUKAN DATE NULL AFTER TANGGAL_KEMBALI,
  ADD COLUMN STATUS_PENGEMBALIAN VARCHAR(30) NOT NULL DEFAULT 'Dikembalikan' AFTER TANGGAL_AJUKAN;

-- Data lama dianggap sudah selesai dikembalikan.
UPDATE pengembalian
SET STATUS_PENGEMBALIAN = 'Dikembalikan',
    TANGGAL_AJUKAN = COALESCE(TANGGAL_AJUKAN, TANGGAL_KEMBALI)
WHERE TANGGAL_KEMBALI IS NOT NULL;
