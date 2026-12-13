<div align="center">

<img src="public/images/logo.jpeg" alt="MainYuk! Logo" width="320">

# MainYuk! — Sistem Pemesanan Lapangan Olahraga Berbasis Web

**Temukan Lapanganmu, Mainkan Gayamu**

[![Live Website](https://img.shields.io/badge/Live%20Demo-mainyuk.me-1265C0?style=for-the-badge)](https://mainyuk.me)
[![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net)
[![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com)

Proyek Akhir (UAS) Mata Kuliah **Perancangan dan Pemrograman Web**  
Program Studi Ilmu Komputer, FMIPA — **Universitas Negeri Jakarta (2026)**

</div>

---

## Tentang Proyek

**MainYuk!** adalah aplikasi web pemesanan (*booking*) lapangan olahraga untuk **Futsal, Badminton, Padel, dan Mini Soccer**. Aplikasi ini dirancang untuk menggantikan proses pemesanan manual melalui chat yang rentan membuat jadwal antar cabang olahraga tercampur dan menimbulkan *double booking*.

Melalui **MainYuk!**, pelanggan dapat melihat daftar lapangan per cabang olahraga beserta harga per jam dan jadwal yang sudah terisi secara langsung, melakukan pemesanan mandiri dengan validasi bentrok otomatis, sementara pengelola (admin) dapat meninjau serta memperbarui status pemesanan secara terstruktur.

**Akses Online:** [https://mainyuk.me](https://mainyuk.me)

---

## Fitur Utama

1. **Eksplorasi & Filter Lapangan**
   - Menampilkan daftar lapangan berdasarkan jenis olahraga (`Futsal`, `Badminton`, `Padel`, `Mini Soccer`), lengkap dengan lokasi cabang, status ketersediaan, dan harga sewa per jam.
   - Mendukung pencarian kata kunci (`?q=`) dan pembagian halaman (*pagination*).
2. **Pemesanan Lapangan & Pengecekan Bentrok Otomatis**
   - Menampilkan slot waktu yang sudah dibooking pada tanggal yang dipilih.
   - Menghitung `total_harga` otomatis berdasarkan durasi sewa (`durasi × harga_per_jam`).
   - Menolak otomatis pengajuan jadwal yang beririsan pada lapangan dan tanggal yang sama (`409 Conflict`), sambil mengabaikan booking berstatus `Dibatalkan`.
3. **Pelacakan & Manajemen Status Booking**
   - Mendukung siklus status: `Menunggu` → `Dikonfirmasi` → `Selesai` / `Dibatalkan`.
   - Halaman **Pesanan** (`/pesanan`) terhubung ke REST API untuk memfilter status dan melakukan konfirmasi/pembatalan oleh admin.
4. **CRUD Data Master & Autentikasi Pelanggan**
   - Pengelolaan data lapangan (`/lapangan`) dan data booking (`/booking`) berbasis MVC Laravel.
   - Fitur registrasi, login, dan logout pelanggan (`/register`, `/login`, `/logout`) yang terhubung ke tabel `user`.

---

## Teknologi & Arsitektur

| Lapisan | Teknologi |
| :--- | :--- |
| **Backend** | PHP `^8.2`, Laravel Framework `^12.0` |
| **Arsitektur** | MVC (`Model` – `View` – `Controller`) + Service Layer (`BookingService`) & REST API |
| **Frontend** | Blade Templates, HTML5, CSS3, JavaScript (`fetch()`) |
| **Database** | MySQL / MariaDB (`db_mainyuk` / `mainyuk`) |
| **Pengujian** | PHPUnit (`Feature` & `Unit` Test) & Postman |

---

## Struktur Direktori Proyek

```text
MainYuk---Project/
├── app/
│   ├── Http/Controllers/
│   │   ├── Api/
│   │   │   ├── BookingController.php      # REST API Booking (GET, POST, PATCH)
│   │   │   └── LapanganController.php     # REST API Lapangan (GET list + filter/search + detail)
│   │   ├── AuthController.php             # Login, register, dan logout pelanggan
│   │   ├── BookingController.php          # CRUD Web Booking
│   │   ├── LapanganController.php         # CRUD Web Lapangan
│   │   └── PageController.php             # Controller halaman utama Blade
│   ├── Models/
│   │   ├── Booking.php
│   │   ├── JenisOlahraga.php
│   │   ├── Lapangan.php
│   │   └── User.php
│   └── Services/
│       └── BookingService.php             # Logika bersama cek bentrok, hitung harga, generate ID
├── database/
│   ├── migrations/                        # Skema tabel jenis_olahraga, user, lapangan, booking
│   └── seeders/                           # Data demo (4 jenis olahraga, 8 lapangan, 2 user, 1 booking)
├── public/
│   ├── css/style.css
│   └── images/
├── resources/views/
│   ├── beranda.blade.php
│   ├── booking-berhasil.blade.php
│   ├── form-booking.blade.php
│   ├── login.blade.php
│   ├── pesanan.blade.php
│   ├── pilih-lapangan.blade.php
│   ├── partials/navbar.blade.php
│   ├── booking/                           # View CRUD /booking
│   └── lapangan/                          # View CRUD /lapangan
├── routes/
│   ├── api.php                            # 5 Endpoint REST API (/api/...)
│   └── web.php                            # Rute halaman web & resource CRUD
└── tests/Feature/
    ├── ApiBookingLapanganTest.php         # Uji endpoint REST API (200, 201, 400, 404, 409)
    └── WebPagesIntegrationTest.php        # Uji render Blade, auth, dan pencarian API
```

---

## Skema Database

Aplikasi menggunakan 4 tabel utama dengan relasi sebagai berikut:

| Tabel | Primary Key | Deskripsi & Relasi |
| :--- | :--- | :--- |
| `jenis_olahraga` | `id_jenis` (`varchar(5)`) | Master cabang olahraga (`JO001`–`JO004`). Relasi `hasMany` ke `lapangan`. |
| `user` | `id_user` (`varchar(5)`) | Data pelanggan (`U0001`, dst.) berisi nama, username, email, password (hashed), dan nomor telepon. |
| `lapangan` | `id_lapangan` (`varchar(5)`) | Daftar lapangan (`LP001`–`LP008`), `id_jenis` (FK), `harga_per_jam`, `lokasi`, dan `status`. |
| `booking` | `id_booking` (`varchar(5)`) | Transaksi booking (`BK001`, dst.), `id_user` (FK), `id_lapangan` (FK), `tanggal`, `jam_mulai`, `jam_selesai`, `total_harga`, dan `status`. |

---

## Cara Menjalankan di Lokal

### Prasyarat
- **PHP** `>= 8.2` (ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `xml`, `ctype`)
- **Composer**
- **MySQL / MariaDB** (mis. via XAMPP atau Laragon)

### Langkah Instalasi

1. **Clone repository**
   ```bash
   git clone https://github.com/Vinsz88/MainYuk---Project.git
   cd MainYuk---Project
   ```

2. **Install dependency PHP**
   ```bash
   composer install
   ```

3. **Salin dan sesuaikan konfigurasi environment**
   ```bash
   cp .env.example .env
   ```
   Buat database MySQL (misal `mainyuk` atau `db_mainyuk`), lalu ubah konfigurasi database pada `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=mainyuk
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Generate application key**
   ```bash
   php artisan key:generate
   ```

5. **Jalankan migrasi dan seeder**
   ```bash
   php artisan migrate --seed
   ```

6. **Jalankan server pengembangan**
   ```bash
   php artisan serve
   ```
   Buka aplikasi melalui browser di **`http://127.0.0.1:8000`**.

---

## Akun Demo (Seeder)

| ID | Nama | Username | Email | Password |
| :--- | :--- | :--- | :--- | :--- |
| `U0001` | Andi Pratama | `andi123` | `andi@mail.com` | `123456` |
| `U0002` | Budi Santoso | `budi123` | `budi@mail.com` | `123456` |

Data demo awal juga mencakup 4 cabang olahraga (`Futsal`, `Badminton`, `Padel`, `Mini Soccer`), 8 unit lapangan (`LP001`–`LP008`), dan 1 contoh transaksi booking (`BK001`).

---

## Dokumentasi Rute Web & REST API

### Rute Halaman Web

| Method | Path | Deskripsi |
| :--- | :--- | :--- |
| `GET` | `/` | Halaman beranda dan pilihan cabang olahraga |
| `GET` | `/pilih-lapangan` | Daftar lapangan dinamis (filter jenis, pencarian, pagination) |
| `GET` | `/form-booking` | Formulir pemesanan lapangan (`?id_lapangan=LP001`) |
| `GET` | `/booking-berhasil` | Ringkasan detail booking yang baru dibuat |
| `GET` | `/pesanan` | Daftar pesanan dan panel pembaruan status booking |
| `GET/POST` | `/login`, `/register`, `/logout` | Autentikasi akun pelanggan |
| `Resource` | `/lapangan`, `/booking` | Halaman manajemen CRUD data lapangan & booking |

### Daftar Endpoint REST API

Base URL lokal: `http://127.0.0.1:8000/api` | Live: `https://mainyuk.me/api`

| No | Method | Endpoint | Fungsi | Status Code |
| :-: | :--- | :--- | :--- | :--- |
| 1 | `GET` | `/api/lapangan` | Daftar lapangan (`?jenis=`, `?q=`, `?limit=6`, `?page=1`) | `200` |
| 2 | `GET` | `/api/lapangan/{id}` | Detail lapangan beserta jadwal terbooking (`?tanggal=YYYY-MM-DD`) | `200`, `404` |
| 3 | `GET` | `/api/booking` | Daftar booking beserta filter status (`?status=Menunggu`, `?limit=10`) | `200`, `400` |
| 4 | `POST` | `/api/booking` | Membuat booking baru + validasi input & cek bentrok jadwal | `201`, `400`, `409` |
| 5 | `PATCH` | `/api/booking/{id}` | Mengubah status booking (`Menunggu`, `Dikonfirmasi`, `Dibatalkan`, `Selesai`) | `200`, `400`, `404`, `409` |

#### Contoh Request & Response `POST /api/booking`

**Request Body (`application/json`):**
```json
{
  "id_user": "U0002",
  "id_lapangan": "LP001",
  "tanggal": "2026-11-21",
  "jam_mulai": "19:00",
  "jam_selesai": "21:00"
}
```

**Response Berhasil (`201 Created`):**
```json
{
  "success": true,
  "message": "Booking berhasil dibuat.",
  "data": {
    "id_booking": "BK002",
    "id_user": "U0002",
    "id_lapangan": "LP001",
    "tanggal": "2026-11-21T00:00:00.000000Z",
    "jam_mulai": "19:00:00",
    "jam_selesai": "21:00:00",
    "total_harga": 300000,
    "status": "Menunggu"
  }
}
```

**Response Jadwal Bentrok (`409 Conflict`):**
```json
{
  "success": false,
  "message": "Jadwal bentrok! Lapangan sudah dibooking pada tanggal dan jam tersebut."
}
```

#### Contoh Request `PATCH /api/booking/{id}`

```json
{
  "status": "Dikonfirmasi"
}
```

---

## Pengujian Otomatis

Seluruh endpoint REST API, alur autentikasi, pencarian, validasi bentrok, dan rendering view Blade diuji menggunakan PHPUnit (SQLite in-memory sesuai `phpunit.xml`):

```bash
php artisan test
```

---

## Tim Pengembang

**Dosen Pengampu:** Carli Apriansyah Hutagulung, M.Kom.  
**Mata Kuliah:** Perancangan dan Pemrograman Web — Ilmu Komputer FMIPA UNJ (2026)

| Nama | NIM | Peran |
| :--- | :--- | :--- |
| Muhammad Melvin Naufal | `1313625104` | Leader / Koordinator & Database / Backend |
| Orisa Hermalia April | `1313625095` | Front-end Developer |
| Sakinah Aliyah Rafansyah | `1313625098` | Front-end Developer |
| Athaur Rahman Saputra | `1313625079` | Database & Backend |
| Muhammad Dzamar Riyandi | `1313625082` | Database & Backend |
| Ryan Rahardjo | `1313625103` | Database & Backend |
| Fajar Prasetyo Wibowo | `1313625112` | Dokumentasi, QC & Testing |
