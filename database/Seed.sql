-- seed.sql — data demo untuk booking (pengaturan, layanan, area, tingkat kotor, alat, bahan).
-- Jalankan SESUDAH schema.sql:   mysql -u root kleanly < database/Seed.sql
-- Aman dijalankan ulang: memakai INSERT IGNORE, jadi nilai yang sudah ada TIDAK ditimpa.
-- Semua angka adalah data DEMO (Bagian 3 dokumen rancangan). Bukan harga pasar.
USE kleanly;

-- ---------- Tingkat kotor (nama unik) ----------
INSERT IGNORE INTO tingkat_kotor (nama, deskripsi, pengali_harga, pengali_bahan) VALUES
('ringan', 'Debu rutin',                                  1.000, 1.000),
('sedang', 'Noda, lemak, kerak, sampah acara',            1.300, 1.200),
('berat',  'Pasca-renovasi, sisa semen, jamur, banjir',   1.800, 1.500);

-- ---------- Layanan ----------
-- Urutan id mengikuti contoh di dokumen (id 4 = sebagian rumah, id 5 = kantor, id 6 = acara).
INSERT IGNORE INTO layanan (id, nama, jenis_tempat, metode_hitung, tarif_dasar, durasi_menit, deskripsi, aktif) VALUES
(1, 'Bersih Seluruh Rumah, tipe kecil',  'rumah',  'paket',         350000.000, NULL, 'Paket pembersihan seluruh rumah tipe kecil',  1),
(2, 'Bersih Seluruh Rumah, tipe sedang', 'rumah',  'paket',         550000.000, NULL, 'Paket pembersihan seluruh rumah tipe sedang', 1),
(3, 'Bersih Seluruh Rumah, tipe besar',  'rumah',  'paket',         800000.000, NULL, 'Paket pembersihan seluruh rumah tipe besar',  1),
(4, 'Bersih Sebagian Rumah',             'rumah',  'per_area',      NULL,       NULL, 'Dihitung per area yang dipilih',              1),
(5, 'Bersih Kantor dan Gedung',          'kantor', 'per_m2',         3000.000,  NULL, 'Tarif per meter persegi',                     1),
(6, 'Bersih Pasca-Acara',                'acara',  'per_jam_orang', 35000.000,  NULL, 'Tarif per jam untuk setiap petugas',          1);

-- ---------- Area (untuk Bersih Sebagian Rumah) ----------
INSERT IGNORE INTO area (id, nama, harga_per_unit, durasi_menit_per_unit, aktif) VALUES
(1, 'Kamar mandi', 60000.000, NULL, 1),
(2, 'Dapur',       75000.000, NULL, 1),
(3, 'Kamar tidur', 60000.000, NULL, 1),
(4, 'Ruang tamu',  70000.000, NULL, 1),
(5, 'Teras',       40000.000, NULL, 1);

-- ---------- Alat & Bahan Demo (Gudang & Penugasan) ----------
INSERT IGNORE INTO alat (id, nama, kode_aset, tanggal_beli, harga_perolehan, tarif_pakai, status_aset) VALUES
(1, 'Vacuum Cleaner Industri', 'ALT-001', '2026-01-10', 2500000.000, 25000.000, 'aktif'),
(2, 'Mop & Ember Set',         'ALT-002', '2026-01-10',  350000.000, 10000.000, 'aktif'),
(3, 'Tangga Lipat Aluminium',  'ALT-003', '2026-01-15',  950000.000, 15000.000, 'aktif'),
(4, 'Sapu & Pengki Set',       'ALT-004', '2026-01-15',  150000.000,  5000.000, 'aktif');

INSERT IGNORE INTO bahan (id, nama, satuan, stok, stok_minimum, harga_per_satuan) VALUES
(1, 'Pembersih Lantai', NULL, 12.000, 4.000, 25000.000),
(2, 'Sabun Kaca',       NULL, 10.000, 3.000, 20000.000),
(3, 'Disinfektan',      NULL,  8.000, 3.000, 35000.000),
(4, 'Karbol',           NULL,  9.000, 3.000, 22000.000);

