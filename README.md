# TripStay

Platform reservasi villa, hotel, dan tiket destinasi wisata di 38 provinsi Indonesia untuk proyek kolaborasi UAS mata kuliah Perancangan dan Pemrograman Web (PPW) serta Basis Data (Universitas Negeri Jakarta).

## Tautan Layanan Aktif
- Aplikasi Web (Cloudflare Pages): https://tripstay.me
- REST API Backend (Azure VM + Laravel 10): https://api.tripstay.me/api/v1/health
- Wireframe UI/UX (Figma): https://www.figma.com/design/cu0dsMDW1TRW2kYzQqnQGv/Project-PPW?node-id=23-2

## Tim Pengembang

| No | Nama | NIM | Peran Utama |
|---|---|---|---|
| 1 | Abu Bakar Al Adny | 1313625109 | Project Lead, Integrasi Fullstack, Portal Mitra, Admin Suite, Midtrans, Cloud Deploy |
| 2 | Najib Katsirun Nawal | 1313625093 | Backend Engineer 2 (REST API, Booking, Payment, Populasi Katalog 38 Provinsi) |
| 3 | Arlan Rosandy | 1313625113 | Backend Engineer 1 (Admin API Controller & Kontrak JSON) |
| 4 | Muhammad Daffa Haq | 1313625117 | Database Administrator (ERD 19 Tabel, SQL Schema, Seed, Migrasi Midtrans) |
| 5 | Argyadipta Ayatullah Daya | 1313625091 | UI/UX Wireframe, Frontend & Pengujian Mobile |
| 6 | Muhammad Naufal Raisan Fikri | 1313625115 | UI/UX Wireframe & Frontend Design |

## Tech Stack & Arsitektur MVC

TripStay menggunakan arsitektur **Decoupled MVC**:
- **Backend (`backend/`):** PHP 8.3, Laravel 10, Laravel Sanctum (Bearer Token Auth), Midtrans Snap SDK, dan Eloquent ORM.
  - **Model:** `backend/app/Models/` (16 model Eloquent untuk `hotels`, `rooms`, `wisata_destinations`, `bookings`, `payments`, `vouchers`, `partners`, `commissions`, dll.)
  - **Controller:** `backend/app/Http/Controllers/Api/` (`AuthController`, `VillaController`, `RoomController`, `WisataController`, `BookingController`, `PaymentController`, `PartnerController`, `AdminController`, `VoucherController`, `ReviewController`, `CustomerController`, `UploadController`)
  - **Routes:** `backend/routes/api.php`
  - **Service:** `backend/app/Services/MidtransService.php` (Snap token, verifikasi signature webhook SHA-512, dan perhitungan komisi mitra 10%)
- **Frontend (`frontend/`):** React 18, TypeScript, Vite, Tailwind CSS, dan `exceljs` untuk ekspor laporan `.xlsx`.
  - **Views:** `frontend/src/pages/` (halaman tamu, autentikasi, Portal Mitra `/partner/*`, dan Panel Admin `/admin/*`)
  - **Service & State:** `frontend/src/services/` dan `frontend/src/context/AppContext.tsx`
- **Database (`database/`):** MySQL 8.0 (`db_tripstay`, 19 tabel relasional) dengan skema awal, seed demo, skrip migrasi Midtrans, serta snapshot data lengkap 38 provinsi.

### Struktur Direktori Utama

```text
TripStay/
├── backend/                  # Laravel 10 REST API (Model & Controller)
│   ├── app/Http/Controllers/Api/
│   ├── app/Models/
│   ├── app/Services/
│   ├── config/
│   └── routes/api.php
├── frontend/                 # React + TypeScript SPA (Views)
│   ├── public/images/
│   └── src/
│       ├── components/
│       ├── context/
│       ├── pages/
│       └── services/
├── database/
│   ├── schema.sql            # DDL 19 tabel + index & foreign key
│   ├── seed.sql              # Akun demo 5 role & sampel awal
│   ├── migration_midtrans.sql
│   └── tripstay_live_snapshot.sql  # Dump data lengkap (233 properti, 132 wisata)
└── postman/
    ├── TripStay_Postman_Collection.json
    └── TripStay_Postman_Environment.json
```

