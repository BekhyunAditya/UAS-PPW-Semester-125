# Normalisasi Database BEMP Ilmu Komputer

## Kasus 1: Pesanan Danus

### UNF (belum normal)
Semua data pesanan ditulis dalam satu tabel. Kolom produk berisi banyak nilai sekaligus.

| kode_pesanan | nama_pembeli | nama_event | lokasi_pengambilan | produk_dipesan | total |
|---|---|---|---|---|---|
| DNS-001 | Andi | Bazar Desember | Gedung DA | Es Teh (5.000) x2, Risol (3.000) x3 | 19.000 |
| DNS-002 | Budi | Bazar Desember | Gedung DA | Es Teh (5.000) x1 | 5.000 |

### 1NF
Setiap sel hanya berisi satu nilai, jadi satu produk = satu baris. Masalahnya, data pembeli dan event jadi ditulis berulang.

| kode_pesanan (PK) | nama_produk (PK) | nama_pembeli | nama_event | lokasi_pengambilan | harga | jumlah |
|---|---|---|---|---|---|---|
| DNS-001 | Es Teh | Andi | Bazar Desember | Gedung DA | 5.000 | 2 |
| DNS-001 | Risol | Andi | Bazar Desember | Gedung DA | 3.000 | 3 |
| DNS-002 | Es Teh | Budi | Bazar Desember | Gedung DA | 5.000 | 1 |

### 2NF
nama_pembeli cuma bergantung pada kode_pesanan, dan harga cuma bergantung pada nama_produk (sebagian kunci). Jadi dipisah.

**Pesanan**
| kode_pesanan (PK) | nama_pembeli | nama_event | lokasi_pengambilan | total |
|---|---|---|---|---|
| DNS-001 | Andi | Bazar Desember | Gedung DA | 19.000 |
| DNS-002 | Budi | Bazar Desember | Gedung DA | 5.000 |

**Produk**
| nama_produk (PK) | harga |
|---|---|
| Es Teh | 5.000 |
| Risol | 3.000 |

**Item Pesanan**
| kode_pesanan (PK, FK) | nama_produk (PK, FK) | jumlah |
|---|---|---|
| DNS-001 | Es Teh | 2 |
| DNS-001 | Risol | 3 |
| DNS-002 | Es Teh | 1 |

### 3NF
lokasi_pengambilan bergantung pada nama_event, bukan pada pesanan (ketergantungan transitif). Event dipisah jadi tabel sendiri, dan semua tabel memakai ID sebagai kunci.

**pengaturan_danus**
| id_event (PK) | nama_event | lokasi_pengambilan |
|---|---|---|
| 1 | Bazar Desember | Gedung DA |

**menu_danus**
| id_menu (PK) | id_event (FK) | nama_produk | harga | stok |
|---|---|---|---|---|
| 1 | 1 | Es Teh | 5.000 | 50 |
| 2 | 1 | Risol | 3.000 | 40 |

**pesanan_danus**
| id_pesanan (PK) | id_event (FK) | kode_pesanan | nama_pembeli | total |
|---|---|---|---|---|
| 1 | 1 | DNS-001 | Andi | 19.000 |
| 2 | 1 | DNS-002 | Budi | 5.000 |

**item_pesanan**
| id_item (PK) | id_pesanan (FK) | id_menu (FK) | jumlah | harga_satuan |
|---|---|---|---|---|
| 1 | 1 | 1 | 2 | 5.000 |
| 2 | 1 | 2 | 3 | 3.000 |
| 3 | 2 | 1 | 1 | 5.000 |

> Catatan: harga_satuan sengaja disimpan lagi di item_pesanan supaya harga transaksi lama tidak berubah kalau harga menu dinaikkan.

## Kasus 2: Kas

### UNF (belum normal)
Semua transaksi yang dicatat orang yang sama ditulis dalam satu sel.

| dicatat_oleh | nama_pencatat | daftar_transaksi |
|---|---|---|
| 1 | Rina | 01-12-2026 Iuran MASUK 50.000, 03-12-2026 Konsumsi KELUAR 20.000 |
| 2 | Dimas | 04-12-2026 Iuran MASUK 30.000 |

### 1NF
Setiap transaksi mendapat satu baris dan nomor urut per pencatat, sehingga nama pencatat masih berulang.

