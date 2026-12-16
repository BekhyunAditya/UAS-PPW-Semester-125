# Laporan pengujian Academic Care V2

Seluruh hasil berikut berasal dari eksekusi nyata pada salinan proyek dan database lokal terpisah. V1 tidak ditimpa. PHP8.2.12 x64, MariaDB10.4.32, Apache2.4.58 Windows, Chrome/Playwright. Pemeriksaan berikut adalah assertion per suite, bukan jumlah kasus unik; tidak dijumlahkan karena sebagian cakupannya beririsan.

| Suite | Hasil | Assertion/check lulus |
|---|---|---:|
| Core unit | PASS | 11 |
| Domain unit | PASS | 16 |
| Role guard | PASS | 4 |
| Account unit | PASS | 17 |
| Accounts integration | PASS | 56 |
| FAQ/support integration | PASS | 71 |
| Catalog integration | PASS | 33 |
| Domain T1–T11 regression | PASS | 45 |
| Honor ownership + WIB | PASS | 11 |
| Login secret retention regression | PASS | 5 |
| HTTP/API regression | PASS | 55 |
| Database constraints | PASS | 26 |
| Migration preservation | PASS | 16 |
| Migration guard | PASS | 3 |
| Concurrent last-admin | PASS | 8 |
| Browser role/feature/responsive | PASS | 65 |
| Browser catalog/stock/honor CRUD | PASS | 8 |
| Browser help | PASS | 16 |
| Final registration captures | PASS | 2 |
| Postman/Newman | PASS | 276 assertion, 76 request, 0 gagal |
| PHP lint | PASS | 94 berkas pada pemeriksaan penuh |
| verification.sql fresh dan upgrade | PASS | 32 pemeriksaan integritas, masing-masing nol pelanggaran |

Red/green untuk role, accounts, FAQ/support, katalog, Unicode TEXT, WIB tanggal honor, dan session old tersimpan di evidence/v2. File red merupakan bukti kegagalan sebelum perbaikan, bukan kegagalan terbuka. Baseline core/domain juga dieksekusi pada database tersendiri sebelum refactor.

HTTP diuji dengan server Apache multithread; race stok menghasilkan satu sukses/satu STOK_KURANG, race jadwal satu sukses/satu JADWAL_BENTROK, penutupan serentak menghasilkan satu honor. Dua proses admin yang menonaktifkan diri bersamaan menyisakan satu admin aktif. Tiket diuji dengan balasan yang menunggu reassignment/closure; kewenangan diperiksa ulang setelah lock.

Migration preservation memakai schema V1 yang benar-benar diimpor, backup SQL nyata, serta honor historis telah dibayar; ID/riwayat/reservasi/stok/nominal/waktu/petugas dipertahankan. Guard tanpa persetujuan dibuktikan tidak mengubah definisi atau isi tabel. Reset sukses hanya pada database demo baru terpisah.

Browser: registrasi/login pengguna baru, NIM nol awal, password visibility, role/IDOR, tiket+penugasan+balasan, FAQ draft/publish/search/escaping, semua workspace, katalog/stock CRUD, honor dan pembayaran ulang. Layout390/768/1366/1920 tidak melampaui viewport pada route yang diuji. Screenshot nyata evidence/v2/screenshots dan help-screenshots. JS error dan asset hilang nol pada suite akhir. Respons304 diperlakukan sebagai cache valid.

## Menjalankan ulang
Gunakan database QA lokal baru dari skema+demo. Konfigurasikan ACADEMIC_CARE_DSN/DB_USER/DB_PASSWORD; tests/integration/domain.php juga memakai AC_TEST_DB dan AC_DB_HOST/PORT/USER/PASSWORD. Jangan arahkan suite mutasi ke data nyata. Jalankan unit, accounts-v2.php, catalog-v2.php, help-v2.php, honor-v2.php dan login-old-v2.php melalui PHP. Set AC_BASE_URL,AC_TEST_MUTATE=1,AC_PHP sebelum node tests/integration/http.mjs. Fixture HTTP harus baru karena mengubah IDdemo. Playwright memakai AC_PLAYWRIGHT dan AC_BROWSER opsional; node tests/e2e/v2.mjs, v2-crud.mjs. Baca guard khusus di admin-concurrency-v2.php dan migration-v2.php; keduanya memerlukan schema terpisah yang tepat. Impor Postman environment, jalankan koleksi pada database baru dan cookie jar aktif. Konfigurasi QA lokal serta token/cookie report mentah tidak dibagikan.

## NOT RUN dan batas
MySQL8.0, Firefox/Safari, pengujian screen-reader penuh, bebanproduksi, email nyata dan gateway pembayaran NOT RUN. Email/gateway/uploaddigital memang tidak diimplementasikan. NIM dan email belum diverifikasi ke sistemkampus. Hasil review tidak menjamin aplikasi bebasbug atau layak produksi tanpa konfigurasi keamanan deployment.
