> Arsip dokumentasi MATRAS sebelum penggabungan. Perintah, cakupan fitur, dan hasil tes di sini bukan hasil MATRA-FINAL. Gunakan ../FINAL.md untuk panduan terkini.

# Integrasi master data MATRA

13 Desember 2026, branch `integration/matra`.

Catatan ini merekam langkah 3. Integrasi jadwal, peminjaman, data publik, dan ringkasan dashboard sudah dilanjutkan. Status terbaru tersedia di [integrasi workflow](integrasi-workflow.md).

Nama berkas `frontend/*.js` pada catatan tahap ini merupakan lokasi lama. JavaScript aktif kini berada di `public/assets/js`, sedangkan halaman berada di `resources/views/frontend` sebagai Blade.

## Cakupan langkah 3

Login dan sesi dari langkah 2 dipakai untuk menghubungkan halaman master data ke API Laravel. Tidak ada perubahan skema database atau migrasi baru.

| Halaman | Akses | Sumber data |
| --- | --- | --- |
| Akun Pengguna | Admin | `/api/users` |
| Mata Kuliah | Admin | `/api/subjects` |
| Dosen | Admin | `/api/lecturers` |
| Daftar Fasilitas | Admin | `/api/rooms` |
| Daftar Penugasan PJ | Admin | `/api/pjs` |
| Identitas & Akses | PJ | `/api/me`, `/api/my-assignments` |

Halaman Admin memakai GET untuk daftar dan detail, POST untuk menambah, PATCH untuk memperbarui, serta DELETE untuk menghapus. Endpoint CRUD sudah tersedia sebelumnya. `/api/my-assignments` ditambahkan pada langkah ini untuk membaca penugasan akun PJ yang sedang login.

`frontend/master-data.js` memuat formulir, tabel, pagination, serta penanganan respons. `frontend/index.js` mengarahkan menu terkait ke modul ini. Modul autentikasi `frontend/auth.js` mengirim cookie sesi dan mengambil CSRF sebelum permintaan perubahan data.

## Alur data

1. Frontend memuat daftar dari server sesuai halaman pagination.
2. Saat membuat penugasan, pilihan akun dan mata kuliah dibaca sampai halaman terakhir. Hanya akun ber-role PJ yang muncul sebagai pilihan.
3. Frontend mengirim formulir sebagai JSON ke controller. Fasilitas ruang dikirim sebagai array string, kapasitas dan ID akun sebagai angka, serta akhir periode kosong sebagai `null`.
4. Controller memvalidasi dan menyimpan lewat model. Respons gagal ditampilkan pada formulir tanpa menutupnya.
5. Setelah berhasil, modal ditutup dan tabel dimuat ulang dari server. Penyimpanan ganda dicegah dengan menonaktifkan tombol selama permintaan berlangsung.
6. PJ membaca penugasannya sendiri dari server. Parameter `user_id` pada URL tidak dapat dipakai untuk memilih akun lain.

## Keputusan rancangan

- Admin menetapkan akun PJ ke mata kuliah, beserta periode berlakunya. PJ dapat memiliki beberapa penugasan.
- Daftar penugasan memuat nama akun dan nama mata kuliah melalui relasi terbatas. Data password dan email tidak disertakan dalam relasi akun tersebut.
- Tanggal `effective_from` dan `effective_to` dikirim sebagai `YYYY-MM-DD` atau `null`, sehingga nilai tanggal pada formulir tidak bergeser karena serialisasi zona waktu.
- Penugasan menampilkan periode secara eksplisit. Hak tindakan tetap diperiksa backend berdasarkan tanggal pertemuan, bukan sekadar keberadaan penugasan.
- Akun dan mata kuliah pada penugasan yang sudah dibuat tidak dapat diganti. Admin dapat memperbarui periodenya atau mengelola penugasan lain sesuai kebutuhan.
- Kode master data mengikuti aturan controller yang sudah ada. Formulir edit akun hanya mengubah nama, email, dan telepon. Reset password belum menjadi fitur halaman Admin ini.
- Informasi gedung, lantai, jumlah komputer, serta catatan bebas tidak ditambahkan ke schema. Halaman ruang memakai atribut yang benar-benar tersedia, yaitu kode, jenis, kapasitas, dan fasilitas.
- Modal hapus meminta konfirmasi. Penghapusan akun Admin tidak ditawarkan, dan penolakan relasi dari server tetap ditampilkan untuk data lain.
- Pemeriksaan sesi ketika tab kembali aktif mempertahankan formulir selama identitas akun tetap sama.
- Jadwal dan peminjaman yang masih simulasi tetap memiliki penanda. Reset simulasi tidak menghapus master data di server.

## Arah tampilan

Mengikuti dashboard MATRA yang sudah ada, dengan ENERGY 1, RHYTHM 1, MOTION 1.

