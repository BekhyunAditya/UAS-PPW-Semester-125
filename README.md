# Backend KuyFokus

Repository ini berisi pengerjaan **Backend** untuk proyek **KuyFokus**, yaitu aplikasi yang membantu mahasiswa mengelola tugas akademik, ketersediaan waktu, penjadwalan otomatis, dan sesi fokus menggunakan teknik Pomodoro.

Backend dibangun menggunakan Laravel dengan pemisahan tanggung jawab antara Controller, Service, Model, dan Route. Pemisahan ini bertujuan agar logika bisnis tidak tersebar di berbagai Controller dan dapat digunakan oleh lebih dari satu jalur komunikasi, yaitu Web dan REST API.


## 1. Arsitektur Backend

Backend KuyFokus menggunakan pemisahan tanggung jawab antara Route, Controller, Service, Model, dan Database.

### 1.1 Alur Web

Route Web digunakan untuk menangani interaksi pengguna melalui halaman aplikasi.

```text
Pengguna
   |
   v
resources/views/
   |
   v
routes/web.php
   |
   v
Web Controller
   |
   v
Service
   |
   v
Model (Eloquent)
   |
   v
Database
```

Controller menerima request, melakukan validasi yang diperlukan, memanggil Service, lalu menentukan respons seperti menampilkan halaman, redirect, atau mengembalikan pesan kesalahan.

Service menjalankan logika bisnis dan berinteraksi dengan Model untuk mengelola data.

### 1.2 Perbedaan Web dan REST API

| Aspek | Web | REST API |
|---|---|---|
| Route | `routes/web.php` | `routes/api.php` |
| Controller | `app/Http/Controllers/` | `app/Http/Controllers/Api/` |
| Tujuan | Menangani interaksi melalui halaman aplikasi | Menyediakan akses fitur dan data melalui endpoint |
| Bentuk respons | View, redirect, atau respons sesuai kebutuhan Web | JSON |
| Logika bisnis | Menggunakan Service | Dapat menggunakan Service yang sama |

Web dan REST API merupakan dua jalur komunikasi yang berbeda. Keduanya tidak harus memiliki implementasi Controller yang sama, tetapi aturan bisnis yang digunakan tetap perlu konsisten.

**Jangan menambahkan endpoint REST API ke `routes/web.php` hanya karena endpoint tersebut tercantum dalam kontrak API.** Pengelolaan endpoint REST API merupakan tanggung jawab bagian REST API.

## 2. Controller dan Service

### 2.1 Controller

Controller bertugas sebagai penghubung antara request dan proses bisnis yang tersedia di Service.

Tanggung jawab Controller meliputi:

- Menerima request dari route.
- Melakukan validasi input sesuai kebutuhan.
- Mengambil informasi pengguna yang sedang login apabila diperlukan.
- Memanggil Service untuk menjalankan proses bisnis.
- Menentukan respons yang diberikan kepada client.

Controller tidak seharusnya menampung seluruh logika bisnis apabila proses tersebut sudah menjadi tanggung jawab Service.

### 2.2 Service

Service berisi logika bisnis yang digunakan oleh fitur KuyFokus.

Pemisahan ini membuat proses bisnis tidak harus ditulis ulang di setiap Controller. Web Controller maupun API Controller dapat menggunakan Service yang sama sesuai kebutuhan fitur.

Berikut gambaran Service yang tersedia pada pengerjaan Backend:

| Service | Tanggung Jawab |
|---|---|
| `PendaftaranService` | Menangani proses pendaftaran akun dan pembuatan data pengguna. |
| `AutentikasiService` | Menangani verifikasi akun, password, Session login, dan logout. |
| `TugasService` | Menangani proses pengelolaan tugas, perubahan sisa estimasi, dan proses bisnis yang berkaitan dengan tugas. |
| `PenilaianTugasService` | Menghitung penilaian tugas, termasuk rasio beban, prioritas, dan risiko tugas. |
| `FilterTugasService` | Menangani penyaringan, pencarian, dan pengurutan tugas. |
| `KetersediaanService` | Menangani ketersediaan waktu mingguan, pengecualian tanggal, dan perhitungan waktu luang. |
| `PenjadwalanService` | Menangani penyusunan ulang jadwal dan pengelolaan blok jadwal berdasarkan aturan KuyFokus. |
| `SesiPomodoroService` | Menangani proses sesi fokus, penyelesaian sesi, pembatalan, dan perubahan sisa waktu tugas. |
| `DashboardService` | Menyiapkan data ringkasan tugas, jadwal, dan informasi yang diperlukan Dashboard. |

