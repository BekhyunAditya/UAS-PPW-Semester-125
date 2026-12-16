# Laporan pengujian Academic Care

Pengujian berjalan pada Windows dengan Apache 2.4.58, PHP 8.2.12 x64, MariaDB 10.4.32, Node.js 22, dan Chrome melalui Playwright. Database, berkas sesi, dan konfigurasi Apache pengujian menggunakan direktori tersendiri dan server loopback.

## Hasil

| Cakupan | Hasil | Bukti |
|---|---:|---|
| Unit Core | 11 lulus | `evidence/database/core-unit.txt` |
| Unit domain | 16 lulus | `evidence/database/domain-unit.txt` |
| Kontrak skema dan fixture MariaDB | 16 lulus | `evidence/database/database-contract.txt` |
| Transisi dan transaksi langsung melalui service | 45 lulus | `evidence/database/domain-integration.txt` |
| Sintaks PHP | 57 berkas | `evidence/database/php-lint.txt` |
| Pembuatan dan verifikasi hash akun demo | Lulus | `evidence/database/demo-hash.txt` |
| HTTP melalui Apache | 55 lulus | `evidence/api/hasil-http.txt`, `respons-http.json` |
| Koleksi Postman pada Newman 6.2.1 | 72 request, 270 assertion lulus | `evidence/api/validasi-postman.txt`, `hasil-newman.png` |
| End-to-end dan responsivitas Chrome | 21 lulus | `evidence/screenshots/hasil-browser.txt`, `console-browser.json`, PNG |
| Apache Alias | Lulus untuk route, redirect, aset dan pembatasan file sumber | `evidence/database/apache-alias-smoke.txt` |
| Verifikasi SQL | 23 pemeriksaan tanpa pelanggaran | `evidence/database/verification.tsv`, `verification-after-http.tsv`, `verification-after-browser.tsv` |
| Reset dan seed ulang | Lulus, 11 → 0 → 11 pengajuan | `evidence/database/reset.txt` |

## Skenario yang dijalankan

- **Autentikasi dan akses.** Enam akun demo, seluruh empat peran, login salah, regenerasi sesi, logout, ownership mahasiswa dan mentor, pembatasan Admin Keuangan, serta CSRF.
- **Pengajuan dan sesi.** Tiga jenis layanan, alasan penolakan atau pembatalan, jadwal masa depan, jadwal bersambungan, bentrok, batas waktu T7 dan T9, pencatatan pelaksanaan, riwayat urut, serta pembatasan catatan internal.
- **Honor dan persediaan.** Rp73.438 untuk tarif Rp75.000, 47 menit, faktor 1,25, snapshot historis, pencairan satu kali, CRUD modul, stok masuk, reservasi, pelepasan, penyerahan, dan pencegahan mutasi ganda.
- **REST dan rendering.** Empat endpoint, format respons dan kode 201/200/400/401/403/404/409/422, input kosong atau salah tipe, JSON rusak, header Location, dan tanda petik serta karakter HTML yang diperlakukan sebagai teks. Pemanggilan PDO memakai parameter dan halaman melakukan encoding output.
- **Browser.** Empat workspace, empat lebar beranda 390/768/1366/1920 px, menu dan workspace di 390 px, tautan internal yang terlihat, formulir modul kondisional, dialog konfirmasi, serta error JavaScript dan kegagalan memuat aset.

## Uji serentak memakai dua sesi HTTP

| Operasi | Hasil yang direkam |
|---|---|
| Dua reservasi masing-masing 6 unit dari 10 unit | 200 dan 409 `STOK_KURANG`. Pemeriksaan SQL langsung menunjukkan 10 fisik, 6 terreservasi, 4 tersedia, dan satu mutasi RESERVASI |
| Dua permintaan jadwal yang tumpang tindih untuk mentor yang sama | 200 dan 409 `JADWAL_BENTROK`. Jadwal ketiga yang tepat menyambung diterima |
| Dua penutupan sesi yang sama | 200 dan 409 `KONFLIK_STATUS`. Satu honor Rp73.438 dan satu kejadian TUTUP_SESI |

Suite HTTP membuka dua sesi Admin Operasional yang independen dan mengirim permintaan bersamaan pada Apache. Endpoint melepaskan kunci sesi PHP sebelum transaksi. Rekonsiliasi SQL setelah rangkaian HTTP tersedia di `verification-after-http.tsv`.

## Cara mengulang

1. Ikuti [instalasi](../README.md), gunakan database demo tersendiri, dan reset sebelum tiap suite yang mengubah data.
2. Jalankan `php tests/unit/core.php`, `php tests/unit/domain.php`, dan `php tests/integration/database.php`. Untuk DB selain port bawaan, tetapkan `AC_DB_HOST`, `AC_DB_PORT`, `AC_DB_USER`, dan `AC_DB_PASSWORD`.
3. Untuk `php tests/integration/domain.php`, buat salinan skema dan seed untuk skema uji berbeda dengan mengganti nama `academic_care_demo` dalam kedua salinan SQL. Tetapkan `AC_TEST_DB` ke nama skema uji. Gunakan variabel `AC_DB_*` yang sama jika diperlukan.
4. Tetapkan `AC_TEST_MUTATE=1`, `AC_BASE_URL` menuju Apache demo loopback, dan `AC_PHP` bila PHP belum ada di PATH. Tes race memerlukan konfigurasi koneksi PHP pada CLI yang menunjuk ke database yang sama dengan Apache. Jalankan `node tests/integration/http.mjs` dari root proyek.
5. Reset lagi sebelum `node tests/e2e/browser.mjs`. Tes browser menerima `AC_BROWSER` dan `AC_PLAYWRIGHT` untuk Chrome atau Playwright yang dipasang di luar folder proyek.
6. Jalankan `database/verification.sql` di phpMyAdmin atau gunakan `mysql -u root -e "SOURCE database/verification.sql;"`.

## NOT RUN

- **Antarmuka Postman Desktop** — koleksi dan environment dijalankan dengan Newman. Untuk memeriksa antarmuka Desktop, impor kedua JSON dan jalankan Collection Runner sesuai [panduan API](API_DOCUMENTATION.md).
- **MySQL Server 8.0** — uji database memakai MariaDB yang disertakan XAMPP. Untuk memeriksa MySQL, impor skema/demo ke server MySQL 8.0.16+ dan jalankan verifikasi serta suite integrasi di atas.
- **Matriks browser lintas mesin dan HTTPS** — pengujian visual dan cookie berjalan pada Chrome dan HTTP loopback. Uji Secure cookie dengan mengulang login pada VirtualHost lokal ber-TLS dan memeriksa atribut Secure.
- **Pengujian dengan payload eksploit** — tes defensif yang dijalankan memeriksa token, hak akses, query berparameter, serta penyimpanan dan encoding karakter sebagai teks.
