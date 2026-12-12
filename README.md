# KantinKuy — Sistem Pemesanan & Antrean Kantin Berbasis Web

Aplikasi web **KantinKuy** dirancang untuk proyek **UAS Mata Kuliah Perancangan dan Pemrograman Web**. Aplikasi ini memisahkan arsitektur **MVC** secara jelas dan menyediakan **Web Application (Blade + Session Auth)** sekaligus **REST API (Laravel Sanctum Bearer Token)** dalam satu proyek Laravel monolitik.

---

## 1. Fitur Utama

### A. Autentikasi & Hak Akses (RBAC)
- **Session Auth** untuk halaman Web dan **Laravel Sanctum** untuk REST API (`/api/*`).
- **Pembeli** dapat melakukan Register, Login, dan Logout.
- **Admin / Dapur** hanya dapat Login (tanpa registrasi publik).
- Middleware `CheckRole` memproteksi seluruh route `/admin/*` dan endpoint Admin API agar mengembalikan **`403 Forbidden`** jika diakses oleh Pembeli.
- Middleware `ForceJsonResponse` memastikan seluruh respons `/api/*` (termasuk error `401`, `403`, `404`, `405`, `422`) selalu berformat JSON seragam (`status`, `message`, `data` / `errors`).

### B. Sisi Pembeli (Web Blade + Tailwind CSS + Vanilla JS)
- Katalog menu dengan filter tab kategori (**Semua**, **Makanan**, **Minuman**, **Snack**) dan pencarian real-time via `Fetch API` (`GET /api/menus`).
- Keranjang belanja responsif (**sticky sidebar** di desktop, **slide-over drawer** di mobile) dengan kontrol kuantitas (`-`/`+`) dan format Rupiah (`Intl.NumberFormat`).
- Checkout dengan 3 jadwal pengambilan resmi (**Istirahat 1**, **Istirahat 2**, **Jam Pulang**) serta catatan dapur opsional.
- **Keamanan transaksi:** penyimpanan `orders` & `order_items` dibungkus `DB::transaction()`, harga dihitung ulang di sisi server dari tabel `menus`, dan kode antrean harian (`#A001`, `#A002`, dst.) di-generate secara atomik.
- **Live Queue Modal** (indikator Antrean Aktif di header) + **Halaman Riwayat Pesanan** dengan timeline 4 tahap (`diterima` -> `disiapkan` -> `siap_diambil` -> `selesai`).
- **Aturan Pembatalan:** pembeli **hanya** dapat membatalkan pesanan jika status masih `diterima`.
- Notifikasi **Toast** untuk aksi tambah menu, checkout, dan batal.

### C. Sisi Admin / Dapur
- **Dashboard Antrean Harian:** ringkasan KPI, filter tanggal & status, serta tombol progres status satu arah (`diterima` -> `disiapkan` -> `siap_diambil` -> `selesai`) yang menolak transisi mundur/lompat atau mengubah pesanan final (`selesai`/`dibatalkan`).
- **Kelola Menu (CRUD):** tambah, edit, toggle cepat ketersediaan (`is_tersedia`), dan hapus menu dengan proteksi riwayat transaksi.

---

## 2. Tech Stack & Arsitektur MVC

| Layer | Teknologi / Komponen |
| --- | --- |
| Back-end | PHP 8.2+, Laravel 12, Laravel Sanctum 4 |
| Database | MySQL / MariaDB (Eloquent ORM, Migration, Seeder) |
| Front-end | Laravel Blade (HTML5 semantik), Tailwind CSS (slate, orange, emerald), Google Fonts (Inter), Vanilla JS ES6+ (`Fetch API`) |
| Pengujian | PHPUnit Feature Tests & Postman Collection v2.1 |

### Struktur Direktori Utama
```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── Api/           # AuthApiController, MenuApiController, OrderApiController
│   │   └── Web/           # AuthWebController, KatalogController, OrderWebController,
│   │                      # AdminDashboardController, AdminMenuController
│   ├── Middleware/        # CheckRole.php, ForceJsonResponse.php
│   └── Requests/          # LoginRequest, RegisterRequest, StoreMenuRequest,
│                          # StoreOrderRequest, UpdateOrderStatusRequest
├── Models/                # User.php, Menu.php, Order.php, OrderItem.php
├── Services/              # OrderService.php (transaksi, kalkulasi server, status & batal)
└── Traits/                # ApiResponse.php (format JSON seragam)
database/
├── migrations/            # users, personal_access_tokens, menus, orders, order_items, daily_queue_counters
└── seeders/               # DatabaseSeeder.php (2 akun demo + 9 menu contoh)
docs/
├── KantinKuy.postman_collection.json
└── DEBUGGING.md
public/js/kantinkuy.js     # Filter katalog, Cart sidebar/drawer, Live Queue & Toast
resources/views/           # layouts/app, auth/*, pembeli/*, admin/*
routes/
├── api.php                # 9+ endpoint REST API (/api/*)
└── web.php                # Route Web Blade (Pembeli & /admin/*)
tests/Feature/             # RestApiTest.php, WebFlowTest.php
```

