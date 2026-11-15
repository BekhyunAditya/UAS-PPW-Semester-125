# Backend KuyFokus

Branch ini berisi pekerjaan Backend untuk proyek **KuyFokus**, yaitu aplikasi pengelolaan tugas dan penjadwalan waktu belajar dengan dukungan teknik Pomodoro.

## Status Pengerjaan

> **STATUS: KERANGKA BACKEND – BELUM FINAL**

Kode pada branch ini masih berupa kerangka awal implementasi Backend. Struktur Controller, alur proses, validasi, middleware, dan route pengujian sudah disiapkan, tetapi belum sepenuhnya disesuaikan dan diintegrasikan dengan:

- **Frontend (FE):** Penyesuaian kebutuhan data dan komunikasi antara Frontend dengan Backend.
- **REST API:** Penyesuaian endpoint, HTTP method, format request, response, dan kesepakatan kontrak API.
- **Database (DB):** Penyesuaian struktur tabel, Model, relasi, serta proses penyimpanan dan pengambilan data melalui database.

Dengan demikian, kode yang tersedia di branch ini **belum merupakan implementasi Backend final**. Struktur maupun beberapa bagian kode masih dapat mengalami perubahan mengikuti hasil koordinasi dan integrasi antartim.

## Fitur Backend yang Sudah Disiapkan

| Fitur | Controller | Tanggung Jawab |
|---|---|---|
| Pengelolaan Tugas | `TugasController` | Menangani operasi CRUD tugas, validasi input, status tugas, dan perhitungan skor urgensi. |
| Sesi Pomodoro | `SesiPomodoroController` | Menangani pengelolaan data sesi Pomodoro yang berkaitan dengan tugas. |
| Ketersediaan Waktu | `KetersediaanController` | Menangani data ketersediaan waktu pengguna. |
| Jadwal | `JadwalController` | Mengolah data tugas dan ketersediaan waktu untuk menghasilkan rekomendasi jadwal. |
| Pendaftaran | `PendaftaranController` | Menangani proses pendaftaran pengguna dan pengolahan password. |
| Autentikasi | `AutentikasiController` | Menangani proses login, logout, dan Session autentikasi. |
| Dashboard Summary | `DashboardController` | Menyediakan ringkasan tugas aktif/selesai, jadwal terdekat, risiko keterlambatan, dan aktivitas fokus. |
| Filter Tugas | `FilterTugasController` | Menangani penyaringan tugas berdasarkan status, kategori/mata kuliah, dan jenis pengerjaan. |

## Struktur Controller

Lokasi seluruh Controller:

```text
app/
└── Http/
    └── Controllers/
        ├── Controller.php
        ├── CrudController.php
        ├── TugasController.php
        ├── SesiPomodoroController.php
        ├── KetersediaanController.php
        ├── JadwalController.php
        ├── PendaftaranController.php
        ├── AutentikasiController.php
        ├── DashboardController.php
        └── FilterTugasController.php
```

`CrudController` digunakan sebagai parent Controller untuk menyediakan alur CRUD umum yang diwarisi oleh `TugasController`, `SesiPomodoroController`, dan `KetersediaanController`.

Controller lainnya memiliki tanggung jawab tersendiri dan tidak dipaksakan menggunakan pola CRUD apabila prosesnya tidak sesuai.

## Kondisi Implementasi Saat Ini

### 1. Penyimpanan Data

Penyimpanan data masih menggunakan **Session sementara**, belum menggunakan integrasi Model dan Database final.

Pendekatan ini digunakan untuk menyiapkan dan menguji alur proses Backend sebelum struktur Database dan relasi antartabel disepakati.

### 2. Validasi Input

Validasi sudah disiapkan menggunakan fitur validasi bawaan Laravel, yaitu:

```php
$request->validate($rules);
```

Pada Controller yang mewarisi `CrudController`, aturan validasi ditentukan melalui:

- `storeRules()`
- `updateRules()`

Dengan demikian, proses validasi umum berada di parent Controller, sedangkan aturan input khusus setiap fitur ditentukan oleh Controller turunannya.

### 3. Autentikasi dan Middleware

Mekanisme autentikasi sementara menggunakan Session dengan middleware `CekLogin`.

