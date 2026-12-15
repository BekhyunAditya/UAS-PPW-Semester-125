# MATRA-FINAL - Integrasi dan panduan

## Keputusan integrasi

- MATRAS adalah fondasi (Blade, modular JS, API detail/filter, middleware dashboard, status waktu, kalender mingguan).
- UAS_MATRA-revisi menyumbang peminjaman mandiri, pembatalan pengajuan, pembatalan jadwal karena kesalahan input, audit, password, atribut lokasi ruangan, dan konfigurasi deployment.
- A2 (edit jadwal kuliah) sengaja tidak ditambahkan. Admin mengelola alokasi ruangan; dosen dan mahasiswa mengelola kegiatan kelas. PJ menggunakan konfirmasi, pelepasan, dan peminjaman pengganti. A3 hanya untuk koreksi human error. Tidak ada penghapusan permanen jadwal.
- Semua 12 migrasi identik secara byte dengan UAS_MATRA-revisi. Tidak ada migrasi baru. Semua tabel dan relasi yang dipakai kedua versi dipertahankan.
- Peminjaman mandiri memakai `schedule_occurrences` dengan `academic_schedule_id=null`. Peminjaman menunggu/ditolak/dibatalkan tidak dipublikasikan sebagai alokasi; slot mandiri hanya dipublikasikan jika ada booking APPROVED. API detail mengikuti aturan tersebut. Slot jadwal CANCELLED tidak ditampilkan pada kalender publik, tetapi tersimpan untuk Admin.
- Peminjaman slot dilepas mengikuti seluruh interval asal. Ruang kosong mandiri harus berada di luar semua jadwal rutin aktif dan peminjaman disetujui. Tidak ada aturan jam operasional kampus spesifik karena belum disepakati; harus pada satu tanggal dan waktu mendatang. Dua permintaan boleh bersaing, hanya satu alokasi bertabrakan dapat disetujui.
- Pembatalan jadwal mempertahankan pertemuan berlalu/berlangsung, mewajibkan alasan, menolak bila ada klaim atau peminjaman aktif pada pertemuan mendatang. Admin dapat membuat ulang alokasi dengan data benar. Pembuatan jadwal diberi ringkasan dan konfirmasi untuk mengurangi human error. Tidak ada fitur edit permanen/sementara.
- Lock diurutkan: ruangan, dosen (jika jadwal rutin), slot, booking. Pemeriksaan konflik di server dilakukan ulang pada persetujuan. Status `CANCELLED` tidak berubah menjadi `COMPLETED` pada scheduler.
- Kalender konflik harian khusus Admin menampilkan bentrokan potensial dari pengajuan serta konflik alokasi/dosen yang diketahui; kalender publik mingguan tetap tersedia. Dosen peminjam mandiri tidak diketahui dari data booking, sehingga kalender tidak mengklaim mendeteksi bentrokan dosen untuk peminjaman mandiri.
- Reset/ganti password memakai broker dan hash Laravel, CSRF, pembatasan percobaan, token satu kali, dan invalidasi sesi database. Audit akses khusus Admin; tidak ada password/hash/token pada kolom audit yang sengaja dicatat. Jaga alasan pembatalan dan penolakan agar tidak memuat data sensitif.
- Seeder Admin tidak lagi menimpa akun yang sudah ada. Demo hanya untuk lokal/testing dan harus diaktifkan melalui `SEED_DEMO_DATA=true`; jangan gunakan di database aktif. Password demo tetap tersedia sebagai fallback lokal saja, bukan kredensial produksi.
- Folder `.env`, `.git`, `vendor`, log, cache hasil generate, dan database asli tidak disertakan. Composer lock dipertahankan dari MATRAS; Vite skeleton tetap ada namun tidak diperlukan frontend aktif. Tidak ada data nyata yang dimodifikasi.

## Upgrade dari UAS_MATRA-revisi

Untuk pengguna yang sebelumnya sudah menjalankan `2026_12_13_000002_extend_matra_room_management` pada MySQL:

1. Hentikan server Laravel dan scheduler lama dengan Ctrl+C. Backup ulang database MySQL terbaru menggunakan phpMyAdmin Export SQL. Simpan folder Revisi; jangan timpa.
2. Ekstrak `MATRA-FINAL.zip` sebagai folder terpisah, misalnya `C:\xampp\htdocs\MATRA-FINAL`.
3. Salin **.env dari UAS_MATRA-revisi yang sedang digunakan**, bukan dari MATRAS lama dan bukan .env.example. Pertahankan APP_KEY, DB_CONNECTION, DB_DATABASE, dan kredensial. Pastikan APP_URL cocok dengan URL localhost.
4. Buka folder MATRA-FINAL di VS Code. Terminal PowerShell:
   ```powershell
   composer install
   php artisan optimize:clear
   php artisan migrate:status
   ```
5. Jika semua 12 migrasi Ran, **tidak perlu migrasi ulang**. Jika ada Pending, periksa nama database dan status migrasi dahulu. Backup diperlukan sebelum `php artisan migrate` jika memang ada migrasi yang belum diterapkan. Jangan menjalankan `migrate:fresh`, `migrate:refresh`, rollback, db:seed, atau key:generate untuk upgrade.
6. Jalankan `php artisan serve`, buka http://127.0.0.1:8000, login dengan kredensial terkini Anda. Jangan mereset password hanya karena berganti folder. Buka terminal baru dan jalankan `php artisan schedule:work`.
7. Jangan menjalankan folder lama dan final bersamaan pada database yang sama untuk penulisan data. Jika perlu kembali ke versi lama, evaluasi data/status baru (terutama IN_PROGRESS/COMPLETED) dan gunakan backup bila diperlukan. Jangan menghapus database aktif.

