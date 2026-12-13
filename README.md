<p align="center">
  <img src="public/logo.png" alt="Logo KuyFokus" width="120">
</p>

<h1 align="center">KuyFokus</h1>

<p align="center">
  Aplikasi web manajemen tugas, waktu luang, penjadwalan belajar otomatis, dan Pomodoro Timer untuk mahasiswa.<br>
  Proyek Akhir UAS Perancangan &amp; Pemrograman Web — Kelompok 4, Ilmu Komputer FMIPA Universitas Negeri Jakarta
</p>

---

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

1. [Deskripsi Aplikasi](#1-deskripsi-aplikasi)
2. [Teknologi dan Arsitektur](#2-teknologi-dan-arsitektur)
3. [Pembagian Peran Tim](#3-pembagian-peran-tim)
4. [Cara Instalasi Lokal](#4-cara-instalasi-lokal)
5. [Daftar Endpoint API](#5-daftar-endpoint-api)
6. [Aturan Bisnis Utama](#6-aturan-bisnis-utama)
7. [Struktur Folder](#7-struktur-folder)
8. [Dokumentasi Lain](#8-dokumentasi-lain)

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## 1. Deskripsi Aplikasi

Mahasiswa sering menghadapi banyak tugas dengan deadline yang berdekatan, sementara waktu luangnya terpotong jadwal kuliah dan kegiatan lain. **KuyFokus** membantu mahasiswa menjawab tiga pertanyaan: *tugas mana yang harus dikerjakan dulu*, *kapan mengerjakannya*, dan *bagaimana tetap fokus saat mengerjakannya*.

Fitur utama:

| Fitur | Penjelasan |
|---|---|
| **Autentikasi** | Daftar akun, login (dengan opsi *remember me*), dan logout. Setiap pengguna hanya dapat melihat dan mengubah datanya sendiri. |
| **Manajemen tugas** | Tambah, lihat, ubah, tandai selesai, dan hapus tugas. Setiap tugas punya judul, mata kuliah, deadline, estimasi menit, jenis pengerjaan (Sprint/Flexible), dan catatan. |
| **Prioritas otomatis** | Prioritas Tinggi/Sedang/Rendah dihitung sistem dari sisa hari menuju deadline dan rasio beban terhadap waktu luang. Pengguna tidak mengisi prioritas secara manual. |
| **Filter dan pencarian** | Filter berdasarkan status, mata kuliah, jenis pengerjaan, prioritas, rentang deadline, kata kunci, dan pengurutan. |
| **Waktu luang** | Pola waktu luang mingguan (per hari) dan pengecualian pada tanggal tertentu (misalnya libur atau ada acara). |
| **Jadwal otomatis** | Sistem menyusun blok jadwal belajar dari tugas dan waktu luang. Jadwal disusun ulang otomatis setiap kali tugas atau waktu luang berubah. Tugas yang tidak muat sebelum deadline ditandai **Berisiko**. |
| **Pomodoro Timer** | Rekomendasi metode Pomodoro sesuai kondisi tugas, timer fokus dan istirahat, mini timer, mode mengambang (*Picture-in-Picture*), serta riwayat sesi fokus. Menit fokus yang selesai mengurangi sisa estimasi tugas. |
| **Dashboard** | Ringkasan jumlah tugas (total, aktif, selesai, berisiko), daftar tugas aktif dan berisiko, jadwal terdekat dan mendatang, serta statistik menit fokus. |

Aplikasi hanya memiliki satu peran pengguna, yaitu **Mahasiswa**.

---

## 2. Teknologi dan Arsitektur

| Bagian | Teknologi |
|---|---|
| Back-end | PHP 8.3+ dan Laravel 13 |
| Basis data | MySQL / MariaDB (XAMPP) |
| Tampilan | Blade templating, CSS buatan sendiri di `public/css/app.css` |
| Interaksi halaman | JavaScript murni (`fetch`, `localStorage`, Document Picture-in-Picture API) |
| Autentikasi | Session Laravel (cookie) dengan proteksi CSRF |
| Pengujian | PHPUnit dan Postman |

Aplikasi memakai pola **MVC dengan lapisan Service**:

```
Browser / Postman
      │  request HTTP (cookie session + token CSRF)
      ▼
routes/web.php  ──►  Controller  ──►  Service  ──►  Model (Eloquent)  ──►  MySQL
                     (validasi &      (logika        (relasi &
                      format JSON)     bisnis)         akses data)
      ▲
      └── View Blade (halaman) atau respons JSON (data)
```

- **Controller** (`app/Http/Controllers`) menerima request, memvalidasi input, lalu mengembalikan halaman Blade atau JSON.
- **Service** (`app/Services`) berisi logika bisnis: penilaian prioritas, penyusunan jadwal, rekomendasi Pomodoro, dan lainnya. Karena logika ada di Service, Controller web dan Controller REST API bisa memakai kode yang sama.
- **Model** (`app/Models`) memetakan enam tabel utama: `users`, `tasks`, `availability_weekly`, `availability_exceptions`, `schedule_blocks`, dan `focus_sessions`.

---

## 3. Pembagian Peran Tim

| Nama | NIM | Peran | Branch | Tanggung Jawab Utama |
|---|---|---|---|---|
| John Calvin Nehemia Tambunan | 1313625033 | Koordinator / Project Integrator | `dev`, `main` | Membuat repositori dan branch, memimpin penyusunan blueprint (ERD, flowchart, kontrak API), review dan merge pull request, uji alur end-to-end, final merge ke `main`. |
| Fathi Fawwaz Amanullah | 1313625036 | Database & Data Integration | `feat/database` | Merancang ERD, membuat migration enam tabel, Model Eloquent beserta relasi, `$fillable`, `$casts`, dan `DatabaseSeeder` untuk data demo. |
| Nabil Ramadhan Pradhita | 1313625032 | Back-end / Controller Developer | `feat/backend` | Autentikasi dan middleware, CRUD dan filter tugas, waktu luang, algoritma prioritas, penjadwalan Sprint/Flexible, deteksi tugas berisiko, Dashboard, routing, dan validasi server. |
| Hidayatullah | 1313625001 | REST API Developer | `feat/api` | Kontrak API JSON (`docs/api-contract.md`), endpoint tugas, jadwal, dan sesi fokus, serta Postman Collection skenario sukses dan gagal. |
| Reynaldo Yusellino | 1313625004 | Front-end Developer | `feat/frontend` | Layout dan sidebar, halaman login/daftar, landing page, dashboard, tugas, waktu luang, jadwal, dan sesi Pomodoro (timer JavaScript, `fetch`, mini timer, mode mengambang). |
| Justin Melvino | 1313625030 | QA Engineer & Dokumentasi | `docs/qa` | Flowchart user flow, test case, lingkungan uji `kuyfokus_qa`, skrip uji PHPUnit, verifikasi API, bug tracking dan uji regresi, dokumentasi debugging, README, dan laporan. |

Alur kerja Git: setiap anggota bekerja di branch fiturnya masing-masing, lalu digabungkan ke `dev` melalui pull request. Setelah lolos uji integrasi, `dev` digabungkan ke `main`.

---

## 4. Cara Instalasi Lokal

### 4.1 Prasyarat

- PHP **8.3** atau lebih baru (XAMPP terbaru sudah menyertakan PHP 8.4)
- [Composer](https://getcomposer.org/)
- MySQL / MariaDB (misalnya dari XAMPP)
- Git
- Browser modern. Mode mengambang Pomodoro membutuhkan browser berbasis Chromium seperti Chrome atau Edge.

Node.js **tidak wajib**. Tampilan memakai CSS biasa di `public/css/app.css`, sehingga tidak perlu menjalankan `npm run build`.

### 4.2 Langkah Instalasi

**1. Clone repositori**

```bash
git clone https://github.com/cal2828/kuyfokus.git
cd kuyfokus
```

**2. Pasang dependensi PHP**

```bash
composer require laravel/boost --dev

php artisan boost:install
```

**3. Salin file konfigurasi**

```powershell
# Windows PowerShell
Copy-Item .env.example .env
```

```bash
# Linux / macOS / Git Bash
cp .env.example .env
```

**4. Buat database dan atur koneksi**

Jalankan Apache dan MySQL dari XAMPP Control Panel. Buka `http://localhost/phpmyadmin`, lalu buat database baru bernama `kuyfokus` (collation `utf8mb4_unicode_ci`). Setelah itu ubah bagian database di `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kuyfokus
DB_USERNAME=root
DB_PASSWORD=
```

> Bawaan `.env.example` adalah `DB_CONNECTION=sqlite`. Pastikan nilainya diganti menjadi `mysql` dan baris `DB_*` di atas tidak diawali tanda `#`.

**5. Buat application key**

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

**6. Buat tabel dan isi data demo**

```bash
php artisan migrate --seed
```

Perintah ini membuat semua tabel, termasuk tabel `sessions` yang dipakai untuk login, lalu mengisi akun demo, pola waktu luang, dan empat contoh tugas.

**7. Jalankan server**

```bash
php artisan serve
```

Buka **http://localhost:8000** di browser.

### 4.3 Akun Demo

Akun berikut dibuat oleh `database/seeders/DatabaseSeeder.php` dan hanya untuk uji coba lokal:

| Email | Password |
|---|---|
| `mahasiswa@example.com` | `password123` |

Kamu juga bisa membuat akun baru lewat halaman **Daftar** (`/register`).

### 4.4 Perintah yang Sering Dipakai

| Perintah | Kegunaan |
|---|---|
| `php artisan route:list` | Melihat semua route yang aktif |
| `php artisan optimize:clear` | Membersihkan cache konfigurasi dan route setelah mengubah `.env` |
| `php artisan migrate:status` | Memeriksa migration yang sudah dijalankan |
| `php artisan migrate:fresh --seed` | Menghapus **semua** tabel lalu membuat ulang beserta data demo. Jangan dijalankan pada database yang berisi data penting. |
| `php artisan test` | Menjalankan pengujian PHPUnit |

### 4.5 Masalah yang Sering Terjadi

| Gejala | Penyebab dan solusi |
|---|---|
| `No application encryption key has been specified` | Jalankan `php artisan key:generate`. |
| `SQLSTATE[HY000] [2002]` atau `Connection refused` | MySQL di XAMPP belum dijalankan, atau `DB_*` di `.env` salah. |
| `Base table or view not found: sessions` | Migration belum dijalankan. Jalankan `php artisan migrate`. |
| Error **419 Page Expired** saat mengirim form atau request | Token CSRF tidak ikut terkirim atau session kedaluwarsa. Muat ulang halaman, atau lihat [5.1](#51-aturan-umum). |
| Perubahan `.env` tidak terbaca | Jalankan `php artisan optimize:clear`. |

---

## 5. Daftar Endpoint API

### 5.1 Aturan Umum

Semua endpoint aplikasi didaftarkan di **`routes/web.php`**. Endpoint data mengembalikan JSON dan dipanggil oleh halaman Blade melalui `fetch()`. Endpoint ini juga bisa diuji dengan Postman.

- **Autentikasi.** Endpoint bertanda 🔒 berada di middleware `auth` dan memakai *session cookie* Laravel, bukan token. Login dulu, lalu pakai cookie session yang sama untuk request berikutnya.
- **CSRF.** Request `POST`, `PATCH`, dan `DELETE` wajib menyertakan token CSRF, baik lewat header `X-CSRF-TOKEN` (diambil dari `<meta name="csrf-token">`) maupun lewat field `_token`. Tanpa token, server membalas **419**.
- **Header yang disarankan:** `Accept: application/json` dan `Content-Type: application/json`.
- **Kepemilikan data.** Semua query dibatasi `user_id` pengguna yang sedang login. Mengakses ID milik pengguna lain menghasilkan **404**.
- **Penamaan.** Parameter memakai nama bahasa Inggris (`title`, `course_name`, …). Beberapa nama lama berbahasa Indonesia masih diterima, misalnya `judul`, `mata_kuliah`, `estimasi_menit`, `jenis_pekerjaan`, `catatan`, `tugas_id`, dan `jadwal_id`.

**Format respons JSON**

```json
{
  "success": true,
  "message": "Tugas berhasil ditambahkan",
  "data": { "...": "..." }
}
```

| Kode | Arti |
|---|---|
| `200 OK` | Request berhasil |
| `201 Created` | Data baru berhasil dibuat |
| `302 Found` | Redirect (form login, register, logout, atau halaman yang butuh login) |
| `401 Unauthorized` | Belum login |
| `404 Not Found` | Data tidak ditemukan atau bukan milik pengguna |
| `419 Page Expired` | Token CSRF tidak valid atau tidak dikirim |
| `422 Unprocessable Content` | Validasi gagal. Detail kesalahan ada di field `errors`. |

### 5.2 Halaman (Blade)

| Method | URL | Akses | Keterangan |
|---|---|---|---|
| GET | `/` | Tamu | Landing page |
| GET | `/login` | Tamu | Halaman login |
| GET | `/register` | Tamu | Halaman daftar |
| GET | `/dashboard` | 🔒 | Dashboard. Menerima parameter filter yang sama dengan `/tasks/filter`. |
| GET | `/tasks/page` | 🔒 | Halaman daftar tugas |
| GET | `/availability/page` | 🔒 | Halaman waktu luang |
| GET | `/schedule/page` | 🔒 | Halaman jadwal otomatis |
| GET | `/focus-sessions/page` | 🔒 | Halaman sesi Pomodoro |

### 5.3 Autentikasi

| Method | URL | Akses | Body | Respons |
|---|---|---|---|---|
| POST | `/register` | Tamu | `nama`, `email`, `password`, `password_confirmation` | Redirect ke `/login` |
| POST | `/login` | Tamu | `email`, `password`, `remember` (opsional, boolean) | Redirect ke `/dashboard`. Jika gagal, kembali ke halaman login dengan pesan error. |
| POST | `/logout` | 🔒 | – | Redirect ke `/login` |

### 5.4 Tugas

| Method | URL | Keterangan | Body / Query |
|---|---|---|---|
| GET | `/tasks` | Daftar semua tugas milik pengguna | – |
| GET | `/tasks/filter` | Filter, cari, dan urutkan tugas | Query: lihat tabel filter di bawah |
| POST | `/tasks` | Tambah tugas (**201**). Jadwal disusun ulang otomatis. | `title`*, `course_name`*, `deadline`*, `estimated_minutes`*, `work_type`*, `notes` |
| GET | `/tasks/{id}` | Detail satu tugas | – |
| PATCH | `/tasks/{id}` | Ubah sebagian atau seluruh data tugas | Field yang sama dengan POST, minimal satu |
| PATCH | `/tasks/{id}/complete` | Tandai tugas selesai | – |
| DELETE | `/tasks/{id}` | Hapus tugas | – |

Semua endpoint di tabel ini memerlukan login 🔒. Tanda `*` berarti wajib diisi.

Aturan input tugas:

- `title`: teks, maksimal 255 karakter.
- `course_name`: teks, maksimal 100 karakter.
- `deadline`: tanggal dan waktu yang valid, misalnya `2026-12-20 23:59`.
- `estimated_minutes`: bilangan bulat, minimal 1.
- `work_type`: `Sprint` (dikerjakan sekali duduk) atau `Flexible` (boleh dicicil).
- `notes`: opsional, maksimal 2.000 karakter.
- `priority` dan `status` **tidak** dikirim oleh klien. Keduanya dihitung oleh server.

Contoh body `POST /tasks`:

```json
{
  "title": "Laporan Praktikum Basis Data",
  "course_name": "Basis Data",
  "deadline": "2026-12-20 23:59",
  "estimated_minutes": 120,
  "work_type": "Flexible",
  "notes": "Bab 3 dan 4"
}
```

**Parameter filter** (`GET /tasks/filter` dan `GET /dashboard`):

| Parameter | Alias | Keterangan |
|---|---|---|
| `status` | – | `Belum Terjadwal`, `Terjadwal`, `Berisiko`, `Selesai`, atau `Terlewat` |
| `course_name` | `mata_kuliah`, `kategori` | Nama mata kuliah |
| `work_type` | `jenis_pekerjaan` | `Sprint` atau `Flexible` |
| `priority` | `prioritas` | `Tinggi`, `Sedang`, atau `Rendah` |
| `search` | `q` | Kata kunci pada judul, mata kuliah, dan catatan |
| `deadline_from`, `deadline_to` | – | Rentang deadline. `deadline_to` tidak boleh lebih awal dari `deadline_from`. |
| `sort_by` | – | `deadline`, `title`, `course_name`, `estimated_minutes`, `remaining_minutes`, `created_at`, atau `priority` |
| `sort_direction` | – | `asc` atau `desc` |

Contoh: `GET /tasks/filter?priority=Tinggi&sort_by=deadline&sort_direction=asc`

### 5.5 Waktu Luang

| Method | URL | Keterangan | Body |
|---|---|---|---|
| GET | `/availability` | Ambil pola mingguan (`data.weekly`) dan pengecualian (`data.exceptions`) | – |
| POST | `/availability/weekly` | Tambah pola waktu luang mingguan (**201**) | `day_of_week`*, `start_time`*, `end_time`* |
| PATCH | `/availability/weekly/{id}` | Ubah pola mingguan | `day_of_week`*, `start_time`*, `end_time`* |
| DELETE | `/availability/weekly/{id}` | Hapus pola mingguan | – |
| POST | `/availability/exceptions` | Tambah pengecualian tanggal (**201**) | `exception_date`*, `is_available`*, `start_time`, `end_time`, `reason` |
| PATCH | `/availability/exceptions/{id}` | Ubah pengecualian | Sama dengan POST |
| DELETE | `/availability/exceptions/{id}` | Hapus pengecualian | – |

Semua endpoint di tabel ini memerlukan login 🔒.

Aturan input waktu luang:

- `day_of_week` memakai **nama hari**: `Senin`, `Selasa`, `Rabu`, `Kamis`, `Jumat`, `Sabtu`, atau `Minggu`. Angka tidak diterima.
- `start_time` dan `end_time` memakai format `HH:MM` (24 jam), dan `end_time` harus setelah `start_time`.
- Pola pada hari yang sama tidak boleh bertabrakan.
- `exception_date` tidak boleh sebelum hari ini. Satu tanggal hanya boleh punya satu pengecualian.
- `is_available`: `false` berarti seharian tidak bisa belajar. `true` berarti hanya bisa pada jam tertentu, sehingga `start_time` dan `end_time` wajib diisi.

Setiap perubahan waktu luang memicu penyusunan ulang jadwal. Hasilnya dikembalikan di field `schedule`.

### 5.6 Jadwal

| Method | URL | Keterangan |
|---|---|---|
| GET | `/schedule` | Ambil semua blok jadwal milik pengguna |
| POST | `/schedule/rebuild` | Susun ulang jadwal secara manual. Respons berisi `message`, `blocks_created`, `tasks`, dan `data`. |

Kedua endpoint memerlukan login 🔒 dan tidak memakai body.

### 5.7 Sesi Fokus (Pomodoro)

| Method | URL | Keterangan | Body / Query |
|---|---|---|---|
| GET | `/focus-sessions/recommendations` | Rekomendasi metode Pomodoro per tugas | Query opsional: `task_ids[]` (ID unik) |
| GET | `/focus-sessions` | Riwayat sesi fokus | – |
| POST | `/focus-sessions` | Mulai sesi fokus (**201**) | `task_id`*, `schedule_block_id`*, `method`* |
| PATCH | `/focus-sessions/{id}/complete` | Selesaikan sesi. Menit fokus mengurangi sisa estimasi tugas. | – |
| PATCH | `/focus-sessions/{id}/cancel` | Batalkan sesi | – |
| DELETE | `/focus-sessions/{id}` | Hapus riwayat sesi | – |

Semua endpoint di tabel ini memerlukan login 🔒.

- `method` harus salah satu dari `Micro`, `Klasik`, `Akademik`, `JamEfektif`, `DeskTime`, atau `DeepWork`, dan termasuk metode yang direkomendasikan untuk tugas tersebut.
- Sesi hanya bisa dimulai saat blok jadwal (`schedule_block_id`) sedang berlangsung.

### 5.8 Menguji dengan Postman

1. Kirim `GET http://localhost:8000/login`, lalu salin nilai input tersembunyi `_token` dari HTML respons.
2. Kirim `POST /login` dengan body `email`, `password`, dan `_token`. Postman otomatis menyimpan cookie session.
3. Untuk request berikutnya, tambahkan header `Accept: application/json` dan `X-CSRF-TOKEN: <token>`. Token bisa berubah setelah login. Jika muncul error 419, ambil token baru dari `<meta name="csrf-token">` di halaman yang sudah login, misalnya `GET /tasks/page`.
4. Jangan mencampur cookie dua akun berbeda dalam satu environment Postman.

### 5.9 Catatan REST API Terpisah

Branch `feat/api` berisi prototipe REST API murni di `routes/api.php` (prefix `/api`) melalui `App\Http\Controllers\Api\TaskApiController`:

| Method | URL |
|---|---|
| GET | `/api/tasks` |
| POST | `/api/tasks` |
| PATCH | `/api/tasks/{id}` |
| DELETE | `/api/tasks/{id}` |

Endpoint `/api/*` ini **belum digabungkan** ke branch utama. Aplikasi saat ini memakai endpoint di `routes/web.php` seperti yang dijelaskan di atas. Rancangan kontrak API lengkap ada di [`docs/api-contract.md`](docs/api-contract.md).

---

## 6. Aturan Bisnis Utama

**Prioritas tugas**, dihitung ulang setiap kali data berubah:

| Prioritas | Kondisi |
|---|---|
| Tinggi | Sisa waktu ≤ 2 hari **atau** rasio beban ≥ 75% |
| Sedang | Sisa waktu ≤ 7 hari **atau** rasio beban ≥ 40% |
| Rendah | Selain kondisi di atas |

Rasio beban adalah sisa estimasi menit tugas dibandingkan dengan total waktu luang hingga deadline.

**Penjadwalan otomatis:**

- Tugas diurutkan berdasarkan prioritas dan deadline, lalu ditempatkan pada slot waktu luang (pola mingguan dikurangi pengecualian).
- Tugas **Sprint** ditempatkan dalam satu blok utuh. Tugas **Flexible** dipecah menjadi blok 25 menit dengan jeda 5 menit.
- Blok yang sedang **Berjalan** atau sudah **Selesai** dikunci dan tidak diubah saat penyusunan ulang.
- Tugas yang tidak muat sebelum deadline berstatus **Berisiko**. Tugas yang melewati deadline berstatus **Terlewat**.

**Status:**

| Objek | Nilai status |
|---|---|
| Tugas | `Belum Terjadwal`, `Terjadwal`, `Berisiko`, `Selesai`, `Terlewat` |
| Blok jadwal | `Terjadwal`, `Berjalan`, `Selesai`, `Terlewat` |
| Sesi fokus | `SedangBerlangsung`, `Selesai`, `Batal` |

**Metode Pomodoro:**

| Metode | Durasi fokus |
|---|---|
| Micro | 15 menit |
| Klasik | 25 menit |
| Akademik | 45 menit |
| JamEfektif | 50 menit |
| DeskTime | 52 menit |
| DeepWork | 90 menit |

Metode direkomendasikan berdasarkan prioritas, sisa hari, sisa estimasi, dan jenis pengerjaan tugas.

---

## 7. Struktur Folder

```
kuyfokus/
├── app/
│   ├── Http/
│   │   ├── Controllers/     # Autentikasi, Pendaftaran, Dashboard, Tugas, FilterTugas,
│   │   │                    # Ketersediaan, Jadwal, SesiPomodoro
│   │   └── Requests/        # FilterTugasRequest
│   ├── Models/              # User, Task, AvailabilityWeekly, AvailabilityException,
│   │                        # ScheduleBlock, FocusSession
│   └── Services/            # Logika bisnis (penilaian, penjadwalan, Pomodoro, dll.)
├── database/
│   ├── migrations/          # Skema tabel
│   └── seeders/             # DatabaseSeeder (akun & data demo)
├── docs/
│   ├── api-contract.md      # Kontrak API JSON
│   └── panduan-backend.md   # Panduan teknis backend, QA, & integrasi
├── public/
│   ├── css/app.css          # Stylesheet aplikasi
│   └── logo.png
├── resources/views/         # Blade: auth, dashboard, tasks, availability,
│                            # schedule, focus, layouts, welcome
├── routes/web.php           # Semua route halaman & endpoint JSON
└── tests/                   # PHPUnit
```

---

## 8. Dokumentasi Lain

- [`docs/panduan-backend.md`](docs/panduan-backend.md): panduan teknis backend yang lebih rinci, meliputi peta Controller–Service, panduan QA, dan pemetaan integrasi frontend–backend.

---

<p align="center">Kelompok 4 · Perancangan &amp; Pemrograman Web · Universitas Negeri Jakarta · 2026</p>