Tabel tersebut menjelaskan fungsi utama setiap Service. Untuk mengetahui nama method, parameter, tipe data, dan nilai yang dikembalikan, periksa implementasi masing-masing file di `app/Services/`.

### 2.3 Controller.php sebagai Parent Class

`app/Http/Controllers/Controller.php` merupakan parent class untuk Web Controller.

File ini menyediakan fungsi umum yang dapat digunakan oleh Controller turunannya, seperti:

- `idPenggunaSaatIni()`: mengambil ID pengguna yang sedang login.
- `penggunaSaatIni()`: mengambil informasi pengguna yang sedang login.
- `responsTidakTerautentikasi()`: menyediakan respons ketika pengguna belum terautentikasi.
- `responsTidakDitemukan()`: menyediakan respons ketika data tidak ditemukan.

Controller yang mewarisi `Controller` dapat memanggil fungsi tersebut menggunakan `$this->namaFungsi()` tanpa membuat ulang implementasinya.

Pendaftaran dan autentikasi merupakan pengecualian karena Controller tersebut tidak harus menggunakan fungsi umum yang disediakan parent class.

Fungsi yang bersifat khusus untuk suatu fitur tetap ditempatkan pada Controller atau Service yang bersangkutan. Parent class tidak digunakan untuk memaksakan seluruh proses bisnis masuk ke satu tempat.

## 3. Autentikasi Pengguna

Autentikasi digunakan untuk mengelola akun dan identitas pengguna yang sedang mengakses aplikasi.

Implementasi autentikasi menggunakan Model `User` dan Eloquent untuk penyimpanan akun, sedangkan Laravel Session digunakan untuk mempertahankan identitas pengguna yang telah berhasil login.

### 3.1 Pendaftaran

Pendaftaran ditangani oleh:

- `PendaftaranController.php`
- `PendaftaranService.php`
- Model `User.php`

Alur pendaftaran:

1. Pengguna mengirimkan data melalui form register.
2. `PendaftaranController` melakukan validasi input.
3. Controller memanggil `PendaftaranService`.
4. Service memeriksa email melalui Model `User`.
5. Jika email belum digunakan, Service membuat akun baru.
6. Eloquent menyimpan data akun ke Database.
7. Pengguna diarahkan ke halaman login setelah pendaftaran berhasil.

Data pendaftaran meliputi nama, email, password, dan konfirmasi password.

Atribut nama dari form dipetakan ke atribut `name` pada Model `User`.

### 3.2 Login

Login ditangani oleh:

- `AutentikasiController.php`
- `AutentikasiService.php`
- Model `User.php`

Alur login:

1. Pengguna mengirimkan email dan password.
2. Controller melakukan validasi input.
3. Controller memanggil `AutentikasiService`.
4. Service mencari akun berdasarkan email.
5. Service memeriksa password menggunakan `Hash::check()`.
6. Jika autentikasi berhasil, Session ID diregenerasi.
7. Identitas pengguna disimpan ke Session dengan key `pengguna_login`.
8. Pengguna diarahkan ke Dashboard.

Informasi identitas yang disimpan pada Session meliputi ID, nama, dan email pengguna. Password tidak dimasukkan ke dalam Session.

### 3.3 Logout

Logout dilakukan melalui `AutentikasiController` dan `AutentikasiService`.

Proses logout meliputi penghapusan Session `pengguna_login`, invalidasi Session, dan regenerasi token CSRF.

Logout hanya mengakhiri Session login. Data akun yang tersimpan di Database tidak ikut dihapus.

## 4. Pengelolaan Tugas

Pengelolaan tugas ditangani oleh `TugasController` dan `TugasService`.

Fitur ini menjadi salah satu bagian utama KuyFokus karena data tugas digunakan dalam proses penilaian dan penjadwalan.