## Prasyarat Software Lokal
- PHP >= 8.2 dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`
- Composer >= 2.x
- Node.js >= 18.x dan npm
- MySQL >= 8.0 atau MariaDB >= 10.6

## Panduan Instalasi & Menjalankan Lokal

### 1. Clone Repository

```bash
git clone https://github.com/TripStay/TripStay.git
cd TripStay
```

### 2. Siapkan Database MySQL

Buat database `db_tripstay`, lalu pilih salah satu sumber SQL:

**Opsi A (Skema + Data Awal Ringan):**
```bash
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS db_tripstay CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p db_tripstay < database/schema.sql
mysql -u root -p db_tripstay < database/seed.sql
```

**Opsi B (Snapshot Data Lengkap 38 Provinsi: 132 Villa, 101 Hotel, 132 Wisata):**
```bash
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS db_tripstay CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p db_tripstay < database/tripstay_live_snapshot.sql
```

### 3. Konfigurasi & Jalankan Backend (Laravel API)

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan storage:link
```

Sesuaikan nilai `.env` pada bagian database dan Midtrans Sandbox sebelum menjalankan server:

```env
APP_NAME=TripStay
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:5173

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_tripstay
DB_USERNAME=root
DB_PASSWORD=

MIDTRANS_SERVER_KEY=SB-Mid-server-ISI_DARI_DASHBOARD_SANDBOX
MIDTRANS_CLIENT_KEY=SB-Mid-client-ISI_DARI_DASHBOARD_SANDBOX
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_FINISH_REDIRECT_URL=http://localhost:5173/payment-success
```

Jalankan server API:

```bash
php artisan serve --port=8000
```

Cek kesehatan endpoint di `http://127.0.0.1:8000/api/v1/health`.

### 4. Konfigurasi & Jalankan Frontend (React + Vite)

Buka terminal baru:

```bash
cd frontend
npm install
```

Atur URL backend dan client key Midtrans pada `frontend/.env.local` (opsional jika ingin mengarah ke API lokal):

```env
VITE_API_URL=http://127.0.0.1:8000/api/v1
VITE_MIDTRANS_CLIENT_KEY=SB-Mid-client-ISI_DARI_DASHBOARD_SANDBOX
```

Jalankan server pengembangan atau build produksi:

```bash
npm run dev
# atau untuk build produksi:
npm run build
```

## Akun Demo (Default Password: `password123`)

| Role | Email | Hak Akses |
|---|---|---|
| Super Admin | `superadmin@tripstay.test` | Akses penuh Admin Panel, tambah karyawan, monitor sistem |
| Admin | `admin@tripstay.test` | Kelola properti, wisata, voucher, reservasi, verifikasi mitra |
| Customer Support | `cs@tripstay.test` | Lihat dashboard, data tamu, dan monitoring sistem |
| Partner (Mitra) | `partner.nusantara@tripstay.test` | Portal Mitra (`/partner`): kelola properti, wisata, voucher, komisi 90% |
| Customer (Tamu) | `naufal@tripstay.test` | Pencarian, reservasi anti-bentrok, checkout Midtrans, ulasan |

## Ringkasan Endpoint REST API (`/api/v1`)

Seluruh respons memakai format envelope konsisten: `{ "success": true|false, "message": "...", "data": ... }`.

### Publik
- `GET /health` : status hidup API backend
- `GET /regions` : daftar 38 provinsi Indonesia
- `GET /villas` & `GET /villas/{idOrSlug}` : katalog & detail villa/hotel (mendukung filter `property_type`, `region`, `city`, `guests`, `search`)
- `GET /rooms` & `GET /rooms/{id}/availability` : daftar unit kamar & cek ketersediaan tanggal (`check_in`, `check_out`)
- `GET /wisata` & `GET /wisata/{idOrSlug}` : katalog & detail destinasi wisata
- `GET /vouchers` & `POST /vouchers/validate` : promo aktif & simulasi hitung potongan kode voucher
- `GET /reviews` : ulasan tamu terpublikasi

