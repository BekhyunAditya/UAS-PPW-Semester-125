<p align="center"><img src="public/Images/Florea-Logo.png" alt="Florea Logo" width="220"></p>

# Florea — Sistem Pemesanan Buket Bunga Berbasis Web

**Rangkai Buket Impianmu, Pantau Sampai Tiba**

Laravel · PHP · MySQL · Midtrans

Proyek Akhir (UAS) Mata Kuliah Perancangan dan Pemrograman Web
Program Studi Ilmu Komputer, FMIPA — Universitas Negeri Jakarta (2026)

## Tentang Proyek

Florea adalah aplikasi web toko bunga untuk pemesanan buket siap kirim maupun buket yang dirangkai sendiri oleh pembeli. Aplikasi ini dibuat agar proses pemesanan tidak lagi dilakukan manual lewat chat, yang sering membuat detail pesanan (pilihan bunga, kartu ucapan, alamat, dan jadwal pengiriman) tercecer dan sulit dilacak.

Melalui Florea, pembeli dapat melihat katalog buket beserta harga dan ketersediaan stok, merangkai buket kustom dengan harga yang terhitung otomatis, menambahkan kartu ucapan, lalu membayar secara online melalui Midtrans. Di sisi lain, florist sebagai admin dapat mengelola katalog, stok, harga, dan pesanan, serta memantau statistik penjualan dari halaman admin.

## Fitur Utama

### Katalog, Pencarian, dan Filter Kategori

- Menampilkan daftar buket lengkap dengan foto, harga, deskripsi, dan label ketersediaan stok atau terlaris.
- Mendukung pencarian berdasarkan nama buket dan filter kategori acara (ulang tahun, wisuda, perayaan/anniversary, dan lainnya), serta pengurutan harga.
- Beranda menampilkan koleksi unggulan "Paling Banyak Dipesan", panduan cara pesan, dan FAQ.

### Buket Kustom dan Kartu Ucapan

- Pembeli merangkai buket sendiri melalui wizard: pilih ukuran, jenis dan jumlah bunga, pembungkus, warna, dan aksesori, ditambah catatan khusus untuk florist.
- Subtotal buket kustom terhitung otomatis secara real-time setiap komponen berubah, lalu item tersimpan ke keranjang.
- Kartu ucapan dapat ditambahkan ke item keranjang dengan pilihan tema/warna dan pratinjau pesan sebelum disimpan.

### Keranjang, Checkout, dan Pembayaran Midtrans

- Keranjang belanja dengan ubah jumlah dan hapus item, subtotal terhitung ulang otomatis.
- Checkout mengisi data penerima, alamat pengiriman (bisa memilih alamat tersimpan atau alamat baru), tanggal dan waktu pengiriman, serta catatan kurir.
- Pembayaran online menggunakan Midtrans Snap, status pembayaran diperbarui melalui notifikasi (webhook) Midtrans, dan pembeli diarahkan ke halaman pembayaran berhasil.
- Mendukung siklus status pesanan: diterima → dirangkai → siap diambil → selesai, yang dapat dipantau pembeli di riwayat pemesanan.

### Akun dan Profil Pembeli

- Registrasi, login, logout, dan lupa kata sandi melalui email.
- Pengelolaan biodata diri dan foto profil.
- Pengelolaan daftar alamat: tambah, ubah, hapus, dan menentukan alamat utama (`is_primary`) yang otomatis berpindah apabila alamat utama dihapus.

### Panel Admin (Florist)

- Dashboard berisi ringkasan aktivitas toko, pesanan aktif, dan grafik penjualan.
- Manajemen katalog: tambah, ubah, dan hapus produk beserta unggahan foto produk.
- Manajemen inventaris: pemantauan stok produk dan bahan buket kustom, isi ulang stok (restock), serta indikator stok menipis/habis.
- Manajemen harga: pengaturan harga modal dan harga jual, perhitungan margin, dan perubahan harga massal per kategori dalam persen dengan pembulatan ke Rp1.000 terdekat.
- Manajemen pesanan: pembaruan status pesanan pembeli yang langsung terlihat di riwayat pemesanan pembeli.
- Statistik penjualan: pendapatan mingguan, penjualan per kategori, dan produk terlaris.
- Halaman admin dilindungi middleware khusus role `florist`; pembeli diarahkan kembali ke beranda dan pengunjung yang belum login diarahkan ke halaman login.

## Teknologi & Arsitektur

| Lapisan | Teknologi |
| --- | --- |
| Backend | PHP ^8.2, Laravel Framework ^12.0 |
| Arsitektur | MVC (Model – View – Controller) |
| Frontend | Blade Templates, HTML5, CSS3, JavaScript, Vite, Tailwind CSS 4 |
| Database | MySQL / MariaDB (`db_tokobunga`) |
| Pembayaran | Midtrans Snap (sandbox) |
| Email | Mailtrap (reset kata sandi saat pengembangan) |
| Pengujian | Pengujian fungsional black-box (21 skenario pembeli & admin) |

## Struktur Direktori Proyek

