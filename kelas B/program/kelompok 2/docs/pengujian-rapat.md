# Pengujian Endpoint Rapat dengan Postman

Dokumen ini berisi skenario manual Postman untuk endpoint `/api/rapat`. Status pada tabel adalah **status yang diharapkan**, bukan hasil yang sudah dijalankan. Isi kolom bukti/hasil setelah request benar-benar dijalankan.

## Persiapan

- Jalankan aplikasi, misalnya `php artisan serve` (contoh `base_url = http://localhost:8000`).
- Isi database demo dengan `php artisan migrate:fresh --seed` bila perlu. Akun dari `UserSeeder` memakai password `password`.
- Aktifkan **cookie jar** di Postman agar cookie sesi Sanctum tersimpan otomatis.
- Login memakai sesi web (bukan bearer token):
  1. `GET {{base_url}}/sanctum/csrf-cookie` dengan header `Accept: application/json` dan `Origin: http://localhost`.
  2. `POST {{base_url}}/api/login` dengan header `Accept: application/json`, `Content-Type: application/json`, `Origin: http://localhost`, dan `X-XSRF-TOKEN: {{xsrf_token}}`. Nilai `xsrf_token` diambil dari cookie `XSRF-TOKEN` lalu di-URL-decode.
  3. Body login: `{"nim": "9990000001", "password": "password"}` (ADMIN). Gunakan `9990000002` untuk SEKRETARIS, `9990000004` untuk STAFF, atau `9990000003` untuk BENDAHARA.
- Semua request ke `/api/*` memakai header `Accept: application/json` dan `Origin: http://localhost`.
- Nilai `mulai` dan `selesai` pada body request ditulis dalam waktu WIB (contoh: `2026-12-01 08:00:00`).
- Field `mulai` dan `selesai` pada respons JSON berupa ISO 8601 UTC (akhiran `Z`) dan akan dikonversi otomatis oleh browser ke waktu lokal pengguna.

Variabel yang dipakai:

- `{{base_url}}` = alamat aplikasi, misalnya `http://localhost:8000`.
- `{{id_rapat}}` = id rapat hasil `POST /api/rapat` atau dari respons `GET /api/rapat`.
- `{{id_rapat_berabsensi}}` = id rapat yang sudah memiliki baris di tabel `absensi` (dari data seeder).
- `{{id_divisi}}` = id dari `GET /api/divisi`.

## Tabel skenario

| No | Skenario | Metode | URL | Header | Body contoh | Status diharapkan |
|---|---|---|---|---|---|---|
| 1 | Belum login, minta daftar rapat | GET | `{{base_url}}/api/rapat` | `Accept: application/json`, `Origin: http://localhost`, tanpa cookie sesi | - | 401 |
| 2 | Belum login, buat rapat | POST | `{{base_url}}/api/rapat` | `Accept: application/json`, `Content-Type: application/json`, `Origin: http://localhost`, tanpa cookie sesi | `{"agenda": "Rapat Uji", "lokasi": "Sekretariat", "mulai": "2026-12-20 09:00:00", "selesai": "2026-12-20 11:00:00"}` | 401 |
| 3 | STAFF mencoba membuat rapat | POST | `{{base_url}}/api/rapat` | `Accept: application/json`, `Content-Type: application/json`, `Origin: http://localhost`, cookie login STAFF | `{"agenda": "Rapat Uji", "lokasi": "Sekretariat", "mulai": "2026-12-20 09:00:00", "selesai": "2026-12-20 11:00:00"}` | 403 |
| 4 | Detail rapat tidak ditemukan | GET | `{{base_url}}/api/rapat/9999` | `Accept: application/json`, `Origin: http://localhost`, cookie login | - | 404 |
| 5 | Field wajib kosong saat buat rapat | POST | `{{base_url}}/api/rapat` | `Accept: application/json`, `Content-Type: application/json`, `Origin: http://localhost`, cookie login SEKRETARIS | `{}` | 422 |
| 6 | Waktu selesai sebelum waktu mulai | POST | `{{base_url}}/api/rapat` | `Accept: application/json`, `Content-Type: application/json`, `Origin: http://localhost`, cookie login SEKRETARIS | `{"agenda": "Rapat Uji", "lokasi": "Sekretariat", "mulai": "2026-12-20 11:00:00", "selesai": "2026-12-20 10:00:00"}` | 422 |
| 7 | Format bulan salah | GET | `{{base_url}}/api/rapat?bulan=2026-13` | `Accept: application/json`, `Origin: http://localhost`, cookie login | - | 422 |
| 8 | Hapus rapat yang sudah punya absensi | DELETE | `{{base_url}}/api/rapat/{{id_rapat_berabsensi}}` | `Accept: application/json`, `Origin: http://localhost`, cookie login ADMIN | - | 409 |
| 9 | Daftar rapat bulan tertentu (berhasil) | GET | `{{base_url}}/api/rapat?bulan=2026-12` | `Accept: application/json`, `Origin: http://localhost`, cookie login | - | 200 |
| 10 | Detail rapat (berhasil) | GET | `{{base_url}}/api/rapat/{{id_rapat}}` | `Accept: application/json`, `Origin: http://localhost`, cookie login | - | 200 |
| 11 | Buat rapat (berhasil) | POST | `{{base_url}}/api/rapat` | `Accept: application/json`, `Content-Type: application/json`, `Origin: http://localhost`, cookie login SEKRETARIS | `{"agenda": "Rapat Uji", "deskripsi": "Pembahasan uji.", "lokasi": "Sekretariat", "mulai": "2026-12-20 09:00:00", "selesai": "2026-12-20 11:00:00", "id_divisi": {{id_divisi}}}` | 201 |
| 12 | Ubah rapat (berhasil, sebagian field) | PATCH | `{{base_url}}/api/rapat/{{id_rapat}}` | `Accept: application/json`, `Content-Type: application/json`, `Origin: http://localhost`, cookie login ADMIN | `{"status": "DIBATALKAN"}` | 200 |
| 13 | Ubah rapat dengan waktu selesai tidak valid | PATCH | `{{base_url}}/api/rapat/{{id_rapat}}` | `Accept: application/json`, `Content-Type: application/json`, `Origin: http://localhost`, cookie login ADMIN | `{"mulai": "2026-12-20 12:00:00"}` (jika `selesai` tersimpan `2026-12-20 11:00:00`) | 422 |
| 14 | Hapus rapat tanpa absensi (berhasil) | DELETE | `{{base_url}}/api/rapat/{{id_rapat}}` | `Accept: application/json`, `Origin: http://localhost`, cookie login ADMIN | - | 204 |

## Catatan pemeriksaan respons

- Respons rapat tidak boleh memuat `kode_absensi_hash`.
- Respons `POST /api/rapat` harus berisi `dibuat_oleh` sesuai id user yang login dan `status` awal `TERJADWAL`.
- Daftar rapat diurutkan berdasarkan `mulai` naik dan hanya memuat rapat pada bulan yang diminta; tanpa parameter `bulan`, dipakai bulan berjalan menurut zona waktu aplikasi.
- Untuk skenario 8, rapat dan seluruh baris absensinya harus tetap ada setelah respons 409.
