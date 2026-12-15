> Arsip dokumentasi MATRAS sebelum penggabungan. Perintah, cakupan fitur, dan hasil tes di sini bukan hasil MATRA-FINAL. Gunakan ../FINAL.md untuk panduan terkini.

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Log pengerjaan controller

### 28 November 2026

- Menambahkan login dan logout berbasis sesi Laravel, serta pembatasan akses Admin dan PJ.
- Melengkapi CRUD akun, mata kuliah, dosen, ruang, dan penugasan PJ.
- Menambahkan jadwal mingguan, konfirmasi PJ, dan pelepasan otomatis slot yang belum dikonfirmasi sampai H-1 pukul 23:59 WIB.
- Menambahkan pengajuan dan review booking. Persetujuan menetapkan slot sebagai `RESERVED` dan menolak permintaan pesaing dalam satu transaksi.
- Menyediakan API publik untuk ruang dan pertemuan, serta dashboard sesuai role.

Pengujian mencakup sesi dan pembatasan role lewat Postman CLI, validasi CRUD, dan dua persetujuan booking bersamaan pada MariaDB terpisah. Hanya satu booking berhasil disetujui.

## Integrasi login frontend — 13 Desember 2026

Branch `integration/matra` melayani HTML frontend dan API melalui Laravel pada origin yang sama. Jalankan dari folder repositori:

```powershell
& 'C:\Rapid\XAMPP\php\php.exe' artisan serve
```

Buka `http://127.0.0.1:8000/loginPJ.html` atau `http://127.0.0.1:8000/loginAdmin.html`. Gunakan email dan password akun pada database lokal. Role dari server menentukan dashboard tujuan. Untuk alur ini, buka halaman melalui server Laravel agar cookie sesi dan CSRF tersedia.

- `GET /api/csrf-token` menyediakan token CSRF untuk permintaan yang mengubah data.
- `POST /api/login` menerima `email` dan `password`, lalu membuat sesi.
- `GET /api/me` mengembalikan `data` berisi `id`, `name`, dan `role`, atau `401` jika belum login.
- `POST /api/logout` membatalkan sesi dan mengembalikan `204`.

Identitas dan akses dashboard memakai sesi Laravel. Integrasi master data dijelaskan pada bagian berikut.

## Struktur halaman dan aset

Halaman aktif berada di `resources/views/frontend/*.blade.php`. JavaScript berada di `public/assets/js`, CSS di `public/assets/css`, dan gambar di `public/assets/images`. Folder `frontend` di root repo sudah dipindahkan dan dihapus setelah kosong.

Route pada `routes/web.php` merender Blade. URL halaman lama, seperti `/loginPJ.html` dan `/dashboardAdmin.html`, tetap digunakan. Dashboard tetap melewati middleware autentikasi/role dan memakai `Cache-Control: no-store`. Aset dimuat dengan helper Blade `asset()` dan dilayani langsung dari `public`.

Untuk memperbarui frontend, edit view dan aset di lokasi baru. Aset aktif saat ini berupa JavaScript/CSS biasa, sehingga tidak memerlukan bundling Vite. Server harus memakai folder `public` sebagai document root; `public/index.php` tetap menjadi entry point Laravel.

Verifikasi setelah pemindahan: kompilasi Blade berhasil, 14 tes backend lulus dengan 212 assertions, serta pemeriksaan browser untuk aset, autentikasi, halaman publik, dan workflow jadwal/booking dilakukan pada database QA terpisah.

## Integrasi master data dan penugasan PJ (13 Desember 2026)

Admin dapat mengelola akun, mata kuliah, dosen, ruang, serta penugasan PJ melalui dashboard. Halaman tersebut membaca dan menyimpan data lewat API Laravel, dengan pagination, validasi server, dan penolakan penghapusan data yang masih digunakan.

