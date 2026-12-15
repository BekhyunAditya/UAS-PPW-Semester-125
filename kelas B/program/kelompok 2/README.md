# Website BEMP

**Sistem Informasi BEMP (Portal Publik, Open Recruitment, dan Operasional Internal)**

Proyek UAS Perancangan dan Pemrograman Web, Program Studi Ilmu Komputer, Universitas Negeri Jakarta. Kelompok 2.

## Deskripsi

Aplikasi web untuk BEMP yang menyatukan informasi kegiatan untuk publik, open recruitment kabinet, kegiatan internal anggota (rapat, absensi, struktur organisasi, pengumuman, kas, dan danus), serta pemesanan menu dana usaha (danus). Aplikasi ini dibuat agar informasi dan pencatatan yang sebelumnya tersebar di media sosial, Google Form, Excel, dan kertas dapat dikelola di satu tempat, dengan hak akses yang dibedakan sesuai peran pengguna.

## Fitur Utama

| Area | Fitur |
|------|-------|
| **Publik** | Beranda, Tentang BEMP (profil dari database), Program Kerja, Pengumuman (list + detail), Open Recruitment (landing + formulir pendaftaran dengan upload CV/KRS), Danus (katalog, keranjang, checkout, konfirmasi), Kritik & Saran |
| **Dashboard Staf** | Beranda (kalender rapat, kegiatan hari ini, kartu ringkasan), Jadwal & absensi mandiri pakai kode, Daftar Anggota, Profil Saya, Pengumuman (baca), Laporan Keuangan |
| **Sekretaris** | Kelola Anggota (+ tambah anggota), Kelola Rapat, Sesi & Rekap Absensi (buka/tutup sesi berkode, rekap, tandai manual), Kelola Struktur Organisasi, Kelola Pengumuman |
| **Admin** | Kelola Akun Pengguna, Open Recruitment (periode + seleksi pendaftar + buat akun staf dari pendaftar LOLOS), Pengumuman, Profil BEMP, Program Kerja, Lihat Kritik & Saran |
| **Bendahara** | Catatan Kas, Kategori Kas, Produk Danus, Pesanan Danus, Verifikasi Pembayaran |
| **Auth** | Login NIM + password, 4 role (Admin/Sekretaris/Bendahara/Staf), akun nonaktif ditolak, wajib ganti password saat login pertama untuk akun baru |

Setiap halaman dashboard dilindungi middleware server (login + role + akun aktif + sudah ganti password), dan seluruh data berasal dari REST API internal aplikasi.

## Anggota dan Peran

| Nama | Peran |
|------|-------|
| Ragil Rafsanjani | Koordinator, Back-end, QA/Dokumentasi |
| Robin Maindra | Back-end, Database, REST API |
| Ibrahim | Database |
| Berryl Happiness | UI/UX, QA/Dokumentasi |
| Muhammad Rizky Aditya | UI/UX, Front-end, Database |
| Naufal Siddiq Aprianto | UI/UX, Front-end |
| Yoseph Felix Simanullang | Front-end |

## Teknologi

- Laravel 13 (PHP 8.3 atau lebih baru), dengan Blade sebagai View
- HTML, CSS, dan JavaScript native
- MySQL
- REST API (JSON), diuji dengan Postman

## Kebutuhan Perangkat Lunak

Pastikan semuanya sudah terpasang sebelum memulai:

| Perangkat | Versi | Cek dengan |
|-----------|-------|------------|
| PHP | 8.3 atau lebih baru | `php -v` |
| Composer | 2.x | `composer -V` |
| Git | terbaru | `git --version` |
| MySQL / MariaDB | terbaru | |
| Postman | terbaru | untuk menguji API |

Node.js **tidak diperlukan**, karena CSS dan JavaScript ditulis native di folder `public/`.

## Instalasi dari Repositori

Lakukan sekali di komputer masing-masing. Perintah di bawah ditulis untuk terminal (PowerShell, Command Prompt, atau Terminal).

### 1. Clone repositori

