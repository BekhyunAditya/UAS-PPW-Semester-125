# SIPENA — Sistem Informasi Pendaftaran Seminar

SIPENA adalah aplikasi web berbasis PHP (arsitektur MVC) untuk mempermudah proses publikasi, pendaftaran, dan pengelolaan peserta seminar secara terpusat.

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
├── config/          # Konfigurasi koneksi database (database.php)
├── database/        # Skema SQL (sipena_db.sql) & data dummy (seed_demo.sql)
├── docs/            # Dokumentasi & koleksi uji API (Postman)
├── public/          # Aset statis (assets/, css/, js/)
└── index.php        # Entry point & centralized routing