### Autentikasi & Profil (Sanctum)
- `POST /auth/register` : registrasi akun Customer atau Partner (throttle 10/menit)
- `POST /auth/login` : login seluruh role & menerbitkan Bearer token (throttle 10/menit)
- `GET /auth/me` : ambil profil user dan role aktif
- `PUT /auth/profile` & `POST /auth/logout` : perbarui profil & cabut token aktif

### Reservasi, Pembayaran Midtrans & Ulasan
- `GET /bookings`, `POST /bookings`, `GET /bookings/{idOrCode}`, `PATCH /bookings/{id}/cancel`
- `POST /payments/snap` : buat token transaksi Midtrans Snap Sandbox
- `GET /payments/booking/{bookingId}` & `GET /payments/{idOrOrderId}/sync` : detail & sinkronisasi status pembayaran
- `POST /payments/midtrans/notification` : webhook notifikasi Midtrans (verifikasi SHA-512)
- `POST /reviews` & `DELETE /reviews/{id}` : kirim & hapus ulasan tamu
- `POST /uploads/image` : unggah gambar sampul lokal (`Partner`, `Admin`, `Super_Admin`, maks 4MB)

### Portal Mitra (`/partner/*`, Role: `Partner`)
- `GET /partner/dashboard` : ringkasan omzet kotor, potongan platform 10%, dan penghasilan bersih 90%
- `GET|POST|PUT|DELETE /partner/properties` : CRUD properti villa & hotel milik mitra
- `GET|POST|PUT|DELETE /partner/wisata` : CRUD destinasi wisata milik mitra
- `GET|POST|PUT|DELETE /partner/vouchers` : CRUD voucher promo buatan mitra
- `GET /partner/bookings` & `GET /partner/commissions` : riwayat booking masuk & catatan bagi hasil

### Panel Admin & Monitoring (`/admin/*`, Role: `Admin`, `Super_Admin`, `Customer_Support`)
- `GET /admin/dashboard`, `GET /admin/reports`, `GET /admin/system-status`
- `GET /admin/users`, `POST /admin/staff`, `PATCH /admin/users/{id}/status`
- `GET /admin/partners`, `PATCH /admin/partners/{id}/verify`
- `GET|POST|PUT|DELETE /admin/hotels`, `PATCH /admin/hotels/{id}/verify`, `POST|PUT|DELETE /admin/rooms`
- `GET|POST|PUT|DELETE /admin/wisata`, `GET|POST|PUT|DELETE /admin/vouchers`, `PATCH /admin/bookings/{id}/status`

## Pengujian API (Postman)

Koleksi uji otomatis tersedia pada folder `postman/`:
- Koleksi: `postman/TripStay_Postman_Collection.json`
- Environment: `postman/TripStay_Postman_Environment.json`

Cara menjalankan di Postman Desktop / Web:
1. Import kedua file di atas ke workspace Postman.
2. Pilih environment **TripStay Production API** (atau ubah `base_url` ke `http://127.0.0.1:8000/api/v1` untuk pengujian lokal).
3. Jalankan seluruh suite melalui **Collection Runner** secara berurutan (`01` s.d. `22`).

**Hasil Eksekusi Suite Terhadap API Produksi (`https://api.tripstay.me/api/v1`, 13 Des 2026):**
- Total request: **22** (termasuk skenario negatif `401`, `403`, `404`, dan bentrok double-booking `422`)
- Total assertion lulus: **43 / 43 (100.0%)**
- Durasi eksekusi: **32.38 detik**

## Alur Kerja Git Kelompok
1. Buat branch fitur dari `main` (`git checkout -b feat/nama-fitur`).
2. Push ke remote lalu ajukan Pull Request ke `main`.
3. Dilarang melakukan commit file `.env`, private key SSH, token Cloudflare, atau Server Key Midtrans ke repository.