-- ---------- Pengaturan ----------
-- Satuan: persen_* = angka persen (30 berarti 30%); uang dalam rupiah.
INSERT IGNORE INTO pengaturan (kunci, nilai, keterangan) VALUES
('persen_insentif',         '20',      'Persen insentif dari margin kotor order'),
('bobot_ketua',             '1.5',     'Bobot pembagian insentif ketua tim'),
('bobot_anggota',           '1.0',     'Bobot pembagian insentif anggota'),
('bonus_kepuasan',          '10000',   'Bonus per karyawan jika rating mencapai minimum'),
('rating_minimum_bonus',    '4',       'Rating minimum untuk bonus kepuasan'),
('toleransi_kembali_menit', '120',     'Batas kembali alat: jam selesai estimasi + menit ini'),
('persen_dp',               '30',      'Persen DP untuk skema DP lalu pelunasan'),
('batas_dp',                '2000000', 'Total harga mulai angka ini memakai skema DP'),
('produktivitas_m2',        '30',      'm2 per jam-orang (untuk menyarankan jumlah petugas kantor)'),
('transport_zona_1',        '50000',   'Biaya transport zona 1'),
('transport_zona_2',        '100000',  'Biaya transport zona 2'),
('transport_zona_3',        '150000',  'Biaya transport zona 3'),
('biaya_sampah',            '150000',  'Biaya pembuangan sampah (opsional per pesanan)'),
('min_hari_pesan',          '1',       'Pesanan minimal dibuat H+N (1 berarti besok)'),
-- Preset halaman booking: pilihan Kecil/Sedang/Besar diterjemahkan menjadi angka berikut
('preset_kantor_kecil',        '250', 'Booking kantor ukuran kecil: luas (m2)'),
('preset_kantor_sedang',       '500', 'Booking kantor ukuran sedang: luas (m2)'),
('preset_kantor_besar',        '750', 'Booking kantor ukuran besar: luas (m2)'),
('preset_acara_kecil_petugas', '3',   'Booking acara ukuran kecil: jumlah petugas'),
('preset_acara_kecil_jam',     '3',   'Booking acara ukuran kecil: jam kerja'),
('preset_acara_sedang_petugas','6',   'Booking acara ukuran sedang: jumlah petugas'),
('preset_acara_sedang_jam',    '4',   'Booking acara ukuran sedang: jam kerja'),
('preset_acara_besar_petugas', '10',  'Booking acara ukuran besar: jumlah petugas'),
('preset_acara_besar_jam',     '5',   'Booking acara ukuran besar: jam kerja');

-- Pemetaan pilihan booking ke layanan (dicari lewat nama agar tidak bergantung pada nomor id)
INSERT IGNORE INTO pengaturan (kunci, nilai, keterangan)
SELECT 'booking_layanan_rumah_kecil',  CAST(id AS CHAR), 'Layanan untuk Rumah ukuran kecil'
  FROM layanan WHERE nama = 'Bersih Seluruh Rumah, tipe kecil'  ORDER BY id LIMIT 1;
INSERT IGNORE INTO pengaturan (kunci, nilai, keterangan)
SELECT 'booking_layanan_rumah_sedang', CAST(id AS CHAR), 'Layanan untuk Rumah ukuran sedang'
  FROM layanan WHERE nama = 'Bersih Seluruh Rumah, tipe sedang' ORDER BY id LIMIT 1;
INSERT IGNORE INTO pengaturan (kunci, nilai, keterangan)
SELECT 'booking_layanan_rumah_besar',  CAST(id AS CHAR), 'Layanan untuk Rumah ukuran besar'
  FROM layanan WHERE nama = 'Bersih Seluruh Rumah, tipe besar'  ORDER BY id LIMIT 1;
INSERT IGNORE INTO pengaturan (kunci, nilai, keterangan)
SELECT 'booking_layanan_kantor',       CAST(id AS CHAR), 'Layanan untuk Kantor'
  FROM layanan WHERE nama = 'Bersih Kantor dan Gedung' ORDER BY id LIMIT 1;
INSERT IGNORE INTO pengaturan (kunci, nilai, keterangan)
SELECT 'booking_layanan_acara',        CAST(id AS CHAR), 'Layanan untuk Acara'
  FROM layanan WHERE nama = 'Bersih Pasca-Acara' ORDER BY id LIMIT 1;

-- ---------- Karyawan Demo (tanpa akun login user) ----------
INSERT IGNORE INTO karyawan (id, user_id, nama, no_hp, kode_karyawan, jabatan, status_kepegawaian, tanggal_masuk, gaji_pokok, tunjangan_transport, tunjangan_jabatan, aktif) VALUES
(1, NULL, 'Budi Santoso', '081200000001', 'KRY-001', 'ketua_tim', 'tetap',   '2026-01-10', 3000000.000, 250000.000, 250000.000, 1),
(2, NULL, 'Siti Rahma',   '081200000002', 'KRY-002', 'petugas',   'tetap',   '2026-01-15', 2500000.000, 200000.000,      0.000, 1),
(3, NULL, 'Andi Wijaya',  '081200000003', 'KRY-003', 'petugas',   'kontrak', '2026-02-01', 2500000.000, 200000.000,      0.000, 1);
