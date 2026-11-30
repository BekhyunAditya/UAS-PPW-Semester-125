# Kleanly

**Jasa bersih-bersih rumah, gedung, dan acara dengan hasil yang bersih dan memuaskan di setiap order.**

Kleanly adalah website pemesanan jasa kebersihan sekaligus sistem operasional kantor sebuah PT simulasi: pelanggan memesan dan memantau order, sementara perusahaan mengelola karyawan, gudang alat dan bahan, penggajian, bagi hasil, dan laporan laba.

Proyek UAS **Perancangan dan Pemrograman Web**, Program Studi Ilmu Komputer, Universitas Negeri Jakarta (2026).

**Kelompok:** `3` | **Dosen:** `[nama dosen]`

> **Status:** tahap perancangan (wireframe, user flow, struktur MVC, daftar endpoint, ERD). Skema database dan beberapa file inti backend (`Core/Database`, `Core/Model`, `Models/Pesanan`) sudah ditulis dan diuji. Sisa aplikasi dibangun mulai tahap implementasi. Bagian yang belum tersedia ditandai di bawah.

---

## Daftar isi

1. [Latar belakang](#latar-belakang)
2. [Pengguna dan peran](#pengguna-dan-peran)
3. [Fitur](#fitur)
4. [Layanan dan cara menghitung harga](#layanan-dan-cara-menghitung-harga)
5. [Simulasi operasional PT](#simulasi-operasional-pt)
6. [Alur status pesanan](#alur-status-pesanan)
7. [Teknologi dan arsitektur](#teknologi-dan-arsitektur)
8. [Struktur repositori](#struktur-repositori)
9. [Menjalankan database](#menjalankan-database)
10. [Menjalankan aplikasi](#menjalankan-aplikasi)
11. [REST API](#rest-api)
12. [Pengujian](#pengujian)
13. [Dokumentasi](#dokumentasi)
14. [Tim dan pembagian peran](#tim-dan-pembagian-peran)
15. [Alur kerja Git](#alur-kerja-git)
16. [Roadmap](#roadmap)
17. [Etika akademik](#etika-akademik)

## Latar belakang

Pemesanan jasa bersih-bersih untuk rumah, gedung, atau acara biasanya lewat chat atau telepon. Harga ditanyakan satu per satu, jadwal mudah bentrok, dan kualitas hasil tidak terpantau. Di sisi perusahaan, stok bahan, peminjaman alat, penggajian, dan bagi hasil sering dicatat manual sehingga biaya dan laba per order tidak jelas.

Kleanly menyatukan keduanya: pelanggan mendapat estimasi harga otomatis dan status pesanan yang jelas, sedangkan perusahaan mendapat pencatatan gudang, gaji, dan laba yang rapi.

## Pengguna dan peran

| Peran | Kegunaan |
| --- | --- |
| Pelanggan | Memilih layanan, melihat estimasi harga, memesan, membayar (simulasi), memantau status, dan memberi ulasan. |
| Admin (staf kantor) | Mengonfirmasi pembayaran, menugaskan karyawan dan alat, mencatat pengambilan dan pengembalian barang di gudang, mengelola stok, membuat slip gaji, dan melihat laporan. |
| Petugas (karyawan lapangan) | Melihat tugas, mengambil alat dan bahan di kantor, mengerjakan order, dan melihat slip gaji. Satu petugas per order bertugas sebagai ketua tim. |

## Fitur

**Inti**
1. Pemesanan dengan estimasi harga otomatis menurut jenis tempat, ukuran, dan tingkat kotor.
2. Penugasan dan pelacakan pengerjaan (status, riwayat, ulasan).
3. Operasional kantor: gudang (peminjaman alat dan pengeluaran bahan), penggajian karyawan, bagi hasil per order, dan laporan laba rugi.

**Di luar cakupan MVP** (hanya dijelaskan di dokumen rancangan): pilihan kecepatan pengerjaan, layanan pra-acara dan petugas siaga, payment gateway nyata, peta/GPS, chat langsung, aplikasi mobile, absensi harian, BPJS dan pajak penghasilan, kuotasi dan survei lokasi, termin pembayaran, kontrak langganan, garansi bersih ulang, dan beberapa regu dalam satu pesanan. Pembayaran hanya simulasi.

## Layanan dan cara menghitung harga

| Jenis tempat | Metode hitung | Dasar harga |
| --- | --- | --- |
| Rumah | `paket` | Harga tetap per tipe rumah (kecil, sedang, besar) |
| Rumah | `per_area` | Jumlah area x harga area (kamar mandi, dapur, kamar tidur, ruang tamu, teras) |
| Kantor atau gedung | `per_m2` | Luas (m2) x tarif per m2 |
| Acara (Bersih Pasca-Acara) | `per_jam_orang` | Jumlah petugas x jam kerja x tarif |

```
total_harga  = dasar x faktor_kotor + biaya_tambahan
margin_kotor = total_harga - biaya_tambahan - biaya_bahan - biaya_alat
```

Tidak ada pilihan kecepatan pengerjaan: semua order diperlakukan sama dan dipesan minimal H+1.

| Faktor | Nilai demo |
| --- | --- |
| Tingkat kotor | Ringan x1,0, sedang x1,3, berat x1,8 (pemakaian bahan x1,0, x1,2, x1,5) |
| Biaya tambahan | Transport per zona (Rp 50.000 sampai Rp 150.000) dan pembuangan sampah (Rp 150.000) |
| Skema bayar | Di bawah Rp 2.000.000 dibayar penuh di muka; di atasnya DP 30% lalu pelunasan setelah selesai |

Contoh: kantor 500 m2, kotor sedang, transport zona 2 = 500 x Rp 3.000 x 1,3 + Rp 100.000 = **Rp 2.050.000** (DP Rp 615.000, pelunasan Rp 1.435.000).

> Semua tarif dan faktor adalah **data demo** yang disimpan di database dan bisa diubah Admin. Angka ini bukan harga pasar.

## Simulasi operasional PT

Kleanly diperlakukan sebagai PT kecil dengan kantor sendiri yang juga menjadi gudang.

- **Karyawan:** petugas adalah karyawan yang digaji perusahaan, bukan mitra lepas.
- **Barang:** alat adalah aset perusahaan yang dipinjam per order (dialokasikan, dipinjam, dikembalikan atau hilang). Bahan habis pakai dibeli, disimpan di gudang, lalu dikeluarkan per order sesuai resep.
- **Bagi hasil:** insentif = 20% dari margin kotor order, dibagi menurut bobot (ketua tim 1,5; anggota 1,0). Ada bonus kepuasan Rp 10.000 per karyawan jika rating ulasan 4 atau lebih.
- **Gaji bulanan:** gaji pokok + tunjangan + insentif order + bonus kepuasan - potongan yang disetujui.
- **Laba bersih bulanan:** jumlah kontribusi semua order selesai - gaji dan tunjangan - biaya operasional kantor.

Contoh satu order (sebagian rumah: 2 kamar mandi + 1 dapur, 2 karyawan): total Rp 195.000, bahan Rp 35.000, alat Rp 15.000, margin kotor Rp 145.000, pool insentif Rp 29.000 (ketua Rp 17.400, anggota Rp 11.600).

Tidak disimulasikan: BPJS, pajak penghasilan karyawan, lembur, THR, dan absensi harian. Potongan gaji untuk alat rusak atau hilang dibuat sederhana sebagai latihan alur; di usaha nyata hal ini diatur ketentuan ketenagakerjaan.

## Alur status pesanan

```
menunggu_pembayaran -> dibayar -> ditugaskan -> dikerjakan -> selesai
        |                |
        +-> dibatalkan <-+        (hanya sebelum ditugaskan)
```

- `dibayar`: pembayaran penuh atau DP dikonfirmasi Admin.
- `ditugaskan`: Admin memilih karyawan (satu ketua tim) dan alat; sistem memeriksa bentrok jadwal, stok bahan, dan ketersediaan alat.
- `dikerjakan`: hanya bisa setelah pengambilan alat dan bahan tercatat di kantor.
- `selesai`: insentif karyawan dihitung; pelunasan ditagih untuk skema DP.

## Teknologi dan arsitektur

Arsitektur **monolit MVC** yang dibangun sendiri tanpa framework: satu repositori, satu aplikasi, satu deploy. REST API tersedia sebagai route `/api` di aplikasi yang sama.

| Komponen | Pilihan |
| --- | --- |
| Backend | PHP 8.2 atau lebih baru, Native, dengan MVC buatan sendiri (front controller, Router, Database, Model dasar, Controller dasar) |
| Frontend | Bootstrap 5, HTML5, JavaScript murni (Fetch API); view berupa file PHP |
| Database | MySQL 8 , diakses lewat PDO dengan prepared statement |
| Autentikasi | Session PHP untuk halaman web dan API; peran diperiksa di Router |
| Pengujian | Postman untuk API; skrip uji PHP di folder `tests/` |
| Desain | Figma atau (wireframe), dbdiagram.io atau draw.io (ERD) |
| Kode dan deploy | Git dan GitHub; aplikasi di-deploy ke layanan hosting gratis yang mendukung PHP dan MySQL |

> GitHub Pages hanya untuk situs statis dan tidak menjalankan PHP, jadi GitHub dipakai untuk repositori, sedangkan aplikasi di-deploy ke layanan lain. Karena tanpa framework, keamanan dasar ditulis sendiri: prepared statement, `password_hash`, `htmlspecialchars` di View, dan token CSRF untuk form.

## Struktur repositori

Rencana struktur (file yang sudah ada ditandai):

```
kleanly/
├── app/
│   ├── Core/
│   │   ├── Database.php         
│   │   ├── Model.php            
│   │   ├── Router.php
│   │   ├── Controller.php
│   │   ├── Request.php
│   │   ├── Response.php
│   │   └── Auth.php
│   ├── Controllers/              # web, dan Api/ untuk JSON
│   ├── Models/                   # 21 model (Pesanan.php sudah ada, teruji)
│   └── Views/                    # layouts, pelanggan, admin, petugas, partials
├── config/
│   ├── config.example.php
│   └── config.php                # tidak di-commit
├── database/
│   ├── schema.sql                # skema 21 tabel (tersedia)
│   └── seed.sql                  # data demo katalog dan inventaris (tersedia)
├── public/
│   ├── index.php                 # front controller
│   ├── .htaccess
│   ├── css/
│   └── js/
├── routes/
│   ├── web.php
│   └── api.php
├── tests/
│   └── PesananTest.php           
├── docs/
│   ├── Dokumen-Rancangan-Kleanly.pdf
│   ├── BE-MVC-Kleanly.md
│   ├── wireframe/
│   ├── erd/
│   ├── postman/
│   └── logbook.md
├── .gitignore
└── README.md
```

## Menjalankan database

Bagian ini sudah bisa dipakai. Kebutuhan: MySQL 8.0.16 ke atas atau MariaDB 10.5 ke atas (versi lebih lama menerima aturan CHECK tetapi tidak menjalankannya).

```bash
# 1. Buat database
mysql -u root -p -e "CREATE DATABASE kleanly CHARACTER SET utf8mb4;"

# 2. Impor skema dan data demo
mysql -u root -p kleanly < database/schema.sql
mysql -u root -p kleanly < database/seed.sql
```

`seed.sql` berisi pengaturan, katalog layanan, area, tingkat kotor, bahan beserta resep, dan alat. **Akun pengguna dan karyawan demo tidak ada di seed.sql**; akun dibuat lewat seeder aplikasi karena password harus di-hash oleh aplikasi. Semua data adalah data demo, tanpa data pribadi nyata.

## Menjalankan aplikasi

> Belum tersedia di tahap perancangan. Langkah di bawah adalah rencana dan akan diperbarui setelah `public/index.php` dan Router dibuat.

Kebutuhan: PHP 8.2 atau lebih baru dengan ekstensi `pdo_mysql`, dan MySQL.

```bash
git clone <url-repo> kleanly
cd kleanly
cp config/config.example.php config/config.php    # isi koneksi database lokal
php -S localhost:8000 -t public                   # buka http://localhost:8000
```

Alternatif: taruh folder proyek di `htdocs` (XAMPP) atau `www` (Laragon) dan akses folder `public/`. Berkas `.htaccess` di `public/` mengarahkan semua URL ke `index.php`.

File `config/config.php` tidak boleh masuk repositori. Jangan memasukkan kredensial atau data pribadi nyata ke dalam repositori.

## REST API

Base URL: `/api`. Login membuat sesi PHP (cookie), jadi Postman otomatis mengirim cookie yang sama di request berikutnya. Semua respons berformat JSON:

```json
{
  "success": true,
  "message": "Pesanan berhasil dibuat",
  "data": { "id": 12, "status": "menunggu_pembayaran", "total_harga": 195000 }
}
```

Ringkasan kelompok endpoint (sekitar 60 endpoint; daftar lengkap beserta metode HTTP, akses, dan contoh request/response ada di dokumen rancangan):

| Kelompok | Contoh endpoint |
| --- | --- |
| Autentikasi | `POST /api/auth/login`, `GET /api/auth/me` |
| Katalog | `GET /api/layanan`, `GET /api/area`, `GET /api/tingkat-kotor` |
| Pesanan | `POST /api/pesanan/estimasi`, `POST /api/pesanan`, `PATCH /api/pesanan/{id}/status` |
| Penugasan dan karyawan | `POST /api/pesanan/{id}/penugasan`, `GET /api/karyawan`, `GET /api/karyawan/me/tugas` |
| Gudang | `GET /api/gudang/harian`, `POST /api/pesanan/{id}/pengambilan`, `PATCH /api/peminjaman-alat/{id}/kembali` |
| Penggajian dan keuangan | `POST /api/slip-gaji/generate`, `GET /api/pesanan/{id}/bagi-hasil`, `GET /api/laporan/laba-rugi` |

Kode status yang dipakai: `200`, `201`, `400`, `401`, `403`, `404`, `409` (bertentangan dengan alur, misalnya Mulai Kerja sebelum pengambilan tercatat), dan `422` (validasi gagal).

## Pengujian

- **Skrip uji PHP** (sudah ada): `php tests/PesananTest.php` menjalankan 26 skenario tanpa database (hitung harga untuk keempat metode, input tidak valid, transisi status). Dengan variabel `KLEANLY_TEST_DSN` yang menunjuk ke database lokal, 8 skenario database ikut berjalan (`buat()` mengabaikan kolom terlarang, `cari()`, dan parameter yang aman dari SQL injection). Jalankan bagian database hanya di database lokal.
- **Collection Postman** disimpan di `docs/postman/` (dibuat saat implementasi). Skenario minimal per endpoint: data valid, data tidak valid, tanpa login, peran tidak sesuai, ID tidak ada, dan perubahan status di luar alur.
- Skema database diuji dengan mengimpor `schema.sql` dan `seed.sql` di database kosong, lalu mencoba data yang melanggar constraint.

## Dokumentasi

Dokumen rancangan (`docs/Dokumen-Rancangan-Kleanly.pdf`) memuat studi kasus, tech stack, simulasi bisnis, wireframe per peran, user flow, struktur MVC, daftar endpoint, ERD, pembagian tugas, dan rencana presentasi. Panduan MVC backend per file ada di `docs/BE-MVC-Kleanly.md`. Logbook dan laporan perkembangan mingguan ada di `docs/logbook.md`.

## Tim dan pembagian peran

Kelompok dibagi menjadi Tim Frontend dan Tim Backend. Team Lead bertanggung jawab atas keduanya.

| Anggota | NIM | Tim | Tanggung jawab utama |
| --- | --- | --- | --- |
| `Muhammad Sakha A.` | `[nim]` | Team Lead (FE dan BE) | Jadwal, repositori, review dan merge, integrasi, presentasi mingguan |
| `Mufti Ali S.` | `[nim]` | Frontend | Halaman wireframe dan user flow Pelanggan |
| `Keya Dipa` | `[nim]` | Frontend | Halaman Pelanggan, Admin, dan Petugas, swimlane alur |
| `Dean` | `[nim]` | Backend | Struktur MVC, Router, Controller, Model |
| `Pasha` | `[nim]` | Backend | REST API, format respons, Postman |
| `Evan` | `[nim]` | Backend | Database, ERD, schema.sql, koordinasi dengan tim Basis Data |

## Alur kerja Git

- Branch utama: `main` (selalu bisa dijalankan). Pengembangan di `dev`.
- Tiap tugas dikerjakan di branch `fitur/<nama-fitur>`, lalu Pull Request ke `dev`.
- Pull Request di-review minimal oleh satu anggota lain; Team Lead yang merge ke `main`.
- Format commit: `feat: ...`, `fix: ...`, `docs: ...`.
- `config/config.php` dan file berisi kredensial masuk `.gitignore`.

## Roadmap

Tandai sesuai kemajuan kelompok.

- [T] Minggu 1: inisiasi, usulan proyek, repositori
- [T] Minggu 2: analisis kebutuhan dan proses bisnis
- [ ] Minggu 3: wireframe, user flow, struktur MVC, daftar endpoint, ERD
- [ ] Minggu 4: implementasi awal (Core, login, katalog, estimasi harga)
- [ ] Minggu 5: REST API dan pengujian Postman
- [ ] Minggu 6: penyempurnaan (gudang, penggajian, laporan)
- [ ] Minggu 7: finalisasi dan dokumentasi
- [ ] Minggu 8: UAS dan demo

## Etika akademik

Seluruh kode ditulis dan dipahami oleh anggota kelompok. Bantuan AI atau referensi eksternal ditinjau, diuji, dan diungkapkan sesuai arahan dosen. Setiap anggota siap menjelaskan dan mengubah kontribusinya saat demo.