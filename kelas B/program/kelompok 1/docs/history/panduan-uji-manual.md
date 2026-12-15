> Arsip dokumentasi MATRAS sebelum penggabungan. Perintah, cakupan fitur, dan hasil tes di sini bukan hasil MATRA-FINAL. Gunakan ../FINAL.md untuk panduan terkini.

# Panduan uji manual integrasi MATRA

Panduan untuk menguji implementasi pada branch `integration/matra`. Gunakan checkout yang sudah memuat perubahan integrasi. Pada saat panduan dibuat, perubahan integrasi di komputer Rapid masih belum di-commit; `git pull` dari branch lain belum otomatis membawa perubahan ini.

Pengujian di bawah menggunakan data uji yang sengaja dibuat melalui frontend. Catat kode dan ID yang benar-benar terbentuk, jangan mengasumsikan ID dimulai dari 1.

## 1. Persiapan

Jalankan MySQL melalui XAMPP. Buka dua terminal di folder repo aktif, bukan folder preview frontend terpisah.

Terminal pertama:

```powershell
Set-Location C:\Rapid\Code\MATRAS\MATRAS
& 'C:\Rapid\XAMPP\php\php.exe' artisan serve
```

Terminal kedua:

```powershell
Set-Location C:\Rapid\Code\MATRAS\MATRAS
& 'C:\Rapid\XAMPP\php\php.exe' artisan schedule:work
```

Buka `http://127.0.0.1:8000/`. Gunakan hostname yang sama selama pengujian, agar cookie sesi konsisten. Refresh penuh dengan Ctrl+F5 jika tampilan masih memakai JavaScript lama.

Untuk komputer anggota lain, pastikan dependensi, `.env`, database, migrasi, dan akun awal sudah disiapkan. Akun pada database Rapid tidak ikut tersalin ketika repo di-clone. Tidak ada migrasi baru khusus integrasi ini. Tidak perlu menjalankan `migrate:fresh` untuk mencoba integrasi.

Siapkan akses Admin yang sudah ada. Di komputer Rapid, email akun lokalnya adalah `admin-controller@example.test`, sedangkan PJ awal adalah `pj-controller@example.test`. Gunakan password lokal yang sudah diberikan/reset.

Untuk berganti role, logout terlebih dahulu. Jika ingin membuka beberapa role bersamaan, gunakan profil browser berbeda atau browser berbeda. Dua tab biasa berbagi sesi; dua jendela incognito pada browser yang sama juga dapat berbagi sesi.

Buka DevTools dengan F12, lalu tab **Network → Fetch/XHR**. Catat permintaan API dan status respons ketika menguji. Tab **Console** seharusnya tidak menampilkan error JavaScript dari aplikasi.

## 2. Data uji

`T` berarti tanggal pengujian dalam WIB. `T+1` berarti besok dan `T+8` berarti delapan hari setelah T. Pilih hari perkuliahan yang benar-benar sesuai dengan tanggal T+1.

Jika kode di bawah sudah digunakan, tambahkan penanda sesi, misalnya `-02`, dan gunakan penanda yang sama pada langkah berikutnya.

| Data | Contoh |
| --- | --- |
| Mata kuliah A | `MK-UJI-A`, Kelas Pemilik Uji |
| Mata kuliah B | `MK-UJI-B`, Kelas Peminjam Uji |
| Mata kuliah C | `MK-UJI-C`, Kelas Pesaing Uji |
| Dosen | `DOS-UJI-01`, Dosen Integrasi Uji |
| Ruang utama | `R-UJI-01`, Ruang Kelas, kapasitas 30, fasilitas AC dan Wi-Fi |
| Ruang tanpa jadwal | `R-UJI-02`, Ruang Kelas, kapasitas 20 |
| PJ A | Akun PJ awal atau akun PJ uji khusus pemilik |
| PJ B | Akun baru, contoh email `pj-b-uji@example.test` |
| PJ C | Akun baru, contoh email `pj-c-uji@example.test` |
| Password contoh akun uji baru | `UjiMatra2026!`, hanya contoh untuk akun pengujian lokal |
| Penugasan | `PJ-UJI-A`, `PJ-UJI-B`, `PJ-UJI-C`, masing-masing ke mata kuliahnya |
| Periode penugasan | T sampai T+30 |
| Pola jadwal utama | Mata kuliah A, DOS-UJI-01, R-UJI-01, pukul 13:00–15:00, periode T+1 sampai T+8 |

Jadwal utama seharusnya menghasilkan dua pertemuan: T+1 dan T+8. Simpan ID keduanya sebagai **S1** dan **S2**. ID dapat dilihat pada hasil API `/api/occurrences` di Network atau pada kartu/detail slot publik setelah dilepas.

