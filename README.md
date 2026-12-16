# Academic Care

Academic Care adalah proyek UAS Kelompok 1 Ilmu Komputer UNJ untuk mata kuliah Perancangan dan Pemrograman Web serta Basis Data. Mahasiswa mengajukan konsultasi, tutoring, atau paket modul cetak. Mentor mencatat sesi. Admin Operasional menangani jadwal, verifikasi, dan stok. Admin Keuangan mencatat simulasi pencairan honor.

MVP memakai satu peran per akun, paling banyak satu sesi individual atau satu judul modul untuk tiap pengajuan, serta akun dan data demo. Formulir web dan empat endpoint REST berbagi aturan T1–T11 pada service PHP.

## Prasyarat

- PHP 8.1+ 64-bit dengan PDO MySQL, mbstring, dan session.
- Apache 2.4 dengan mod_rewrite dan akses konfigurasi direktori.
- MariaDB 10.4+ atau MySQL 8.0.16+ dengan InnoDB dan penerapan CHECK. Uji proyek memakai MariaDB 10.4.32.
- XAMPP untuk Apache, PHP, dan MariaDB. Visual Studio Code dapat digunakan untuk membuka folder proyek.
- Node.js 20+ dan Playwright untuk pengujian browser. Aplikasi tidak membutuhkan Node.js, Composer, atau layanan eksternal.

Validasi Windows memakai XAMPP dengan Apache 2.4.58, PHP 8.2.12 x64, dan MariaDB 10.4.32.

## Pembaruan PDF dan Bantuan Pengguna

- **Modul digital.** Dari detail **Modul dan Stok**, Admin Operasional bisa menambahkan atau mengganti satu PDF per judul. Mahasiswa, Mentor, dan Admin Operasional yang masuk bisa mengunduh PDF untuk modul aktif melalui **Katalog Modul**.
- **Bukti pembayaran tutor.** Dari detail honor, Admin Keuangan bisa menambahkan atau mengganti satu PDF bukti. Unggah dokumen arsip dilakukan terpisah dari perubahan status pencairan. Akses bukti dibatasi ke Admin Keuangan.
- **Bantuan Pengguna.** Gunakan menu **Bantuan** atau tautan panduan di halaman fitur untuk melihat langkah penggunaan dan penjelasan status.

Batas unggahan adalah **5 MiB per berkas PDF**. Berkas disimpan dalam folder privat `storage/pdf/`. Pertahankan DocumentRoot di folder `public`. Saat memindahkan instalasi dengan dokumen yang sudah diunggah, pindahkan juga folder privat dan database instalasinya. Pengguna Apache memerlukan izin tulis pada folder penyimpanan tersebut.

**Instalasi yang sudah punya database.** Impor `database/upgrade_pdf.sql` melalui tab **Import** di phpMyAdmin. Migrasi menambahkan tabel lampiran dan bisa dijalankan ulang. Untuk instalasi baru, `skema.sql` sudah mencakup tabel PDF.

## Instalasi XAMPP

1. Ekstrak paket lengkap. Buka folder `academic-care` di Visual Studio Code dan terminal. Simpan folder proyek di luar direktori web yang terbuka.
2. Hidupkan MariaDB dari XAMPP Control Panel. Impor `database/skema.sql` lalu `database/demo.sql` di phpMyAdmin. Alternatif CLI dari root proyek:

   ```powershell
   & C:\xampp\mysql\bin\mysql.exe -u root -e "SOURCE database/skema.sql; SOURCE database/demo.sql;"
   ```

   Tambahkan `-p` untuk akun basis data dengan kata sandi. Nama skema demo adalah `academic_care_demo`. Jalankan `SELECT VERSION(), @@check_constraint_checks;` pada MariaDB untuk memeriksa versi dan penerapan CHECK. Lihat [panduan basis data](docs/DATABASE.md) untuk detail fixture dan verifikasi.
