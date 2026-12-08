# Hasil Uji REST API SIPENA

**Tanggal uji:** 8 Desember 2026  
**Base URL:** `http://localhost:8000/seminar-information-website/SIPENA/api`  
**Runtime:** PHP 7.4.33 via Docker (kompatibel dengan PHP 7.4.28 XAMPP), MariaDB 11.8.6, PDO MySQL  
**Data uji:** akun demo `database/seed_demo.sql` dan akun uji karangan (`uji.api.*@sipena.test`). Tidak ada data pribadi asli.

## Ringkasan

- Total skenario: **46**
- Lulus: **46**
- Gagal: **0**

Body JSON dikirim dengan header `Content-Type: application/json`. Autentikasi memakai cookie sesi PHP (`-c/-b` pada curl atau cookie jar Postman). Path pada tabel ditulis relatif terhadap base URL, jadi `/seminars` berarti `/api/seminars`.

## Tabel hasil

| No | Endpoint | Skenario | Request | Status diharapkan | Status aktual | Lulus? |
|---:|---|---|---|---:|---:|:---:|
| 1 | GET /seminars | Daftar seminar | `GET /seminars` | 200 | 200 | Ya |
| 2 | GET /seminars/{id} | Seminar ada | `GET /seminars/1` | 200 | 200 | Ya |
| 3 | GET /seminars/{id} | Seminar tidak ada | `GET /seminars/999` | 404 | 404 | Ya |
| 4 | POST /login | Password salah | `POST /login` body `{"email":"panitia@sipena.test","password":"salah"}` | 401 | 401 | Ya |
| 5 | POST /login | Password benar (penyelenggara) | `POST /login` body `{"email":"panitia@sipena.test","password":"password"}` | 200 | 200 | Ya |
| 6 | POST /register | Email sudah terdaftar | `POST /register` body `{"nama":"Uji Dobel","email":"panitia@sipena.test","no_telepon":"081200000099","password":"password123"}` | 422 | 422 | Ya |
| 7 | POST /register | Password kurang dari 8 karakter | `POST /register` body `{"nama":"Uji Pendek","email":"ujipendek@sipena.test","no_telepon":"081200000098","password":"pendek"}` | 422 | 422 | Ya |
| 8 | POST /register | Registrasi valid (peserta) | `POST /register` body `{"nama":"Uji API Peserta","email":"uji.api.peserta@sipena.test","password":"password123","role":"peserta",...}` | 201 | 201 | Ya |
| 9 | POST /register | Registrasi valid (penyelenggara) | `POST /register` body `{"nama":"Uji API Penyelenggara","email":"uji.api.penyelenggara@sipena.test","password":"password123","role":"penyelenggara",...}` | 201 | 201 | Ya |
| 10 | POST /login | Login demo1 (peserta) | `POST /login` body `{"email":"demo1@sipena.test","password":"password"}` | 200 | 200 | Ya |
| 11 | POST /login | Login demo2 (peserta) | `POST /login` body `{"email":"demo2@sipena.test","password":"password"}` | 200 | 200 | Ya |
| 12 | POST /login | Login penyelenggara kedua | `POST /login` body `{"email":"uji.api.penyelenggara@sipena.test","password":"password123"}` | 200 | 200 | Ya |
| 13 | GET /seminars/1/participants | Tanpa login | `GET /seminars/1/participants` tanpa cookie | 401 | 401 | Ya |
| 14 | GET /seminars/1/participants | Login sebagai peserta | `GET /seminars/1/participants` cookie peserta demo1 | 403 | 403 | Ya |
| 15 | GET /seminars/1/participants | Login sebagai penyelenggara pemilik | `GET /seminars/1/participants` cookie panitia (pemilik) | 200 | 200 | Ya |
| 16 | GET /seminars/1/participants | Status filter tidak valid | `GET /seminars/1/participants?status=Salah` cookie panitia | 422 | 422 | Ya |
| 17 | GET /seminars/1/participants | Login penyelenggara bukan pemilik | `GET /seminars/1/participants` cookie penyelenggara kedua | 403 | 403 | Ya |
| 18 | GET /seminars/1/participants | Filter status valid | `GET /seminars/1/participants?status=Terverifikasi` cookie panitia | 200 | 200 | Ya |
| 19 | POST /registrations | id_seminar kosong | `POST /registrations` cookie demo1, body `{}` | 422 | 422 | Ya |
| 20 | POST /registrations | Seminar tidak ada | `POST /registrations` cookie demo1, body `{"id_seminar":9999}` | 404 | 404 | Ya |
| 21 | POST /registrations | Pendaftaran valid | `POST /registrations` cookie demo1, body `{"id_seminar":2}` | 201 | 201 | Ya |
| 22 | POST /registrations | Kirim ulang (duplikat) | `POST /registrations` cookie demo1, body `{"id_seminar":2}` (kirim ulang) | 409 | 409 | Ya |
| 23 | POST /seminars | Buat seminar kuota 1 | `POST /seminars` cookie panitia, body `{"nama_seminar":"Seminar Uji Kuota","tanggal":"2027-01-20","kuota":1,...}` | 201 | 201 | Ya |
| 24 | POST /registrations | Peserta pertama mengisi kuota | `POST /registrations` cookie demo1, body `{"id_seminar":5}` (seminar kuota 1) | 201 | 201 | Ya |
| 25 | POST /registrations | Peserta kedua saat kuota penuh | `POST /registrations` cookie demo2, body `{"id_seminar":5}` (seminar kuota 1) | 409 | 409 | Ya |
| 26 | GET /registrations/my | Milik peserta demo1 | `GET /registrations/my` cookie demo1 | 200 | 200 | Ya |
| 27 | GET /registrations/my | Milik peserta demo2 | `GET /registrations/my` cookie demo2 | 200 | 200 | Ya |
| 28 | GET /registrations/my | Login sebagai penyelenggara | `GET /registrations/my` cookie panitia | 403 | 403 | Ya |
| 29 | GET /registrations/my | Tanpa login | `GET /registrations/my` tanpa cookie | 401 | 401 | Ya |
| 30 | PUT /registrations/{id}/status | Status valid | `PUT /registrations/9/status` cookie panitia, body `{"status_pendaftaran":"Terverifikasi"}` | 200 | 200 | Ya |
| 31 | PUT /registrations/{id}/status | Status tidak valid | `PUT /registrations/9/status` cookie panitia, body `{"status_pendaftaran":"Ngawur"}` | 422 | 422 | Ya |
| 32 | PUT /registrations/{id}/status | Oleh peserta | `PUT /registrations/9/status` cookie demo1, body `{"status_pendaftaran":"Ditolak"}` | 403 | 403 | Ya |
| 33 | PUT /registrations/{id}/status | Pendaftaran tidak ada | `PUT /registrations/999999/status` cookie panitia, body `{"status_pendaftaran":"Terverifikasi"}` | 404 | 404 | Ya |
| 34 | POST /seminars | Tanggal salah format | `POST /seminars` cookie panitia, body `{"nama_seminar":"Uji Tanggal Salah","tanggal":"2026-13-40",...}` | 422 | 422 | Ya |
| 35 | POST /seminars | Seminar valid | `POST /seminars` cookie panitia, body `{"nama_seminar":"Seminar Uji Valid","tanggal":"2027-03-15","status":"Aktif",...}` | 201 | 201 | Ya |
| 36 | POST /seminars | Tanpa login | `POST /seminars` tanpa cookie, body valid | 401 | 401 | Ya |
| 37 | POST /seminars | Login sebagai peserta | `POST /seminars` cookie demo1, body valid | 403 | 403 | Ya |
| 38 | PUT /seminars/{id} | Ubah seminar milik sendiri | `PUT /seminars/6` cookie panitia, body `{"status":"Selesai"}` | 200 | 200 | Ya |
| 39 | PUT /seminars/{id} | Ubah seminar milik orang lain | `PUT /seminars/6` cookie penyelenggara kedua, body `{"status":"Selesai"}` | 403 | 403 | Ya |
| 40 | DELETE /seminars/{id} | Hapus seminar milik orang lain | `DELETE /seminars/6` cookie penyelenggara kedua | 403 | 403 | Ya |
| 41 | POST /seminars | Buat seminar milik penyelenggara kedua | `POST /seminars` cookie penyelenggara kedua, body `{"nama_seminar":"Seminar Uji Milik Sendiri",...}` | 201 | 201 | Ya |
| 42 | DELETE /seminars/{id} | Hapus seminar milik sendiri | `DELETE /seminars/7` cookie penyelenggara kedua | 200 | 200 | Ya |
| 43 | DELETE /seminars/{id} | Hapus seminar milik sendiri (panitia) | `DELETE /seminars/6` cookie panitia | 200 | 200 | Ya |
| 44 | DELETE /seminars/{id} | Seminar tidak ada | `DELETE /seminars/999999` cookie panitia | 404 | 404 | Ya |
| 45 | POST /logout | Logout | `POST /logout` cookie panitia | 200 | 200 | Ya |
| 46 | GET /seminars/1/participants | Setelah logout | `GET /seminars/1/participants` cookie yang sudah logout | 401 | 401 | Ya |