```text
web_tokobunga_ppwproject/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php          # Daftar, masuk, lupa/reset kata sandi
│   │   │   ├── CatalogController.php       # Katalog, pencarian, filter kategori
│   │   │   ├── CustomOptionsController.php # Buket kustom
│   │   │   ├── CartController.php          # Keranjang dan checkout
│   │   │   ├── PaymentController.php       # Pembayaran Midtrans dan notifikasi
│   │   │   ├── ProfileController.php       # Biodata dan riwayat pemesanan
│   │   │   ├── AddressController.php       # Daftar alamat pembeli
│   │   │   ├── ProductsController.php      # Manajemen katalog admin
│   │   │   ├── InventoryController.php     # Inventaris dan restock
│   │   │   ├── PricingController.php       # Harga satuan, margin, ubah harga massal
│   │   │   ├── OrdersController.php        # Manajemen pesanan admin
│   │   │   ├── AdminDashboardController.php
│   │   │   └── AdminStatisticsController.php
│   │   └── Middleware/                     # Pembatasan akses admin (role florist)
│   └── Models/
│       ├── Users.php
│       ├── Products.php
│       ├── custom_options.php
│       ├── Cart.php
│       ├── Address.php
│       ├── Orders.php
│       └── order_details.php
├── database/
│   ├── migrations/                         # Skema tabel users, products, custom_options, carts, addresses, orders, order_details
│   └── seeders/                            # Data awal akun, produk, opsi buket kustom, dan contoh pesanan
├── public/
│   ├── Images/                             # Foto produk dan aset gambar
│   └── build/                              # Hasil build Vite
├── resources/
│   ├── views/                              # Blade pembeli (beranda, katalog, keranjang, pembayaran, profil) dan admin
│   ├── css/                                # CSS per halaman
│   └── js/                                 # JavaScript per halaman
└── routes/
    └── web.php                             # Rute halaman web pembeli dan admin
```

## Skema Database

Aplikasi menggunakan 7 tabel utama dengan relasi sebagai berikut:

| Tabel | Primary Key | Deskripsi & Relasi |
| --- | --- | --- |
| `users` | `id_user` (varchar) | Akun pembeli dan florist, dibedakan kolom `role` (`customer`/`florist`), berisi nama, email, kata sandi (hashed), biodata, dan foto profil. Relasi hasMany ke `orders`, `carts`, dan `addresses`. |
| `products` | `id_product` (varchar) | Katalog buket (PRD001, dst.) berisi nama, kategori acara, harga modal, harga jual, stok, status, dan foto produk. |
| `custom_options` | `id_custom` (varchar) | Komponen buket kustom (ukuran, bunga, pembungkus, warna, aksesori) beserta harga dan stoknya. |
| `carts` | `id` | Item keranjang pembeli, baik produk katalog maupun buket kustom, beserta jumlah, harga, dan catatan. |
| `addresses` | `id` | Daftar alamat pembeli, salah satunya ditandai `is_primary` sebagai alamat utama. |
| `orders` | `id_order` (varchar) | Transaksi pesanan (ORD001, dst.) berisi penerima, alamat dan jadwal pengiriman, ongkos kirim, total harga, status pesanan, dan status pembayaran Midtrans. |
| `order_details` | `id` | Rincian item pada setiap pesanan, terhubung ke `orders`, `products`, dan `custom_options`. |

## Cara Menjalankan di Lokal

### Prasyarat

- PHP >= 8.2 (ekstensi pdo_mysql, mbstring, openssl, fileinfo, xml, ctype)
- Composer
- Node.js dan npm
- MySQL / MariaDB (mis. via XAMPP atau Laragon)

### Langkah Instalasi

1. Clone repository

   ```bash
   git clone https://github.com/naswaaaa29/web_tokobunga_ppwproject.git
   cd web_tokobunga_ppwproject
   ```

2. Install dependency PHP dan JavaScript

   ```bash
   composer install
   npm install
   ```

3. Salin dan sesuaikan konfigurasi environment

   ```bash
   cp .env.example .env
   ```

   Buat database MySQL bernama `db_tokobunga`, lalu ubah konfigurasi database pada `.env`:

   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=db_tokobunga
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. Isi konfigurasi Midtrans (sandbox) pada `.env`. Kunci didapatkan dari dashboard Midtrans; tanpa kunci ini tombol bayar di halaman pembayaran tidak dapat berjalan.

   ```env
   MIDTRANS_SERVER_KEY=
   MIDTRANS_CLIENT_KEY=
   MIDTRANS_MERCHANT_ID=
   MIDTRANS_IS_PRODUCTION=false
   ```

   Untuk fitur lupa kata sandi, isi juga konfigurasi email (`MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`) sesuai akun Mailtrap yang digunakan.

5. Generate application key

   ```bash
   php artisan key:generate
   ```

6. Jalankan migrasi dan seeder

   ```bash
   php artisan migrate --seed
   ```

