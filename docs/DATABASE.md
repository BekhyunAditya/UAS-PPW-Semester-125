# Database Academic Care

Skema inti mengikuti Bab III blueprint Kelompok 1 UNJ. Basis data `academic_care_demo` kini memiliki sepuluh tabel inti dan dua tabel lampiran. Seluruh tabel memakai InnoDB, `utf8mb4`, dan foreign key `ON UPDATE RESTRICT`. Dua relasi dari lampiran ke induknya memakai `ON DELETE CASCADE`. Relasi lainnya membatasi penghapusan dengan `ON DELETE RESTRICT`. Timestamp `DATETIME` disimpan dalam UTC dan antarmuka mengubahnya ke WIB.

`modul_pdf` menyimpan satu lampiran per judul modul dan `honor_bukti_pdf` menyimpan satu lampiran per honor. Kedua tabel memuat kunci penyimpanan, nama berkas, ukuran, waktu, dan ID pengunggah. Berkas tersimpan di `storage/pdf/` di luar document root. Pada instalasi lama, jalankan `database/upgrade_pdf.sql` untuk membuat kedua tabel. ERD di bawah menggambarkan skema inti dari blueprint.

Lingkungan verifikasi memakai MariaDB 10.4.32 bawaan XAMPP pada Windows. MySQL memerlukan versi 8.0.16 atau lebih baru agar `CHECK` diterapkan. Eksekusi pada MySQL dicatat sebagai NOT RUN. [Dokumentasi CHECK MySQL](https://dev.mysql.com/doc/refman/8.0/en/create-table-check-constraints.html)

## Instalasi dan verifikasi

Jalankan dari root proyek dengan Command Prompt XAMPP. Hapus opsi `-p` jika akun database lokal belum memiliki password.

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p --default-character-set=utf8mb4 < database\skema.sql
C:\xampp\mysql\bin\mysql.exe -u root -p --default-character-set=utf8mb4 < database\demo.sql
C:\xampp\mysql\bin\mysql.exe -u root -p --default-character-set=utf8mb4 < database\verification.sql
```

Import melalui phpMyAdmin mendukung urutan yang sama. `skema.sql` membuat tabel dan `demo.sql` mengisi skema kosong. `verification.sql` hanya membaca data. Hasil integritas menampilkan 23 baris dan masing-masing harus mempunyai jumlah 0. Tiga hasil JOIN memperlihatkan sesi dan honor, saldo dan reservasi, serta riwayat dan pelakunya.

`reset_demo.sql` menghapus seluruh data dalam skema `academic_care_demo` secara transaksional dengan urutan anak ke induk. Setiap tabel ditulis dengan nama skema lengkap. Hentikan traffic demo selama reset dan impor ulang `demo.sql` agar jadwal dibuat relatif terhadap waktu saat ini. ID fixture tetap sama. Nilai auto-increment untuk baris baru dapat terus bertambah.

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p --default-character-set=utf8mb4 < database\reset_demo.sql
C:\xampp\mysql\bin\mysql.exe -u root -p --default-character-set=utf8mb4 < database\demo.sql
C:\xampp\php\php.exe tests\integration\database.php
```

Tes PHP memakai `AC_DB_HOST`, `AC_DB_PORT`, `AC_DB_USER`, dan `AC_DB_PASSWORD` dari lingkungan. Jalankan pada fixture yang baru diimpor. Tes memverifikasi hash demo, keadaan awal, penolakan `CHECK`, penegakan foreign key dan unique constraint. Perubahan uji constraint berada dalam transaksi yang di-rollback.

## ERD dan kardinalitas

```mermaid
erDiagram
    PERAN ||--o{ PENGGUNA : peran
    PENGGUNA ||--o{ PENGAJUAN : "pemilik mahasiswa"
    JENIS_LAYANAN ||--o{ PENGAJUAN : jenis
    MODUL o|--o{ PENGAJUAN : "judul paket"
    PENGAJUAN ||--o| SESI : "sesi individual"
    PENGGUNA ||--o{ SESI : mentor
    SESI ||--o| HONOR : penutupan
    PENGGUNA o|--o{ HONOR : "petugas pencairan"
    PENGAJUAN ||--o| RESERVASI_STOK : reservasi
    RESERVASI_STOK o|--o{ MUTASI_STOK : "buku reservasi"
    MODUL o|--o{ MUTASI_STOK : "penerimaan stok"
    PENGGUNA ||--o{ MUTASI_STOK : petugas
    PENGAJUAN ||--o{ RIWAYAT_LAYANAN : riwayat
    PENGGUNA ||--o{ RIWAYAT_LAYANAN : aktor
```

Jenis layanan membedakan relasi opsional. Pengajuan pendampingan dapat memiliki maksimal satu sesi dan pengajuan paket maksimal satu reservasi. Satu sesi yang sudah ditutup memiliki tepat satu honor. Mutasi `MASUK` merujuk langsung ke modul. Mutasi `RESERVASI`, `LEPAS`, dan `SERAH` merujuk ke reservasi untuk memperoleh judul dan jumlah paket dari pengajuan. Satu reservasi mempunyai satu mutasi awal dan maksimal satu mutasi penutup.

## Kamus data

Kolom wajib kecuali bertanda NULL. `AI` adalah auto-increment, `PK` adalah primary key, `FK` adalah foreign key, `UQ` adalah unique constraint, dan `UNSIGNED` membatasi nilai bilangan agar nonnegatif.

| Tabel | Kolom dan tipe | Kunci dan aturan |
| --- | --- | --- |
| `peran` | `id TINYINT UNSIGNED`, `kode VARCHAR(24)`, `nama VARCHAR(40)` | PK `id`. UQ `kode`. Empat kode peran tetap. |
| `pengguna` | `id INT UNSIGNED`, `peran_id TINYINT UNSIGNED`, `nama VARCHAR(100)`, `email VARCHAR(160)`, `password_hash VARCHAR(255)`, `aktif TINYINT UNSIGNED` | PK AI `id`. FK `peran_id → peran.id`. UQ email huruf kecil. `aktif` bernilai 0 atau 1 dengan default 1. |
| `jenis_layanan` | `id TINYINT UNSIGNED`, `kode VARCHAR(20)`, `nama VARCHAR(50)`, `tarif_per_jam DECIMAL(10,0) NULL` | PK `id`. UQ `kode`. Tarif positif untuk KONSULTASI dan TUTORING. PAKET_MODUL memiliki tarif NULL. |
| `modul` | `id INT UNSIGNED`, `kode VARCHAR(24)`, `judul VARCHAR(120)`, `stok_fisik INT UNSIGNED`, `stok_terreservasi INT UNSIGNED`, `aktif TINYINT UNSIGNED` | PK AI `id`, UQ `kode`. Stok bernilai 0 secara default. Stok terreservasi paling banyak stok fisik. `aktif` bernilai 0 atau 1 dengan default 1. |
| `pengajuan` | `id INT UNSIGNED`, `mahasiswa_id INT UNSIGNED`, `jenis_layanan_id TINYINT UNSIGNED`, `modul_id INT UNSIGNED NULL`, `jumlah_modul SMALLINT UNSIGNED NULL`, `topik VARCHAR(120)`, `catatan TEXT NULL`, `status ENUM`, `dibuat_pada DATETIME`, `diperbarui_pada DATETIME` | PK AI `id`. FK pemilik, jenis layanan, dan modul. Pasangan modul dan jumlah diisi untuk paket dengan jumlah positif. Aplikasi membatasi catatan hingga 1.000 karakter. |
| `sesi` | `id INT UNSIGNED`, `pengajuan_id INT UNSIGNED`, `mentor_id INT UNSIGNED`, `jadwal_mulai DATETIME`, `durasi_rencana_menit SMALLINT UNSIGNED`, `status ENUM`, `durasi_aktual_menit SMALLINT UNSIGNED NULL`, `catatan_sesi TEXT NULL`, `dicatat_pada DATETIME NULL`, `ditutup_pada DATETIME NULL` | PK AI `id`. FK pada pengajuan dan mentor. UQ `pengajuan_id`. Durasi 1–240 menit. TERLAKSANA dan SELESAI memerlukan catatan 1–1.000 karakter, durasi aktual, dan waktu pencatatan. Hanya SELESAI memiliki waktu tutup. |
| `honor` | `id INT UNSIGNED`, `sesi_id INT UNSIGNED`, `tarif_snapshot DECIMAL(10,0)`, `faktor_snapshot DECIMAL(4,2)`, `nominal_rupiah DECIMAL(12,0)`, `status ENUM`, `dibuat_pada DATETIME`, `dicairkan_pada DATETIME NULL`, `dicairkan_oleh_id INT UNSIGNED NULL` | PK AI `id`, FK pada sesi dan petugas, UQ `sesi_id`. Tarif positif, nominal nonnegatif, faktor 1.00 atau 1.25. Waktu dan petugas pencairan wajib hanya saat DICAIRKAN. |
| `reservasi_stok` | `pengajuan_id INT UNSIGNED`, `status ENUM`, `dibuat_pada DATETIME`, `ditutup_pada DATETIME NULL` | PK sekaligus FK ke pengajuan. Waktu tutup wajib untuk DILEPAS atau DISERAHKAN. |
| `mutasi_stok` | `id INT UNSIGNED`, `reservasi_id INT UNSIGNED NULL`, `modul_masuk_id INT UNSIGNED NULL`, `jenis ENUM`, `jumlah INT UNSIGNED`, `ref_masuk CHAR(36) NULL`, `petugas_id INT UNSIGNED`, `terjadi_pada DATETIME` | PK AI `id`. FK pada reservasi, modul, dan pelaku. UQ `(reservasi_id, jenis)` dan `ref_masuk`. Jumlah positif. MASUK mengisi modul dan referensi. Mutasi paket mengisi reservasi. |
| `riwayat_layanan` | `id INT UNSIGNED`, `pengajuan_id INT UNSIGNED`, `aktor_id INT UNSIGNED`, `aksi ENUM`, `status_pengajuan_awal ENUM NULL`, `status_pengajuan_akhir ENUM`, `status_sesi_awal ENUM NULL`, `status_sesi_akhir ENUM NULL`, `alasan VARCHAR(250) NULL`, `terjadi_pada DATETIME` | PK AI `id`, FK pengajuan dan pelaku. Status awal pengajuan NULL hanya untuk BUAT. Alasan wajib untuk TOLAK dan BATALKAN. Urutan `terjadi_pada, id`. |

| Domain | Nilai |
| --- | --- |
| Peran | MAHASISWA · MENTOR · ADMIN_OPERASIONAL · ADMIN_KEUANGAN |
| Jenis layanan | KONSULTASI · TUTORING · PAKET_MODUL |
| Status pengajuan | DIAJUKAN · TERJADWAL · TERESERVASI · SELESAI · DITOLAK · DIBATALKAN |
| Status sesi | TERJADWAL · TERLAKSANA · SELESAI · DIBATALKAN |
| Status honor | BELUM_DICAIRKAN · DICAIRKAN |
| Status reservasi | AKTIF · DILEPAS · DISERAHKAN |
| Jenis mutasi | MASUK · RESERVASI · LEPAS · SERAH |
| Aksi riwayat | BUAT · TOLAK · JADWALKAN · RESERVASI · SERAHKAN · BATALKAN · CATAT_TERLAKSANA · TUTUP_SESI |

## Normalisasi dan transaksi

Satu pengajuan menyimpan atribut atomik. Satu peristiwa mempunyai satu baris `riwayat_layanan` sehingga rekap pengajuan dapat mempunyai banyak peristiwa dalam 1NF. Atribut yang bergantung pada pengajuan dipisahkan dari atribut peristiwa untuk 2NF. Untuk 3NF, nama dan email bergantung pada pengguna, label dan tarif aktif bergantung pada jenis layanan, serta jadwal dan nominal historis mempunyai entitas tersendiri. Saldo modul sengaja disimpan untuk dikunci dan diverifikasi terhadap buku mutasi. Snapshot tarif dan faktor merekam keputusan penutupan. Perubahan tarif berikutnya berlaku bagi sesi yang baru ditutup.

| Operasi | Urutan kunci `FOR UPDATE` | Perubahan dalam transaksi |
| --- | --- | --- |
| Jadwalkan | Pengajuan, akun mentor, lalu baca agenda terkini | Sesi, status pengajuan, dan riwayat. |
| Catat dan tutup sesi | Pengajuan, sesi | Catatan dan riwayat T9. T10 mengubah kedua status serta menulis honor dan riwayat. |
| Reservasi | Pengajuan, modul | Saldo terreservasi, reservasi, mutasi, status pengajuan, dan riwayat. |
| Serahkan atau lepaskan | Pengajuan, modul, reservasi | Saldo, status reservasi, mutasi, status pengajuan, dan riwayat. |
| Stok masuk | Modul | Stok fisik bertambah dan mutasi MASUK menyimpan referensi unik. |
| Cairkan honor | Honor | Status, waktu server, dan petugas pencairan. |

Pemeriksaan lintas tabel, termasuk peran aktor, jenis layanan, waktu sesi, izin pemilik, dan satu mutasi penutup, dilaksanakan oleh service. Constraint tetap menjadi lapisan perlindungan untuk aturan yang dapat dievaluasi dalam satu baris atau satu kunci SQL. Satu koneksi PDO menjalankan setiap transaksi sehingga kegagalan mengembalikan perubahan atomik.

## Fixture utama

| ID | Keadaan awal |
| --- | --- |
| Pengajuan #101 dan #111 | Konsultasi dan tutoring baru, dapat dipakai menguji bentrok penjadwalan. |
| Pengajuan #102 dan #103 | Dua dan sebelas unit modul #7. |
| Pengajuan #104 / sesi #501 | Mentor #31, sudah melewati jam mulai, siap melaporkan 47 menit. |
| Pengajuan #105 / sesi #502 | Mentor #32, mulai H+1, cocok untuk uji aksi sebelum jam mulai. |
| Pengajuan #106 / sesi #503 | Mentor #31, durasi aktual 47 menit sudah dicatat, siap ditutup. |
| Pengajuan #107 / sesi #504 / honor #901 | Sesi selesai dengan honor Rp73.438 yang siap dicairkan secara simulasi. |
| Pengajuan #108 | Dua unit modul #8 terreservasi dan dapat dilepas atau diserahkan. |
| Pengajuan #109 dan #110 | Masing-masing enam unit modul #7 untuk pengujian konkurensi. |
| Modul #7 dan #8 | Fisik/terreservasi/tersedia awal masing-masing 10/0/10 dan 3/2/1. |
