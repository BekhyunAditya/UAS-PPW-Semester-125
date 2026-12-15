# MATRA (Sistem Peminjaman Ruang Kuliah dan Laboratorium)

Saat dosen memindahkan perkuliahan ke kelas daring, jadwal masih bisa mencantumkan ruang yang sudah tidak terpakai. Melalui MATRA, penanggung jawab (PJ) mata kuliah dapat melepas ruang tersebut. PJ lain bisa melihat ketersediaannya di kalender dan mengajukan peminjaman untuk ditinjau Admin.

Kami mengembangkan MATRA untuk Rumpun Matematika FMIPA Universitas Negeri Jakarta sebagai proyek akhir mata kuliah Perancangan dan Pemrograman Web. Aplikasi ini menggunakan Laravel 12, Blade, CSS, JavaScript, serta MySQL atau MariaDB. Data ruang dalam demo adalah data simulasi.

## Hak akses pengguna

| Pengguna | Kegiatan |
| --- | --- |
| Publik | Mencari ruang menurut jenis, tanggal, dan jam, serta melihat fasilitas dan kalender mingguan tanpa perlu masuk. |
| PJ | Melihat penugasan, mengonfirmasi penggunaan ruang atau melepasnya, mengajukan peminjaman, membatalkan pengajuan yang masih menunggu, dan melihat keputusan Admin. |
| Admin | Mengelola akun, mata kuliah, dosen, ruangan, dan penugasan PJ. Membuat atau membatalkan jadwal mingguan, memeriksa konflik, meninjau pengajuan, dan membaca riwayat aktivitas. |

PJ dapat mengonfirmasi penggunaan ruang sampai **pukul 23.59.59 WIB sehari sebelum kelas**. Jika PJ melewatkan batas itu, MATRA membuka kembali slot tersebut. Jika rencana berubah setelah konfirmasi, PJ masih bisa melepas ruang sebelum kelas dimulai.

Selama pengajuan menunggu keputusan, PJ lain masih bisa mengajukan peminjaman untuk slot yang sama. Ketika Admin menyetujui satu pengajuan, MATRA mencadangkan ruang untuk pemohon tersebut dan menolak pengajuan lain yang berbenturan.

## Akun demo

