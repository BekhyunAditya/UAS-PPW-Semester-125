# Upgrade database Academic Care V1 ke V2

Migrasi mempertahankan ID pengguna, pengajuan, sesi, honor, reservasi, mutasi dan riwayat lama. Migrasi tidak menghapus database atau mengimpor ulang demo. Jalankan pada salinan hasil restore lebih dahulu. MySQL/MariaDB melakukan auto-commit pada DDL: transaksi PHP tidak dapat membatalkan seluruh proses. Jika gagal setelah DDL, pulihkan backup yang telah diverifikasi sebelum mencoba lagi.

## Versi dasar yang kompatibel

Baseline yang diaudit adalah paket `01_Academic_Care_Full_Project.zip` bertanggal 29 November 2026, 115 file, identik byte demi byte dengan proyek V1 tersimpan. Identitas SHA-256:

| Artefak | SHA-256 |
|---|---|
| Full project V1 | `7dddfd78ab8ccf145bdf4b5c1a3fd133ee1a723718b4266e440666b4c0e07c13` |
| `database/skema.sql` V1 | `93c3e6d7a123f8bc575793c6a889891ac4c251d4524883ff391dd313f79f2b5b` |
| `database/demo.sql` V1 | `5b96bbb20c4e99ecc8e763cfa47c819a25daad8655a2fea49ebdb748237f3805` |

SQL memeriksa baseline sepuluh tabel dan identitas empat peran lama; pengecekan ini melengkapi pemeriksaan versi source, bukan menggantikan audit bila instalasi telah dimodifikasi. Nama database lama boleh tetap `academic_care_demo` atau nama instalasi yang sebenarnya.

## Persiapan

1. Hentikan penulisan aplikasi dan simpan snapshot source/config lokal. Jangan jalankan seed fresh atau reset pada instalasi lama.
2. Buat backup SQL lengkap schema dan data; gunakan akun backup dengan izin yang sesuai. Contoh Command Prompt:

   ```bat
   C:\xampp\mysql\bin\mysqldump.exe -u root -p --single-transaction --routines --triggers academic_care_demo > C:\cadangan\academic_care_v1.sql
   ```

3. Restore backup ke database uji kosong dan pastikan akun, jumlah baris, saldo, reservasi dan sejarah dapat dibaca. File backup mengandung data akun dan hash password: simpan di luar direktori publik dan jangan masukkan paket deliverable.
4. Tinjau pengguna lama `ADMIN_OPERASIONAL` dan `ADMIN_KEUANGAN`. Keduanya akan mendapat seluruh kewenangan `ADMIN_MASTER`; untuk data nyata, verifikasi setiap pemilik sebelum menyetujui penggabungan hak. Harus ada sekurangnya satu admin aktif yang sah.
5. Tinjau pemetaan `MENTOR → DOSEN`. Pemetaan demo adalah simulasi struktur aplikasi, bukan bukti jabatan dosen nyata. Selesaikan verifikasi kepegawaian di luar aplikasi bila sistem berisi pengguna nyata.
6. Arahkan konfigurasi PDO V2 ke database yang akan di-upgrade. `--database` harus sama persis dengan `SELECT DATABASE()` dari koneksi tersebut. Siapkan hak `ALTER`, pembuatan tabel/indeks/FK, DML, serta `CREATE ROUTINE`/`ALTER ROUTINE` yang dibutuhkan prosedur migrasi sementara.

## Jalankan CLI yang dijaga

Dari root source V2:

```bat
C:\xampp\php\php.exe database\migrate_v2.php --database=academic_care_demo --backup="C:\cadangan\academic_care_v1.sql" --approve-role-mapping
```

`--approve-role-mapping` adalah pernyataan operator bahwa peninjauan pada langkah sebelumnya telah dilakukan. CLI menolak tanpa flag ini, tanpa file backup SQL yang dapat dibaca dan berisi schema serta data pengguna, atau bila nama database berbeda dari koneksi. SHA-256 backup dicatat pada audit migrasi; CLI tidak dapat membuktikan backup telah restore-test, sehingga verifikasi restore tetap tanggung jawab operator.

Wrapper mengeksekusi `database/migrations/002_academic_care_v2.sql` dengan parser delimiter. Tidak ada shell command, pemanggilan email, pengiriman uang, reset, atau penggantian ID di dalamnya. Runtime lock mencegah dua migrasi yang sama berjalan serentak.

Alternatif client MySQL/MariaDB, setelah memilih database yang tepat dan menyelesaikan backup/review:

```sql
USE academic_care_demo;
SET @ac_v2_backup_confirmed=1;
SET @ac_v2_admin_mapping_approved=1;
SOURCE database/migrations/002_academic_care_v2.sql;
```

