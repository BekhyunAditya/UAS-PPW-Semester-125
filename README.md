# Backend KuyFokus <p style="color: #d93025; font-weight: bold;"> ⚠️ PERINGATAN: INI BUKAN KODE FIX, INI HANYA KODE BERISIKAN GAMBARAN UMUM SAJA</p>

Branch ini berisi pengerjaan **Back-End** untuk proyek **KuyFokus**, aplikasi web yang membantu mahasiswa mengelola tugas akademik, ketersediaan waktu, penjadwalan otomatis, serta pencatatan sesi fokus menggunakan teknik Pomodoro.

## Status Pengerjaan

> **STATUS: IMPLEMENTASI LOGIKA BACK-END DENGAN SESSION SEMENTARA — BELUM TERINTEGRASI FINAL**

Controller pada branch ini sudah dikembangkan dengan validasi, pengolahan state, aturan bisnis, dan interaksi antar-Controller. Penyimpanan data masih menggunakan Laravel Session untuk pengujian alur Backend secara mandiri.

Implementasi ini belum menjadi Backend final karena beberapa integrasi masih menunggu tahap koordinasi dan kesepakatan tim:

- **Frontend (FE):** Penyesuaian field, alur penggunaan, dan kebutuhan data yang akan ditampilkan.
- **REST API:** Kesepakatan endpoint final, HTTP method, parameter, format request/response JSON, dan status code.
- **Model/Database:** Pembuatan serta penyelarasan Model, relasi Eloquent, dan struktur penyimpanan data.

Migration yang telah dibagikan anggota tim lain masih merupakan rancangan sementara. File migration tersebut **bukan bagian dari branch BE ini dan belum dianggap sebagai struktur Database final**. Belum ada Model final yang digunakan oleh Controller pada branch ini.

Dengan demikian, nama field, status internal, struktur Session, dan beberapa alur proses masih dapat disesuaikan setelah kebutuhan antartim disepakati.

## Fitur dan Tanggung Jawab Controller

| Fitur | Controller | Tanggung Jawab Saat Ini |
|---|---|---|
| Pengelolaan Tugas | `TugasController` | CRUD tugas, validasi input, pengelolaan estimasi tersisa, perhitungan prioritas/rasio beban, dan status penjadwalan. |
| Ketersediaan Waktu | `KetersediaanController` | Mengelola pola ketersediaan mingguan dan pengecualian tanggal, memvalidasi rentang waktu, mencegah bentrokan slot, serta menghitung slot kosong. |
| Penjadwalan Otomatis | `JadwalController` | Mengurutkan tugas, memeriksa ketersediaan, mencegah bentrokan jadwal, menyusun Sprint/Flexible, dan menghitung ulang blok jadwal yang terdampak. |
| Sesi Pomodoro | `SesiPomodoroController` | Memulai, menyelesaikan, dan membatalkan sesi; memeriksa tugas serta blok jadwal; membatasi satu sesi berjalan; dan memperbarui estimasi tugas. |
| Dashboard Summary | `DashboardController` | Menggabungkan ringkasan tugas, jadwal mendatang, tugas berisiko, aktivitas fokus, dan daftar tugas yang sudah difilter. |
| Filter Tugas | `FilterTugasController` | Menyaring tugas berdasarkan status, kategori/mata kuliah, jenis pengerjaan, dan prioritas. |
| Pendaftaran | `PendaftaranController` | Menangani pendaftaran akun dan pengolahan password. |
| Autentikasi | `AutentikasiController` | Menangani login, logout, dan Session autentikasi sementara. |

## Struktur Controller

Seluruh Controller berada di `app/Http/Controllers/`.