Buka alamat server demo yang dibagikan tim. Pilih halaman login sesuai peran. Jika Anda menjalankan MATRA di komputer sendiri, gunakan kata sandi yang Anda tentukan saat [instalasi lokal](#instalasi-lokal).

| Peran | Halaman | Email | Kata sandi |
| --- | --- | --- | --- |
| Admin | `/loginAdmin.html` | `admin@matra.test` | `adminmatra` |
| PJ 1 | `/loginPJ.html` | `pj1@matra.test` | `password` |
| PJ 2 | `/loginPJ.html` | `pj2@matra.test` | `CfNffGkrPmJHbbrv6S!rUUAX` |

### Mencoba peminjaman dengan tiga akun

1. Gunakan profil peramban terpisah untuk Admin, PJ 1, dan PJ 2 agar Anda bisa berpindah akun tanpa keluar.
2. Masuk sebagai PJ 1. Pilih pertemuan yang masih bisa dikonfirmasi, lalu catat ruang, tanggal, dan jamnya. Konfirmasikan penggunaan ruang, kemudian lepas ruang itu sebelum kelas dimulai.
3. Sebagai PJ 2, cari ruang yang tadi dicatat. Pilih tanggal dan jam yang sama, lalu ajukan peminjaman untuk mata kuliah yang menjadi tanggung jawab PJ 2.
4. Di dasbor Admin, tinjau pengajuan PJ 2 dan setujui jika jadwalnya tidak berbenturan.
5. Kembali ke akun PJ 2. Pastikan status pengajuan berubah menjadi **Disetujui**, lalu periksa alokasi ruang di kalender publik.

Gunakan data simulasi selama demo. Jangan memasukkan data pribadi atau memakai kata sandi demo di sistem lain.

## Kebutuhan perangkat lunak

| Komponen | Kebutuhan |
| --- | --- |
| PHP | Versi 8.2 atau lebih baru dalam seri 8.x, dengan ekstensi yang diperlukan Laravel dan `pdo_mysql`. |
| Composer | Composer 2 untuk memasang dependensi dari [composer.lock](composer.lock). |
| Basis data | MySQL atau MariaDB. Di Windows, MariaDB bawaan XAMPP dapat digunakan dengan driver `mysql`. |
| Git dan peramban | Git untuk menyalin repositori dan peramban modern dengan JavaScript serta cookie aktif. |
| Pengujian | Ekstensi PHP `pdo_sqlite` dan `sqlite3` untuk pengujian otomatis dengan SQLite di memori. |

MATRA memakai templat Blade di [resources/views/frontend](resources/views/frontend) dan memuat CSS serta JavaScript langsung dari [public/assets](public/assets). Anda bisa menjalankannya tanpa npm atau Vite.

## Instalasi lokal

Jika MATRA sudah terpasang, langsung ke [pembaruan instalasi lama](#pembaruan-instalasi-lama). Langkah di bawah ini menggunakan basis data kosong.

### Salin proyek dan pasang dependensi

Contoh ini memakai PowerShell. Pastikan perintah `git`, `php`, dan `composer` tersedia di terminal.

```powershell
git clone --branch main https://github.com/Ayaka-chan15/UAS_MATRA.git
Set-Location UAS_MATRA
composer install
composer check-platform-reqs
Copy-Item .env.example .env
```

### Siapkan basis data

Jalankan layanan MySQL atau MariaDB. Buat basis data kosong melalui klien SQL atau tab SQL di phpMyAdmin.

```sql
CREATE DATABASE uas_matra CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Buka `.env` dan ubah `DB_CONNECTION` dari `sqlite` menjadi `mysql`. Hapus tanda `#` di awal baris koneksi yang diperlukan. Ganti setiap nilai `<...>` dengan pengaturan lokal Anda. Cukup tulis setiap variabel satu kali.

```dotenv
APP_ENV=local
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=uas_matra
DB_USERNAME="<pengguna database lokal>"
DB_PASSWORD="<kata sandi database lokal>"

SEED_ADMIN_EMAIL=admin@matra.test
SEED_ADMIN_PASSWORD="<kata sandi admin lokal>"
SEED_DEMO_DATA=true
SEED_PJ_PASSWORD="<kata sandi awal PJ lokal>"
```

Tambahkan `SEED_PJ_PASSWORD` jika variabel itu belum ada. Simpan `.env` hanya di komputer Anda.

Secara bawaan, Laravel menulis email pemulihan kata sandi ke log lokal (`MAIL_MAILER=log`). Konfigurasikan SMTP jika Anda ingin menerima tautan pemulihan melalui email.

### Buat kunci aplikasi dan isi data awal

Periksa kembali nama basis data tujuan sebelum menjalankan migrasi.

```powershell
php artisan key:generate
php artisan config:clear
php artisan migrate --seed
php artisan migrate:status
```

[DatabaseSeeder](database/seeders/DatabaseSeeder.php) menjalankan [AdminSeeder](database/seeders/AdminSeeder.php). Jika `SEED_DEMO_DATA=true` di lingkungan `local` atau `testing`, [DemoDataSeeder](database/seeders/DemoDataSeeder.php) juga membuat ruang simulasi, mata kuliah, dosen, dua akun PJ, penugasan, jadwal, dan contoh pengajuan.

Kedua PJ lokal memakai alamat email yang sama dengan akun demo. Saat pertama kali masuk, keduanya menggunakan kata sandi dari `SEED_PJ_PASSWORD`. Masuk ke dasbor masing-masing akun untuk menggantinya.

Setelah data awal tersimpan, ubah `SEED_DEMO_DATA` menjadi `false`, kosongkan `SEED_ADMIN_PASSWORD` dan `SEED_PJ_PASSWORD` di `.env`, lalu jalankan `php artisan config:clear`. Langkah ini tidak mengubah kata sandi akun di basis data.

## Menjalankan MATRA

Buka dua terminal di direktori proyek dan biarkan keduanya berjalan.

Jalankan server aplikasi di terminal pertama.

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Di terminal kedua, jalankan penjadwal agar status pertemuan diperbarui setiap menit.

```powershell
php artisan schedule:work
```

Gunakan `php artisan schedule:list` untuk memeriksa jadwal `occurrences:sync-status`. Setelah server aktif, buka [beranda MATRA](http://127.0.0.1:8000/) atau pilih halaman yang ingin dicoba.

| Halaman lokal | Alamat |
| --- | --- |
| Pencarian | [Cari ruang dan lab](http://127.0.0.1:8000/cariRuang&Lab.html) |
| Kalender | [Jadwal ruangan](http://127.0.0.1:8000/jadwalRuangan.html) |
| Login | [Admin](http://127.0.0.1:8000/loginAdmin.html) · [PJ](http://127.0.0.1:8000/loginPJ.html) |
| Pemeriksaan awal | [Kesehatan aplikasi](http://127.0.0.1:8000/up) · [Daftar ruang dalam JSON](http://127.0.0.1:8000/api/public/rooms) |

### Pembaruan instalasi lama

Cadangkan basis data dan simpan perubahan lokal. Pertahankan `.env` dan nilai `APP_KEY` yang lama. Pastikan Anda berada di cabang `main` dan `git status` tidak menunjukkan perubahan yang belum disimpan.

```powershell
git pull --ff-only origin main
composer install
php artisan config:clear
php artisan migrate
php artisan view:clear
php artisan migrate:status
```

Jalankan kembali server dan penjadwal. Migrasi kode master memakai `ON UPDATE CASCADE` agar perubahan kode mata kuliah, dosen, atau ruang ikut berlaku pada data yang merujuknya.

Untuk mempertahankan data dan akun lama, jangan jalankan `migrate:fresh`, `db:seed`, atau `key:generate` saat memperbarui instalasi.

## Endpoint REST API

MATRA memiliki 53 pasangan metode dan rute di [routes/api.php](routes/api.php). Untuk mencoba API lokal, tambahkan rute ke `http://127.0.0.1:8000`. Misalnya, setelah mengisi data simulasi, buka [detail SIM-LAB-01](http://127.0.0.1:8000/api/public/rooms/SIM-LAB-01) untuk mencoba `GET /api/public/rooms/{roomCode}`.

Ganti parameter dalam kurung kurawal dengan kode atau ID yang sesuai. Untuk rute halaman web, lihat [routes/web.php](routes/web.php).

### Autentikasi sesi dan CSRF

1. Kirim header `Accept: application/json`. Untuk isi permintaan JSON, gunakan `Content-Type: application/json`.
2. Sebelum setiap `POST`, `PATCH`, atau `DELETE`, panggil `GET /api/csrf-token`. Pertahankan cookie sesi dan kirim nilai `token` sebagai header `X-CSRF-TOKEN`.
3. Untuk login, kirim `email`, `password`, dan `role` (`ADMIN` atau `PJ`) ke `POST /api/login`. Gunakan cookie terbaru yang dikembalikan server.
4. Periksa identitas dengan `GET /api/me`. Gunakan host yang sama selama pengujian. Implementasi klien tersedia di [auth.js](public/assets/js/auth.js).

### Publik dan akses akun

| Metode | Endpoint | Fungsi |
| --- | --- | --- |
| GET | `/api/csrf-token` | Mendapatkan token CSRF untuk sesi saat ini. |
| POST | `/api/login` | Memulai sesi sesuai peran. |
| POST | `/api/forgot-password` | Meminta tautan pemulihan akun. |
| POST | `/api/reset-password` | Mengatur ulang kata sandi dengan token pemulihan. |
| GET | `/api/public/rooms` | Menampilkan daftar ruang. |
| GET | `/api/public/rooms/{roomCode}` | Menampilkan detail satu ruang. |
| GET | `/api/public/occurrences` | Menampilkan jadwal pertemuan publik. |
| GET | `/api/public/occurrences/{occurrence}` | Menampilkan detail satu pertemuan. |

### Admin dan PJ

| Metode | Endpoint | Fungsi |
| --- | --- | --- |
| GET | `/api/me` | Memeriksa identitas sesi. |
| GET | `/api/dashboard` | Menampilkan ringkasan sesuai peran. |
| GET | `/api/occurrences` | Menampilkan pertemuan sesuai hak akses. |
| GET | `/api/booking-requests` | Menampilkan daftar pengajuan sesuai peran. |
| GET | `/api/booking-requests/{booking}` | Membuka detail pengajuan. |
| POST | `/api/change-password` | Mengubah kata sandi dan mengakhiri sesi. |
| POST | `/api/logout` | Mengakhiri sesi. |

### Khusus PJ

| Metode | Endpoint | Fungsi |
| --- | --- | --- |
| GET | `/api/my-assignments` | Melihat penugasan mata kuliah. |
| PATCH | `/api/occurrences/{occurrence}/confirm` | Mengonfirmasi penggunaan ruang. |
| PATCH | `/api/occurrences/{occurrence}/release` | Melepas pertemuan. |
| POST | `/api/booking-requests` | Mengajukan peminjaman. |
| PATCH | `/api/booking-requests/{booking}/cancel` | Membatalkan pengajuan sendiri yang masih menunggu. |

### Data master khusus Admin

| Metode | Endpoint | Fungsi |
| --- | --- | --- |
| GET | `/api/users` | Melihat daftar akun. |
| POST | `/api/users` | Menambah akun. |
| GET | `/api/users/{userId}` | Melihat detail akun. |
| PATCH | `/api/users/{userId}` | Mengubah akun. |
| DELETE | `/api/users/{userId}` | Menghapus akun. |
| GET | `/api/subjects` | Melihat daftar mata kuliah. |
| POST | `/api/subjects` | Menambah mata kuliah. |
| GET | `/api/subjects/{subjectCode}` | Melihat detail mata kuliah. |
| PATCH | `/api/subjects/{subjectCode}` | Mengubah mata kuliah. |
| DELETE | `/api/subjects/{subjectCode}` | Menghapus mata kuliah. |
| GET | `/api/lecturers` | Melihat daftar dosen. |
| POST | `/api/lecturers` | Menambah dosen. |
| GET | `/api/lecturers/{lecturerCode}` | Melihat detail dosen. |
| PATCH | `/api/lecturers/{lecturerCode}` | Mengubah dosen. |
| DELETE | `/api/lecturers/{lecturerCode}` | Menghapus dosen. |
| GET | `/api/rooms` | Melihat daftar ruang. |
| POST | `/api/rooms` | Menambah ruang. |
| GET | `/api/rooms/{roomCode}` | Melihat detail ruang. |
| PATCH | `/api/rooms/{roomCode}` | Mengubah ruang. |
| DELETE | `/api/rooms/{roomCode}` | Menghapus ruang. |
| GET | `/api/pjs` | Melihat daftar penugasan PJ. |
| POST | `/api/pjs` | Menambah penugasan PJ. |
| GET | `/api/pjs/{pjCode}` | Melihat detail penugasan PJ. |
| PATCH | `/api/pjs/{pjCode}` | Mengubah penugasan PJ. |
| DELETE | `/api/pjs/{pjCode}` | Menghapus penugasan PJ. |

### Jadwal, keputusan peminjaman, dan audit khusus Admin

| Metode | Endpoint | Fungsi |
| --- | --- | --- |
| GET | `/api/academic-schedules` | Menampilkan jadwal mingguan. |
| POST | `/api/academic-schedules` | Membuat jadwal beserta pertemuannya. |
| GET | `/api/academic-schedules/{schedule}/cancellation` | Memeriksa dampak pembatalan jadwal. |
| PATCH | `/api/academic-schedules/{schedule}/cancel` | Membatalkan jadwal. |
| GET | `/api/calendar` | Memeriksa kalender dan konflik harian. |
| GET | `/api/audit-logs` | Membaca riwayat aktivitas. |
| PATCH | `/api/booking-requests/{booking}/approve` | Menyetujui pengajuan. |
| PATCH | `/api/booking-requests/{booking}/reject` | Menolak pengajuan. |

## Memeriksa rute dan menjalankan tes

```powershell
php artisan route:list --path=api
php artisan config:clear
php artisan test
```

Tes Laravel menggunakan SQLite di memori sesuai pengaturan [phpunit.xml](phpunit.xml). Untuk pengujian peramban dan konkurensi, siapkan basis data uji terpisah. Lihat [catatan teknis](docs/FINAL.md) dan [skrip pengujian peramban](tests/browser).