## 3. Login, sesi, dan role

1. Tanpa login, buka `/dashboardAdmin.html` dan `/dashboardPJ.html`.
2. Pastikan diarahkan ke halaman login yang sesuai.
3. Coba email/password salah satu kali. Harus muncul pesan gagal dan tidak masuk dashboard.
4. Login Admin dengan kredensial benar. Nama pada sidebar harus sesuai akun database.
5. Refresh halaman. Sesi harus tetap dikenali.
6. Logout, lalu coba akses dashboard kembali. Harus meminta login.
7. Login PJ, lalu ketik langsung `/dashboardAdmin.html`. Harus ditolak dengan 403.
8. Sebagai Admin, akses `/dashboardPJ.html`. Halaman khusus PJ juga harus ditolak.

Pada Network, login berhasil mengembalikan 200, `/api/me` mengembalikan identitas akun, dan logout mengembalikan 204. Setelah logout, `/api/me` mengembalikan 401.

Role ditentukan akun di server. Akun PJ yang masuk dari halaman Login Admin tetap menuju dashboard PJ.

## 4. Master data dan penugasan

Sebagai Admin:

1. Buka **Akun Pengguna**. Buat PJ B dan PJ C dengan role PJ.
2. Coba ulang email PJ B pada akun baru. Harus ditolak sebagai email duplikat.
3. Buka **Mata Kuliah** dan buat A, B, C.
4. Buka **Dosen** dan buat DOS-UJI-01.
5. Buka **Daftar Fasilitas** dan buat R-UJI-01 serta R-UJI-02. Fasilitas diisi satu per baris.
6. Ubah kapasitas/fasilitas salah satu ruang, simpan, lalu buka formulirnya kembali. Nilainya harus sama dengan yang disimpan.
7. Buka **Daftar Penugasan PJ** dan buat tiga penugasan dengan periode T sampai T+30.
8. Pastikan pilihan akun hanya menawarkan akun ber-role PJ, serta tabel menampilkan nama akun dan mata kuliah yang benar.
9. Login sebagai setiap PJ dan buka **Identitas & Akses**. A hanya melihat penugasannya ke A, B ke B, C ke C.

Untuk uji penghapusan, buat satu mata kuliah/dosen/ruang tambahan yang tidak direferensikan, lalu hapus melalui UI. Data harus hilang setelah refresh. Coba hapus mata kuliah A atau akun PJ A yang masih memiliki penugasan: harus ditolak dan datanya tetap ada.

Formulir edit akun tidak mengubah role/password. Kode master data mengikuti data awal. Pada penugasan yang sudah dibuat, formulir edit hanya mengubah periode, bukan mengganti pasangan akun dan mata kuliah.

## 5. Jadwal mingguan dan bentrok

Sebagai Admin, buka **Jadwal & Pola Kelas → Tambah jadwal mingguan**.

1. Isi pola jadwal utama pada tabel data uji.
2. Tekan **Buat jadwal dan pertemuan**.
3. Pastikan pesan menyebut dua pertemuan dan daftar pola mencatat jumlah 2.
4. Buka **Monitoring / Konfirmasi H-1** atau kalender, lalu pilih rentang T+1 sampai T+8 untuk melihat keduanya.
5. Buat jadwal lagi dengan ruang, dosen, hari, waktu, dan periode yang sama. Harus ditolak karena bentrok.
6. Coba ruang berbeda, R-UJI-02, tetapi dosen dan interval tetap sama. Harus ditolak karena dosen bentrok.
7. Pastikan jadwal yang gagal tidak menambahkan pola/pertemuan baru.

Pertemuan baru untuk besok biasanya berstatus PENDING_CONFIRMATION dengan tenggat malam ini pukul 23:59:59 WIB. Jika memilih hari yang tidak muncul dalam periode, backend menolak formulir. Interval selesai sebelum/sama dengan mulai juga tidak valid.

## 6. Konfirmasi lalu pelepasan

Sebagai PJ A:

1. Buka **Konfirmasi & Pelepasan**. Jika S1 tidak tampak, sesuaikan filter tanggal dan pilih semua status.
2. Pastikan S1 milik mata kuliah A muncul dengan tombol **Konfirmasi** dan **Lepas ruangan**.
3. Konfirmasi S1 melalui modal.
4. Setelah pembaruan, status menjadi CONFIRMED, tombol Konfirmasi tidak lagi tersedia, tetapi Lepas ruangan masih tersedia.
5. Refresh dan pastikan status tetap tersimpan.
6. Lepas S1 melalui modal ketika ruang uji memang tidak jadi digunakan.
7. Pastikan status menjadi AVAILABLE dan tindakan konfirmasi/pelepasan untuk S1 tidak lagi ditawarkan.

