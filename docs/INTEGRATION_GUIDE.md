# Panduan integrasi dan paket

`01_Academic_Care_Full_Project.zip` memuat aplikasi lengkap. Ekstrak arsip ke satu direktori proyek dan ikuti [README utama](../README.md). `public/` adalah document root. Direktori lain tetap satu tingkat di atasnya agar konfigurasi, kelas PHP dan SQL berada di luar jangkauan HTTP.

## Isi dan dependensi

| Paket | Direktori dan berkas utama | Yang dibutuhkan |
| --- | --- | --- |
| 01 Full Project | Source code, konfigurasi contoh, skema dan demo, dokumentasi, pengujian, Postman dan bukti | PHP, Apache, dan MariaDB/MySQL lokal |
| 02 Frontend | `app/Views/`, `public/css/`, `public/js/`, `public/assets/` dan panduan frontend | Helper, Controller web dan DTO dari PHP |
| 03 Backend | `app/` bagian Core, Controller web, Model, Service, Middleware, Helper dan Validator serta `public/index.php`, konfigurasi, dan route web | Views dan aset dari Frontend, DB, serta Controller/route API untuk pintu masuk REST |
| 04 Database | `database/` dan dokumen ERD, kamus data, constraint dan normalisasi | MariaDB/MySQL InnoDB |
| 05 REST API dan Postman | Controller dan route API, Collection, Environment dan dokumentasi API | Front controller, sesi web, service, dan data demo untuk login |
| 06 Documentation | Panduan, laporan dan rujukan instalasi | Source code untuk membuka berkas yang dirujuk |
| 07 Testing Evidence | Hasil pengujian dan tangkapan layar eksekusi | Proyek terintegrasi untuk mengulang hasil |

Arsip komponen mempertahankan lokasi relatif yang sama. Untuk menyatukan perubahan kelompok, mulai dari paket lengkap. Salin berkas dari paket komponen ke root yang sama dan tinjau berkas yang bertumpang tindih. Simpan setting pribadi di `config/database.php` atau environment dan pertahankan `config/database.example.php` sebagai contoh bersama.

## Kontrak antarbagian

- **Frontend dan PHP.** Controller mengirim akun aktif sebagai `$actor`, data tampilan bernama `$applications`, `$application`, `$sessions`, `$session`, `$modules`, `$module`, `$honors` atau `$honor` sesuai halaman. `Response::view()` menyediakan flash, isian lama, dan kesalahan per kolom. Pengajuan detail berisi `sesi`, `modul`, dan `riwayat`. Daftar memakai alias `jenis_layanan`, `mahasiswa_nama`, `mentor_nama`, dan `modul_judul` sesuai data. Form POST memakai `_csrf` dan nama kolom yang diterima validator.
- **Web dan REST.** `PengajuanService` dan `SesiService` menangani transisi untuk kedua pintu masuk. Rute web membalas melalui redirect dan flash. REST menerima cookie `ACADEMIC_CARE`. Operasi POST dan PATCH memakai JSON dan header `X-CSRF-Token`. Token formulir login berbeda dari token sesi setelah login. Detail API melepas atribut kendali tombol web.
- **PHP dan basis data.** `App\Core\Database` memakai DSN PDO dalam `config/database.example.php` dengan override konfigurasi lokal. PHP mengirim ID akun dari sesi dan mengikat nilai input ke query. Skema memakai nama tabel, ENUM, foreign key dan unique constraint yang dijelaskan di [DATABASE.md](DATABASE.md).
- **Zona waktu.** Form jadwal memakai WIB. API menerima ISO 8601 dengan offset. Basis data menyimpan UTC. Label waktu pada halaman ditampilkan dalam WIB.

## Pemeriksaan setelah penggabungan

1. Impor `skema.sql` dan `demo.sql` pada skema simulasi kosong. Buka beranda dan masuk dengan satu akun dari setiap peran.
2. Buat dan lacak pengajuan. Jalankan satu alur sesi hingga pencairan serta satu alur paket hingga perubahan saldo. Cek query `database/verification.sql`.
3. Impor Collection dan Environment, lalu atur URL dasar ke lokasi proyek sesuai konfigurasi instalasi. Cek dokumentasi variabel dan jalankan setiap alur dengan akun peran yang sesuai.
4. Jalankan `php tests/unit/domain.php`. Untuk `php tests/integration/domain.php`, tetapkan `AC_TEST_DB` ke skema uji tersendiri dengan skema dan fixture yang sama. Atur `AC_DB_HOST`, `AC_DB_PORT`, `AC_DB_USER`, dan `AC_DB_PASSWORD` bila berbeda dari nilai lokal standar. Tes ini membuat data uji dan sementara mengubah tarif, kemudian mengembalikannya.
5. Cocokkan hasil dengan [laporan pengujian](TEST_REPORT.md) dan bukti yang disertakan.

Saat membuat skema uji terpisah, ganti nama skema di salinan `skema.sql` dan `demo.sql` khusus pengujian. Skrip reset sumber menargetkan `academic_care_demo` secara eksplisit.