Route yang membutuhkan Session login sudah dikelompokkan menggunakan middleware:

```php
Route::middleware('cek.login')->group(function () {
    // Route yang membutuhkan login
});
```

Pendaftaran dan login dapat diakses tanpa login, sedangkan logout dan fitur pengguna lainnya memerlukan Session login yang valid.

### 4. Route Pengujian

Route sementara disiapkan pada:

```text
routes/web.php
```

Seluruh endpoint pengujian dikelompokkan menggunakan prefix `/uji`.

Route ini hanya digunakan untuk pengujian lokal dan **belum ditetapkan sebagai kontrak REST API final**.

## Route Pengujian Sementara

| HTTP Method | Endpoint | Fitur |
|---|---|---|
| POST | `/uji/daftar` | Pendaftaran |
| POST | `/uji/login` | Login |
| POST | `/uji/logout` | Logout |
| GET | `/uji/tugas` | Menampilkan daftar tugas |
| POST | `/uji/tugas` | Menambahkan tugas |
| GET | `/uji/tugas/{id}` | Menampilkan detail tugas |
| PUT/PATCH | `/uji/tugas/{id}` | Memperbarui tugas |
| DELETE | `/uji/tugas/{id}` | Menghapus tugas |
| GET | `/uji/pomodoro` | Menampilkan daftar sesi Pomodoro |
| POST | `/uji/pomodoro` | Membuat sesi Pomodoro |
| GET | `/uji/pomodoro/{id}` | Menampilkan detail sesi Pomodoro |
| PUT/PATCH | `/uji/pomodoro/{id}` | Memperbarui sesi Pomodoro |
| DELETE | `/uji/pomodoro/{id}` | Menghapus sesi Pomodoro |
| GET | `/uji/ketersediaan` | Menampilkan daftar ketersediaan |
| POST | `/uji/ketersediaan` | Menambahkan ketersediaan |
| GET | `/uji/ketersediaan/{id}` | Menampilkan detail ketersediaan |
| PUT/PATCH | `/uji/ketersediaan/{id}` | Memperbarui ketersediaan |
| DELETE | `/uji/ketersediaan/{id}` | Menghapus ketersediaan |
| GET | `/uji/jadwal` | Menampilkan jadwal |
| GET | `/uji/jadwal/rekomendasi` | Membuat rekomendasi jadwal |
| GET | `/uji/dashboard` | Menampilkan Dashboard Summary |
| GET | `/uji/filter-tugas` | Menyaring daftar tugas |

**Catatan:** Seluruh route selain pendaftaran dan login dilindungi middleware `cek.login`.

## Hal yang Masih Menunggu Penyesuaian

Beberapa bagian belum dapat dianggap final sebelum proses koordinasi dan integrasi dilakukan:

1. Penyesuaian struktur data dan atribut setiap fitur dengan kebutuhan Frontend.
2. Kesepakatan kontrak REST API bersama anggota yang bertanggung jawab atas API.
3. Penyesuaian endpoint, parameter, format request, dan response berdasarkan kontrak API.
4. Integrasi Database, Migration, Model, dan relasi antartabel.
5. Penyesuaian proses penyimpanan dan pengambilan data dari Session sementara ke Database.
6. Pemeriksaan kembali aturan validasi dan alur bisnis setelah struktur data final ditetapkan.
7. Penyesuaian autentikasi dan mekanisme otorisasi berdasarkan arsitektur akhir aplikasi.

Selain itu, fitur Filter Tugas masih perlu diselaraskan dengan atribut kategori atau mata kuliah pada struktur data tugas.

## Catatan untuk Anggota Tim

Branch ini merupakan hasil pengerjaan Backend tahap awal. Anggota tim dapat meninjau struktur Controller dan alur proses yang sudah disiapkan sebagai dasar pembahasan integrasi.

Mohon tidak menganggap seluruh nama field, struktur data, endpoint, maupun format response yang tersedia sebagai ketentuan final sebelum disepakati bersama.

**Tujuan branch ini adalah menyediakan kerangka dan alur kerja Backend yang nantinya dapat disesuaikan dengan kebutuhan Frontend, kontrak REST API, dan struktur Database KuyFokus.**