Sebagai PJ B atau C, S1 tidak muncul pada daftar konfirmasi mereka. Mereka melihatnya melalui pencarian ruang untuk pengajuan, bukan sebagai pertemuan yang dapat dikonfirmasi/dilepas.

Uji hari H yang sesungguhnya dijelaskan pada bagian waktu nyata di bawah.

## 7. Publik dan pencarian

Gunakan browser tanpa login:

1. Buka **Cari Ruang & Lab**.
2. Pilih tanggal T+1, pukul 13:00–15:00, lalu cari.
3. Pada R-UJI-01, pastikan S1 tersedia dan ada tautan **Login PJ untuk mengajukan**.
4. Coba pencarian 12:00–15:00. S1 hanya mencakup 13:00–15:00 sehingga tidak boleh ditawarkan sebagai slot yang memenuhi seluruh interval tersebut.
5. Periksa R-UJI-02 yang belum memiliki jadwal. Ruang ini tidak otomatis mendapat tautan pengajuan.
6. Buka detail R-UJI-01. Kapasitas, fasilitas, waktu, dan status harus sesuai database.
7. Buka kalender mingguan dan pindah pekan sebelumnya/berikutnya. S1 dan S2 muncul pada pekan yang sesuai.

Opsional, buka `/api/public/occurrences?date=YYYY-MM-DD&room_code=R-UJI-01`, ganti tanggalnya dengan T+1. Respons tidak boleh memuat email/telepon/password akun, identitas pemohon, atau tujuan pengajuan.

## 8. Dua pengajuan pada slot yang sama

Sebagai PJ B:

1. Pilih tautan pengajuan S1 dari pencarian. Jika diminta login, masuk sebagai PJ B.
2. Pastikan setelah login pilihan S1 tetap terbawa.
3. Periksa ruang, tanggal, dan jam slot pada formulir.
4. Pilih mata kuliah B, isi tujuan penggunaan, lalu kirim.
5. Pastikan muncul nomor pengajuan. Catat sebagai **B1**.
6. Buka **Pengajuan Saya**, pastikan status PENDING atau Menunggu keputusan.
7. Coba ajukan S1 lagi sebagai akun yang sama. Harus ditolak sebagai pengajuan PENDING duplikat, tanpa menambah pengajuan kedua.

Sebagai PJ C:

1. Ajukan S1 untuk mata kuliah C sebelum Admin memberi keputusan.
2. Catat nomor pengajuan sebagai **C1**. Status harus PENDING.

Setelah B1 dan C1 terkirim, status S1 masih AVAILABLE. PENDING belum berarti reservasi. B tidak boleh melihat pengajuan C pada daftar miliknya, begitu juga sebaliknya.

## 9. Persetujuan dan pesaing

Sebagai Admin:

1. Buka **Pengajuan & Riwayat** dengan filter Menunggu keputusan.
2. Periksa B1 dan C1. Ruang, jam, mata kuliah, serta nama pemohon harus sesuai.
3. Setujui B1 melalui modal.
4. Ubah filter ke Semua status, Disetujui, atau Ditolak, lalu tekan **Terapkan filter**. B1/C1 mungkin hilang dari filter PENDING karena sudah diproses.
5. Pastikan B1 APPROVED, C1 REJECTED dengan alasan bahwa permintaan lain disetujui.
6. Pastikan hanya ada satu pemenang dan S1 menjadi RESERVED.

Sebagai B dan C, buka pengajuan masing-masing lalu **Detail**. B melihat persetujuannya; C melihat penolakan dan alasannya. Publik melihat S1 dipesan dan kegiatan menggunakan mata kuliah B. Jam selesai tetap 15:00, mengikuti slot asal.

Coba mencari S1 lagi. Slot tersebut tidak boleh ditawarkan untuk pengajuan baru. Keputusan yang sudah diproses juga tidak boleh dapat disetujui ulang.

## 10. Penolakan manual

1. PJ A membuka Konfirmasi & Pelepasan dan mengatur filter sampai T+8 agar S2 terlihat.
2. Lepas S2 yang masih belum digunakan. Status menjadi AVAILABLE.
3. PJ B mengajukan S2. Catat nomor sebagai B2.
4. Admin membuka B2 dan memilih **Tolak**.
5. Coba kirim tanpa alasan: formulir harus menolak pengiriman.
6. Isi alasan, misalnya `Kebutuhan fasilitas tidak sesuai`, lalu kirim.
7. PJ B membuka Detail B2. Status REJECTED dan alasan harus sesuai.
8. Periksa S2: tetap AVAILABLE dan dapat diajukan lagi oleh akun yang memenuhi penugasan.