### 4.1 Operasi Tugas

Pengelolaan tugas mencakup:

- Menampilkan daftar tugas.
- Menampilkan detail tugas.
- Menambahkan tugas.
- Memperbarui tugas.
- Menghapus tugas.
- Menandai tugas sebagai selesai.

Akses dan pengelolaan data tugas perlu memperhatikan kepemilikan pengguna yang sedang login.

### 4.2 Sisa Estimasi

Ketika tugas baru dibuat, `remaining_minutes` diinisialisasi berdasarkan `estimated_minutes`.

Perubahan estimasi dan penyelesaian sesi fokus perlu memperhatikan sisa waktu yang masih dimiliki tugas.

Pengelolaan ini dilakukan melalui Service agar perubahan data tidak hanya memperbarui atribut tugas, tetapi juga mempertimbangkan proses bisnis yang berkaitan.

### 4.3 Penilaian Tugas

`PenilaianTugasService` menangani penilaian tugas berdasarkan aturan yang digunakan KuyFokus.

Penilaian mencakup:

- Perhitungan rasio beban tugas terhadap waktu luang.
- Penentuan prioritas tugas.
- Penilaian risiko keterlambatan.

Prioritas tidak seharusnya ditentukan secara bebas oleh Frontend atau dikirim sebagai nilai yang dipercaya begitu saja. Backend bertanggung jawab menjalankan mekanisme penilaian sesuai aturan aplikasi.

### 4.4 Filter Tugas

`FilterTugasService` menangani kebutuhan penyaringan daftar tugas, seperti:

- Status tugas.
- Mata kuliah.
- Jenis pengerjaan.
- Prioritas.
- Pencarian.
- Deadline.
- Pengurutan data.

Filter yang tersedia pada Web maupun API perlu mengikuti aturan penyaringan yang disepakati.

## 5. Panduan Integrasi untuk Frontend

Bagian Frontend perlu memahami jalur komunikasi yang digunakan agar request dapat diproses oleh Backend dengan benar.

### 5.1 Integrasi Web

Untuk halaman yang menggunakan Laravel Blade, interaksi dilakukan melalui route di `routes/web.php`.

Perhatikan hal berikut:

1. Gunakan URL dan HTTP method sesuai route yang sudah didefinisikan.
2. Nama input pada form harus sesuai dengan aturan validasi Controller.
3. Form yang mengirim request POST, PATCH, PUT, atau DELETE melalui mekanisme Web harus mengikuti mekanisme CSRF Laravel.
4. Gunakan `@csrf` pada form yang memerlukan token CSRF.
5. Tampilkan kembali pesan validasi sesuai respons Laravel.
6. Gunakan output escaping Blade ketika menampilkan data dari pengguna.

Nama route dan atribut input harus disesuaikan dengan implementasi terbaru di `routes/web.php` dan Controller terkait.

### 5.2 Validasi

Validasi input dilakukan di Backend menggunakan fitur validasi Laravel.

Frontend boleh memberikan validasi awal untuk membantu pengguna, tetapi validasi Frontend tidak menggantikan validasi Backend.

Apabila input tidak memenuhi aturan, Backend mengembalikan hasil validasi sesuai jalur komunikasi yang digunakan.

## 6. Panduan Integrasi untuk REST API Developer

Dokumentasi endpoint berada pada:

```text
docs/api-contract.md
```

File tersebut menjadi acuan komunikasi antara client dan REST API.

### 6.1 Isi Kontrak API

Kontrak API digunakan untuk mendefinisikan:

- HTTP method.
- URL endpoint.
- Parameter path dan query.
- Request body.
- Format response JSON.
- Status code.
- Validasi.
- Autentikasi dan otorisasi.
- Format respons kesalahan.
- Perilaku endpoint.

(Sama seperti kontrak yang dibuat di branch feat/api tapi ada tambahan untuk penggunaan Services)

### 6.2 Penggunaan Service oleh API

Service yang tersedia di `app/Services/` merupakan bagian dari implementasi logika bisnis BE.

API Controller dapat memanggil Service yang relevan tanpa harus membuat ulang logika bisnis.

Contoh pembagian:

