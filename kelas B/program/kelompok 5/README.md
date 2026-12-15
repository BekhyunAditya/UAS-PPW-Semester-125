# SIPENA — Sistem Informasi Pendaftaran Seminar

SIPENA adalah aplikasi web berbasis PHP (arsitektur MVC) untuk mempermudah proses publikasi, pendaftaran, dan pengelolaan peserta seminar secara terpusat.

> Panduan lengkap database dan URL aset untuk tim: [`docs/panduan-database-dan-url.md`](docs/panduan-database-dan-url.md).

## Fitur Utama

### Peserta
- Registrasi akun baru, login, dan alur pemulihan akun
- Melihat daftar seminar yang tersedia beserta detail jadwal, lokasi, dan kuota
- Mengisi formulir pendaftaran seminar dan memantau status pendaftaran (*Status Saya*)
- Melihat dan memperbarui profil peserta

### Penyelenggara
- Login khusus penyelenggara dan akses Dashboard Panitia
- Menambah dan mengelola data seminar (*Kelola Seminar*)
- Memantau dan memverifikasi status pendaftaran peserta (*Kelola Pendaftaran* & *Data Peserta*)

## Tech Stack
- **Backend:** PHP Native (MVC Pattern)
- **Database:** MySQL / MariaDB (PDO)
- **Frontend:** HTML5, CSS3, JavaScript
- **Environment:** XAMPP (Apache & MySQL)

## Struktur Folder

```text
SIPENA/
├── api/            # Endpoint API
├── app/
│   ├── Controllers/ # Logika alur aplikasi (Auth, Seminar, Registration)
│   ├── Models/      # Query & akses database (User, Seminar, Registration)
│   └── Views/       # Tampilan antarmuka (auth, seminars, organizers, registration)
├── config/          # Konfigurasi database (database.php) & URL aset (app.php)
├── database/        # Skema, migration, dan data demo
│   ├── migrations/  # File perubahan skema berurutan
│   ├── migrate.php  # Runner migration
│   ├── sipena_db.sql
│   └── seed_demo.sql
├── docs/            # Dokumentasi & koleksi uji API (Postman)
├── public/          # Aset statis (assets/, css/, js/)
└── index.php        # Entry point & centralized routing
```

## Setup Database (disarankan)

Prasyarat: MySQL/MariaDB aktif (di XAMPP: start Apache & MySQL).

```bash
cd SIPENA
php database/migrate.php --seed
```

Perintah itu akan:

1. membuat database `sipena_db` kalau belum ada,
2. menerapkan semua file di `database/migrations/`,
3. mengisi akun dan seminar demo dari `database/seed_demo.sql`.

Kredensial default mengikuti XAMPP (`root`, tanpa password). Kalau berbeda, set environment variable:

```bash
DB_HOST=localhost DB_PORT=3306 DB_NAME=sipena_db DB_USER=root DB_PASS= php database/migrate.php
```

Di PowerShell (Windows), formatnya:

```powershell
$env:DB_USER="root"; $env:DB_PASS=""; php database/migrate.php
```

Cek status migration tanpa mengubah apa pun:

```bash
php database/migrate.php --status
```

### Menambah perubahan skema

Jangan mengubah database secara manual tanpa mencatatnya di repo. Buat file migration baru dengan nomor urut, misalnya:

```text
database/migrations/002_tambah_kolom_poster.sql
```

Lalu commit file tersebut. Anggota tim cukup menjalankan:

```bash
git pull
php database/migrate.php
```

Dengan cara ini tidak perlu drop database atau impor ulang setiap ada perubahan.

### Kalau memakai phpMyAdmin

Alternatif tanpa CLI: impor `database/sipena_db.sql`, lalu `database/seed_demo.sql`. Keduanya aman diimpor berulang kali. Untuk perubahan skema berikutnya tetap gunakan migration.

### Database lama yang sudah berbeda

`php database/migrate.php --status` akan menampilkan peringatan kalau ada tabel atau kolom yang kurang. Backup data dulu, lalu samakan skemanya. Kalau data lokal tidak penting, hapus database `sipena_db`, kemudian jalankan `php database/migrate.php --seed` sekali.

## Konfigurasi URL

Path aset tidak lagi ditulis manual. `config/app.php` mendeteksi base URL dari `index.php` yang sedang diakses, jadi aplikasi tetap jalan di folder mana pun (misalnya `htdocs/SIPENA`, root domain, atau `php -S`).

Semua view memakai konstanta:

- `APP_URL` untuk link halaman dan action form,
- `ASSET_URL` untuk css, js, gambar, dan upload.

Kalau perlu override (misalnya di belakang reverse proxy), set environment variable `APP_BASE_PATH`, contoh:

```bash
APP_BASE_PATH=/sipena
```