---

## 3. Rancangan Data: ERD, Skema Database & Relasi Eloquent

### 3.1 ERD (Entity Relationship Diagram)

```mermaid
erDiagram
    USERS ||--o{ ORDERS : places
    DAILY_QUEUE_COUNTERS ||..o{ ORDERS : "logical counter (no FK)"
    ORDERS ||--|{ ORDER_ITEMS : contains
    MENUS ||--o{ ORDER_ITEMS : referenced_in

    USERS {
        bigint id PK
        string nama
        string email UK
        string password
        string nomor_induk
        enum role "pembeli|admin"
    }
    MENUS {
        bigint id PK
        string nama_menu
        enum kategori "Makanan|Minuman|Snack"
        text deskripsi
        int harga
        decimal rating "2,1"
        string gambar "nullable"
        boolean is_tersedia
    }
    ORDERS {
        bigint id PK
        bigint user_id FK
        string kode_antrean "UK with tanggal_pesan"
        string pickup_time
        text catatan "nullable"
        int total_harga
        enum status "diterima|disiapkan|siap_diambil|selesai|dibatalkan"
        date tanggal_pesan "UK with kode_antrean"
    }
    ORDER_ITEMS {
        bigint id PK
        bigint order_id FK "cascade delete"
        bigint menu_id FK "restrict delete"
        int qty
        int harga_satuan
        int subtotal
    }
    DAILY_QUEUE_COUNTERS {
        date tanggal PK
        int last_number "counter harian atomik"
    }
```

### 3.2 Skema Database (`database/migrations/`)

| Tabel | Primary Key | Foreign Key & Aksi Delete | Constraint & Index Utama |
| --- | --- | --- | --- |
| `users` | `id` | — | `UNIQUE(email)`, `role` enum (`pembeli`, `admin`) default `pembeli` |
| `menus` | `id` | — | `kategori` enum (`Makanan`, `Minuman`, `Snack`), `rating DECIMAL(2,1)` default `4.8`, `INDEX(kategori, is_tersedia)` |
| `orders` | `id` | `user_id` -> `users.id` (`CASCADE`) | `UNIQUE(kode_antrean, tanggal_pesan)`, `INDEX(tanggal_pesan, status)` |
| `order_items` | `id` | `order_id` -> `orders.id` (`CASCADE`), `menu_id` -> `menus.id` (`RESTRICT`) | Menyimpan snapshot `harga_satuan` & `subtotal` saat checkout |
| `daily_queue_counters` | `tanggal` (`DATE`) | — *(tanpa FK fisik)* | Counter atomik harian `last_number` untuk generator kode `#A001`, `#A002`, dst. |

> Tabel sistem pendukung bawaan Laravel & Sanctum: `personal_access_tokens`, `sessions`, `password_reset_tokens`, `cache`, dan `jobs`.

### 3.3 Relasi Eloquent (`app/Models/`)

| Model | Method Relasi | Tipe Eloquent | Model Tujuan | Keterangan |
| --- | --- | --- | --- | --- |
| `User` | `orders()` | `HasMany` | `Order` | Satu pembeli dapat memiliki banyak pesanan (juga memakai trait `HasApiTokens` Sanctum) |
| `Order` | `user()` | `BelongsTo` | `User` | Setiap pesanan dimiliki satu user (pembeli) |
| `Order` | `items()` | `HasMany` | `OrderItem` | Satu pesanan berisi satu atau lebih detail item menu |
| `OrderItem` | `order()` | `BelongsTo` | `Order` | Setiap detail item merujuk ke satu pesanan |
| `OrderItem` | `menu()` | `BelongsTo` | `Menu` | Setiap detail item merujuk ke satu menu |
| `Menu` | `orderItems()` | `HasMany` | `OrderItem` | Satu menu dapat muncul di banyak baris detail pesanan |

> `daily_queue_counters` tidak memiliki Model Eloquent tersendiri; tabel ini diakses langsung menggunakan Query Builder (`DB::table('daily_queue_counters')->lockForUpdate()`) di dalam `Order::generateKodeAntrean()`.

---

## 4. Panduan Instalasi & Menjalankan Proyek

### Prasyarat
- PHP 8.2+ (dengan ekstensi PDO MySQL / SQLite, OpenSSL, Mbstring)
- Composer 2.x
- MySQL / MariaDB (misal melalui XAMPP atau Laragon)

### Langkah Instalasi
```bash
# 1. Clone repository
git clone https://github.com/NaufalBisma/kantinkuy.git
cd kantinkuy

# 2. Pasang dependensi Laravel & Sanctum
composer install

# 3. Salin konfigurasi environment
copy .env.example .env

# 4. Generate application key
php artisan key:generate
```

