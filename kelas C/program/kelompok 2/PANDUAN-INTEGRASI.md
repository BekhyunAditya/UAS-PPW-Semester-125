# Panduan Integrasi Frontend dan Backend

## Bagian yang sudah dihubungkan

- Pendaftaran anggota ke `POST /register`.
- Login dan logout ke `POST /login` dan `POST /logout` dengan session PHP.
- Katalog/beranda mengambil daftar buku dari `GET /api/buku`.
- Filter kategori mengambil data dari `GET /api/kategori`.
- Detail buku mengambil data dari `GET /api/buku/{id}`.
- Form tambah dan ubah buku memakai `POST /api/buku` dan `PUT /api/buku/{id}`.
- Penghapusan buku memakai `DELETE /api/buku/{id}`.
- Pengajuan peminjaman memakai `POST /peminjaman`.
- Riwayat anggota memakai `GET /riwayat-peminjaman`.

## Cara menjalankan di XAMPP

1. Ekstrak folder proyek ke `C:\xampp\htdocs\Perpustakaan-Nusantara-main` (nama folder boleh berbeda).
2. Jalankan Apache dan MySQL dari XAMPP.
3. Buat/import database `perpustakaan_nusantara` melalui phpMyAdmin memakai `database/perpustakaan_nusantara.sql`.
4. Jika database lama sudah ada dan tabel `user` sudah dibuat, jalankan `database/migrasi_role_user.sql` satu kali. Jangan jalankan migrasi ini jika database baru dibuat dari SQL yang sudah menyertakan kolom `ROLE_USER`.
5. Pastikan konfigurasi `config/database.php` sesuai dengan username/password MySQL di komputer.
6. Buka frontend melalui `http://localhost/Perpustakaan-Nusantara-main/pn/index.html`. Jangan membuka HTML dengan `file://` karena API membutuhkan Apache/PHP.
7. Coba daftar anggota, login, katalog, detail buku, lalu peminjaman.

## Akun petugas/admin

Pendaftaran baru otomatis mendapat role `anggota`. Untuk menjadikan akun tertentu sebagai petugas/admin, ubah role akun tersebut langsung di phpMyAdmin, misalnya:

```sql
UPDATE user SET ROLE_USER = 'petugas' WHERE EMAIL_USER = 'petugas@contoh.com';
UPDATE user SET ROLE_USER = 'admin' WHERE EMAIL_USER = 'admin@contoh.com';
```

Role disimpan di database, bukan lagi ditentukan dari awalan email.

## Catatan batas integrasi

Frontend memiliki halaman tambahan untuk pengembalian, denda, perpanjangan, persetujuan petugas, notifikasi, laporan, dan profil. Backend dalam repositori ini belum menyediakan seluruh endpoint CRUD/proses untuk modul-modul tersebut, sehingga halaman tersebut belum bisa dihubungkan sepenuhnya tanpa menambah controller, model, dan route. Halaman kategori juga baru membaca kategori; backend saat ini belum memiliki endpoint tambah/ubah/hapus kategori.


## Pengembalian buku dengan konfirmasi petugas

Untuk database yang sudah berisi data, jalankan `database/migrasi_pengembalian.sql` satu kali melalui phpMyAdmin. Migrasi ini menambahkan status dan tanggal pengajuan, serta mengizinkan tanggal kembali tetap kosong sampai petugas mengonfirmasi.

Anggota mengajukan pengembalian dari halaman `Peminjaman Saya`. Petugas membuka `catat-pengembalian.html`, memeriksa buku fisik, lalu menekan `Konfirmasi pengembalian`. Stok buku bertambah hanya setelah konfirmasi petugas berhasil.
