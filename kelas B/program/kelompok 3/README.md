# ShelfThree — Sistem Peminjaman & Pengembalian Buku Perpustakaan

Proyek Akhir UAS Mata Kuliah **Perancangan dan Pemrograman Web** — Program Studi Ilmu Komputer, Universitas Negeri Jakarta (Kelompok 3 - Ilkom B 2025).
<br>

**ShelfThree** adalah aplikasi web sistem peminjaman dan manajemen inventaris buku perpustakaan yang menghubungkan layanan peminjaman mandiri mahasiswa dengan kontrol serta validasi pengembalian oleh petugas.

**Link Website:** https://shelfthree.ct.ws/


**Anggota Kelompok & Peran**
---

|  Nama Anggota  |  NIM  |  Peran Utama & Tanggung Jawab  |
|  :---  |  :---:  |  :--  | 
|  Adrian Restu Permana  |  1313625075  |  Koordinator & Front-end Developer  |
|  Muhammad Rubens Ardian Vito  |  1313625047  |  Front-end Developer  |
|  Hafiz Fayadh Ahmad  |  1313625042  |  Back-end / Controller  |
|  Muhammad Fazian Abizar  |  1313625068  |  Back-end / Controller  |
|  Satya Firman Ashari  |  1313625041  |  Model / Integrasi Data  |
|  Muhamad Argo Iman  |  1313625055  |  REST API Developer  |
|  Muhammad Albagir | 1313625070    |   REST API Developer  |


**Fitur Utama & Alur Bisnis**
---

1. **Mahasiswa:** Registrasi, login, pencarian katalog buku & lokasi rak fisik, peminjaman mandiri (durasi 7 hari, maksimal 2 buku berbeda secara bersamaan), serta pemantauan riwayat pinjaman.
2. **Auto-Suspend Keterlambatan:** Jika mahasiswa melewati tanggal jatuh tempo, akun otomatis disuspend (tidak dapat meminjam buku baru) hingga buku dikembalikan dan dikonfirmasi petugas.
3. **Petugas:** Login ke dashboard petugas untuk mengonfirmasi pengembalian buku fisik (memulihkan stok & membuka suspend mahasiswa) serta mengelola koleksi/stok buku.


**Tech Stack**
---

* **Bahasa Pemrograman:** PHP Native
* **Arsitektur:** Model-View-Controller (MVC)
* **Basis Data:** MySQL / MariaDB
* **Antarmuka:** HTML, CSS, JavaScript
* **Server Lokal:** XAMPP / Laragon
* **Editor:** Visual Studio Code


**Kebutuhan Perangkat Lunak**
---

* **Web Server & Database:** XAMPP atau Laragon (mendukung Apache dan MySQL/MariaDB)
* **Web Browser:** Google Chrome, Mozilla Firefox, atau Microsoft Edge
* **Tools Tambahan (Opsional):** Visual Studio Code & Thunder Client (untuk pengujian REST API)


**Cara Instalasi & Menjalankan Web (Lokal)**
---

1. *Clone repository* atau meletakkan folder di `xampp/htdocs` atau `laragon/www`.
2. Aktifkan server lokal dengan menjalankan layanan Apache dan MySQL melalui XAMPP atau Laragon.
3. Import database `database.sql` di phpMyAdmin apabila belum dibuat.
4. Jalankan web dengan membuka `http://localhost/shelfthree/public`di browser.


**Akun Demo (Password semua akun: `password123`)**
---

- **Mahasiswa Aktif:** NIM `1313625075` (Adrian Restu Permana)
- **Mahasiswa Terkena Simulasi Auto-Suspend:** NIM `1313625041` (Satya Firman Ashari — memiliki 1 buku terlambat)
- **Petugas Perpustakaan:** Username `petugas01`


**Daftar Endpoint REST API (Pengujian Postman)**
---

Base URL: `http://localhost/shelfthree/public`

1. `GET /api/books` — Menampilkan seluruh katalog buku.
2. `POST /api/books` — Menambahkan buku baru (`{"judul":"...","penulis":"...","kategori":"...","kode_rak":"Rak A-2","stok":3}`).
3. `PUT /api/books/{id}` — Memperbarui data/stok buku (`{"stok": 5}`).
4. `DELETE /api/books/{id}` — Menghapus buku berdasarkan ID.
5. `POST /api/loans` — Mencatat peminjaman mandiri (`{"user_id": 1, "book_id": 1}`). Jika `user_id` disuspend (misal `user_id: 2`), API mengembalikan HTTP 400.
6. `PUT /api/loans/{id}/return` — Konfirmasi pengembalian oleh petugas (stok bertambah +1 dan suspend terbuka).