| dicatat_oleh (PK) | no_urut (PK) | nama_pencatat | tanggal | id_kategori | nama_kategori | jenis | jumlah |
|---|---|---|---|---|---|---|---|
| 1 | 1 | Rina | 01-12-2026 | 1 | Iuran | MASUK | 50.000 |
| 1 | 2 | Rina | 03-12-2026 | 2 | Konsumsi | KELUAR | 20.000 |
| 2 | 1 | Dimas | 04-12-2026 | 1 | Iuran | MASUK | 30.000 |

### 2NF
Nama pencatat cukup diketahui dari ID pencatat, jadi data pencatat dipisah dari transaksi.

**Pencatat**
| id (PK) | name |
|---|---|
| 1 | Rina |
| 2 | Dimas |

**Transaksi Kas**
| dicatat_oleh (PK, FK) | no_urut (PK) | tanggal | id_kategori | nama_kategori | jenis | jumlah |
|---|---|---|---|---|---|---|
| 1 | 1 | 01-12-2026 | 1 | Iuran | MASUK | 50.000 |
| 1 | 2 | 03-12-2026 | 2 | Konsumsi | KELUAR | 20.000 |
| 2 | 1 | 04-12-2026 | 1 | Iuran | MASUK | 30.000 |

### 3NF
Nama kategori disimpan sekali di kategori_kas dan setiap transaksi mendapat id_kas sendiri.

**users**
| id (PK) | name |
|---|---|
| 1 | Rina |
| 2 | Dimas |

**kategori_kas**
| id_kategori (PK) | nama_kategori |
|---|---|
| 1 | Iuran |
| 2 | Konsumsi |

**kas**
| id_kas (PK) | dicatat_oleh (FK) | tanggal | id_kategori (FK) | jenis | jumlah |
|---|---|---|---|---|---|
| 1 | 1 | 01-12-2026 | 1 | MASUK | 50.000 |
| 2 | 1 | 03-12-2026 | 2 | KELUAR | 20.000 |
| 3 | 2 | 04-12-2026 | 1 | MASUK | 30.000 |

## Kasus 3: Rapat & Absensi

### UNF (belum normal)
Nama peserta, divisi, dan status kehadiran ditulis bersama dalam satu sel untuk setiap rapat.

| id_rapat | agenda | daftar_peserta |
|---|---|---|
| 1 | Persiapan Bazar | Rina (Humas) HADIR, Dimas (Acara) IZIN |
| 2 | Evaluasi Bazar | Rina (Humas) HADIR |

### 1NF
Setiap peserta mendapat satu baris per rapat, sehingga agenda dan data peserta masih berulang.

| id_rapat (PK) | id_user (PK) | agenda | name | id_divisi | nama_divisi | status |
|---|---|---|---|---|---|---|
| 1 | 1 | Persiapan Bazar | Rina | 1 | Humas | HADIR |
| 1 | 2 | Persiapan Bazar | Dimas | 2 | Acara | IZIN |
| 2 | 1 | Evaluasi Bazar | Rina | 1 | Humas | HADIR |

### 2NF
Agenda disimpan per rapat dan data peserta disimpan per anggota, sedangkan status kehadiran dicatat untuk setiap pasangan rapat dan peserta.

**Rapat**
| id_rapat (PK) | agenda |
|---|---|
| 1 | Persiapan Bazar |
| 2 | Evaluasi Bazar |

**Anggota**
| id (PK) | name | id_divisi | nama_divisi |
|---|---|---|---|
| 1 | Rina | 1 | Humas |
| 2 | Dimas | 2 | Acara |

**Absensi**
| id_rapat (PK, FK) | id_user (PK, FK) | status |
|---|---|---|
| 1 | 1 | HADIR |
| 1 | 2 | IZIN |
| 2 | 1 | HADIR |

### 3NF
Nama divisi dipisah ke tabel divisi agar setiap anggota cukup menyimpan id_divisi.

**divisi**
| id_divisi (PK) | nama_divisi |
|---|---|
| 1 | Humas |
| 2 | Acara |

**users**
| id (PK) | name | id_divisi (FK) |
|---|---|---|
| 1 | Rina | 1 |
| 2 | Dimas | 2 |

**rapat**
| id_rapat (PK) | agenda |
|---|---|
| 1 | Persiapan Bazar |
| 2 | Evaluasi Bazar |

**absensi**
| id_absensi (PK) | id_rapat (FK) | id_user (FK) | status |
|---|---|---|---|
| 1 | 1 | 1 | HADIR |
| 2 | 1 | 2 | IZIN |
| 3 | 2 | 1 | HADIR |

