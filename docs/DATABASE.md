# Database Academic Care V2

Skema V2 mempertahankan sepuluh tabel domain V1 dan menambahkan sembilan tabel untuk akun, kategori akademik, FAQ, dan bantuan. Hasilnya **19 tabel InnoDB dan 27 foreign key**, semuanya `ON DELETE RESTRICT` dan `ON UPDATE RESTRICT`. Charset `utf8mb4`, kolasi `utf8mb4_unicode_ci`. Waktu domain dan audit disimpan UTC dalam `DATETIME`; antarmuka menampilkan WIB.

Basis data fresh demo bernama `academic_care_v2_demo`. Upgrade mempertahankan nama database instalasi lama. Kolom historis `mentor_id`, `dicairkan_pada`, dan `dicairkan_oleh_id` dipertahankan agar identitas sesi dan bukti pembayaran tidak rusak; label aplikasi memakai dosen/tutor dan pembayaran.

## Instalasi baru

Jalankan pada Command Prompt setelah MariaDB aktif. Opsi `-p` meminta kata sandi akun database; jangan memasukkan kredensial ke source atau paket.

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p --default-character-set=utf8mb4 < database\skema.sql
C:\xampp\mysql\bin\mysql.exe -u root -p --default-character-set=utf8mb4 < database\demo.sql
C:\xampp\mysql\bin\mysql.exe -u root -p --database=academic_care_v2_demo --default-character-set=utf8mb4 < database\verification.sql
```

Urutan yang sama didukung phpMyAdmin. Skema dan seed ditujukan untuk instalasi kosong. `CREATE TABLE IF NOT EXISTS` bukan pengganti migrasi; jangan mengimpor seed pada database yang sudah berisi pengguna. Sesuaikan `config/database.php` lokal atau variabel `ACADEMIC_CARE_DSN`, `ACADEMIC_CARE_DB_USER`, dan `ACADEMIC_CARE_DB_PASSWORD`. Konfigurasi lokal tidak masuk paket.

[Petunjuk upgrade](DATABASE_MIGRATION_GUIDE.md) menjelaskan migrasi satu arah beserta backup dan peninjauan pemetaan kewenangan.

## Pemeriksaan dan reset

`verification.sql` bekerja pada database yang dipilih client, tanpa `USE` yang dapat memindahkan target secara diam-diam. Hasil pertama menampilkan versi server. Hasil integritas berisi **32 pemeriksaan**, masing-masing harus `jumlah = 0`; tiga hasil JOIN berikutnya memudahkan pemeriksaan layanan/honor, saldo/reservasi, dan riwayat. Pemeriksaan menggunakan metadata pembayaran historis, bukan peran pengguna sekarang, karena perubahan peran tidak mengubah peristiwa yang sudah terjadi.

Reset hanya tersedia melalui CLI yang memeriksa nama schema, tiga peran V2, dan konfirmasi persis berikut. Hentikan penulisan aplikasi demo sebelum reset. Koneksi harus menuju `academic_care_v2_demo`; nama database lain ditolak walaupun konfirmasi diberikan.

```bat
C:\xampp\php\php.exe database\reset_demo.php --database=academic_care_v2_demo --confirm=ERASE_DEMO_academic_care_v2_demo
```

CLI menghapus anak sebelum induk, mengisi ulang seed, dan melakukan semuanya dalam satu transaksi DML. Foreign key tetap aktif. `reset_demo.sql` sengaja menolak eksekusi dan menunjukkan CLI yang benar. Reset hanya untuk fixture, bukan untuk upgrade instalasi yang memiliki data pengguna. Nilai auto-increment tidak harus kembali ke angka awal; ID fixture tetap eksplisit.

## ERD

```mermaid
erDiagram
    PERAN ||--o{ PENGGUNA : peran
    PENGGUNA ||--o{ PENGAJUAN : pemilik
    JENIS_LAYANAN ||--o{ PENGAJUAN : jenis
    SEMESTER ||--o{ MATA_KULIAH : kategori
    MATA_KULIAH ||--o{ MODUL : materi
    PENGGUNA o|--o{ MODUL : pembuat
    MODUL o|--o{ PENGAJUAN : paket
    PENGAJUAN ||--o| SESI : sesi
    PENGGUNA ||--o{ SESI : dosen
    SESI ||--o| HONOR : honor
    PENGGUNA o|--o{ HONOR : pencatat_pembayaran
    PENGAJUAN ||--o| RESERVASI_STOK : reservasi
    RESERVASI_STOK o|--o{ MUTASI_STOK : mutasi_reservasi
    MODUL o|--o{ MUTASI_STOK : stok_masuk
    PENGGUNA ||--o{ MUTASI_STOK : petugas
    PENGAJUAN ||--o{ RIWAYAT_LAYANAN : riwayat
    PENGGUNA ||--o{ RIWAYAT_LAYANAN : aktor
    PENGGUNA o|--o{ AUDIT_LOG : aktor
    PENGGUNA ||--o{ PASSWORD_RESET : pemilik
    PENGGUNA ||--o{ PASSWORD_RESET : admin_penerbit
    FAQ_KATEGORI ||--o{ FAQ : kategori
    PENGGUNA ||--o{ FAQ : pembuat
    PENGGUNA ||--o{ FAQ : pembaru
    PENGGUNA ||--o{ TIKET_BANTUAN : pemilik
    PENGGUNA o|--o{ TIKET_BANTUAN : dosen_ditugaskan
    TIKET_BANTUAN ||--o{ BALASAN_TIKET : percakapan
    PENGGUNA ||--o{ BALASAN_TIKET : penulis
    RATE_LIMIT {
        char kunci PK
        int percobaan
        datetime mulai_pada
    }
```

`rate_limit` tidak mempunyai relasi pengguna: kuncinya hash konteks permintaan, bukan identitas atau rahasia request mentah. Audit memakai referensi aktor nullable untuk peristiwa sistem, dan identitas objek logis agar audit penghapusan tetap tersedia setelah objek dihapus.

## Kamus data

Semua kolom wajib kecuali ditandai `NULL`. `PK` = primary key, `AI` = auto-increment, `FK` = foreign key, `UQ` = unique. Integer ID dan saldo bertipe `UNSIGNED`; `audit_log.id` memakai `BIGINT`, ID lainnya `INT` kecuali ID peran dan layanan `TINYINT`.

| Tabel | Kolom | Kunci dan aturan |
|---|---|---|
| `peran` | `id TINYINT`, `kode VARCHAR(24)`, `nama VARCHAR(40)` | PK id; UQ kode; hanya ID 1 MAHASISWA, 2 DOSEN, 3 ADMIN_MASTER pada seed/migrasi. |
| `pengguna` | `id`, `peran_id TINYINT`, `nama VARCHAR(100)`, `email VARCHAR(160)`, `password_hash VARCHAR(255)`, `nim VARCHAR(32) NULL`, `auth_version INT DEFAULT 1`, `aktif TINYINT DEFAULT 1` | PK AI; FK peran; UQ email lowercase dan NIM; NIM bila ada 5–32 digit; versi autentikasi positif. NIM nonmahasiswa harus NULL melalui service. Tidak ada konfirmasi password. |
| `jenis_layanan` | `id TINYINT`, `kode VARCHAR(20)`, `nama VARCHAR(50)`, `tarif_per_jam DECIMAL(10,0) NULL` | PK; UQ kode; tarif positif hanya KONSULTASI/TUTORING untuk honor internal; PAKET_MODUL NULL. Tidak ada tagihan mahasiswa. |
| `semester` | `id`, `nomor TINYINT`, `nama VARCHAR(60)`, `aktif TINYINT DEFAULT 1` | PK AI; UQ nomor; nomor 1–14; aktif 0/1. |
| `mata_kuliah` | `id`, `semester_id`, `kode VARCHAR(24)`, `nama VARCHAR(120)`, `aktif TINYINT DEFAULT 1` | PK AI; FK semester; UQ kode; indeks semester/aktif. |
| `modul` | `id`, `kode VARCHAR(24)`, `judul VARCHAR(120)`, `mata_kuliah_id`, `deskripsi TEXT NULL`, `pembuat_id NULL`, `dibuat_pada DATETIME DEFAULT CURRENT_TIMESTAMP`, `stok_fisik INT DEFAULT 0`, `stok_terreservasi INT DEFAULT 0`, `aktif TINYINT DEFAULT 1` | PK AI; UQ kode; FK mata kuliah dan pembuat; saldo terreservasi ≤ fisik; indeks kategori/aktif dan pemilik. Semester diperoleh lewat JOIN, tidak diduplikasi. |
| `pengajuan` | `id`, `mahasiswa_id`, `jenis_layanan_id TINYINT`, `modul_id NULL`, `jumlah_modul SMALLINT NULL`, `topik VARCHAR(120)`, `catatan TEXT NULL`, `status ENUM`, `dibuat_pada DATETIME`, `diperbarui_pada DATETIME` | PK AI; FK pemilik/jenis/modul; modul dan jumlah selalu berpasangan; jumlah positif. Satu judul modul per pengajuan. |
| `sesi` | `id`, `pengajuan_id`, `mentor_id`, `jadwal_mulai DATETIME`, `durasi_rencana_menit SMALLINT`, `status ENUM`, `durasi_aktual_menit SMALLINT NULL`, `catatan_sesi TEXT NULL`, `dicatat_pada DATETIME NULL`, `ditutup_pada DATETIME NULL` | PK AI; FK pengajuan/dosen; UQ pengajuan; durasi 1–240; TERLAKSANA/SELESAI wajib catatan dan waktu; hanya SELESAI memiliki waktu tutup. |
| `honor` | `id`, `sesi_id`, `tarif_snapshot DECIMAL(10,0)`, `faktor_snapshot DECIMAL(4,2)`, `nominal_rupiah DECIMAL(12,0)`, `status ENUM`, `dibuat_pada DATETIME`, `dicairkan_pada DATETIME NULL`, `dicairkan_oleh_id NULL`, `catatan_pembayaran VARCHAR(500) NULL` | PK AI; UQ sesi; FK sesi/petugas; faktor 1.00/1.25; tarif positif; nominal nonnegatif. SUDAH_DIBAYAR wajib waktu dan aktor; BELUM_DIBAYAR keduanya NULL. |
| `reservasi_stok` | `pengajuan_id`, `status ENUM`, `dibuat_pada DATETIME`, `ditutup_pada DATETIME NULL` | PK/FK pengajuan; AKTIF tanpa waktu tutup; DILEPAS/DISERAHKAN wajib waktu tutup. |
| `mutasi_stok` | `id`, `reservasi_id NULL`, `modul_masuk_id NULL`, `jenis ENUM`, `jumlah INT`, `ref_masuk CHAR(36) NULL`, `petugas_id`, `terjadi_pada DATETIME` | PK AI; FK reservasi/modul/petugas; UQ reservasi+jenis dan ref_masuk; jumlah positif. MASUK mengisi modul+referensi, jenis lain reservasi. |
| `riwayat_layanan` | `id`, `pengajuan_id`, `aktor_id`, `aksi ENUM`, `status_pengajuan_awal ENUM NULL`, `status_pengajuan_akhir ENUM`, `status_sesi_awal ENUM NULL`, `status_sesi_akhir ENUM NULL`, `alasan VARCHAR(250) NULL`, `terjadi_pada DATETIME` | PK AI; FK pengajuan/aktor; status awal NULL hanya BUAT; alasan wajib TOLAK/BATALKAN; indeks pengajuan+waktu+id. |
| `audit_log` | `id BIGINT`, `aktor_id NULL`, `aksi VARCHAR(80)`, `objek VARCHAR(80)`, `objek_id INT NULL`, `detail TEXT NULL`, `dibuat_pada DATETIME` | PK AI; FK aktor; indeks waktu+id; tidak mencatat password/token mentah. |
| `rate_limit` | `kunci CHAR(64)`, `percobaan INT`, `mulai_pada DATETIME` | PK hash SHA256 konteks; indeks waktu untuk pemeliharaan; penyimpanan bersama antarsesi. |
| `password_reset` | `id`, `pengguna_id`, `token_hash CHAR(64)`, `kedaluwarsa_pada DATETIME`, `digunakan_pada DATETIME NULL`, `dibuat_oleh_id`, `dibuat_pada DATETIME` | PK AI; UQ hash token; FK pemilik dan admin; token satu kali dan kedaluwarsa diperiksa service. |
| `faq_kategori` | `id`, `nama VARCHAR(80)` | PK AI; UQ nama. |
| `faq` | `id`, `kategori_id`, `pembuat_id`, `diperbarui_oleh_id`, `pertanyaan VARCHAR(255)`, `jawaban TEXT`, `status ENUM DEFAULT DRAFT`, `urutan INT DEFAULT 0`, `dibuat_pada DATETIME`, `diperbarui_pada DATETIME` | PK AI; FK kategori/pembuat/pembaru; indeks status+kategori+urutan; publik hanya PUBLIK; teks di-escape. |
| `tiket_bantuan` | `id`, `pengguna_id`, `dosen_id NULL`, `judul VARCHAR(160)`, `kategori VARCHAR(60)`, `deskripsi TEXT`, `status ENUM DEFAULT TERBUKA`, `dibuat_pada DATETIME`, `diperbarui_pada DATETIME` | PK AI; FK pemilik/dosen; indeks pemilik+status, dosen+status, status+kategori. Penugasan dosen hanya tiket akademik oleh admin. |
| `balasan_tiket` | `id`, `tiket_id`, `penulis_id`, `isi TEXT`, `dibuat_pada DATETIME` | PK AI; FK tiket/penulis; indeks tiket+waktu+id. Percakapan tertutup tidak menerima balasan. |

| Domain | Nilai |
|---|---|
| Peran aktif | MAHASISWA · DOSEN · ADMIN_MASTER |
| Layanan | KONSULTASI · TUTORING · PAKET_MODUL |
| Pengajuan | DIAJUKAN · TERJADWAL · TERESERVASI · SELESAI · DITOLAK · DIBATALKAN |
| Sesi | TERJADWAL · TERLAKSANA · SELESAI · DIBATALKAN |
| Honor | BELUM_DIBAYAR · SUDAH_DIBAYAR |
| Reservasi | AKTIF · DILEPAS · DISERAHKAN |
| Mutasi | MASUK · RESERVASI · LEPAS · SERAH |
| FAQ | DRAFT · PUBLIK |
| Tiket | TERBUKA · DIPROSES · MENUNGGU_PENGGUNA · SELESAI · DITUTUP |
| Aksi riwayat | BUAT · TOLAK · JADWALKAN · RESERVASI · SERAHKAN · BATALKAN · CATAT_TERLAKSANA · TUTUP_SESI |

## Normalisasi dan kontrol akses katalog

Semester → mata kuliah → modul memenuhi hierarki 3NF: setiap modul menyimpan FK mata kuliah, sedangkan semester hanya pada mata kuliah. Tidak ada folder fisik, unggahan digital, harga, atau checkout yang menjadi sumber pengelompokan. Deskripsi materi berupa teks.

Dosen membuat modul dengan `pembuat_id` dari sesi terautentikasi; nilai pembuat dari request diabaikan. Daftar, detail pengelolaan, perubahan, penghapusan dan penerimaan stok memeriksa kepemilikan pada service. Admin Master mengelola semua modul. Modul warisan dengan pembuat NULL hanya dikelola admin sampai klasifikasi dilakukan; migrasi tidak mengarang kepemilikan.

Publik hanya membaca modul dengan modul, mata kuliah, dan semester aktif. DTO publik tidak menyertakan identitas pembuat, stok fisik/terreservasi, petugas, atau mutasi. Stok tersedia tetap ditampilkan. Kategori yang masih memiliki anak tidak dapat dihapus. Penonaktifan kategori dengan pengajuan DIAJUKAN/TERESERVASI ditolak agar layanan berjalan tetap konsisten.

## Transaksi dan kunci

| Operasi | Kunci dan perubahan atomik |
|---|---|
| Jadwalkan | Pengajuan lalu dosen; interval berpotongan ditolak, interval tepat bersambungan diterima. |
| Catat/tutup sesi | Pengajuan lalu sesi; T9 mencatat pelaksanaan, T10 menutup dan membuat satu honor beserta riwayat. |
| Reservasi/serahkan/lepas | Pengajuan, modul beserta kategori terkait, lalu reservasi; saldo, buku mutasi, status dan riwayat satu transaksi. |
| Master/stok modul | Modul dan kategori saat relevan; pemeriksaan pemilik dilakukan setelah lock; ref masuk unik mencegah pencatatan ganda; audit ikut transaksi. |
| Pembayaran honor | Baris honor; waktu, aktor dan catatan administratif ikut perubahan status, pembayaran ulang ditolak. |
| Kategori | Baris kategori/semester induk; FK dan pemeriksaan relasi menjaga penghapusan serta penonaktifan. |

Deadlock/lock timeout transaksi domain dicoba ulang satu kali dari awal; syarat diperiksa kembali setelah lock. Constraint SQL melindungi aturan per baris dan keunikan; hak akses, waktu, transisi, dan batas kepemilikan diperiksa oleh service.

## Fixture dan verifikasi yang dijalankan

Fresh demo mempertahankan pengguna 21/22, dosen 31/32 dan admin 41/51, pengajuan 101–111, sesi 501–504, honor 901, modul 7–11 dan reservasi 108 dari V1. Dua akun admin lama sama-sama menjadi Admin Master. Password demo tetap `DemoCare!2026`; email lama dipertahankan agar pengujian dan demo mudah dibandingkan. NIM demo `001313625005` dan `001313625007` hanya identitas simulasi.

Kategori fresh berisi semester 1–3 dan enam mata kuliah contoh, **bukan kurikulum resmi UNJ**. Modul #7 memiliki saldo 10/0/10; #8 3/2/1. Sesi #501 siap dicatat, #502 H+1, #503 sudah terlaksana, #504 selesai dengan honor #901 Rp73.438. Seed menyediakan enam FAQ publik, satu draft, dan dua tiket contoh.

Pengujian nyata pada MariaDB 10.4.32: 26 pemeriksaan kontrak skema/fixture lulus, 33 pemeriksaan service katalog lulus, 16 pemeriksaan preservasi upgrade lulus, tiga pemeriksaan guard migrasi lulus, dan 32 pemeriksaan integritas menghasilkan nol pelanggaran pada fresh serta upgrade. Reset CLI berhasil pada schema demo baru terpisah, lalu seluruh 26 pemeriksaan kontrak lulus kembali. Guard SQL membandingkan signature seluruh definisi tabel dan baris sebelum/sesudah penolakan, tanpa menampilkan data rahasia. Bukti berada di `evidence/v2/`. MySQL Server 8.0 tetap **NOT RUN**; jalankan skema, migrasi, verifikasi dan suite yang sama pada MySQL 8.0.16+ sebelum penggunaan di server tersebut.

Tes kontrak membutuhkan fixture fresh dan `AC_TEST_MUTATE=1`; semua percobaan constraint di-rollback. Jangan menjalankannya dengan asumsi fixture awal pada database yang telah dipakai tes HTTP yang mengubah data.

```bat
C:\xampp\php\php.exe tests\integration\database.php
C:\xampp\php\php.exe tests\integration\catalog-v2.php
```
