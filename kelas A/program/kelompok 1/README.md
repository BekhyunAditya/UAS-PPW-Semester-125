# Academic Care V2

Academic Care V2 adalah revisi aplikasi PHP Native MVC Kelompok1 Ilmu Komputer UNJ. Registrasi mahasiswa mandiri, tiga role, FAQ dinamis, pusat bantuan/tiket, katalog semester dan mata kuliah serta rekap honor internal ditambahkan tanpa mengganti alur pengajuan, sesi, reservasi dan stok v1. Layanan mahasiswa gratis; pembayaran honor merupakan pencatatan internal saja.

## Instalasi baru dengan XAMPP
1. Ekstrak Full Project; tempatkan academic-care-v2 di luar DocumentRoot publik. PHP8.1+64bit dengan PDO MySQL,mbstring,session; Apache2.4 mod_rewrite; MariaDB10.4+ atau MySQL8.0.16+.
2. Hidupkan MariaDB. Impor database/skema.sql lalu database/demo.sql melalui phpMyAdmin atau mysql CLI. Default database academic_care_v2_demo. Seed hanya untuk database kosong.
3. Salin config/database.example.php menjadi config/database.php; sesuaikan dsn,username,password. Alternatif environment ACADEMIC_CARE_DSN/ACADEMIC_CARE_DB_USER/ACADEMIC_CARE_DB_PASSWORD. Jangan ikutkan konfigurasi nyata saat membagikan source.
4. Publikasikan hanya public dengan Apache VirtualHost. Contoh:

```apache
Listen 127.0.0.1:8081
<VirtualHost 127.0.0.1:8081>
 ServerName localhost
 DocumentRoot "C:/proyek/academic-care-v2/public"
 <Directory "C:/proyek/academic-care-v2/public">
  Options -Indexes +FollowSymLinks
  AllowOverride All
  Require all granted
 </Directory>
</VirtualHost>
```

5. Periksa httpd -t, restart Apache, buka http://127.0.0.1:8081/beranda. Untuk Alias subfolder, set ACADEMIC_CARE_BASE=/academic-care-v2 dan ikuti konfigurasi base path v1; pastikan root source tidak menjadi direktori web terbuka.
6. Login akun demo atau Daftar mahasiswa. Lihat docs/DEMO_GUIDE.md. Semua akun demo memakai DemoCare!2026; ganti sebelum deployment nyata.

## Upgrade instalasi lama
Jangan impor demo.sql atau reset ke database lama. Hentikan traffic/tugas, backup SQL lengkap dan restore-test, tinjau mapping admin, terapkan Upgrade Patch setelah memeriksa hashes, lalu jalankan database/migrate_v2.php dengan --database, --backup dan --approve-role-mapping. Panduan rinci dan ERD ada di docs/DATABASE_MIGRATION_GUIDE.md / DATABASE.md. DDL MySQL dapat auto-commit; rollback memakai restore backup, bukan mengandalkan transaksiDDL.

## Lampiran modul dan honor
Pada instalasi V2 yang sudah berjalan, pilih database aplikasi lalu impor `database/migrations/003_upload_lampiran.sql`. Jika memperbarui dari V1, jalankan SQL ini setelah migrasi V2. Instalasi baru sudah memiliki tabel lampiran dari `database/skema.sql`.

Aktifkan ekstensi PHP `fileinfo`. Jika PHP tidak bisa membuat folder secara otomatis, buat `storage/uploads/` di root proyek dan beri proses PHP izin tulis. Simpan folder ini di luar `public/` dan cadangkan bersama database. Untuk menerima file sampai 5 MB, gunakan `upload_max_filesize` minimal `5M` dan `post_max_size` yang lebih besar.

PDF opsional dapat ditambah atau diganti di Modul dan Stok oleh Admin Master atau dosen pemilik modul. Di Rekap Honor, Admin Master dapat melampirkan PDF, JPG, atau PNG saat mencatat pembayaran atau pada detail honor yang sudah dibayar. Dosen dapat mengunduh bukti honor miliknya.

- Setelah menyimpan PDF, pilih **Lihat PDF modul** di detail pengelolaan atau **Katalog Modul**. Pengguna yang masuk dapat membuka PDF modul dengan modul, mata kuliah, dan semester aktif, termasuk ketika stok cetaknya habis.
- Setelah menyimpan bukti, buka **Lihat bukti pembayaran** di daftar atau detail Rekap Honor. Di **Audit log**, **Lihat bukti saat ini** membuka lampiran yang sekarang terhubung ke honor, termasuk jika berkas pernah diganti. Admin Master dapat melihat semua bukti dan dosen dapat melihat bukti honor miliknya.
- Untuk memperbarui instalasi V2 Upload, pertahankan basis data, konfigurasi lokal, dan folder `storage/uploads/` agar lampiran yang sudah tersimpan tetap tersedia. Jika instalasi memakai V2 tanpa tabel lampiran, impor migrasi `003_upload_lampiran.sql` seperti dijelaskan di atas.

## Akun demo
MAHASISWA rani@academiccare.test; mahasiswa kedua dimas@academiccare.test. DOSEN nara@academiccare.test dan bima@academiccare.test. ADMIN_MASTER operasional@academiccare.test dan keuangan@academiccare.test. Semua password DemoCare!2026. Alamat lama dipertahankan untuk kompatibilitas, bukan role lama yang masih aktif.

## Pemeriksaan lokal
php tests/unit/core.php; php tests/unit/domain.php; php tests/unit/roles-v2.php; php tests/unit/accounts-v2.php. Untuk suite integrasi gunakan database demo terpisah dan konfigurasi env sesuai TEST_REPORT; beberapa suite memutasi fixture dan perlu database baru sebelum diulang. node tests/integration/http.mjs dan node tests/e2e/v2.mjs memerlukan serverlokal dan AC_TEST_MUTATE=1. Browser memerlukan Playwright/Chrome; aplikasi tidak memerlukan Node/Composer. Impor Postman Collection+Environment untuk pengujianmanual/Newman.

## Batas dan keamanan deployment
Hasil uji aktual pada PHP8.2.12/MariaDB10.4.32/Apache Windows/Chrome. MySQL8, Firefox/Safari, screen-reader penuh dan bebanproduksi belum diuji. NIM5–32digit bukan validasi identitas resmi; email dan statusmahasiswa belum diverifikasi ke sistemkampus. Email tidak dikirim: reset lewat verifikasi/handoff manual admin. Cookie Secure memerlukan HTTPS; gunakan HTTPS, akunDB terbatas, backup dan kontrolhost sebelum pemakaian nyata. Tidak ada gateway atau transfer bank. Aplikasi siap instalasi/demo lokal; tidak dinyatakan bebasbug atau tersertifikasi keamanan.

Lihat docs/ROLE_PERMISSION_MATRIX.md, USER_GUIDE.md, ADMIN_GUIDE.md, API_DOCUMENTATION.md dan TEST_REPORT.md.