## Catatan penting

- Baris 23 adalah request persiapan: membuat seminar berkuota 1 (id aktual `5`) untuk menguji penolakan peserta kedua (baris 25).
- Baris 35 membuat seminar uji dengan id aktual `6`; baris 41 membuat seminar milik penyelenggara kedua dengan id aktual `7`. Keduanya dihapus lagi pada baris 42/43.
- Pendaftaran valid pada baris 21 menghasilkan `id_pendaftaran = 9`; id ini dipakai pada baris 30-32.
- Setelah pengujian, data uji dibersihkan dan database dikembalikan ke kondisi seed (2 seminar, 3 pendaftaran demo).
- `GET /seminars/1/participants` mengembalikan `403 Bukan seminar Anda` untuk penyelenggara yang bukan pemilik seminar (baris 17), dan `422` untuk nilai status yang tidak dikenal (baris 16).
- Endpoint yang tidak ada mengembalikan `404` JSON `{"status":"error","message":"Endpoint tidak ditemukan"}`.

## Koleksi Postman

`docs/SIPENA.postman_collection.json` berisi 49 request (12 endpoint, termasuk skenario validasi dan otorisasi) dalam 7 folder. Koleksi dijalankan dengan Newman pada urutan yang sama:

- Request dieksekusi: **49**
- Assertion: **60**
- Gagal: **0**

Koleksi yang sama juga dijalankan ulang melalui Apache 2.4 + mod_rewrite dengan `.htaccess`: **49 request, 60 assertion, 0 gagal**.

Jalankan ulang setelah database di-reset ke kondisi seed, karena request register memakai email akun uji tetap:

```bash
newman run docs/SIPENA.postman_collection.json
```

## Lingkungan dan cara menjalankan

Karena `.htaccess` tidak diproses oleh `php -S`, pengujian di atas memakai router sementara di luar repo yang meneruskan path `/api/...` ke `api/index.php` (meniru rewrite Apache). Rewrite yang sama juga diuji terpisah memakai Apache 2.4 + mod_rewrite dengan `.htaccess` repo: `GET /api/seminars`, detail, login, participants, dan penanganan loop `api/index.php` semuanya berjalan.

Catatan lingkungan: `config/database.php` masih menuliskan kredensial `root`/kosong secara hardcode, sedangkan MariaDB uji memakai user `denis`/`password`. Untuk pengujian, server PHP dijalankan sebagai root dengan socket MariaDB, dan salinan uji Apache diarahkan ke user `denis`. File `config/database.php` tidak diubah karena bukan bagian dari file yang boleh diubah; saran perbaikannya ada di laporan akhir.