## 11. Ringkasan, penyimpanan, filter, dan pagination

- Setelah refresh/logout-login, master data, jadwal, dan pengajuan harus tetap ada.
- Pada PJ B yang baru dibuat untuk pengujian ini, sesudah B1 disetujui dan B2 ditolak, total pengajuannya 2 dan pengajuan menunggu 0.
- Ringkasan Admin harus mengikuti seluruh database, bukan hanya data uji atau halaman tabel yang sedang terlihat.
- Kartu **Slot tersedia hari ini** dan **Dipesan, belum mulai hari ini** hanya menghitung tanggal T. Perubahan S1/S2 yang bertanggal besok/minggu depan tidak otomatis menambah kartu hari ini.
- Ubah status/tanggal pengajuan dan rentang pertemuan, lalu Terapkan filter. Hasil harus sesuai. Rentang pertemuan lebih dari 31 hari ditolak.
- Jika jumlah master data melewati 25, uji Sebelumnya/Berikutnya. Data yang berada pada halaman berikutnya tetap harus tersedia sebagai pilihan formulir penugasan atau jadwal.
- Gunakan Perbarui data untuk mengambil keputusan/perubahan dari pengguna lain. Aplikasi tidak memakai pembaruan WebSocket otomatis.

## 12. Uji waktu nyata

### Tenggat H-1

Siapkan pertemuan besok dan biarkan PENDING_CONFIRMATION. Sebelum malam ini 23:59:59 WIB masih bisa dikonfirmasi. Setelah tenggat berlalu, API/pencarian menampilkan AVAILABLE. Scheduler menyimpan perubahan paling lambat pada siklus berikutnya. Refresh untuk membaca status baru.

### Pelepasan pertemuan terkonfirmasi pada hari H

Konfirmasi pertemuan sejak hari sebelumnya. Pada hari pertemuan, sebelum jam mulai, Lepas ruangan masih tersedia. Setelah jam mulai, pelepasan ditutup.

Jangan membuat jadwal baru pada hari H lalu mengharapkan tombol Konfirmasi: tenggatnya sudah lewat. Jadwal baru hari ini dengan jam mulai yang masih mendatang akan langsung AVAILABLE.

### IN_PROGRESS, COMPLETED, dan pengajuan terlambat

Untuk uji yang lebih singkat, siapkan ruang/dosen uji khusus dan buat jadwal **hari ini** dengan mulai sekitar 10 menit dari sekarang serta selesai beberapa menit setelahnya, pada tanggal kalender yang sama.

1. Slot hari ini langsung AVAILABLE karena tenggat H-1 sudah lewat.
2. PJ mengajukan dan Admin menyetujui sebelum waktu mulai. Status RESERVED.
3. Setelah jam mulai, refresh: IN_PROGRESS dan pengajuan/pelepasan ditutup.
4. Setelah jam selesai, refresh: COMPLETED. Periksa penyimpanan status melalui scheduler jika diperlukan.

Pada slot uji lain dengan waktu serupa, biarkan pengajuan PENDING sampai jam mulai. Admin tidak boleh menyetujuinya setelah waktu mulai, tetapi masih bisa menolak dengan alasan. PENDING tidak otomatis dibatalkan hanya karena jamnya lewat.

Untuk menjalankan satu kali penyimpanan status:

```powershell
& 'C:\Rapid\XAMPP\php\php.exe' artisan occurrences:sync-status
```

Perintah ini menggunakan waktu server saat dijalankan. Menjalankannya pada siang hari tidak memajukan waktu ke tengah malam. Uji batas waktu presisi juga tersedia dalam tes otomatis, tanpa mengubah jam sistem atau data asli.

## 13. Koneksi, sesi lintas tab, dan tampilan