- Warna hijau MATRA dipertahankan untuk kesinambungan navigasi dan aksi utama.
- Font Poppins dipertahankan agar formulir mengikuti frontend tim.
- Tabel dipakai karena Admin perlu membandingkan kode, nama, dan periode sebelum memilih tindakan.
- Formulir memakai modal yang sudah ada agar halaman daftar tetap menjadi konteks saat mengubah satu data.
- Jarak antarkelompok mengikuti panel dan formulir frontend. Tabel dapat digeser secara horizontal di dalam panel pada layar sempit.
- Tombol Simpan menjadi fokus formulir. Tidak ada ilustrasi, ikon, statistik, atau animasi tambahan.

## Pengujian

Backend memakai SQLite in-memory. Pengujian browser memakai SQLite terpisah di direktori sementara dengan akun QA, terpisah dari MySQL lokal `uas_matra`.

Hasil akhir: 9 tes Laravel lulus dengan 88 assertions. Pemeriksaan format PHP, sintaks ketiga berkas JavaScript, dan `git diff --check` lulus. Pengujian browser master data dan regresi login/sesi/logout selesai tanpa error JavaScript.

`tests/Feature/MasterDataIntegrationTest.php` memeriksa role, penetapan hanya kepada akun PJ, pembacaan nama relasi, tanggal tanpa pergeseran, penolakan periode tidak valid, perlindungan penghapusan data terkait, serta isolasi penugasan antar-PJ.

Pemeriksaan browser mencakup:

- Menu Akun Pengguna membuka tabel dari API.
- Tambah dan ubah akun tersimpan; role dan password tidak muncul pada formulir edit.
- Tambah mata kuliah berhasil; kode duplikat menampilkan pesan server dan tombol dapat digunakan lagi.
- Nama berisi sintaks HTML ditampilkan sebagai teks.
- Tambah, ubah, dan hapus dosen serta ruang berhasil.
- Formulir ruang membaca kembali daftar fasilitas yang telah disimpan.
- Pemeriksaan sesi saat tab aktif kembali mempertahankan isi formulir.
- Tambah dan ubah periode penugasan menghasilkan nilai tanggal yang sama ketika dibuka kembali.
- Penghapusan mata kuliah dan akun yang masih ditugaskan ditolak server dan pesan tampil di modal.
- PJ yang ditugaskan melihat penugasannya; PJ lain tidak melihat penugasan tersebut. Akses PJ ke daftar Admin mendapat 403.
- Koneksi terputus menampilkan pesan gagal; tombol Muat ulang data memulihkan tabel setelah koneksi kembali.
- Pagination sebelumnya dan berikutnya bekerja, serta pilihan penugasan memuat data di halaman setelah 25 entri.
- Perbarui data mengambil keadaan server terbaru, termasuk keadaan kosong.
- Escape menutup modal. Formulir dan tabel diperiksa pada viewport 390 piksel.
- Saat sesi dibatalkan dari luar halaman, permintaan master data berikutnya mengarahkan pengguna ke login.

## Pemeriksaan tampilan

- R-26/R-35 PASS: tombol tambah, ubah, simpan, hapus, batal, pagination, perbarui data, dan pemulihan kesalahan diuji melalui browser.
- R-27 PASS: keadaan memuat, kosong, dan gagal ditampilkan dengan teks; kegagalan koneksi dapat dicoba ulang.
- R-32/R-39 PASS: formulir memakai label yang terhubung, tombol HTML, dialog native yang dapat ditutup dengan Escape, dan indikator fokus. Tindakan hapus memfokuskan Batal terlebih dahulu.
- R-03 PASS: formulir tidak melampaui dialog pada lebar 390 piksel. Tabel bergeser di dalam panel tanpa memperlebar halaman.
- R-25 PASS: pasangan warna yang ditambahkan diperiksa dengan perhitungan kontras. Teks #46586b di putih 7,32:1, pesan kesalahan #9c2424 di putih 7,80:1. Batas input #718096 di putih 4,02:1 memenuhi batas komponen 3:1.
- R-17/R-18/R-38 PASS: tabel berasal dari respons API; data QA dipakai hanya pada database pengujian terpisah.
- R-37/R-31 PASS: arah tampilan serta alasan warna, font, tabel, modal, dan jarak dicatat di atas.
- C-1 sampai C-5 PASS untuk halaman yang diintegrasikan: keputusan mengikuti alur Admin/PJ, kontrol menjalankan permintaan nyata, data diambil dari server, dan keadaan gagal serta layar sempit diperiksa. Ukuran Web Vitals tidak diukur.

## Keadaan pada akhir langkah 3 (riwayat)

Ringkasan beranda, jadwal, kalender, pencarian publik dan privat, konfirmasi, pelepasan ruang, booking, serta fitur operasional masih menunggu langkah berikutnya. Data baru dari halaman master sudah tersedia bagi backend, tetapi layar simulasi tidak otomatis menggunakannya.

Untuk mencoba manual, Admin dapat menambahkan mata kuliah lalu menugaskan akun `pj-controller@example.test`. Setelah login sebagai PJ, buka **Identitas & Akses** lalu tekan **Perbarui data**. Tidak ada penugasan demo yang otomatis dimasukkan ke database lokal oleh pengujian ini.