```text
app/
└── Http/
    └── Controllers/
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

### Pola CRUD

`CrudController` menjadi parent Controller yang menyediakan alur umum `index`, `store`, `show`, `update`, dan `destroy`. Controller yang mewarisinya:

- `TugasController`
- `SesiPomodoroController`
- `KetersediaanController`

Child Controller menentukan `sessionKey()`, `resourceName()`, `storeRules()`, dan `updateRules()`, serta dapat menyesuaikan hook seperti `prepareStoreData()`, `prepareUpdateData()`, `prepareResponseData()`, `prepareList()`, dan `beforeDestroy()`.

`beforeDestroy()` digunakan oleh `SesiPomodoroController` untuk mengembalikan estimasi tugas ketika riwayat sesi yang sudah selesai dihapus.

`JadwalController`, `DashboardController`, dan `FilterTugasController` tidak mewarisi `CrudController` karena tanggung jawab utamanya bukan operasi CRUD standar.

## Interaksi Antar-Controller

Beberapa Controller menggunakan constructor dependency injection dan alias `use` agar dapat memakai proses pengolahan data dari Controller lain.

| Controller | Menggunakan | Tujuan |
|---|---|---|
| `DashboardController` | `JadwalController`, `SesiPomodoroController`, `FilterTugasController`, `TugasController` | Menggabungkan sumber data untuk ringkasan Dashboard. |
| `JadwalController` | `KetersediaanController`, `TugasController` | Mengambil slot tersedia dan daftar tugas untuk penjadwalan. |
| `SesiPomodoroController` | `TugasController`, `JadwalController` | Memastikan tugas dan blok jadwal valid serta memperbarui progres setelah sesi selesai. |
| `FilterTugasController` | `TugasController` | Mengambil daftar tugas dari satu sumber sebelum menerapkan filter. |
| `TugasController` | `KetersediaanController` | Menghitung kapasitas waktu tersedia sebelum deadline untuk penilaian tugas. |

Method internal yang digunakan untuk berbagi data mengembalikan array. Controller tidak memanggil action `index()` Controller lain lalu membongkar `JsonResponse`-nya.

Pola dependency injection antar-Controller ini digunakan pada tahap pengerjaan sekarang. Struktur dapat dievaluasi kembali apabila nantinya logika bisnis bersama dipindahkan ke Service.

## Aturan Bisnis yang Sudah Diimplementasikan

### 1. Pengelolaan Tugas

- Pengguna memasukkan judul, mata kuliah, deskripsi, deadline, estimasi durasi fokus, jenis pengerjaan, dan catatan.
- Prioritas tidak diminta sebagai input. Sistem menghitung prioritas berdasarkan deadline dan rasio beban terhadap waktu yang tersedia.
- Estimasi awal disimpan sebagai `sisa_estimasi_menit` ketika tugas dibuat.
- Sesi fokus yang selesai mengurangi estimasi tersisa.
- Penyelesaian sesi Pomodoro **tidak otomatis** mengubah tugas menjadi selesai. Pengguna tetap menentukan status akhir tugas.
- Tugas yang sudah selesai dapat dibuka kembali secara eksplisit melalui status `belum_terjadwalkan`.

Status internal tugas yang digunakan:

- `belum_terjadwalkan`
- `terjadwal`
- `berisiko_deadline`
- `selesai`

Prioritas dihitung oleh sistem sebagai `tinggi`, `sedang`, atau `rendah` berdasarkan deadline dan rasio beban. Nilai ambang yang digunakan masih dapat dievaluasi.

### 2. Ketersediaan Waktu

Ketersediaan sementara dibagi menjadi dua jenis:

- **Mingguan:** menggunakan `hari`, `jam_mulai`, dan `jam_selesai`.
- **Pengecualian:** menggunakan `tanggal` tertentu. Pengecualian menggantikan pola mingguan pada tanggal tersebut.

Pengecualian dapat menyatakan tanggal tidak tersedia atau menyediakan rentang waktu khusus. Sistem memvalidasi jam mulai/selesai dan menolak slot pada hari atau tanggal yang sama apabila saling bertabrakan.

### 3. Penjadwalan Otomatis

- Sistem menggunakan tugas yang belum selesai dan menghitung kebutuhan berdasarkan estimasi tersisa.
- Tugas diurutkan berdasarkan prioritas, deadline, dan rasio beban.
- **Sprint:** seluruh estimasi fokus harus ditempatkan dalam satu blok kalender yang cukup, termasuk jeda Pomodoro. Sisa Sprint tidak dibuat menjadi blok duplikat ketika satu sesi fokus selesai.
- **Flexible:** pekerjaan dapat dibagi menjadi beberapa blok fokus, maksimal 25 menit per sesi, dengan jeda 5 menit di antara sesi pada slot yang sama. Blok Flexible terkait ditandai selesai setelah sesi fokusnya selesai.
- Sistem hanya menggunakan slot yang tersedia dan menghindari bentrokan dengan jadwal yang sudah terpakai.
- Jika tidak ada slot yang sesuai sebelum deadline, sistem tidak membuat jadwal palsu dan mencatat alasan tugas belum terjadwalkan.
- Blok yang sedang berjalan atau sudah selesai dipertahankan saat penjadwalan ulang. Blok yang terlewat ditandai `terlewat` dan dapat memicu perhitungan ulang pada request berikutnya.
- Perhitungan ulang dipicu ketika data tugas/ketersediaan berubah atau ketika jadwal diperiksa kembali. Tidak ada proses background yang berjalan terus-menerus.

Status blok jadwal yang digunakan:

- `terjadwal`
- `berjalan`
- `selesai`
- `terlewat`

### 4. Sesi Pomodoro dan Progres

- Sesi harus terkait dengan tugas dan blok jadwal yang valid.
- Sesi hanya dapat dimulai ketika blok jadwal tugas sedang berlangsung.
- Satu Session pengguna hanya dapat memiliki satu sesi Pomodoro berstatus `berjalan` pada satu waktu.
- Durasi rencana dibatasi maksimal 25 menit.
- Sesi dapat diselesaikan atau dibatalkan.
- Ketika sesi selesai, durasi aktual mengurangi estimasi tugas dan memperbarui blok jadwal terkait.
- Ketika sesi selesai dihapus, hook `beforeDestroy()` mengembalikan estimasi yang sebelumnya dikurangi.

Status sesi yang digunakan:

- `berjalan`
- `selesai`
- `dibatalkan`

### 5. Dashboard Summary

Dashboard menggabungkan data dari tugas, jadwal, sesi Pomodoro, serta hasil filter. Informasi yang disediakan meliputi:

- Total tugas, tugas aktif, tugas selesai, dan tugas berisiko.
- Jadwal terdekat dan daftar jadwal mendatang.
- Daftar tugas yang berisiko terlambat.
- Jumlah sesi fokus selesai dan total durasi fokus, termasuk ringkasan hari ini.
- Daftar tugas yang mengikuti parameter filter.

Saat Dashboard mengambil data jadwal, proses pemeriksaan perubahan dan perhitungan ulang jadwal dapat ikut berjalan.

### 6. Filter Tugas

Filter menerima parameter query:

- `status`
- `kategori` atau `mata_kuliah`
- `jenis_pekerjaan`
- `prioritas`

Pencocokan status, jenis pengerjaan, dan prioritas dilakukan secara tepat tanpa membedakan kapitalisasi. Kategori/mata kuliah mendukung pencarian sebagian teks. Nilai filter dinormalisasi terlebih dahulu dengan menghapus spasi di awal dan akhir.

## Penyimpanan Sementara

Seluruh data fitur masih disimpan menggunakan Laravel Session, bukan Model/Eloquent atau Query Builder.

| Data | Session key |
|---|---|
| Tugas | `tugas_uji` |
| Ketersediaan | `ketersediaan_uji` |
| Sesi Pomodoro | `pomodoro_uji` |
| Blok jadwal | `jadwal_uji` |
| Signature input jadwal | `jadwal_signature_uji` |
| Penanda perlu hitung ulang jadwal | `jadwal_perlu_dihitung_ulang_uji` |

Penyimpanan Session saat ini cocok untuk menguji alur pada satu browser Session, tetapi belum menjadi pengganti penyimpanan permanen dan isolasi data berbasis akun melalui Database.

## Validasi Input

Validasi menggunakan fitur bawaan Laravel melalui `$request->validate()`.

Pada Controller yang mewarisi `CrudController`, aturan validasi umum dijalankan oleh parent melalui:

- `storeRules()` untuk pembuatan data.
- `updateRules()` untuk pembaruan data.

Aturan khusus tetap ditentukan oleh child Controller. Controller non-CRUD, seperti `FilterTugasController`, menjalankan validasi sesuai kebutuhan masing-masing.

## Autentikasi, Middleware, dan CSRF

Autentikasi saat ini masih menggunakan Session sementara dengan middleware custom `CekLogin`.

Alias middleware `cek.login` didaftarkan di `bootstrap/app.php`. Route pendaftaran dan login tidak memerlukan login. Route logout, tugas, Pomodoro, ketersediaan, jadwal, Dashboard, dan Filter Tugas dilindungi `cek.login`.

Seluruh route pengujian berada di `routes/web.php`, sehingga menggunakan grup middleware `web` Laravel, termasuk perlindungan CSRF bawaan. Konfigurasi token dan mekanisme autentikasi final masih perlu diselaraskan dengan arsitektur aplikasi ketika integrasi dilakukan.

## Route Pengujian Sementara

Route pengujian berada di `routes/web.php` dan menggunakan prefix `/uji`.

| HTTP Method | Endpoint | Fitur |
|---|---|---|
| POST | `/uji/daftar` | Pendaftaran |
| POST | `/uji/login` | Login |
| POST | `/uji/logout` | Logout |
| GET | `/uji/tugas` | Menampilkan daftar tugas |
| POST | `/uji/tugas` | Membuat tugas |
| GET | `/uji/tugas/{id}` | Menampilkan detail tugas |
| PUT/PATCH | `/uji/tugas/{id}` | Memperbarui tugas |
| DELETE | `/uji/tugas/{id}` | Menghapus tugas |
| GET | `/uji/pomodoro` | Menampilkan daftar sesi Pomodoro |
| POST | `/uji/pomodoro` | Memulai sesi Pomodoro |
| GET | `/uji/pomodoro/{id}` | Menampilkan detail sesi Pomodoro |
| PUT/PATCH | `/uji/pomodoro/{id}` | Memperbarui status sesi Pomodoro |
| DELETE | `/uji/pomodoro/{id}` | Menghapus sesi Pomodoro |
| GET | `/uji/ketersediaan` | Menampilkan ketersediaan |
| POST | `/uji/ketersediaan` | Menambahkan ketersediaan |
| GET | `/uji/ketersediaan/{id}` | Menampilkan detail ketersediaan |
| PUT/PATCH | `/uji/ketersediaan/{id}` | Memperbarui ketersediaan |
| DELETE | `/uji/ketersediaan/{id}` | Menghapus ketersediaan |
| GET | `/uji/jadwal` | Menampilkan/memeriksa jadwal dan menghitung ulang jika diperlukan |
| GET | `/uji/jadwal/rekomendasi` | Memaksa perhitungan ulang jadwal |
| GET | `/uji/dashboard` | Menampilkan Dashboard Summary |
| GET | `/uji/filter-tugas` | Menyaring daftar tugas |

**Catatan:** Semua route selain pendaftaran dan login berada dalam grup middleware `cek.login`.

`GET /uji/jadwal/rekomendasi` saat ini mengubah data Session karena memaksa perhitungan ulang. Endpoint ini hanya untuk pengujian lokal; metode HTTP final perlu ditentukan kembali ketika kontrak REST API disepakati.

## Contoh Pengujian Input

### Membuat tugas

`POST /uji/tugas`

```json
{
    "judul": "Menyelesaikan laporan",
    "mata_kuliah": "Pemrograman Web",
    "deskripsi": "Menyelesaikan bagian implementasi",
    "deadline": "2026-11-23",
    "estimasi_menit": 75,
    "jenis_pekerjaan": "Flexible",
    "catatan": "Periksa kembali hasil pengujian"
}
```

Prioritas dan status awal tidak dikirim sebagai input. Keduanya dikelola oleh logika Backend.

### Menambahkan ketersediaan mingguan

`POST /uji/ketersediaan`

```json
{
    "jenis": "mingguan",
    "hari": "Monday",
    "jam_mulai": "09:00",
    "jam_selesai": "12:00"
}
```

### Menambahkan pengecualian tanggal

`POST /uji/ketersediaan`

```json
{
    "jenis": "pengecualian",
    "tanggal": "2026-11-20",
    "tersedia": false,
    "alasan": "Ada kegiatan kampus"
}
```

### Memulai sesi Pomodoro

`POST /uji/pomodoro`

```json
{
    "tugas_id": 1,
    "jadwal_id": 1,
    "durasi_menit": 25
}
```

### Menyelesaikan sesi Pomodoro

`PATCH /uji/pomodoro/1`

```json
{
    "status": "selesai",
    "durasi_aktual_menit": 25
}
```

Untuk membatalkan sesi, gunakan nilai `dibatalkan` pada field `status`.

### Memfilter tugas

`GET /uji/filter-tugas?status=terjadwal&kategori=Pemrograman%20Web&jenis_pekerjaan=flexible&prioritas=tinggi`

## Hal yang Belum Diintegrasikan

Pengerjaan berikut masih menunggu implementasi dan/atau kesepakatan lanjutan:

1. Integrasi Model dan Eloquent untuk menggantikan Session sementara.
2. Penyelarasan field serta aturan bisnis dengan Model dan struktur Database yang telah disepakati tim.
3. Kesepakatan kontrak REST API, termasuk endpoint, HTTP method, parameter, format JSON, dan status code.
4. Penyesuaian request/response dengan kebutuhan Frontend.
5. Peninjauan autentikasi, otorisasi, dan isolasi data berdasarkan akun pengguna.
6. Pengujian integrasi menyeluruh menggunakan Laravel dan Postman.
7. Penyesuaian ulang algoritma penjadwalan berdasarkan skenario uji dan evaluasi kelompok.

## Catatan untuk Anggota Tim

Branch ini berfokus pada pekerjaan **Back-End/Controller**. Controller telah memiliki alur proses dan aturan bisnis yang lebih terstruktur, tetapi penyimpanan masih berbasis Session sementara.

Anggota tim dapat meninjau tanggung jawab Controller, aturan bisnis, validasi, serta route pengujian sebagai dasar integrasi. Namun, nama field, status internal, struktur Session, endpoint, dan format response yang tersedia **belum menjadi ketentuan final**.

Migration yang dibagikan anggota lain masih berupa rancangan sementara dan tidak disertakan sebagai bagian dari branch BE ini. Penyesuaian dengan migration dan Model dilakukan setelah struktur data serta relasinya disepakati.

**Tujuan branch ini adalah menyediakan implementasi logika Backend KuyFokus yang dapat diuji secara mandiri dan siap diselaraskan dengan Model/Database, REST API, serta Frontend pada tahap integrasi berikutnya.**
