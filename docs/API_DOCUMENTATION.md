# Academic Care REST API

Empat endpoint JSON memakai sesi PHP dari login web. Respons berhasil membungkus hasil dengan `data`. Respons gagal membungkus `code`, `message`, dan `fields` bila terkait isian dengan `error`. Semua ID positif masih harus berada dalam jangkauan `INT UNSIGNED` basis data.

## Sesi dan header

1. Kirim `GET /masuk` dan baca nilai input tersembunyi `_csrf`. Tanggapan meletakkan cookie `ACADEMIC_CARE` pada cookie jar.
2. Kirim `POST /masuk` dengan `Content-Type: application/x-www-form-urlencoded`, cookie yang sama, dan field `_csrf`, `email`, serta `password`. Login valid menghasilkan HTTP 303 ke `/dashboard` dan mengeluarkan cookie sesi baru.
3. Kirim `GET /beranda` dengan cookie baru. Ambil nilai `content` dari `<meta name="csrf-token">` untuk header `X-CSRF-Token`.
4. Kirim `Accept: application/json` pada semua endpoint API. Untuk `POST` dan `PATCH`, kirim `Content-Type: application/json` dan `X-CSRF-Token`. Body harus berupa objek JSON dengan batas 64 KiB.
5. Untuk berganti peran, kirim `POST /keluar` sebagai formulir dengan `_csrf` dari langkah 3. Login ulang dan ambil token sesi baru.

Collection menggunakan cookie jar bawaan Postman. Jalankan semua request dengan host dan path dasar yang sama. Jika sudah login dari percobaan sebelumnya, jalankan request keluar yang sesuai atau hapus cookie `ACADEMIC_CARE` untuk host demo sebelum memulai ulang.

## POST `/api/pengajuan`

Hanya `MAHASISWA`. Pemilik diambil dari akun yang login. `jenis_layanan` menerima `KONSULTASI`, `TUTORING`, atau `PAKET_MODUL`. `topik` wajib 1–120 karakter. `catatan` opsional dan maksimal 1.000 karakter. Untuk paket, `modul_id` wajib menunjuk modul aktif dan `jumlah_modul` harus bilangan bulat JSON 1–65.535. Pembuatan paket belum mengubah saldo stok.

```json
{
  "jenis_layanan": "PAKET_MODUL",
  "topik": "Latihan pemodelan data",
  "modul_id": 7,
  "jumlah_modul": 2
}
```

HTTP 201 dengan `Location: /api/pengajuan/112` pada pemasangan di root. Nomor 112 hanya contoh ID yang dibuat server.

```json
{"data": {"id": 112, "jenis_layanan": "PAKET_MODUL", "status": "DIAJUKAN"}}
```

## GET `/api/pengajuan/{id}`

Mahasiswa melihat pengajuan sendiri, Mentor melihat pengajuan dengan sesi yang ditugaskan kepadanya, dan Admin Operasional melihat seluruh pengajuan. Respons berisi jenis layanan, topik, catatan permintaan, status, objek `sesi` atau `modul` jika terkait, serta `riwayat` dari kejadian terlama. Saat terjadi pada detik yang sama, ID peristiwa menentukan urutan.

Objek `sesi` memuat `mentor_id`, `jadwal_mulai` dalam ISO 8601 WIB, durasi, dan status. Catatan pelaksanaan `sesi.catatan_sesi` tersedia bagi Mentor yang ditugaskan dan Admin Operasional. Objek `modul` memuat ID, kode, judul, `jumlah_modul`, dan `status_reservasi`. Timestamp audit seperti `dibuat_pada` dan `terjadi_pada` memakai UTC `YYYY-MM-DD HH:mm:ss`.

```json
{
  "data": {
    "id": 112,
    "jenis_layanan": "KONSULTASI",
    "topik": "Normalisasi basis data",
    "status": "TERJADWAL",
    "sesi": {"id": 505, "status": "TERJADWAL", "mentor_id": 31, "jadwal_mulai": "2026-12-01T13:00:00+07:00"},
    "modul": null,
    "riwayat": [
      {"aksi": "BUAT", "status_pengajuan_akhir": "DIAJUKAN"},
      {"aksi": "JADWALKAN", "status_pengajuan_akhir": "TERJADWAL"}
    ]
  }
}
```

## PATCH `/api/pengajuan/{id}/status`

Gunakan `aksi` dan isian yang berlaku sesuai tabel.

| Aksi | Peran | Field tambahan | Kondisi |
| --- | --- | --- | --- |
| `JADWALKAN` | Admin Operasional | `mentor_id` bilangan bulat, `jadwal_mulai` ISO 8601 dengan offset, `durasi_rencana_menit` bilangan bulat 1–240 | Pengajuan sesi DIAJUKAN. Mentor aktif, waktu mendatang, dan interval bebas bentrok. |
| `TOLAK` | Admin Operasional | `alasan` 1–250 karakter | DIAJUKAN. |
| `RESERVASI` | Admin Operasional | Cukup `aksi` | Paket DIAJUKAN, modul aktif, dan stok tersedia cukup. |
| `SERAHKAN` | Admin Operasional | Cukup `aksi` | Paket TERESERVASI dengan reservasi AKTIF. |
| `BATALKAN` | Mahasiswa pemilik atau Admin Operasional | `alasan` 1–250 karakter | DIAJUKAN, TERESERVASI, atau sesi masih TERJADWAL. Mahasiswa hanya dapat membatalkan sesi sebelum jam mulai. |