Urutan penggunaan: siapkan akun ber-role `PJ` dan mata kuliah, lalu buka **Daftar Penugasan PJ** untuk menentukan akun, mata kuliah, serta periode tugas. PJ melihat penugasannya pada **Identitas & Akses** melalui `GET /api/my-assignments`. Endpoint ini hanya mengambil penugasan milik akun yang sedang login. Tombol **Perbarui data** mengambil perubahan terbaru dari server.

Tanggal penugasan dikirim sebagai `YYYY-MM-DD` atau `null` untuk tanggal akhir yang tidak ditentukan. Kode master data, role akun, serta pasangan akun dan mata kuliah pada penugasan mengikuti aturan perubahan yang sudah ada pada controller.

Tahap master data dilanjutkan dengan integrasi alur berikut. Logika simulasi dan tombol reset simulasi sudah dikeluarkan dari dashboard aktif.

Lihat [catatan implementasi dan pengujian master data](docs/integrasi-master-data.md).

## Integrasi jadwal, booking, publik, dan dashboard (13 Desember 2026)

Alur inti frontend sudah memakai API Laravel:

- Admin membuat jadwal mingguan dari mata kuliah, dosen, dan ruang yang tersimpan. Backend menghasilkan pertemuan per tanggal dan menolak bentrok ruang atau dosen.
- PJ melihat pertemuan sesuai penugasannya, mengonfirmasi sampai H-1 pukul 23:59:59 WIB, dan dapat melepas ruang sebelum jam mulai, termasuk setelah konfirmasi pada hari H.
- Pencarian menampilkan ruang dan status slot dari server. Ruang tanpa slot tidak otomatis dapat diajukan. Pengajuan memakai seluruh interval slot asal.
- PJ mengajukan peminjaman untuk mata kuliah yang ditugaskan pada tanggal slot, lalu memeriksa status dan detail pengajuannya sendiri.
- Admin menyetujui atau menolak pengajuan. Persetujuan menetapkan slot sebagai RESERVED dan menolak pesaing PENDING dalam satu transaksi.
- Publik dapat membuka pencarian, detail ruang, serta `jadwalRuangan.html` tanpa login. Respons publik tidak memuat kontak akun, tujuan pengajuan, atau identitas pemohon.
- Ringkasan Admin dan PJ memakai hitungan database. Data dashboard tidak lagi disimpan sebagai simulasi di localStorage.

Jalankan server dan scheduler pada dua terminal di folder repo:

```powershell
& 'C:\Rapid\XAMPP\php\php.exe' artisan serve
```

```powershell
& 'C:\Rapid\XAMPP\php\php.exe' artisan schedule:work
```

Scheduler menjalankan `occurrences:sync-status` setiap menit untuk menyimpan AVAILABLE, IN_PROGRESS, dan COMPLETED sesuai waktu. API tetap menghitung status efektif saat membaca sehingga batas konfirmasi dan booking tidak bergantung pada kecepatan scheduler. Gunakan `artisan occurrences:sync-status` untuk menjalankannya sekali.

Pelaporan, penutupan ruang, pemindahan alokasi, audit aktivitas, serta pembatalan booking belum memiliki alur lengkap yang disepakati pada rancangan ini. Halaman terkait diberi keterangan belum tersedia dan tidak menjalankan perubahan simulasi.

Pengujian otomatis: **14 tes / 198 assertions lulus pada SQLite terpisah**, ditambah uji browser alur lengkap dan regresi autentikasi serta master data. Pembacaan sembilan kombinasi controller/role juga lulus pada MySQL lokal. Suite perubahan data pada MySQL uji belum dijalankan karena akun lokal tidak memiliki izin membuat database uji baru.

Lihat [kontrak API, keputusan rancangan, dan hasil pengujian integrasi](docs/integrasi-workflow.md).

Untuk pemeriksaan bersama tim, ikuti [panduan uji manual melalui frontend](docs/panduan-uji-manual.md), termasuk data uji tiga PJ, urutan keputusan booking, hasil yang diharapkan, dan tabel pencatatan temuan.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