3. Konfigurasi lokal membaca `config/database.example.php`. Nilai bawaan memakai `127.0.0.1:3306`, skema `academic_care_demo`, dan akun XAMPP `root` dengan kata sandi kosong. Untuk konfigurasi berbeda, salin sebagai `config/database.php` dan ubah nilai `dsn`, `username`, dan `password`. Alternatifnya, tetapkan variabel proses `ACADEMIC_CARE_DSN`, `ACADEMIC_CARE_DB_USER`, dan `ACADEMIC_CARE_DB_PASSWORD`.
4. Di Apache `conf/httpd.conf`, aktifkan `LoadModule rewrite_module modules/mod_rewrite.so`. Tambahkan konfigurasi berikut atau letakkan VirtualHost di `conf/extra/httpd-vhosts.conf` setelah mengaktifkan Include yang sesuai. Sesuaikan kedua path contoh dengan lokasi ekstraksi.

   ```apache
   Listen 127.0.0.1:8081
   <VirtualHost 127.0.0.1:8081>
       ServerName localhost
       DocumentRoot "C:/proyek/academic-care/public"
       <Directory "C:/proyek/academic-care/public">
           Options -Indexes +FollowSymLinks
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```

5. Jalankan `C:\xampp\apache\bin\httpd.exe -t` untuk memeriksa konfigurasi, kemudian mulai ulang Apache. Buka `http://127.0.0.1:8081/beranda`.

### Akses dari konfigurasi htdocs bawaan

Dengan DocumentRoot bawaan `htdocs`, gunakan Apache Alias untuk memublikasikan hanya folder `public` dari lokasi ekstraksi di luar `htdocs`. Tambahkan konfigurasi ini dan mulai ulang Apache. Pastikan mod_alias dan mod_rewrite aktif.

```apache
Alias "/academic-care/" "C:/proyek/academic-care/public/"
<Directory "C:/proyek/academic-care/public">
    Options -Indexes +FollowSymLinks
    AllowOverride All
    Require all granted
    SetEnv ACADEMIC_CARE_BASE /academic-care
</Directory>
```

Buka `http://127.0.0.1/academic-care/beranda`. Jika Apache memerlukan basis rewrite untuk Alias, tambahkan `RewriteBase /academic-care/` sesudah `RewriteEngine On` di `public/.htaccess`. Pakai satu opsi publikasi Apache.

## Akun demo

Semua akun memakai kata sandi demo `DemoCare!2026`.

| Peran | Email |
|---|---|
| Mahasiswa | `rani@academiccare.test` |
| Mahasiswa kedua | `dimas@academiccare.test` |
| Mentor | `nara@academiccare.test` |
| Mentor kedua | `bima@academiccare.test` |
| Admin Operasional | `operasional@academiccare.test` |
| Admin Keuangan | `keuangan@academiccare.test` |

Ikuti [panduan demo](docs/DEMO_GUIDE.md) untuk urutan presentasi PPW dan Basis Data.

Untuk membuat ulang hash saat mengganti kredensial demo, jalankan `php database/hash_demo_password.php` melalui CLI dan berikan kata sandi demo melalui stdin. Salin hasil hash ke fixture `database/demo.sql`. Akun demo yang sudah terimpor tetap menggunakan hash lama sampai data diubah atau diimpor ulang.

## Struktur proyek

| Direktori | Isi |
|---|---|
| `app/Controllers` dan `routes` | Controller serta registrasi route web dan API |
| `app/Core`, `Middleware`, `Validators`, `Helpers` | Bootstrap, autentikasi, CSRF, validasi dan fungsi presentasi |
| `app/Models` dan `Services` | Akses PDO dan transaksi bisnis |
| `app/Views` dan `public` | Template PHP, front controller, CSS dan JavaScript |
| `config` dan `database` | Contoh koneksi, skema, data demo, reset, dan pemeriksaan SQL |
| `tests`, `postman`, `evidence` | Pengujian lokal, koleksi REST, dan bukti eksekusi |
| `docs` | Panduan teknis, pengujian, keputusan implementasi, dan demo |