```json
{
  "aksi": "JADWALKAN",
  "mentor_id": 31,
  "jadwal_mulai": "2026-12-01T13:00:00+07:00",
  "durasi_rencana_menit": 60
}
```

HTTP 200 untuk perubahan berhasil. Penjadwalan mengembalikan `sesi_id`, sedangkan perubahan stok pada paket mengembalikan `status_reservasi`.

```json
{"data": {"id": 112, "status": "TERJADWAL", "sesi_id": 505}}
```

## PATCH `/api/sesi/{id}/status`

| Aksi | Peran | Field tambahan | Hasil |
| --- | --- | --- | --- |
| `CATAT_TERLAKSANA` | Mentor yang ditugaskan | `durasi_aktual_menit` bilangan bulat 1–240 dan `catatan_sesi` 1–1.000 karakter | Sesi TERJADWAL yang telah mencapai jam mulai menjadi TERLAKSANA. Pengajuan tetap TERJADWAL. |
| `TUTUP_SESI` | Admin Operasional | `faktor_kesulitan` angka JSON 1.00 atau 1.25 | Sesi TERLAKSANA dan pengajuan menjadi SELESAI. Sistem membuat satu honor BELUM_DICAIRKAN. |

```json
{"aksi": "CATAT_TERLAKSANA", "durasi_aktual_menit": 47, "catatan_sesi": "Latihan normalisasi."}
```

```json
{"data": {"id": 501, "status": "TERLAKSANA", "status_pengajuan": "TERJADWAL"}}
```

```json
{"aksi": "TUTUP_SESI", "faktor_kesulitan": 1.25}
```

```json
{
  "data": {
    "id": 501,
    "status": "SELESAI",
    "status_pengajuan": "SELESAI",
    "honor": {"id": 902, "nominal_rupiah": 73438, "status": "BELUM_DICAIRKAN"}
  }
}
```

Admin Keuangan mencairkan honor simulasi dari layar web `/honor`. Manajemen master modul dan stok masuk juga melalui web.

## Status kegagalan

| HTTP | Kode | Contoh |
| --- | --- | --- |
| 400 | `JSON_RUSAK` | JSON rusak, body bukan objek, media type salah, atau body terlalu besar. |
| 401 | `PERLU_LOGIN` | Cookie sesi belum terautentikasi. |
| 403 | `AKSES_DITOLAK` | Peran atau kepemilikan tidak sesuai. |
| 403 | `CSRF_TIDAK_VALID` | Token operasi tulis hilang, salah, atau berasal dari sesi lain. |
| 404 | `DATA_TIDAK_DITEMUKAN` | ID valid tidak ditemukan. |
| 405 | `METODE_TIDAK_DIIZINKAN` | Metode HTTP tidak terdaftar untuk path. |
| 409 | `KONFLIK_STATUS` | Transisi tidak sesuai status atau batas waktu. |
| 409 | `STOK_KURANG` | Jumlah paket lebih besar dari stok tersedia. |
| 409 | `JADWAL_BENTROK` | Jadwal berbenturan dengan sesi mentor yang masih TERJADWAL atau TERLAKSANA. |
| 422 | `INPUT_TIDAK_VALID` | Isian gagal divalidasi. |
| 500 | `KESALAHAN_SERVER` | Kesalahan tak terduga dengan kode laporan untuk memeriksa log server. |

```json
{"error": {"code": "INPUT_TIDAK_VALID", "message": "Periksa isian.", "fields": {"topik": "Topik wajib diisi."}}}
```

## Jalankan di Postman

1. Impor `postman/Academic_Care.postman_collection.json` dan `postman/Academic_Care.postman_environment.json`.
2. Aktifkan environment **Academic Care | Demo lokal**. Nilai awal `base_url` adalah `http://127.0.0.1:8081` mengikuti quickstart. Sesuaikan tanpa garis miring terakhir, misalnya `http://localhost` untuk document root `public` atau `http://localhost/academic-care` jika Apache Alias menunjuk ke `public`.
3. Mulai dengan data dari `skema.sql` dan `demo.sql`. Pada Collection Runner jalankan folder 01–09 secara urut dengan satu iterasi. Opsi request login dan keluar sudah menahan redirect supaya assertion dapat memeriksa status dan `Location`.
4. Hasil pembuatan menyimpan ID pengajuan dinamis pada environment. Penjadwalan menghitung waktu 48 jam ke depan untuk kasus jadwal valid dan bentrok. Kasus login, akses lintas peran, dan detail memakai enam akun demo. Kasus pelaksanaan memakai sesi #501 yang dimulai 70 menit sebelum seed dan sesi #502 yang dimulai H+1.
5. Untuk menjalankan ulang gunakan `reset_demo.sql` lalu `demo.sql` pada database demo. Runner membuat pengajuan dan mengubah status fixture. `evidence/api/` memuat bukti pengujian yang tersedia.

Apabila Newman terpasang, jalankan dari root proyek.

```sh
newman run postman/Academic_Care.postman_collection.json -e postman/Academic_Care.postman_environment.json
```

Newman 6.2.1 menjalankan koleksi pada PHP lokal dengan MariaDB demo terpisah. Hasilnya 72 request, 270 assertion, dan 0 kegagalan. Pengujian antarmuka Postman Desktop berstatus NOT RUN.

Referensi impor dan pengelolaan environment. [Panduan Postman](https://learning.postman.com/docs/use/send-requests/variables/environment-variables) · [Skema Collection v2.1](https://schema.getpostman.com/json/collection/v2.1.0/collection.json)