Tanpa kedua flag sesi, prosedur berhenti sebelum perubahan tabel/domain. Prosedur sementara dapat tersisa setelah penolakan; percobaan berikutnya menghapus/membuat ulang prosedur tersebut. Jalankan client tanpa `--force` agar berhenti pada error. Pengecekan dan DDL didukung sintaks MariaDB/MySQL; cabang `DROP CONSTRAINT` versus `DROP CHECK` dipilih menurut server.

## Perubahan yang diterapkan

| Bagian | Hasil upgrade |
|---|---|
| Peran | ID1 MAHASISWA tetap; ID2 menjadi DOSEN; pengguna role4 dipindah ke role3 ADMIN_MASTER; baris role4 dihapus sesudah seluruh pengguna dipetakan. ID pengguna tidak berubah. |
| Pengguna | `nim NULL` UQ ditambahkan tanpa mengarang NIM; `auth_version` ditambahkan lalu dinaikkan untuk membatalkan sesi login lama. Akun nonmahasiswa NIM NULL. |
| Katalog | Tambah semester/mata kuliah; semua modul lama dipetakan ke kategori jelas `LEGACY-V1` pada semester14 bertanda pemetaan warisan. Ini bukan klaim kurikulum. Admin dapat mengklasifikasikan ulang ke mata kuliah sebenarnya. |
| Identitas modul | `pembuat_id` lama NULL karena tidak ada bukti pemilik; hanya admin dapat mengelolanya. Tanggal penambahan modul lama diisi saat migrasi karena tanggal asli tidak tersedia; jangan menafsirkannya sebagai tanggal pembuatan historis. |
| Honor | BELUM_DICAIRKAN → BELUM_DIBAYAR; DICAIRKAN → SUDAH_DIBAYAR. Nilai snapshot, nominal, ID sesi, tanggal dan petugas historis tetap. Tambah catatan pembayaran opsional. |
| Fitur baru | Tabel audit, rate-limit, reset password, FAQ/kategori dan tiket/balasan dibuat. Kategori FAQ awal dan informasi layanan gratis disediakan tanpa membuat tiket palsu. |
| Domain lama | Pengajuan/sesi/status layanan, saldo, reservasi, mutasi, dan riwayat tidak dihapus atau dibangun ulang. FK dan unique satu honor per sesi tetap berlaku. |

## Verifikasi sebelum membuka traffic

Pilih database hasil upgrade secara eksplisit; `verification.sql` tidak mengubah database dan tidak mempunyai `USE` tersembunyi.

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p --database=academic_care_demo --default-character-set=utf8mb4 < database\verification.sql
```

Semua 32 jumlah pemeriksaan harus nol. Bandingkan ID dan jumlah baris sebelum/sesudah, saldo fisik/terreservasi dengan buku mutasi, reservasi aktif, serta honor dan metadata pembayaran. Bandingkan juga hash password dari backup secara privat bila diperlukan; jangan tampilkan hash pada UI/API/bukti publik.

Pasang source V2 secara konsisten dan pertahankan config koneksi di luar paket. Jangan campur service V1 dengan enum/peran V2. Login ulang semua pengguna. Uji registrasi, tiga workspace, ownership dosen/mahasiswa, FAQ, bantuan, katalog, T1–T11, empat endpoint REST, stok serentak dan honor sebelum membuka penulisan aplikasi kembali.

Tes `tests/integration/migration-v2.php` adalah tes preservasi untuk **fixture V1 demo tertentu**, bukan tes yang boleh mengasumsikan ID/jumlah baris pada database nyata. Koneksi `AC_UPGRADE_DSN` harus menunjuk schema uji berakhiran `_upgrade`. Uji aktual menggunakan clone tersendiri pada MariaDB 10.4.32 dan meluluskan 16 pemeriksaan, termasuk honor yang sengaja ditandai telah dibayar sebelum migrasi; waktu `2026-11-01 08:00:00` dan aktor51 tetap setelah rename. Lihat `evidence/v2/migration-green.txt`, guard SQL dan hasil integritas upgrade. MySQL8.0 **NOT RUN**.

## Jika gagal

Simpan pesan error tanpa kredensial, hentikan aplikasi, dan tentukan apakah DDL sudah berjalan. Jangan mencoba memperbaiki dengan menghapus semua data atau menjalankan seed. Setelah DDL parsial, pulihkan backup ke schema kosong atau lokasi pemulihan yang ditinjau operator, kembalikan source yang cocok, dan periksa hasil restore sebelum mencoba ulang. Migrasi menolak schema yang sudah V2 atau parsial agar perubahan tidak diterapkan dua kali.

`database/reset_demo.php` khusus schema `academic_care_v2_demo` dan bukan alat pemulihan upgrade. Pada pengujian, reset sukses dijalankan hanya pada schema demo baru terpisah; schema baseline, upgrade, dan test bersama tidak di-reset.