> **Penting (Windows):** clone ke folder biasa seperti `C:\`, **bukan** ke folder yang disinkronkan OneDrive, Google Drive, atau Dropbox. Folder tersinkron membuat Laravel gagal menulis cache (error `bootstrap/cache directory must be present and writable`).

```bash
git clone https://github.com/robeann/UASPPW-Kelompok2.git
cd UASPPW-Kelompok2
```

### 2. Pasang dependensi

```bash
composer install
```

### 3. Siapkan file environment

```bash
# Mac / Linux
cp .env.example .env

# Windows (Command Prompt)
copy .env.example .env
```

Pada PowerShell, `copy` juga dapat dipakai.

### 4. Buat application key

```bash
php artisan key:generate
```

### 5. Nyalakan MySQL dan cek pengaturan database

Nyalakan MySQL (lewat XAMPP/Laragon atau service MySQL). Pengaturan database sudah terisi dari `.env.example` dan hasil salinannya di `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=webbemp
DB_USERNAME=root
DB_PASSWORD=
```

Jika username atau password MySQL di komputermu berbeda, ubah `DB_USERNAME` dan `DB_PASSWORD` di file `.env` milikmu saja.

> **Penting:** file `.env` bersifat pribadi dan **tidak boleh di-commit**. Jangan memasukkan password atau data pribadi ke dalam source code.
>
> Variabel `STAFF_TEMP_PASSWORD` di `.env.example` adalah password awal seragam untuk akun staf baru hasil open recruitment / form tambah anggota sekretaris. Ubah nilainya hanya di `.env` lokal bila perlu.

### 6. Buat database, jalankan migrasi, dan isi data demo

Untuk instalasi baru, satu perintah menjalankan migrasi sekaligus seeding:

```bash
php artisan migrate:fresh --seed
```

Jika muncul pertanyaan bahwa database `webbemp` belum ada dan ditanya apakah ingin dibuat, jawab **yes**. Jika gagal atau pertanyaan tidak muncul, buat database kosong bernama `webbemp` lewat phpMyAdmin, lalu jalankan perintah di atas lagi.

> **Peringatan:** `migrate:fresh` menghapus **seluruh** tabel dan isinya lalu mengisi ulang dari nol. Gunakan hanya untuk instalasi baru atau saat ingin mereset database demo. Seeder **tidak idempoten** — jangan menjalankan `php artisan db:seed` berulang-ulang pada database yang sudah terisi (data akan dobel / gagal karena kode unik). Untuk update berjalan cukup `php artisan migrate` (lihat bagian di bawah).

Seeder yang dijalankan `DatabaseSeeder` (berurutan mengikuti foreign key):

| Seeder | Isi demo |
|--------|----------|
| `DivisiSeeder` | 5 divisi aktif |
| `UserSeeder` | 13 akun demo semua role (lihat tabel Akun Demo) |
| `OprecSeeder` | 2 periode open recruitment + pendaftar contoh |
| `RapatSeeder` | Rapat demo + baris absensi (salah satu sesi sedang berlangsung, kode demonya `123456`) |
| `KontenSeeder` | Pengumuman, program kerja, profil BEMP, kritik & saran |
| `StrukturSeeder` | 4 pengurus inti struktur organisasi |
| `DanusSeeder` | Event danus, 8 menu berfoto, pesanan contoh (foto disalin dari `public/frontend/assets/`) |
| `KasSeeder` | Kategori kas + transaksi demo |

### 7. Hubungkan folder storage (untuk gambar hasil upload)

Pengumuman, program kerja, profil BEMP, struktur, dan menu danus menyimpan gambar hasil upload di `storage/app/public/` yang disajikan lewat `/storage/...`:

```bash
php artisan storage:link
```

Jalankan sekali saat instalasi baru. Tanpa langkah ini gambar upload akan rusak (404) meskipun upload-nya berhasil.

### 8. Jalankan aplikasi

```bash
php artisan serve
```

> **Penting — gunakan port 8000 seperti di atas.** Login aplikasi memakai sesi cookie Sanctum (stateful) yang hanya aktif untuk domain/port bawaan (`localhost:8000` / `127.0.0.1:8000`). Menjalankan server di port lain membuat login gagal dengan error 500, bukan karena datanya salah.

Buka `http://localhost:8000` di browser. Jika halaman aplikasi tampil, instalasi berhasil. Hentikan server dengan `Ctrl + C`.