- Pada dashboard, aktifkan Network Offline di DevTools lalu pindah halaman data. Pesan gagal harus muncul. Kembalikan Online, tekan Muat ulang data, dan pastikan hasil pulih.
- Buka dua tab dalam profil yang sama. Logout pada tab pertama. Pada tab kedua, lakukan permintaan data berikutnya. Seharusnya diarahkan ke login. Pada formulir yang sedang terbuka, perpindahan tab biasa tidak boleh menghapus isian jika akun/sesi tetap sama.
- Coba lebar layar sekitar 390 piksel. Menu mobile harus dapat dibuka/ditutup. Tabel boleh digeser di dalam panel, tetapi seluruh halaman tidak melebar keluar layar.
- Uji keyboard: Tab/Shift+Tab, Enter untuk tombol, serta Escape untuk menutup modal/menu. Pada sidebar mobile yang terbuka, fokus tetap di dalam menu dan kembali ke tombol pemicu setelah Escape.
- Pada layar laporan/operasional/aktivitas yang belum didukung, harus ada keterangan belum tersedia. Tidak boleh muncul pesan palsu bahwa data sudah disimpan ke server.

## 14. Membaca hasil Network dan kendala umum

| Hasil | Arti dan pemeriksaan |
| --- | --- |
| 200 | Pembacaan, login, atau perubahan tertentu berhasil |
| 201 | Data baru atau pengajuan berhasil dibuat |
| 204 | Logout atau penghapusan berhasil, tanpa isi respons |
| 401 | Kredensial salah atau sesi tidak aktif, periksa konteks permintaannya |
| 403 | Role/penugasan/pemilik pengajuan tidak berhak |
| 404 | Kode atau ID yang diminta tidak ditemukan |
| 409 | Bentrok, status berubah, slot sudah dimulai, pengajuan duplikat, atau data masih digunakan |
| 419 | Token keamanan/sesi berubah, login ulang dan coba kembali |
| 422 | Validasi data tidak lolos, baca kolom `errors` pada respons |
| 429 | Terlalu banyak percobaan login, tunggu sekitar satu menit |
| 500 | Catat respons dan periksa log backend |

Validasi HTML browser dapat menghentikan formulir sebelum ada request API. Misalnya kolom wajib kosong atau akhir periode sebelum awal. Itu berbeda dengan respons 422 dari backend; keduanya dapat menjadi hasil yang benar pada uji validasi.

Jika jadwal tidak terlihat, periksa tanggal filter dan periode penugasan. Jika booking tidak bisa dikirim, periksa status AVAILABLE, jam mulai yang belum tiba, serta penugasan mata kuliah pada tanggal slot. Jika tampilan masih demo, periksa folder/server yang dibuka dan refresh penuh.

`127.0.0.1` menunjuk komputer masing-masing. Anggota lain tidak dapat membuka server Rapid dengan alamat loopback di komputernya sendiri. Gunakan instalasi lokal masing-masing atau alamat jaringan server pengujian yang memang sudah disiapkan tim.

## 15. Catatan hasil untuk tim

Gunakan tabel ini untuk setiap sesi pengujian. Isi Lulus/Gagal/Belum diuji berdasarkan pemeriksaan sendiri, bukan berdasarkan hasil tes otomatis sebelumnya.

| ID | Bagian | Hasil | Bukti / catatan |
| --- | --- | --- | --- |
| MAN-01 | Login, refresh, logout, akses role | Belum diuji | |
| MAN-02 | Master data dan validasi duplikat | Belum diuji | |
| MAN-03 | Penugasan dan isolasi akun PJ | Belum diuji | |
| MAN-04 | Jadwal berulang dan bentrok | Belum diuji | |
| MAN-05 | Konfirmasi lalu pelepasan | Belum diuji | |
| MAN-06 | Publik, detail, pencarian, kalender | Belum diuji | |
| MAN-07 | Pengajuan B1/C1 dan duplikasi | Belum diuji | |
| MAN-08 | Persetujuan dan penolakan pesaing | Belum diuji | |
| MAN-09 | Penolakan manual B2 | Belum diuji | |
| MAN-10 | Dashboard, penyimpanan, filter, pagination | Belum diuji | |
| MAN-11 | Tenggat dan pelepasan pada hari H | Belum diuji | |
| MAN-12 | IN_PROGRESS/COMPLETED dan batas mulai | Belum diuji | |
| MAN-13 | Offline, sesi, keyboard, mobile | Belum diuji | |

Untuk temuan bug, kirim: waktu WIB, branch/commit, role akun, kode ruang/mata kuliah, ID slot/pengajuan, langkah reproduksi, hasil yang diharapkan, hasil aktual, dan screenshot/response Network. Sertakan pesan Console bila ada. Log backend tersedia di `storage/logs/laravel.log`.

Data pengujian tetap berada di database setelah dicatat melalui UI. Untuk pengulangan, gunakan kode baru. Penghapusan ruang, dosen, mata kuliah, atau akun yang sudah direferensikan dapat ditolak; jangan menganggap penolakan tersebut sebagai bug atau mereset seluruh database yang masih digunakan tim.