### Konfigurasi Database MySQL / MariaDB
1. Jalankan service **MySQL/MariaDB** (XAMPP / Laragon), lalu buat database baru bernama `kantinkuy`.
2. Pastikan konfigurasi di file `.env` sesuai dengan database lokal Anda:
   ```env
   APP_NAME="KantinKuy"
   APP_TIMEZONE=Asia/Jakarta

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=kantinkuy
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Jalankan migrasi dan seeder data demo:
   ```bash
   php artisan migrate:fresh --seed
   ```
4. Jalankan server pengembangan:
   ```bash
   php artisan serve
   ```
   Akses aplikasi di **http://127.0.0.1:8000** (tampilan memakai Tailwind CSS CDN + Vanilla JS sehingga tidak perlu `npm run build`).

---

## 5. Akun Demo Pengujian (Data Dummy)

> **Catatan Keamanan:** Jangan gunakan kredensial asli atau data pribadi nyata.

| Role | Nama | Email | Password | Nomor Induk |
| --- | --- | --- | --- | --- |
| `admin` | Admin Dapur KantinKuy | `admin@kantinkuy.test` | `admin123` | `ADM-2026001` |
| `pembeli` | Budi Santoso | `pembeli@kantinkuy.test` | `pembeli123` | `230101001` |

Seeder juga mengisi **9 menu contoh** secara merata (**3 Makanan**, **3 Minuman**, **3 Snack**).

---

## 6. Spesifikasi REST API (`/api/*`)

| Method | Endpoint | Akses | Deskripsi | Kode Status |
| --- | --- | --- | --- | --- |
| `POST` | `/api/register` | Publik | Daftar akun pembeli & kembalikan Bearer Token | `201`, `422` |
| `POST` | `/api/login` | Publik | Login pembeli/admin & kembalikan Bearer Token | `200`, `401`, `422` |
| `GET` | `/api/me` | Sanctum | Profil user aktif | `200`, `401` |
| `POST` | `/api/logout` | Sanctum | Cabut (revoke) token aktif | `200`, `401` |
| `GET` | `/api/menus` | Publik | Katalog menu (`?kategori=...&q=...&tersedia=1`) | `200` |
| `POST` | `/api/menus` | Admin | Tambah menu baru | `201`, `401`, `403`, `422` |
| `PUT` | `/api/menus/{id}` | Admin | Perbarui data/harga/status menu | `200`, `403`, `404`, `422` |
| `DELETE` | `/api/menus/{id}` | Admin | Hapus menu (tolak `409` jika ada riwayat order) | `200`, `403`, `404`, `409` |
| `GET` | `/api/orders` | Pembeli / Admin | Daftar pesanan (Pembeli: milik sendiri, Admin: harian) | `200`, `401`, `422` |
| `POST` | `/api/orders` | Pembeli | Buat preorder (`DB::transaction`, hitung di server) | `201`, `403`, `422` |
| `GET` | `/api/orders/{kode}` | Pembeli / Admin | Detail & timeline antrean (`A001` / `%23A001`) | `200`, `403`, `404` |
| `PATCH` | `/api/orders/{kode}/status` | Admin | Majukan status antrean secara berurutan | `200`, `403`, `404`, `409` |
| `DELETE` | `/api/orders/{kode}` | Pembeli | Batalkan pesanan jika status masih `diterima` | `200`, `403`, `404`, `409` |

---

## 7. Pengujian (Postman & PHPUnit)

### A. Pengujian REST API dengan Postman
1. Buka aplikasi **Postman** -> klik **Import**.
2. Pilih file `docs/KantinKuy.postman_collection.json`.
3. Pastikan server lokal berjalan (`php artisan serve`) dan database sudah di-seed (`php artisan migrate:fresh --seed`).
4. Klik **Run Collection** (atau jalankan request secara berurutan dari Folder 1 -> 2 -> 3).
   - Token (`pembeli_token` & `admin_token`), ID menu (`created_menu_id`), serta kode antrean (`order_kode` & `cancel_order_kode`) tersimpan otomatis via Postman Test Scripts.
   - Koleksi sudah mencakup skenario **sukses** (`200`, `201`) dan **gagal/keamanan** (`401`, `403`, `404`, `409`, `422`).

### B. Pengujian Otomatis PHPUnit
```bash
php vendor/bin/phpunit
# atau
php artisan test
```

### C. Dokumentasi Kasus Debugging
Lihat studi kasus bug nyata beserta solusinya di [`docs/DEBUGGING.md`](docs/DEBUGGING.md).

---

## 8. Alur Kerja Git Tim (Branching)

| Branch | Peran |
| --- | --- |
| `main` | Fondasi stabil, dokumentasi (`README.md`, Postman, Debugging), dan rilis akhir siap demo |
| `feat/rest-api` | Pengembangan & pengujian REST API Controllers + `OrderService` |
| `feat/web-ui` | Pengembangan Web Controllers, tampilan Blade, Tailwind CSS, dan Vanilla JS |

Setiap anggota membuat branch fitur dari `main` terbaru dan menggabungkannya kembali melalui **Pull Request** di GitHub.
