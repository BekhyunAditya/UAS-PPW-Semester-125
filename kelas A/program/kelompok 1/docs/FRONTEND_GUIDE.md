# Panduan frontend

Views PHP berada di app/Views. Layout tunggal app/Views/layouts/main.php menentukan navigasi publik dan sidebar tiga role. CSS public/css/academic-care.css mempertahankan identitas emerald, cream, Georgia/Segoe UI v1. JavaScript public/js/academic-care.js menambah visibilitas password dan indikator persyaratan, di samping menu mobile, pergantian field paket modul, dialog konfirmasi dan status submit v1.

Halaman baru: daftar, profil, manajemen pengguna, reset password, audit, FAQ publik/manajemen, pusat bantuan, daftar/detail tiket, kategori akademik, detail katalog. Teks dan label Bahasa Indonesia, link bantuan di navigasi dan footer. FAQ menggunakan details/summary native; tabel lebar bergulir dalam table-wrap. Form memiliki label, required/maxlength, error dekat field dan CSRF; validasi browser membantu, server tetap otoritas.

Gunakan e() untuk setiap output pengguna dan url() untuk base path. Jangan menambahkan inline JS/style karena CSP. Form password tidak mengisi kembali nilai sensitif setelah gagal. data-toggle-password memuat id input; data-password-requirements menunjuk input password. FAQ dan balasan tiket plain text, bukan rich HTML.

Uji 390, 768, 1366, 1920 px; screenshot nyata berada di evidence/v2/screenshots dan help-screenshots. UI diuji Chrome; browser lain dan screen reader penuh belum diuji. Mengubah CSS memerlukan pemeriksaan ulang overflow, form, menu dan tabel.