## Akun Demo

Login memakai **NIM**, bukan email. Semua akun seed di bawah memakai password **`password`** — segera ganti setelah berpraktik agar tidak bocor ke mana-mana.

| Role | NIM | Nama |
|------|-----|------|
| Admin | `9990000001` | Admin Demo |
| Sekretaris | `9990000002` | Kirana Lestari Wening |
| Bendahara | `9990000003` | Bagas Arunika |
| Staf | `9990000004` s.d. `9990000013` | Nadira Sembada, Raka Samudra, Tiara Anjani, Mira Kusuma, dkk. |

Akun staf yang dihasilkan dari pendaftar LOLOS (open recruitment) maupun dari form tambah anggota sekretaris memakai password awal seragam dari variabel `STAFF_TEMP_PASSWORD` (default `bemp-staf-2026`) dan **wajib diganti saat login pertama**.

## Menjalankan Kembali Setelah Update

Setelah `git pull` yang membawa perubahan dari anggota lain:

```bash
composer install        # jika composer.lock berubah
php artisan migrate     # jika ada migrasi baru
php artisan storage:link   # hanya bila symlink storage belum pernah dibuat
php artisan route:clear    # bila route baru belum terbaca
```

Tidak perlu menjalankan seeder lagi pada update biasa. Seeder hanya untuk instalasi baru (`migrate:fresh --seed`).

## Pengujian

### Test otomatis

```bash
# Seluruh suite (API, otorisasi web, render halaman)
php artisan test

# Satu file / satu kelompok saja, mis.:
php artisan test --filter=PengumumanTest
php artisan test --filter=WebRouteAuthorizationTest
```

Test mencakup kontrak API (status code, validasi, otorisasi role, filter visibilitas), alur kritis (rapat → absensi → rekap, open recruitment → buat akun staf, danus → catat kas), dan render seluruh halaman Blade. Interaksi JavaScript di browser (modal, widget, pengisian form dinamis) tidak tercakup otomatis — uji manual lewat browser untuk bagian itu.

### Uji API manual dengan Postman

1. Jalankan `php artisan serve` (port 8000).
2. Ambil cookie CSRF: `GET /sanctum/csrf-cookie` dengan header `Origin: http://127.0.0.1:8000`.
3. Login: `POST /api/login` dengan body `{"nim": "9990000001", "password": "password"}` dan header `X-XSRF-TOKEN` dari cookie hasil langkah 2.
4. Request sesudahnya membawa cookie sesi yang sama (Postman menyimpannya otomatis di cookie jar) dan header `X-XSRF-TOKEN` yang sama untuk method mutatif (POST/PATCH/DELETE).

Catatan: project ini tidak lagi menyimpan file collection Postman di repo. Bila tim membutuhkan collection siap pakai, buat dari daftar route (`php artisan route:list --path=api`) mengikuti alur cookie di atas. Upload gambar (pendaftaran, pengumuman, proker, struktur, bukti danus) dikirim sebagai form-data; update ber-`PATCH` yang membawa file dikirim dari browser sebagai `POST` dengan field `_method=PATCH` karena PHP hanya membaca upload pada POST.

## Catatan Lain

- Halaman `/kalender` publik sudah dihapus dari project; menu **Kalender** di navbar juga sudah tidak ada. Kalender rapat tetap tersedia setelah login (widget beranda staf dan halaman Jadwal).
- Seluruh halaman dashboard sekarang terproteksi middleware server (login + role + akun aktif + sudah ganti password). Mengakses halaman dashboard sebagai tamu akan diarahkan ke halaman login; mengakses halaman login saat sudah login akan diarahkan ke dashboard.
- File-file di folder `public/frontend/**/*.html` adalah arsip HTML asli sebelum migrasi ke Blade dan tidak lagi disajikan sebagai halaman aplikasi; jangan mengubahnya untuk keperluan fitur.