| Kebutuhan API | Service yang dapat digunakan |
|---|---|
| Pengelolaan tugas | `TugasService` |
| Penilaian tugas | `PenilaianTugasService`, melalui proses yang sesuai |
| Filter tugas | `FilterTugasService` |

Tidak semua API Controller harus memanggil seluruh Service. Pemilihan Service harus mengikuti kebutuhan masing-masing endpoint.

**Hal yang perlu diperhatikan:**

- REST API Developer tidak bertanggung jawab membuat ulang `app/Services/`.
- API Controller tidak seharusnya menyalin logika bisnis yang sudah ditangani Service.
- API Controller tetap bertanggung jawab atas request, validasi sesuai kontrak, autentikasi/otorisasi API, dan response JSON.
- Apabila Service belum menyediakan proses yang diperlukan suatu endpoint, komunikasikan kebutuhan tersebut kepada BE.
- BE bertanggung jawab menyesuaikan implementasi Service apabila perubahan memang diperlukan.

Nama method dan parameter aktual harus dilihat langsung pada file Service. README ini menjelaskan fungsi dan tanggung jawabnya, bukan menggantikan dokumentasi kode.

### 6.3 Autentikasi API

Mekanisme autentikasi REST API harus mengikuti konfigurasi dan kesepakatan yang ditentukan pada kontrak API.

Jangan menyamakan Session `pengguna_login` milik Web dengan mekanisme autentikasi REST API tanpa memastikan keduanya memang terintegrasi.

## 7. Struktur File Utama

Berikut gambaran lokasi komponen Backend yang berkaitan dengan pengerjaan KuyFokus.

```text
app/
├── Http/
│   └── Controllers/
│       ├── Controller.php
│       ├── PendaftaranController.php
│       ├── AutentikasiController.php
│       ├── TugasController.php
│       └── FilterTugasController.php
│
├── Services/
│   ├── PendaftaranService.php
│   ├── AutentikasiService.php
│   ├── TugasService.php
│   ├── PenilaianTugasService.php
│   └── FilterTugasService.php

routes/ 
└── web.php

docs/
└── api-contract.md
```

Struktur tersebut menunjukkan lokasi komponen utama. File lain seperti Model, Middleware, konfigurasi aplikasi, dan View tetap mengikuti struktur Laravel yang digunakan pada proyek.

## 8. Status dan Catatan Integrasi

Pengerjaan Backend mencakup beberapa bagian yang saling berkaitan:

- Implementasi pendaftaran akun, login, dan logout.
- Penggunaan Model `User` dan Eloquent untuk penyimpanan akun.
- Pengelolaan identitas login melalui Laravel Session.
- Pemisahan Controller dan Service.
- Penggunaan parent class `Controller` untuk fungsi umum.
- Pengelolaan tugas dan sisa estimasi.
- Penilaian prioritas dan risiko tugas.
- Filter tugas.
- Pengelolaan ketersediaan.
- Penyusunan jadwal.
- Pengelolaan sesi fokus/Pomodoro.
- Penyediaan data Dashboard.

Pengerjaan dan integrasi seluruh bagian tetap perlu diselaraskan dengan struktur Model, Database, Frontend, dan REST API yang disepakati oleh tim.

Hal yang perlu diperiksa selama integrasi:

1. Perubahan struktur Model atau Database yang memengaruhi Service.
2. Kesesuaian nama input Frontend dengan validasi Backend.
3. Kesesuaian route Web dengan form dan navigasi Frontend.
4. Kesesuaian endpoint REST API dengan `docs/api-contract.md`.
5. Penggunaan Service oleh REST API agar tidak terjadi duplikasi logika bisnis.
6. Kepemilikan data berdasarkan pengguna yang sedang login.
7. Pengujian alur fitur dari request sampai perubahan data di Database.
8. (NOTE: PASTIKAN .env ADA SESSION_EXPIRE_ON_CLOSE=true)

**Tujuan struktur Backend ini adalah menjaga agar logika bisnis KuyFokus memiliki satu implementasi yang terpusat, sementara Web dan REST API dapat menyediakan jalur komunikasi yang berbeda untuk mengakses fitur yang sama.**