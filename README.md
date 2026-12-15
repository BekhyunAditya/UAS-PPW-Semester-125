# SantapIn
Website pemesanan kantin kampus

**Sistem pemesanan makanan kantin kampus berbasis web.**
Mahasiswa dapat melihat menu, memasukkannya ke keranjang, memesan sebelum datang ke kantin, lalu memantau status dan riwayat pesanan. Pembayaran dilakukan langsung di kantin saat makanan diambil.

![PHP](https://img.shields.io/badge/PHP-8%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-PDO-4479A1?logo=mysql&logoColor=white)
![Arsitektur](https://img.shields.io/badge/Arsitektur-MVC-orange)
![REST API](https://img.shields.io/badge/REST%20API-8%20endpoint-green)
![Postman](https://img.shields.io/badge/Postman-22%20skenario-FF6C37?logo=postman&logoColor=white)

Proyek akhir mata kuliah **Perancangan dan Pemrograman Web**, Program Studi Ilmu Komputer, Universitas Negeri Jakarta (UNJ). **Kelompok 6.**

---

## Daftar isi

1. [Tim](#tim)
2. [Fitur](#fitur)
3. [Teknologi](#teknologi)
4. [Kebutuhan](#kebutuhan)
5. [Cara menjalankan](#cara-menjalankan)
6. [Akun demo](#akun-demo)
7. [Membuka dari handphone](#membuka-dari-handphone)
8. [Struktur folder](#struktur-folder)
9. [Arsitektur MVC](#arsitektur-mvc)
10. [Basis data](#basis-data)
11. [Daftar halaman](#daftar-halaman)
12. [REST API](#rest-api)
13. [Pengujian dengan Postman](#pengujian-dengan-postman)
14. [Pemecahan masalah](#pemecahan-masalah)
15. [Batasan](#batasan)

---

## Tim

| Nama | NIM | Peran |
|---|---|---|
| Mellya Alifah Septria Sianipar | 1313625057 | Koordinator / Integrator |
| Kaysa Az-zahra Putri | 1313625066 | Front-end Developer |
| Alifya Indie Tiara Ramandhany | 1313625064 | Back-end Developer (Controller) |
| Syarifah Nayla Al Wiyah | 1314625051 | Database dan Model Developer |
| Alya Naurah Fahria | 1313625056 | REST API Developer |
| Aulia Walidah Ghasani | 1314625033 | Quality Assurance dan Dokumentasi |

## Fitur

- **Akun:** daftar akun, masuk memakai NIM atau email, dan keluar. Kata sandi disimpan sebagai hash (bcrypt).
- **Menu:** katalog menu (Makanan dan Minuman) dengan foto, harga, dan status ketersediaan, serta halaman detail menu.
- **Keranjang:** tambah menu, ubah jumlah, dan hapus item. Keranjang disimpan pada session PHP.
- **Checkout:** pesanan disimpan ke basis data dalam satu transaksi (tabel `orders` dan `order_details`).
- **Pesanan:** pantau pesanan aktif dan riwayat, batalkan pesanan, atau tandai selesai.
- **REST API:** 8 endpoint berformat JSON untuk menu, akun, dan pesanan.
- **Tampilan mobile-first** yang juga menyesuaikan layar desktop.

## Preview Aplikasi

### Tampilan Desktop

<img width="720" alt="Screenshot (604)" src="https://github.com/user-attachments/assets/60b910d9-3c36-4e9a-8ebb-861b9a2e78c2" />

### Tampilan Mobile

<img height="420" alt="image" src="https://github.com/user-attachments/assets/fe791717-47d2-4c2a-937d-1b19b62760f4" />

## Teknologi

| Bagian | Teknologi |
|---|---|
| Antarmuka | HTML, CSS, JavaScript |
| Server | PHP Native 8+ (tanpa framework), arsitektur MVC |
| Basis data | MySQL / MariaDB, diakses dengan PDO |
| REST API | JSON, diuji dengan Postman |
| Lingkungan | XAMPP, phpMyAdmin, Visual Studio Code |

## Kebutuhan

- **XAMPP** (Apache dan MySQL) dengan PHP 8 atau lebih baru, atau server setara
- **phpMyAdmin** (sudah termasuk di XAMPP) untuk mengimpor basis data
- **Postman** untuk menguji REST API
- Peramban modern (Chrome, Edge, atau Firefox)

## Cara menjalankan

1. **Salin proyek ke htdocs.** Taruh folder proyek di `C:\xampp\htdocs\` sehingga menjadi `C:\xampp\htdocs\SantapIn`. Nama folder ini dipakai pada alamat aplikasi, jadi samakan dengan alamat yang dibuka.
2. **Nyalakan server.** Buka XAMPP Control Panel, lalu klik **Start** pada **Apache** dan **MySQL** sampai keduanya hijau.
3. **Impor basis data.**
   1. Buka `http://localhost/phpmyadmin`.
   2. Jika belum ada, buat basis data baru bernama **`santapin`** (kolasi `utf8mb4_general_ci`). Langkah ini aman walaupun berkas SQL juga membuatnya.
   3. Pilih basis data `santapin`, buka tab **Import**, pilih berkas `database/santapin.sql`, lalu klik **Import/Kirim**.
   4. Pastikan enam tabel muncul: `users`, `menus`, `ingredients`, `menu_ingredients`, `orders`, `order_details`.
4. **Periksa konfigurasi.** Buka `config/database.php`. Nilai bawaan cocok dengan XAMPP standar:

   | Pengaturan | Nilai |
   |---|---|
   | Host | `localhost` |
   | Basis data | `santapin` |
   | Pengguna | `root` |
   | Kata sandi | (kosong) |

   Ubah jika MySQL Anda berbeda.
5. **Buka aplikasi:**

   ```
   http://localhost/SantapIn/public/index.php
   ```

   Alamat memakai `index.php` agar aplikasi berjalan tanpa bergantung pada pengaturan `mod_rewrite`.

## Akun demo

Tidak ada kata sandi asli yang ditulis di repositori ini. Buat akun demo sendiri:

1. Buka halaman **Daftar akun** pada aplikasi, atau kirim `POST /api/register`.
2. Isi nama, **NIM** (angka 6 sampai 20 digit), **email**, dan **kata sandi** (minimal 8 karakter).
3. Masuk memakai NIM atau email beserta kata sandi tersebut.

Contoh data demo untuk pengujian (bukan data pribadi):

| Isian | Contoh |
|---|---|
| Nama | Budi Santoso |
| NIM | 1313000001 |
| Email | budi@mhs.unj.ac.id |
| Kata sandi | Rahasia2026x |

> Data contoh pada basis data hanya berisi menu, bahan, dan pesanan uji. Jangan memasukkan data pribadi atau kata sandi asli saat mencoba aplikasi.

## Membuka dari handphone

Handphone dan laptop harus berada pada **jaringan WiFi yang sama**.

1. Di laptop, buka Command Prompt dan jalankan `ipconfig`.
2. Cari bagian **Wireless LAN adapter Wi-Fi**, lalu salin angka **IPv4 Address** (bukan adapter VirtualBox atau VMware).
3. Di handphone buka:

   ```
   http://<IPv4-laptop>/SantapIn/public/index.php
   ```

   Contoh: `http://192.168.1.10/SantapIn/public/index.php`.

Jika tidak terbuka, izinkan Apache (`httpd.exe`) pada Windows Defender Firewall untuk jaringan **Private**. WiFi umum atau kampus kadang memblokir antarperangkat; gunakan hotspot sebagai alternatif.

## Struktur folder

```
SantapIn/
├── app/
│   ├── Controllers/        Auth, Home, Menu, Keranjang, Pesanan, Api
│   ├── Core/               Core.php: Router, fungsi bantu, Controller dasar
│   ├── Models/             User, Menu, Keranjang, Pesanan
│   └── Views/              auth, home, menu, keranjang, pesanan
├── config/
│   └── database.php        Koneksi PDO ke MySQL
├── database/
│   └── santapin.sql        Struktur tabel dan data contoh
├── postman/
│   ├── SantapIn.postman_collection.json   Koleksi pengujian (22 skenario)
│   └── API_SantapIn.md                    Dokumentasi REST API
├── public/                 Satu-satunya folder yang diakses peramban
│   ├── index.php           Front controller (pintu masuk semua permintaan)
│   ├── .htaccess           Mengarahkan alamat ke index.php
│   └── css/  js/  images/
├── routes/
│   └── web.php             Daftar rute halaman dan API
└── README.md
```

## Arsitektur MVC

Semua permintaan masuk lewat `public/index.php`, kemudian Router mencocokkan metode dan alamat dengan daftar rute pada `routes/web.php`.

```
Peramban / Postman
        │  permintaan HTTP
        ▼
public/index.php ──► Router (Core.php) ──► Controller
                                              │  meminta data
                                              ▼
                                            Model ──► MySQL (PDO)
                                              │
                                              ▼
                              View (halaman HTML)  atau  JSON (API)
```

| Lapisan | Tanggung jawab | Contoh berkas |
|---|---|---|
| **Model** | Mengambil dan menyimpan data ke basis data | `UserModel`, `MenuModel`, `PesananModel`, `KeranjangModel` |
| **View** | Menampilkan halaman HTML | `app/Views/...` |
| **Controller** | Menerima permintaan, memanggil Model, memilih View atau JSON | `AuthController`, `MenuController`, `ApiController` |

## Basis data

Terdiri atas enam tabel pada MySQL.

| Tabel | Isi | Kunci |
|---|---|---|
| `users` | Akun mahasiswa | PK `user_id`; `nim` dan `email` UNIQUE |
| `menus` | Daftar menu | PK `menu_id` |
| `ingredients` | Bahan baku | PK `ingredient_id` |
| `menu_ingredients` | Resep (menu dan bahan) | PK `menu_ingredient_id`; FK `menu_id`, `ingredient_id` |
| `orders` | Pesanan (satu per struk) | PK `order_id`; FK `user_id` |
| `order_details` | Isi pesanan (satu baris per menu) | PK `orderdetail_id`; FK `order_id`, `menu_id` |

Hubungan antar tabel:

```
users ──< orders ──< order_details >── menus ──< menu_ingredients >── ingredients
```

Status pesanan pada `orders.status_order` hanya boleh `menunggu`, `diproses`, `selesai`, atau `batal`.

## Daftar halaman

| Halaman | Alamat | Keterangan |
|---|---|---|
| Cover | `/` | Pengenalan dan tombol masuk atau daftar |
| Login | `/login` | Masuk dengan NIM atau email |
| Daftar akun | `/register` | Membuat akun baru |
| Beranda dan menu | `/beranda` | Katalog menu |
| Detail menu | `/menu/detail` | Info menu dan pilihan jumlah |
| Keranjang | `/keranjang` | Daftar pilihan dan checkout |
| Pesanan | `/pesanan` | Pesanan aktif dan riwayat |

Semua alamat halaman diawali `http://localhost/SantapIn/public/index.php`.

## REST API

**Alamat dasar:** `http://localhost/SantapIn/public/index.php`

Semua balasan berformat JSON:

```json
{ "status": "success", "message": "Detail menu.", "data": { "id": "M003", "nama": "Mie Ayam" } }
```

```json
{ "status": "error", "message": "Data tidak valid.", "errors": { "nim": "NIM harus berupa angka (6-20 digit)." } }
```

### Endpoint

| Metode | Endpoint | Login | Fungsi | Kode status |
|---|---|---|---|---|
| GET | `/api/menu` | Tidak | Daftar menu; opsional `?kategori=Minuman` | 200 |
| GET | `/api/menu/{id}` | Tidak | Detail satu menu | 200, 404 |
| POST | `/api/register` | Tidak | Mendaftarkan akun | 201, 400, 409 |
| POST | `/api/login` | Tidak | Masuk dan membuat sesi | 200, 400, 401 |
| POST | `/api/logout` | Tidak | Keluar | 200 |
| GET | `/api/pesanan` | Ya | Daftar pesanan milik pengguna; opsional `?status=aktif` atau `riwayat` | 200, 401 |
| POST | `/api/pesanan` | Ya | Membuat pesanan | 201, 400, 401 |
| PATCH | `/api/pesanan/{kode}` | Ya | Mengubah status menjadi `selesai` atau `batal` | 200, 400, 401, 404, 409 |

Endpoint bertanda **Login = Ya** hanya dapat dipakai setelah `POST /api/login` berhasil. Autentikasi memakai session PHP, jadi klien harus menyimpan cookie sesi (Postman melakukannya otomatis).

### Kode status

| Kode | Arti | Contoh |
|---|---|---|
| 200 | OK | Data berhasil dibaca atau diubah |
| 201 | Created | Akun atau pesanan berhasil dibuat |
| 400 | Bad Request | Isian kosong atau tidak valid |
| 401 | Unauthorized | Belum login atau kata sandi salah |
| 404 | Not Found | Menu atau pesanan tidak ada |
| 405 | Method Not Allowed | Metode tidak didukung, misalnya `DELETE /api/pesanan/{kode}` |
| 409 | Conflict | NIM/email sudah terdaftar, atau pesanan sudah selesai |
| 500 | Server Error | Kesalahan server, misalnya MySQL mati |

### Contoh request dan response

**Registrasi:** `POST /api/register`

```json
{ "nama": "Budi Santoso", "nim": "1313000001", "email": "budi@mhs.unj.ac.id", "password": "Rahasia2026x" }
```

Response `201 Created`:

```json
{
  "status": "success",
  "message": "Akun berhasil dibuat.",
  "data": { "user_id": "U001", "nama": "Budi Santoso", "nim": "1313000001", "email": "budi@mhs.unj.ac.id" }
}
```

**Login:** `POST /api/login`

```json
{ "identitas": "1313000001", "password": "Rahasia2026x" }
```

Response `200 OK`:

```json
{ "status": "success", "message": "Login berhasil.", "data": { "user_id": "U001", "nama": "Budi Santoso" } }
```

**Buat pesanan:** `POST /api/pesanan` (setelah login)

```json
{ "items": [ { "menu_id": "M003", "jumlah": 2 }, { "menu_id": "M005", "jumlah": 1 } ] }
```

Response `201 Created`:

```json
{
  "status": "success",
  "message": "Pesanan berhasil dibuat.",
  "data": {
    "kode": "SP-0001", "tanggal": "5 Des 2026", "status": "Dipesan", "total": 37000,
    "items": [
      { "nama": "Mie Ayam", "jumlah": 2, "harga": 15000 },
      { "nama": "Es Jeruk", "jumlah": 1, "harga": 7000 }
    ]
  }
}
```

**Ubah status:** `PATCH /api/pesanan/SP-0001`

```json
{ "status": "selesai" }
```

Response `200 OK` memuat pesanan dengan `status` bernilai `Selesai`. Mengirim ulang perubahan pada pesanan yang sudah selesai dibalas `409 Conflict`.

Dokumentasi lengkap ada di [`postman/API_SantapIn.md`](postman/API_SantapIn.md).

## Pengujian dengan Postman

Koleksi **SantapIn REST API** berisi **22 skenario** dalam tiga folder, mencakup kasus berhasil dan gagal.

| Folder | Jumlah | Skenario |
|---|---|---|
| 1. Menu | 4 | API-01 sampai API-04 |
| 2. Akun | 5 | API-05 sampai API-09 |
| 3. Pesanan | 13 | API-10 sampai API-22 |

**Langkah:**

1. Buka Postman, tekan **Ctrl+O**, pilih **files**, lalu pilih `postman/SantapIn.postman_collection.json`.
2. Klik koleksi **SantapIn REST API**, buka tab **Variables**, dan pastikan `baseUrl` sesuai alamat dasar di atas.
3. Jalankan request **berurutan** dari folder 1 sampai 3. Beberapa request bergantung pada request sebelumnya (misalnya login sebelum membuat pesanan).
4. Lihat hasil uji otomatis pada tab **Test Results** (PASS berwarna hijau).
5. Untuk menjalankan semuanya sekaligus, klik kanan koleksi lalu pilih **Run collection**.

**Catatan:**

- Variabel `nim`, `email`, dan `kode` terisi otomatis, tidak perlu diubah.
- Setiap pengiriman *POST buat pesanan* membuat satu pesanan baru, jadi jangan dikirim berulang.
- Skenario dengan kode 400, 401, 404, 405, dan 409 adalah **kasus gagal yang disengaja**; dinyatakan lulus bila server menolak dengan kode dan pesan yang benar.
- Bukti tangkapan layar tiap skenario ada pada lampiran laporan akhir.

## Pemecahan masalah

| Gejala | Penyebab | Cara mengatasi |
|---|---|---|
| Halaman menampilkan "404 - Halaman belum tersedia" | Nama folder pada alamat tidak sama dengan nama folder di `htdocs`, atau Apache melayani berkas lama | Samakan nama folder, salin berkas terbaru, muat ulang |
| Peramban tidak dapat terhubung | Apache belum berjalan | Nyalakan Apache dan MySQL di XAMPP |
| Layar galat database (PDOException) atau balasan API 500 | MySQL mati, atau basis data `santapin` belum diimpor | Nyalakan MySQL dan impor `database/santapin.sql` |
| Tampilan tanpa gaya atau gambar tidak muncul | Alamat tidak lewat `public/index.php` | Buka alamat lengkap `.../SantapIn/public/index.php` |
| Request pesanan di Postman dibalas 401 | Sesi login hilang atau urutan request diacak | Jalankan ulang `POST /api/login`, lalu lanjutkan |
| `PATCH` dibalas 404 | Variabel `kode` kosong | Kirim `POST /api/pesanan` satu kali agar `kode` terisi |
| Tidak bisa dibuka dari handphone | IP salah atau firewall | Lihat bagian [Membuka dari handphone](#membuka-dari-handphone) |

## Batasan

- Aplikasi berfokus pada pengguna mahasiswa (pembeli). Halaman dan peran penjual belum diimplementasikan.
- Perlindungan CSRF pada formulir belum diterapkan.
- Tombol **Keluar** belum ada pada antarmuka. Logout tersedia pada rute `/logout` dan `POST /api/logout`.
- Pembayaran dilakukan langsung di kantin, tidak ada pembayaran digital.
- Pengujian dilakukan pada server lokal dengan data demo.

---
## Lisensi

Proyek ini dikembangkan untuk keperluan akademik pada mata kuliah Perancangan dan Pemrograman Web, Program Studi Ilmu Komputer, Universitas Negeri Jakarta, tahun 2026 oleh **Kelompok 6**.