## Pengujian

### Laravel feature tests

Pada folder final jalankan:

```powershell
php artisan config:clear
php artisan test
```

phpunit.xml memaksa DB_CONNECTION=sqlite dan DB_DATABASE=:memory:, dan Tests/TestCase.php menolak konfigurasi database non-memory. Pastikan pdo_sqlite, dom, mbstring, xmlwriter, dan ekstensi Laravel/PHPUnit tersedia. Jangan mengganti konfigurasi tes ke database aktif. Tes memuat skenario regresi dari MATRAS, tes fitur baru dari Revisi, serta tes lifecycle slot mandiri, CANCELLED, privasi, pembatalan, dan seeder yang tidak mereset password.

### Concurrency / E2E dengan database terisolasi

Buat instance **terpisah** dengan database MySQL/MariaDB khusus QA (misalnya matra_qa), bukan database lama. Salin proyek ke direktori QA, buat .env khusus, APP_KEY baru untuk QA, APP_ENV=local, APP_URL sesuai port QA, SEED_DEMO_DATA=true, serta password demo khusus. Jalankan migrate dan db:seed hanya pada DB QA. Jalankan server HTTP dengan banyak worker untuk concurrency (misalnya Apache/Nginx PHP-FPM pada document root public; `artisan serve` standar Windows tidak membuktikan concurrency). Uji E2E boleh menggunakan server lokal QA.

Setelah mengonfirmasi target benar-benar QA, di PowerShell:

```powershell
$env:MATRA_TEST_URL = 'http://127.0.0.1:8001'
$env:MATRA_TEST_DB_CONFIRMED = 'yes'
# Set MATRA_TEST_ADMIN_EMAIL, MATRA_TEST_ADMIN_PASSWORD, MATRA_TEST_PJ_PASSWORD sesuai akun QA.
python tests/browser/concurrency.py
python -m pip install playwright
python -m playwright install chromium
python tests/browser/e2e.py
```

Port 8001 hanya contoh, sesuaikan server QA. Skrip membuat data tambahan, jadi tidak boleh dijalankan pada database nyata. `concurrency.py` memakai dua sesi Admin dan dua PJ untuk persetujuan overlap, duplikasi, cancel vs approve, interval berbeda, dan pembuatan jadwal. `e2e.py` memakai browser asli dan API instance QA untuk workflow penuh. `smoke_mock.py` dapat dijalankan tanpa Laravel/DB, menggunakan Blade dan JS asli dengan API tiruan; hasilnya bukan bukti keamanan atau runtime backend.

## Reset password melalui email

Set MAIL_MAILER=smtp, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS dan skema TLS sesuai provider. APP_URL harus sama dengan alamat aplikasi yang dapat diakses. `php artisan config:clear` setelah mengubah .env. Email `.test` milik akun demo bukan kotak surat nyata. Gunakan alamat akun yang benar-benar bisa diakses. Pada MAIL_MAILER=log (lokal), email dicatat di log; jangan membagikan log reset. Produksi menolak mode log/array untuk reset. Token berlaku 60 menit dan satu kali pakai.

## Deployment

Gunakan hosting yang mendukung Laravel PHP dan database persisten. Source code aman untuk repository setelah memeriksa kembali .gitignore; jangan commit .env, log, vendor atau backup. GitHub Pages tidak dapat menjalankan backend PHP. Vercel bukan target langsung untuk proyek Laravel ini. Contoh Nginx, deploy script dan cron ada di deploy/. Wajib document root `public/` (bukan root proyek), HTTPS, APP_ENV=production, APP_DEBUG=false, APP_KEY production tetap, SESSION_SECURE_COOKIE=true, database persisten, konfigurasi SMTP, backup berkala, serta scheduler. Jangan gunakan password demo atau seeder demo pada production. Aplikasi belum di-deploy.

## Hasil verifikasi pengerjaan

- Sintaks PHP/JavaScript/Python, referensi aset Blade, identitas 12 migrasi, dan integritas ZIP diperiksa sebelum paket final.
- Smoke test browser offline Chromium berhasil: dashboard Admin dan PJ, pratinjau pembuatan jadwal, pembatalan jadwal, kalender konflik, audit log, formulir password, pelepasan dan penyembunyian tindakan, pencarian ruang kosong, pembatalan pengajuan, serta sidebar mobile. API masih tiruan.
- PHPUnit/Laravel runtime belum berhasil: vendor dari ZIP MATRAS diuji di salinan sementara, tetapi PHP lingkungan ini tidak mempunyai dom, mbstring, xmlwriter, maupun driver PDO (SQLite/MySQL). Akses HTTP browser untuk E2E juga diblokir lingkungan. Pengujian paralel MySQL dan E2E terhadap backend nyata belum dijalankan. Hasil riwayat tes MATRAS dalam docs/history bukan hasil final.
- Tidak ada deployment atau perubahan database MySQL pengguna yang dilakukan. Sebelum menggunakan produksi, jalankan tes Laravel dan pengujian QA di atas.