7. Build aset frontend dan jalankan server pengembangan

   ```bash
   npm run build
   php artisan serve
   ```

   Buka aplikasi melalui browser di `http://127.0.0.1:8000/beranda`. Selama pengembangan, `npm run dev` dapat dijalankan di terminal terpisah agar perubahan CSS dan JavaScript langsung terlihat.

## Akun Demo (Seeder)

| Role | Nama | Email |
| --- | --- | --- |
| Florist (admin) | Admin Florist | `admin@tokobunga.com` |
| Pembeli | Zhafirah Naswa | `zhafirah@gmail.com` |

Kata sandi masing-masing akun dapat dilihat pada `database/seeders/UsersSeeder.php`. Pembeli baru juga dapat mendaftar sendiri melalui halaman daftar. Data demo awal mencakup 4 produk buket, 21 opsi komponen buket kustom, dan 2 contoh pesanan.

## Dokumentasi Rute Web

### Rute Pembeli

| Method | Path | Deskripsi |
| --- | --- | --- |
| GET | `/beranda` | Beranda, koleksi unggulan, cara pesan, dan FAQ |
| GET/POST | `/signup` | Pendaftaran akun pembeli |
| GET/POST | `/login` | Masuk akun pembeli dan florist |
| GET/POST | `/lupa-password`, `/reset-password` | Lupa dan reset kata sandi melalui email |
| POST | `/logout` | Keluar akun |
| GET | `/catalogue` | Katalog buket, pencarian, dan filter kategori |
| GET | `/custom-buket` | Merangkai buket kustom |
| GET | `/kartu` | Kartu ucapan dan pratinjau pesan |
| GET | `/keranjang` | Keranjang belanja dan checkout |
| POST | `/keranjang/add/{id_product}`, `/keranjang/add-custom` | Menambah produk katalog / buket kustom ke keranjang |
| DELETE | `/keranjang/remove/{id}` | Menghapus item keranjang |
| GET/POST | `/pembayaran` | Ringkasan pesanan dan pembayaran Midtrans |
| GET | `/pembayaran/proses/{id}`, `/pembayaran/berhasil/{id}` | Proses dan keberhasilan pembayaran |
| POST | `/midtrans/notification` | Notifikasi status pembayaran dari Midtrans |
| GET | `/profile` | Biodata, daftar alamat, dan riwayat pemesanan |
| PUT | `/profile/biodata` | Memperbarui biodata dan foto profil |
| POST/PUT/DELETE | `/profile/alamat`, `/profile/alamat/{id}` | Tambah, ubah, dan hapus alamat |
| GET | `/bantuan-pengiriman`, `/cara-pembayaran`, `/syarat-dan-ketentuan` | Halaman bantuan dan ketentuan |

### Rute Admin (Florist)

| Method | Path | Deskripsi |
| --- | --- | --- |
| GET | `/admin-dashboard` | Dashboard ringkasan toko dan pesanan aktif |
| GET/POST | `/admin-catalog` | Daftar dan tambah produk |
| PUT/DELETE | `/admin-catalog/{id}` | Ubah dan hapus produk |
| GET | `/admin-inventory` | Pemantauan stok produk dan bahan kustom |
| POST | `/admin-inventory/restock`, `/admin-inventory/add-stock` | Isi ulang stok |
| GET | `/admin-pricing` | Harga modal, harga jual, dan margin |
| POST | `/admin-pricing/update-price`, `/admin-pricing/bulk-update` | Ubah harga satuan dan massal |
| GET | `/admin-orders` | Daftar pesanan pembeli |
| PATCH | `/admin-orders/{id}/status` | Memperbarui status pesanan |
| GET | `/admin-statistics` | Statistik pendapatan, kategori, dan produk terlaris |

## Pengujian Fungsional

Aplikasi diuji secara black-box menggunakan 21 skenario pengujian: 14 skenario pembeli (UJI-P01 sampai UJI-P14, meliputi daftar, masuk, beranda, katalog, buket kustom, kartu ucapan, pencarian, filter kategori, keranjang, transaksi pembayaran, riwayat pemesanan, cara pesan & FAQ, manajemen data diri, dan manajemen daftar alamat) serta 7 skenario admin (UJI-A01 sampai UJI-A07, meliputi masuk admin, dashboard, manajemen katalog, inventaris, harga, pesanan, dan statistik penjualan). Setiap skenario dijalankan langsung pada aplikasi dan didokumentasikan dengan screenshot sebagai bukti hasil pengujian.

## Tim Pengembang

Mata Kuliah: Perancangan dan Pemrograman Web — Ilmu Komputer FMIPA UNJ (2026)

| Nama | NIM | Peran |
| --- | --- | --- |
| Zhafirah Naswa Naufariza | 1313625018 | Backend |
| Vina Vidia Astuti | 1313625003 | Backend |
| Luinique Cecillia Voerman | 1313625010 | Testing & Documentation |
| Kayla Rizqgita | 1313625014 | Database |
| Alya Irhamni Malawat | 1313625017 | Testing & Documentation |
| Michelle Kezia Julie Princessa Dinda | 1313625020 | Frontend |
| Nazwa Ismi Zaliyanti | 1313625028 | Frontend |