## REST, reset, dan pengujian

| Metode dan path | Fungsi |
|---|---|
| `POST /api/pengajuan` | Buat pengajuan dari akun mahasiswa |
| `GET /api/pengajuan/{id}` | Lihat detail dan riwayat dengan pemeriksaan akses |
| `PATCH /api/pengajuan/{id}/status` | Jalankan keputusan pengajuan |
| `PATCH /api/sesi/{id}/status` | Catat pelaksanaan atau tutup sesi |

Impor kedua JSON di `postman/`. Atur `base_url` sesuai alamat Apache. Pakai cookie jar Postman dan jalankan urutan pengambilan token dan login pada koleksi. Domain `localhost` dan `127.0.0.1` memiliki cookie terpisah. Lihat [kontrak REST](docs/API_DOCUMENTATION.md).

**Reset menghapus data simulasi dalam skema `academic_care_demo`.** Dari root proyek pada server demo:

```powershell
& C:\xampp\mysql\bin\mysql.exe -u root -e "SOURCE database/reset_demo.sql; SOURCE database/demo.sql;"
```

Seed membuat jadwal relatif terhadap saat impor. Jalankan reset sebelum kumpulan pengujian yang mengubah fixture.

Reset SQL juga menghapus metadata lampiran demo. Berkas privat yang kehilangan metadata tetap ada di `storage/pdf/` dan dapat dibersihkan secara terpisah pada instalasi demo.

```powershell
& C:\xampp\php\php.exe tests/unit/core.php
& C:\xampp\php\php.exe tests/unit/domain.php
& C:\xampp\php\php.exe tests/integration/database.php
$env:AC_BASE_URL = 'http://127.0.0.1:8081'
$env:AC_PHP = 'C:/xampp/php/php.exe'
$env:AC_TEST_MUTATE = '1'
node tests/integration/http.mjs
```

Untuk mengulang uji unggah dan unduh PDF, jalankan `node tests/integration/pdf-http.mjs` pada database demo terisolasi yang baru diimpor dan sudah mendapat migrasi PDF. Suite ini mengubah data demo.

Suite HTTP membutuhkan Apache multithread untuk uji serentak. Jalankan reset sekali lagi sebelum suite browser. Untuk browser, pasang Playwright pada lingkungan pengujian, lalu jalankan `node tests/e2e/browser.mjs`. Tetapkan `AC_PLAYWRIGHT` ke lokasi paket apabila berada di luar folder proyek, dan `AC_BROWSER` ke executable Chrome jika menggunakan browser sistem. Lihat [laporan uji](docs/TEST_REPORT.md) untuk pengujian domain, konfigurasi variabel, dan bukti.

## Pemecahan masalah

- **Aplikasi mengembalikan 500.** Cek port MariaDB, skema, kredensial, serta ekstensi PDO MySQL di `php.ini`. Kode laporan pada respons dapat dicocokkan dengan log PHP.
- **Route seperti /masuk mengembalikan 404 Apache.** Cek mod_rewrite, `AllowOverride All`, file `public/.htaccess`, dan DocumentRoot atau Alias.
- **Form atau REST mengembalikan 403 CSRF.** Muat ulang form dan masuk kembali bila perlu. Di klien REST, gunakan cookie login dan token dari Beranda setelah rotasi sesi.
- **Form pencatatan mentor belum tampil.** Cek mentor yang ditugaskan, jam mulai dalam WIB, dan status sesi. Fixture #501 siap dicatat setelah impor demo.
- **Unggahan PDF gagal.** Cek jenis berkas, batas 5 MiB, dan pesan di formulir. Pada server dengan konfigurasi PHP khusus, periksa `upload_max_filesize`, `post_max_size`, dan izin tulis ke `storage`.
- **Gagal impor ulang data demo.** Reset skema demo terlebih dahulu untuk mengosongkan ID fixture.
