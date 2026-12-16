# Panduan Front-End Academic Care

Front-end memakai HTML semantik yang dirender server melalui PHP Views. CSS dan JavaScript tersedia di `public/` tanpa dependensi jaringan. Beranda menampilkan katalog aktif dan saldo tersedia dari basis data. Tampilan ruang kerja menggunakan data yang telah disaring oleh back-end sesuai peran.

## Peta halaman

| Halaman | View | Konteks yang diterima |
| --- | --- | --- |
| Beranda, Mentoring Hub, Katalog Modul | `home.php`, `hub.php`, `catalog.php` | `modules` berisi modul aktif dengan `kode`, `judul`, `stok_tersedia`. Hub berisi pilihan layanan. |
| Masuk dan pesan galat | `login.php`, `error.php` | Login membaca `old.email` dan `errors`. Halaman galat membaca `statusCode` dan `message`. |
| Ringkasan peran | `dashboard.php` | Daftar pengajuan, sesi, modul, atau honor berdasarkan akses. Angka ringkasan dihitung dari daftar itu. |
| Form pengajuan, daftar, detail | `application-form.php`, `applications.php`, `application.php` | `modules`, `defaultType`, `defaultModule` untuk form dan `applications`, `status`, `search` untuk daftar. Detail memakai `application.sesi`, `application.modul`, `application.riwayat` dan `application.can_cancel`. Operasional juga menerima `mentors`. |
| Sesi | `sessions.php`, `session.php` | `sessions` atau `session`. `session.can_catat` mengendalikan form mentor. Catatan operasional/mentor hanya tampil bila disediakan server. |
| Modul dan stok | `modules.php`, `module.php` | `modules` atau `module` dengan saldo dan `mutasi`. `stockRef` adalah referensi pencatatan stok yang dibuat controller. |
| Honor | `honors.php`, `honor.php` | `honors` dan `status` untuk saringan. Detail `honor` memuat ringkasan sesi, nominal, tarif dan faktor yang disimpan, serta petugas pencairan jika tersedia. |

`layouts/main.php` membungkus semua halaman dengan navigasi publik atau navigasi sesuai peran. Data umum berupa `actor`, `flash`, `errors`, dan `old`. Komponen bersama di `app/Views/components/` menangani tabel, pesan, badge status, timeline, dan isian modul. `app/Helpers/view.php` menyediakan `e()` untuk escaping, `url()` untuk URL yang mendukung subdirektori, `csrf_field()`, `wib()`, dan `rupiah()`.

## Sistem desain

| Elemen | Keputusan desain |
| --- | --- |
| Palet | Kertas `#f8f8f1` di halaman publik, ruang kerja `#f1f5f2`, permukaan putih, teks `#182d27`, dan aksi utama teal `#006451`. |
| Tipografi | Georgia untuk judul editorial publik. Aptos, Segoe UI, atau sans bawaan untuk form, navigasi, dan data. Angka nominal menggunakan digit tabular. |
| Hierarki | Judul dan konteks fitur didahulukan. Ringkasan mengarah ke halaman tindakan. Aksi administratif muncul di rincian data terkait. |
| Status dan umpan balik | Status selalu mempunyai label teks. Form memberi pesan per kolom, halaman memberi pesan hasil, dan langkah penting memakai dialog konfirmasi. |
| Tata letak | Navigasi samping di layar lebar beralih ke menu pada ponsel. Tabel lebar bergulir di wilayah tersendiri yang dapat difokuskan dengan keyboard. |
| Perhatian pada pengguna | Fokus terlihat, ada tautan lompat ke konten, input memiliki label, dan `prefers-reduced-motion` dihormati. |

Beranda memakai komposisi dua kolom dengan panel katalog dari data aplikasi. Area autentikasi menggunakan identitas visual yang sama, sedangkan ruang kerja memprioritaskan keterbacaan tabel dan tindakan yang masih tersedia.

## Interaksi dan pemeliharaan

- Gunakan `public/css/academic-care.css` untuk token, komponen, dan breakpoint. Tambahkan variasi melalui kelas komponen yang sudah dipakai.
- `public/js/academic-care.js` mengelola menu ponsel, isian modul yang mengikuti `jenis_layanan`, konfirmasi tindakan, serta indikator pengiriman formulir. Jika JavaScript dimatikan, navigasi dan form tetap dapat diakses. Server memeriksa isian berdasarkan jenis layanan dan status.
- Kirim perubahan melalui `POST` dengan `csrf_field()`. Simpan opsi pemulihan setelah validasi di `old` dan kaitkan `errors[field]` ke input melalui `field_state()` dan `field_error()`.
- Controller menangani permintaan, dan Service memeriksa hak akses serta transisi. Kondisi tombol dalam view mengikuti data hasil pemeriksaan server.
- `public/assets/README.md` mencatat penggunaan ikon dan tipografi lokal.

## Uji antarmuka

Gunakan prosedur pada README utama dan `docs/TEST_REPORT.md` untuk menjalankan tes browser terhadap basis data demo. Periksa lebar 390, 768, 1366, dan 1920 piksel. Pada formulir pengajuan, ganti jenis ke Paket modul, pastikan judul dan jumlah dapat diisi, kemudian ganti kembali ke Konsultasi atau Tutoring untuk memastikan isian paket dinonaktifkan. Pada ponsel, buka Menu di ruang kerja dan periksa bahwa tautan tiap peran dapat dicapai.