## Kasus 4: Oprec

### UNF (belum normal)
Semua pendaftar beserta pilihan divisi dan hasil seleksinya ditulis dalam satu sel per periode.

| id_periode | nama_periode | daftar_pendaftar |
|---|---|---|
| 1 | Oprec 2025 | 25001 (Humas) DITOLAK, 25002 (Acara) LOLOS |
| 2 | Oprec 2026 | 25001 (Acara) LOLOS |

### 1NF
Setiap NIM mendapat satu baris per periode, sehingga nama periode dan nama divisi masih berulang.

| id_periode (PK) | nim (PK) | nama_periode | id_divisi_1 | nama_divisi | status |
|---|---|---|---|---|---|
| 1 | 25001 | Oprec 2025 | 1 | Humas | DITOLAK |
| 1 | 25002 | Oprec 2025 | 2 | Acara | LOLOS |
| 2 | 25001 | Oprec 2026 | 2 | Acara | LOLOS |

### 2NF
Nama periode dipisah karena satu periode bisa memiliki banyak pendaftar, sedangkan pilihan divisi dan hasil seleksi bisa berbeda untuk NIM yang sama di periode lain.

**Periode Oprec**
| id_periode (PK) | nama_periode |
|---|---|
| 1 | Oprec 2025 |
| 2 | Oprec 2026 |

**Pendaftaran**
| id_periode (PK, FK) | nim (PK) | id_divisi_1 | nama_divisi | status |
|---|---|---|---|---|
| 1 | 25001 | 1 | Humas | DITOLAK |
| 1 | 25002 | 2 | Acara | LOLOS |
| 2 | 25001 | 2 | Acara | LOLOS |

### 3NF
Nama divisi disimpan di tabel divisi dan setiap pendaftaran merujuk ke pilihan pertamanya melalui id_divisi_1.

**periode_oprec**
| id_periode (PK) | nama_periode |
|---|---|
| 1 | Oprec 2025 |
| 2 | Oprec 2026 |

**divisi**
| id_divisi (PK) | nama_divisi |
|---|---|
| 1 | Humas |
| 2 | Acara |

**pendaftaran**
| id_pendaftaran (PK) | id_periode (FK) | nim | id_divisi_1 (FK) | status |
|---|---|---|---|---|
| 1 | 1 | 25001 | 1 | DITOLAK |
| 2 | 1 | 25002 | 2 | LOLOS |
| 3 | 2 | 25001 | 2 | LOLOS |

## Hasil akhir

| Nama tabel | PK | FK |
|---|---|---|
| users | id | id_divisi → divisi.id_divisi |
| divisi | id_divisi | - |
| periode_oprec | id_periode | - |
| pendaftaran | id_pendaftaran | id_periode → periode_oprec.id_periode<br>id_divisi_1 → divisi.id_divisi<br>id_divisi_2 → divisi.id_divisi<br>id_user → users.id<br>id_divisi_diterima → divisi.id_divisi |
| rapat | id_rapat | id_divisi → divisi.id_divisi<br>dibuat_oleh → users.id |
| absensi | id_absensi | id_rapat → rapat.id_rapat<br>id_user → users.id<br>dicatat_oleh → users.id |
| pengumuman | id_pengumuman | dibuat_oleh → users.id |
| pengaturan_danus | id_event | dibuat_oleh → users.id |
| menu_danus | id_menu | id_event → pengaturan_danus.id_event |
| pesanan_danus | id_pesanan | id_event → pengaturan_danus.id_event<br>diverifikasi_oleh → users.id |
| item_pesanan | id_item | id_pesanan → pesanan_danus.id_pesanan<br>id_menu → menu_danus.id_menu |
| mutasi_stok | id_mutasi | id_menu → menu_danus.id_menu<br>id_pesanan → pesanan_danus.id_pesanan<br>dicatat_oleh → users.id |
| kategori_kas | id_kategori | - |
| kas | id_kas | id_pesanan → pesanan_danus.id_pesanan<br>dicatat_oleh → users.id<br>id_kategori → kategori_kas.id_kategori |
| kritik_saran | id_kritik_saran | ditanggapi_oleh → users.id |
| program_kerja | id_program_kerja | dibuat_oleh → users.id |
| profil_bemp | id_profil | - |
| struktur | id_struktur | - |
