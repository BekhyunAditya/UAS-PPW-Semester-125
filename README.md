# Backend KuyFokus

Repository ini berisi pengerjaan **Backend** untuk proyek **KuyFokus**, yaitu aplikasi web yang membantu mahasiswa mengelola tugas akademik, ketersediaan waktu, penjadwalan otomatis, dan sesi fokus menggunakan teknik Pomodoro.

Backend menggunakan Laravel dengan pemisahan tanggung jawab antara Route, Controller, Service, Model, dan Database. Logika bisnis ditempatkan pada Service agar dapat dipakai oleh lebih dari satu jalur komunikasi, termasuk halaman Web dan REST API.

## Daftar Isi

1. [Arsitektur Backend](#1-arsitektur-backend)
2. [Controller dan Service](#2-controller-dan-service)
3. [Autentikasi Pengguna](#3-autentikasi-pengguna)
4. [Pengelolaan dan Filter Tugas](#4-pengelolaan-dan-filter-tugas)
5. [Ketersediaan Waktu](#5-ketersediaan-waktu)
6. [Penjadwalan Otomatis](#6-penjadwalan-otomatis)
7. [Sesi Fokus dan Pomodoro](#7-sesi-fokus-dan-pomodoro)
8. [Dashboard](#8-dashboard)
9. [Struktur File Utama](#9-struktur-file-utama)
10. [Status dan Catatan Integrasi](#10-status-dan-catatan-integrasi)
11. [Persiapan Lingkungan Pengujian QA](#11-persiapan-lingkungan-pengujian-qa)
12. [Ketentuan Pelaksanaan dan Pelaporan QA](#12-ketentuan-pelaksanaan-dan-pelaporan-qa)
13. [Panduan Pengujian Backend untuk QA](#13-panduan-pengujian-backend-untuk-qa)
14. [Panduan Integrasi untuk Frontend](#14-panduan-integrasi-untuk-frontend)
15. [Panduan Integrasi untuk REST API Developer](#15-panduan-integrasi-untuk-rest-api-developer)

---

## 1. Arsitektur Backend

Backend KuyFokus menggunakan pemisahan tanggung jawab antara Route, Controller, Service, Model, dan Database.

### 1.1 Alur Web

Route Web menangani interaksi pengguna melalui halaman aplikasi.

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

Controller menerima request, menjalankan validasi melalui Form Request atau validasi Laravel, mengambil identitas pengguna yang sedang login jika diperlukan, memanggil Service, lalu menentukan respons berupa View, redirect, atau JSON.

Service menjalankan logika bisnis dan berinteraksi dengan Model. Service tidak bergantung pada Controller lain untuk menjalankan proses bisnis.

### 1.2 Perbedaan Web dan REST API

| Aspek | Web | REST API |
|---|---|---|
| Route | `routes/web.php` | `routes/api.php` |
| Controller | `app/Http/Controllers/` | `app/Http/Controllers/Api/` atau struktur API yang disepakati |
| Tujuan | Menangani interaksi melalui halaman aplikasi | Menyediakan akses fitur dan data melalui endpoint |
| Bentuk respons | View, redirect, atau respons sesuai kebutuhan Web | JSON |
| Logika bisnis | Menggunakan Service | Dapat menggunakan Service yang sama |
| Perlindungan request | Middleware Web dan CSRF | Mengikuti middleware dan autentikasi API yang disepakati |

Web dan REST API merupakan dua jalur komunikasi yang berbeda. Keduanya tidak harus memiliki implementasi Controller yang sama, tetapi aturan bisnis yang digunakan tetap perlu konsisten.

**Jangan menambahkan endpoint REST API ke `routes/web.php` hanya karena endpoint tersebut tercantum dalam kontrak API.** Pengelolaan endpoint REST API merupakan tanggung jawab bagian REST API.

### 1.3 Peta Arsitektur dan Hubungan Antarkelas

Bagian ini menunjukkan hubungan kelas berdasarkan pemanggilan yang digunakan pada Backend. Peta ini juga menjadi rujukan untuk mencari sumber suatu proses ketika melakukan debugging atau pengujian.

#### 1.3.1 Gambaran Umum Alur Backend

Backend KuyFokus menggunakan alur utama berikut:

~~~text
Frontend (FE)
     |
     v
routes/web.php
     |
     v
Controller
     |
     v
Service
     |
     +--------------------+
     |                    |
     v                    v
Service lain          Model (Eloquent)
                          |
                          v
                       Database
~~~

Penjelasan setiap bagian:

| Bagian | Fungsi |
|---|---|
| Frontend | Mengirim request atau menampilkan halaman dan data yang diterima dari Backend. |
| routes/web.php | Mendaftarkan URL, HTTP method, middleware, dan Controller yang menangani request Web. |
| Controller | Menerima request, melakukan validasi, mengambil identitas pengguna, memanggil Service, dan mengembalikan response. |
| Service | Menjalankan logika bisnis serta mengatur proses antarfitur. Service membaca dan mengubah data melalui Model. |
| Model | Merepresentasikan tabel database, atribut, dan hubungan antartabel melalui Eloquent. |
| Database | Menyimpan data aplikasi. |

**Cara membaca hubungan kode:**

- Panah dari Controller menuju Service menunjukkan Service yang digunakan oleh Controller.
- Panah dari Service menuju Service lain menunjukkan dependency atau pemanggilan method antar-Service.
- Panah dari Service menuju Model menunjukkan penggunaan Model untuk membaca atau mengubah data.
- Panah putus-putus pada diagram class menunjukkan hubungan pewarisan (*inheritance*).
- Diagram menunjukkan hubungan dan alur utama, bukan berarti seluruh method dalam satu class dijalankan pada setiap request.

#### 1.3.2 Peta Hubungan Seluruh Class, Form Request, dan Route Web

Diagram berikut menunjukkan hubungan utama antarclass Backend KuyFokus, mulai dari request Frontend, Route, Controller, Form Request, Service, hingga Model. Diagram juga menunjukkan Controller fitur yang mewarisi Parent Controller serta dependency Form Request yang digunakan untuk validasi.

~~~mermaid
flowchart TB
    FE["Frontend"]
    ROUTE["routes/web.php"]
    FE --> ROUTE

    subgraph FORM_REQUESTS["FORM REQUEST"]
        FILTER_REQUEST["FilterTugasRequest"]
    end

    subgraph CONTROLLERS["CONTROLLER"]
        BASE["Controller"]

        AUTH_C["AutentikasiController"]
        REGISTER_C["PendaftaranController"]
        TASK_C["TugasController"]
        FILTER_C["FilterTugasController"]
        AVAIL_C["KetersediaanController"]
        SCHEDULE_C["JadwalController"]
        POMODORO_C["SesiPomodoroController"]
        DASH_C["DashboardController"]

        AUTH_C -.-> BASE
        REGISTER_C -.-> BASE
        TASK_C -.-> BASE
        FILTER_C -.-> BASE
        AVAIL_C -.-> BASE
        SCHEDULE_C -.-> BASE
        POMODORO_C -.-> BASE
        DASH_C -.-> BASE
    end

    ROUTE --> AUTH_C
    ROUTE --> REGISTER_C
    ROUTE --> TASK_C
    ROUTE --> FILTER_C
    ROUTE --> AVAIL_C
    ROUTE --> SCHEDULE_C
    ROUTE --> POMODORO_C
    ROUTE --> DASH_C

    FILTER_C -->|"parameter index()"| FILTER_REQUEST
    DASH_C -->|"parameter index()"| FILTER_REQUEST

    subgraph SERVICES["SERVICE"]
        AUTH_S["AutentikasiService"]
        REGISTER_S["PendaftaranService"]
        TASK_S["TugasService"]
        FILTER_S["FilterTugasService"]
        AVAIL_S["KetersediaanService"]
        ASSESS_S["PenilaianTugasService"]
        PLANNER_S["PenjadwalanService"]
        POMODORO_S["SesiPomodoroService"]
        DASH_S["DashboardService"]
    end

    AUTH_C --> AUTH_S
    REGISTER_C --> REGISTER_S
    TASK_C --> TASK_S
    TASK_C --> ASSESS_S
    FILTER_C --> FILTER_S
    AVAIL_C --> AVAIL_S
    AVAIL_C --> PLANNER_S
    SCHEDULE_C --> PLANNER_S
    POMODORO_C --> POMODORO_S
    DASH_C --> DASH_S

    TASK_S --> ASSESS_S
    TASK_S --> PLANNER_S
    ASSESS_S --> AVAIL_S
    PLANNER_S --> AVAIL_S
    PLANNER_S --> ASSESS_S
    POMODORO_S --> TASK_S
    POMODORO_S --> PLANNER_S
    POMODORO_S --> ASSESS_S
    DASH_S --> PLANNER_S
    DASH_S --> POMODORO_S
    DASH_S --> FILTER_S

    subgraph MODELS["MODEL"]
        USER["User"]
        TASK["Task"]
        WEEKLY["AvailabilityWeekly"]
        EXCEPTION["AvailabilityException"]
        BLOCK["ScheduleBlock"]
        SESSION["FocusSession"]
    end

    AUTH_S --> USER
    REGISTER_S --> USER
    TASK_S --> TASK
    FILTER_S --> TASK
    ASSESS_S --> TASK
    AVAIL_S --> WEEKLY
    AVAIL_S --> EXCEPTION
    PLANNER_S --> TASK
    PLANNER_S --> BLOCK
    PLANNER_S --> SESSION
    POMODORO_S --> TASK
    POMODORO_S --> BLOCK
    POMODORO_S --> SESSION
    DASH_S --> TASK
    DASH_S --> BLOCK
~~~

**Keterangan diagram:**

- Garis biasa menunjukkan hubungan pemanggilan atau penggunaan dependency.
- Garis putus-putus dari Controller fitur menuju Controller menunjukkan pewarisan dari Parent Controller.
- Panah dari FilterTugasController dan DashboardController menuju FilterTugasRequest menunjukkan bahwa method `index()` kedua Controller menerima Form Request tersebut sebagai parameter.
- Laravel menyelesaikan `FilterTugasRequest` dan menjalankan `authorize()`, `rules()`, serta `withValidator()` sebelum isi method Controller dijalankan. Kedua Controller kemudian mengambil data yang lolos validasi melalui `$request->validated()`.
- FilterTugasService menjalankan query langsung melalui Model Task. FilterTugasService tidak memanggil TugasService atau TugasController.
- DashboardService menggunakan FilterTugasService untuk mengambil tugas sesuai parameter filter, PenjadwalanService untuk sinkronisasi jadwal, dan SesiPomodoroService untuk statistik fokus.

**Pemetaan Route Web ke Controller**

| Route | Controller dan method | Kegunaan |
|---|---|---|
| `GET /login` | Closure pada `web.php` | Menampilkan halaman login |
| `POST /login` | `AutentikasiController@login` | Memproses login |
| `GET /register` | Closure pada `web.php` | Menampilkan halaman pendaftaran |
| `POST /register` | `PendaftaranController@store` | Memproses pendaftaran |
| `POST /logout` | `AutentikasiController@logout` | Mengakhiri sesi login |
| `GET /dashboard` | `DashboardController@index` | Menyiapkan data Dashboard, termasuk data tugas yang difilter |
| `GET /tasks/filter` | `FilterTugasController@index` | Menghasilkan daftar tugas terfilter dalam JSON |
| `GET /tasks` | `TugasController@index` | Mengambil daftar tugas |
| `POST /tasks` | `TugasController@store` | Membuat tugas |
| `GET /tasks/{id}` | `TugasController@show` | Mengambil detail tugas |
| `PATCH /tasks/{id}` | `TugasController@update` | Memperbarui tugas |
| `PATCH /tasks/{id}/complete` | `TugasController@tandaiSelesai` | Menandai tugas selesai |
| `DELETE /tasks/{id}` | `TugasController@destroy` | Menghapus tugas |
| `GET /availability` | `KetersediaanController@index` | Mengambil data ketersediaan |
| `POST /availability/weekly` | `KetersediaanController@storeMingguan` | Menambahkan ketersediaan mingguan |
| `PATCH /availability/weekly/{id}` | `KetersediaanController@updateMingguan` | Memperbarui ketersediaan mingguan |
| `DELETE /availability/weekly/{id}` | `KetersediaanController@destroyMingguan` | Menghapus ketersediaan mingguan |
| `POST /availability/exceptions` | `KetersediaanController@storePengecualian` | Menambahkan pengecualian tanggal |
| `PATCH /availability/exceptions/{id}` | `KetersediaanController@updatePengecualian` | Memperbarui pengecualian tanggal |
| `DELETE /availability/exceptions/{id}` | `KetersediaanController@destroyPengecualian` | Menghapus pengecualian tanggal |
| `GET /schedule` | `JadwalController@index` | Mengambil dan memeriksa jadwal |
| `POST /schedule/rebuild` | `JadwalController@rekomendasi` | Menyusun ulang jadwal |
| `GET /focus-sessions/recommendations` | `SesiPomodoroController@rekomendasi` | Mengambil rekomendasi sesi fokus |
| `GET /focus-sessions` | `SesiPomodoroController@index` | Mengambil daftar sesi fokus |
| `POST /focus-sessions` | `SesiPomodoroController@store` | Memulai sesi fokus |
| `PATCH /focus-sessions/{id}/complete` | `SesiPomodoroController@selesaikan` | Menyelesaikan sesi fokus |
| `PATCH /focus-sessions/{id}/cancel` | `SesiPomodoroController@batalkan` | Membatalkan sesi fokus |
| `DELETE /focus-sessions/{id}` | `SesiPomodoroController@destroy` | Menghapus sesi fokus |

Route selain login dan register berada dalam grup middleware `auth` pada `routes/web.php`.

#### 1.3.3 Pemetaan Controller ke Service

| Controller | Service yang dipanggil langsung | Tanggung jawab |
|---|---|---|
| `PendaftaranController` | `PendaftaranService` | Memvalidasi dan memproses pendaftaran akun |
| `AutentikasiController` | `AutentikasiService` | Memproses login dan logout |
| `TugasController` | `TugasService`, `PenilaianTugasService` | Mengelola tugas serta proses penilaian yang diperlukan Controller |
| `FilterTugasController` | `FilterTugasService` | Mengambil tugas berdasarkan parameter filter dan mengembalikan JSON |
| `DashboardController` | `DashboardService` | Meminta data ringkasan Dashboard beserta parameter filter |
| `KetersediaanController` | `KetersediaanService`, `PenjadwalanService` | Mengelola ketersediaan dan memicu penyesuaian jadwal ketika diperlukan |
| `JadwalController` | `PenjadwalanService` | Mengambil, menyusun, dan memperbarui jadwal |
| `SesiPomodoroController` | `SesiPomodoroService` | Mengelola sesi fokus dan perubahan progresnya |

**Pemetaan Controller ke Form Request**

| Controller dan method | Form Request | Kegunaan |
|---|---|---|
| `FilterTugasController::index()` | `FilterTugasRequest` | Memvalidasi parameter filter sebelum Controller mengambil data tugas melalui `FilterTugasService`. |
| `DashboardController::index()` | `FilterTugasRequest` | Memvalidasi parameter filter Dashboard sebelum parameter diteruskan ke `DashboardService`. |

`FilterTugasRequest` bukan route atau Service. Class ini merupakan dependency parameter method Controller. Laravel menjalankan `authorize()`, `rules()`, dan `withValidator()` dalam proses validasi Form Request sebelum isi method Controller dijalankan. Setelah itu, Controller menggunakan `$request->validated()` untuk mengambil input yang lolos validasi.

**Catatan untuk Filter Tugas:** `FilterTugasController` menggunakan `FilterTugasService` untuk menjalankan filter melalui query Eloquent pada Model `Task`, dengan pembatasan `user_id` pengguna yang sedang login. Controller ini tidak bergantung pada `TugasController`.


**Parent Controller**

Seluruh Controller fitur mewarisi class Controller. Parent Controller menyediakan helper umum agar proses yang sama tidak perlu ditulis ulang pada setiap Controller.

| Method | Kegunaan |
|---|---|
| `penggunaSaatIni()` | Mengambil informasi pengguna yang sedang login, meliputi ID, nama, dan email. |
| `idPenggunaSaatIni()` | Mengambil ID pengguna yang sedang login. |
| `responsTidakTerautentikasi()` | Menghasilkan response JSON HTTP 401 ketika pengguna belum login. |
| `responsTidakDitemukan()` | Menghasilkan response JSON HTTP 404 ketika data tidak ditemukan. |

Method tersebut bersifat protected sehingga digunakan oleh Controller turunan, bukan dipanggil langsung sebagai endpoint Frontend.

#### 1.3.4 Pemetaan Pemanggilan Method Controller ke Service

Bagian ini memetakan method yang menerima request atau dipanggil oleh route ke method Service yang benar-benar digunakan. Tabel ini melengkapi pemetaan kelas pada bagian 1.3.3 dengan menunjukkan titik pemanggilan method, bukan hanya hubungan dependency melalui constructor.

| Controller dan method | Method Service yang dipanggil | Tujuan proses |
|---|---|---|
| `PendaftaranController::store()` | `PendaftaranService::daftar()` | Memproses pendaftaran dan membuat akun melalui Model `User` |
| `AutentikasiController::login()` | `AutentikasiService::login()` | Memproses autentikasi pengguna melalui Laravel Auth |
| `AutentikasiController::logout()` | `AutentikasiService::logout()` | Mengakhiri autentikasi dan Session pengguna |
| `TugasController::index()` | `TugasService::daftarTugas()` | Mengambil daftar tugas milik pengguna |
| `TugasController::store()` | `TugasService::buatTugas()` | Membuat tugas baru, menjalankan penilaian, lalu menyusun ulang jadwal |
| `TugasController::show()` | `TugasService::cariTugas()` | Mengambil detail tugas berdasarkan ID dan kepemilikan pengguna |
| `TugasController::update()` | `TugasService::perbaruiTugas()` | Memperbarui data tugas dan memproses ulang penilaian atau jadwal jika diperlukan |
| `TugasController::tandaiSelesai()` | `TugasService::tandaiSelesai()` | Menandai tugas selesai dan menyusun ulang jadwal |
| `TugasController::destroy()` | `TugasService::hapusTugas()` | Menghapus tugas beserta data terkait sesuai aturan relasi |
| `TugasController::hitungUlangPenilaian()` | `PenilaianTugasService::nilaiTugas()`, `TugasService::perbaruiPenilaian()` | Memperbarui penilaian tugas berdasarkan kondisi terkini |
| `TugasController::kurangiSisaEstimasi()` | `TugasService::kurangiSisaEstimasi()` | Mengurangi sisa estimasi tugas |
| `TugasController::tambahkanKembaliSisaEstimasi()` | `TugasService::tambahkanKembaliSisaEstimasi()` | Mengembalikan sisa estimasi sesuai proses pembatalan/penghapusan sesi |
| `TugasController::perbaruiStatusPenjadwalan()` | `TugasService::perbaruiStatusPenjadwalan()` | Memperbarui status penjadwalan tugas |
| `FilterTugasController::index()` | `FilterTugasService::daftarTugasTerfilter()` | Menjalankan filter dan pengurutan tugas untuk endpoint JSON |
| `DashboardController::index()` | `DashboardService::ringkasan()` | Menyiapkan data Dashboard dengan membawa parameter filter dari request |
| `KetersediaanController::index()` | `KetersediaanService::daftarMingguan()`, `KetersediaanService::daftarPengecualian()` | Mengambil konfigurasi ketersediaan pengguna |
| `KetersediaanController::storeMingguan()`, `updateMingguan()`, `destroyMingguan()` | `KetersediaanService::simpanMingguan()`, `hapusMingguan()`, `PenjadwalanService::susunUlang()` | Mengelola ketersediaan mingguan dan menyesuaikan jadwal |
| `KetersediaanController::storePengecualian()`, `updatePengecualian()`, `destroyPengecualian()` | `KetersediaanService::simpanPengecualian()`, `hapusPengecualian()`, `PenjadwalanService::susunUlang()` | Mengelola pengecualian tanggal dan menyesuaikan jadwal |
| `JadwalController::index()` | `PenjadwalanService::daftarJadwal()` | Mengambil jadwal pengguna |
| `JadwalController::rekomendasi()` | `PenjadwalanService::susunUlang()` | Menyusun ulang jadwal pengguna |
| `JadwalController::ambilBlokUntukTugas()` | `PenjadwalanService::ambilBlokUntukTugas()` | Mengambil blok jadwal untuk kebutuhan proses lain |
| `SesiPomodoroController::index()` | `SesiPomodoroService::daftarSesi()`, `SesiPomodoroService::dataSesiBerjalan()` | Mengambil riwayat dan sesi fokus yang sedang berjalan |
| `SesiPomodoroController::rekomendasi()` | `SesiPomodoroService::rekomendasiMetode()`, `daftarMetodePomodoro()` | Menyediakan rekomendasi dan pilihan metode Pomodoro |
| `SesiPomodoroController::store()` | `SesiPomodoroService::mulaiSesi()` | Memulai sesi fokus berdasarkan tugas dan blok jadwal |
| `SesiPomodoroController::selesaikan()` | `SesiPomodoroService::selesaikanSesi()` | Menyelesaikan sesi dan memperbarui progres tugas |
| `SesiPomodoroController::batalkan()` | `SesiPomodoroService::batalkanSesi()` | Membatalkan sesi fokus |
| `SesiPomodoroController::destroy()` | `SesiPomodoroService::hapusSesi()` | Menghapus riwayat sesi sesuai aturan bisnis |

Beberapa method Controller tambahan seperti `ambilDataTugas()`, `ambilTugasById()`, dan `ambilDataSesiPomodoro()` merupakan helper untuk mengambil atau menyiapkan data internal. Method tersebut bukan route terpisah.

**Diagram Alur Pemanggilan Antar-Class**

Bagian berikut menunjukkan alur pemanggilan method dari satu class ke class lainnya. Nama method yang dicantumkan merupakan method yang digunakan pada implementasi Backend saat ini.

**A. Peta Hubungan Utama Antar-Service**

~~~mermaid
flowchart TD
    TASK["TugasService"]
    ASSESS["PenilaianTugasService"]
    AVAIL["KetersediaanService"]
    PLANNER["PenjadwalanService"]
    POMO["SesiPomodoroService"]
    DASH["DashboardService"]
    FILTER["FilterTugasService"]
    TASK_MODEL["Model Task"]

    TASK -->|"nilaiDataTugas(), nilaiDenganKapasitas()"| ASSESS
    TASK -->|"susunUlang()"| PLANNER
    ASSESS -->|"hitungTotalMenitLuangSampaiDeadline()"| AVAIL
    PLANNER -->|"perbaruiPrioritas(), nilaiTugas()"| ASSESS
    PLANNER -->|"ambilSlotHarian()"| AVAIL
    POMO -->|"cariTugas(), kurangiSisaEstimasi(), tambahkanKembaliSisaEstimasi()"| TASK
    POMO -->|"nilaiTugas()"| ASSESS
    POMO -->|"ambilBlokUntukTugas(), susunUlang()"| PLANNER
    DASH -->|"daftarJadwal()"| PLANNER
    DASH -->|"statistik fokus"| POMO
    DASH -->|"daftarTugasTerfilter()"| FILTER
    FILTER -->|"query Eloquent"| TASK_MODEL
~~~

FilterTugasService mengolah data melalui Model Task. Service tersebut tidak memiliki dependency langsung ke TugasService.

---

**B. Alur Pembuatan dan Perubahan Tugas**

Proses pembuatan tugas menghubungkan TugasService, PenilaianTugasService, KetersediaanService, dan PenjadwalanService.

~~~mermaid
flowchart TD
    A["TugasController.store()"]
    B["TugasService.buatTugas()"]
    C["Normalisasi data tugas"]
    D["PenilaianTugasService.nilaiDataTugas()"]
    E["PenilaianTugasService.nilaiTugas()"]
    F["KetersediaanService.hitungTotalMenitLuangSampaiDeadline()"]
    G["PenilaianTugasService.nilaiDenganKapasitas()"]
    H["hitungRasioBeban()"]
    I["klasifikasiPrioritas()"]
    J["hitungSkorUrgensi()"]
    K["Simpan Task dengan hasil penilaian"]
    L["PenjadwalanService.susunUlang()"]
    M["Response dari TugasController"]

    A --> B --> C --> D --> E --> F --> G
    G --> H
    G --> I
    G --> J
    H --> K
    I --> K
    J --> K
    K --> L --> M
~~~

Urutan utama proses:

1. TugasController menerima dan memvalidasi data tugas.
2. TugasService.buatTugas() menyiapkan data tugas dan menjalankan normalisasi yang diperlukan.
3. PenilaianTugasService menghitung penilaian dengan mempertimbangkan kapasitas waktu melalui KetersediaanService.
4. Hasil rasio beban, prioritas, dan skor urgensi digunakan saat menyimpan data tugas.
5. PenjadwalanService.susunUlang() menyusun jadwal berdasarkan perubahan data tugas.

**Hubungan saat memperbarui tugas**

~~~mermaid
flowchart TD
    A["TugasController.update()"]
    B["TugasService.perbaruiTugas()"]
    C["cariTugas()"]
    D{"Apakah data yang memengaruhi penilaian berubah?"}
    E["Validasi perubahan dan status sesi"]
    F["Perbarui data Task"]
    G["Hitung ulang penilaian jika diperlukan"]
    H["PenjadwalanService.susunUlang() jika diperlukan"]
    I["Response data tugas"]

    A --> B --> C --> D
    D -->|"Ya"| E --> F --> G --> H --> I
    D -->|"Tidak"| F --> I
~~~

Method pengelolaan tugas lainnya:

| Method | Hubungan Pemanggilan |
|---|---|
| tandaiSelesai() | Memeriksa tugas, mengubah status menjadi selesai, lalu meminta PenjadwalanService.susunUlang(). |
| hapusTugas() | Mengambil dan memeriksa tugas, menghapus data sesi fokus serta blok jadwal terkait, lalu menyusun ulang jadwal. |
| kurangiSisaEstimasi() | Mengambil tugas, memperbarui remaining_minutes, dan meminta penyusunan ulang jadwal jika diperlukan. |
| tambahkanKembaliSisaEstimasi() | Mengambil tugas, mengembalikan remaining_minutes, dan meminta penyusunan ulang jadwal jika diperlukan. |

---

**C. Alur Perhitungan Penilaian dan Ketersediaan**

PenilaianTugasService membutuhkan informasi kapasitas waktu dari KetersediaanService sebelum menghitung rasio beban dan prioritas.

~~~mermaid
flowchart TD
    A["PenilaianTugasService.nilaiTugas()"]
    B["KetersediaanService.hitungTotalMenitLuangSampaiDeadline()"]
    C["Periksa setiap tanggal sampai deadline"]
    D["KetersediaanService.ambilSlotHarian()"]
    E{"Ada pengecualian tanggal?"}
    F["Gunakan AvailabilityException"]
    G["Gunakan AvailabilityWeekly"]
    H["kurangiBlokTerpakai()"]
    I["Akumulasi menit waktu luang"]
    J["PenilaianTugasService.nilaiDenganKapasitas()"]
    K["hitungRasioBeban()"]
    L["klasifikasiPrioritas()"]
    M["hitungSkorUrgensi()"]
    N["Hasil penilaian tugas"]

    A --> B --> C --> D --> E
    E -->|"Ya"| F --> H
    E -->|"Tidak"| G --> H
    H --> I --> J
    J --> K
    J --> L
    J --> M
    K --> N
    L --> N
    M --> N
~~~

| Method | Fungsi |
|---|---|
| KetersediaanService.hitungTotalMenitLuangSampaiDeadline() | Mengakumulasi waktu luang dari tanggal saat ini sampai deadline dengan memanggil ambilSlotHarian() untuk tanggal yang diperiksa. |
| KetersediaanService.ambilSlotHarian() | Mengambil slot waktu berdasarkan pengecualian tanggal atau pola mingguan. |
| KetersediaanService.kurangiBlokTerpakai() | Mengurangi slot waktu luang berdasarkan blok jadwal yang sudah menggunakan waktu tersebut. |
| PenilaianTugasService.nilaiDenganKapasitas() | Menggabungkan data tugas dengan total waktu luang untuk menghasilkan penilaian. |
| PenilaianTugasService.hitungRasioBeban() | Menghitung perbandingan sisa estimasi dengan waktu luang yang tersedia. |
| PenilaianTugasService.klasifikasiPrioritas() | Mengelompokkan prioritas tugas menjadi Tinggi, Sedang, atau Rendah. |
| PenilaianTugasService.hitungSkorUrgensi() | Menghasilkan skor urgensi berdasarkan kondisi penilaian dan deadline. |

---

**D. Alur Penyusunan Jadwal**

PenjadwalanService menghubungkan hasil penilaian tugas dengan slot waktu luang yang diberikan oleh KetersediaanService.

~~~mermaid
flowchart TD
    A["PenjadwalanService.susunUlang()"]
    B["sinkronkanStatusBlok()"]
    C["Periksa blok yang perlu dipertahankan"]
    D["Ambil tugas aktif pengguna"]
    E["PenilaianTugasService.perbaruiPrioritas()"]
    F["Urutkan tugas berdasarkan hasil penilaian"]
    G["PenilaianTugasService.nilaiTugas()"]
    H["KetersediaanService.ambilSlotHarian()"]
    I{"Jenis pekerjaan?"}
    J["jadwalkanSprint()"]
    K["hitungDurasiBlokSprint()"]
    L["jadwalkanFlexible()"]
    M["buatBlok()"]
    N["Perbarui status penjadwalan"]
    O["formatBlok()"]
    P["Hasil penyusunan jadwal"]

    A --> B --> C --> D --> E --> F
    F --> G --> H --> I
    I -->|"Sprint"| J --> K --> M
    I -->|"Flexible"| L --> M
    M --> N --> O --> P
~~~

| Method | Hubungan pemanggilan dan fungsi |
|---|---|
| daftarJadwal() | Menyinkronkan status blok dan menghasilkan daftar jadwal dalam format yang digunakan Controller. |
| susunUlang() | Mengatur ulang jadwal berdasarkan tugas aktif, hasil penilaian, dan slot waktu luang. |
| jadwalkanSprint() | Mencari slot utuh yang cukup untuk kebutuhan durasi pekerjaan Sprint. |
| hitungDurasiBlokSprint() | Menghitung kebutuhan durasi blok untuk pekerjaan Sprint. |
| jadwalkanFlexible() | Membagi pekerjaan Flexible menjadi beberapa blok fokus. |
| buatBlok() | Membuat dan menyimpan blok jadwal melalui Model ScheduleBlock. |
| ambilBlokUntukTugas() | Mengambil blok jadwal yang sesuai dengan tugas dan kebutuhan sesi fokus. |
| sinkronkanStatusBlok() | Menyesuaikan status blok dengan waktu dan sesi fokus yang terkait. |

Blok yang sedang berjalan atau sudah selesai perlu diperhitungkan ketika jadwal disusun ulang. Perubahan jadwal lainnya mengikuti kondisi tugas dan ketersediaan waktu terbaru.

---

**E. Alur Rekomendasi dan Pengelolaan Sesi Pomodoro**

SesiPomodoroService menghubungkan penilaian tugas, blok jadwal, dan aktivitas fokus pengguna.

**1. Meminta rekomendasi metode**

~~~mermaid
flowchart TD
    A["SesiPomodoroController.rekomendasi()"]
    B["SesiPomodoroService.rekomendasiMetode()"]
    C["PenilaianTugasService.nilaiTugas()"]
    D["susunRekomendasiMetode()"]
    E["detailMetodePomodoro()"]
    F["alasanRekomendasi()"]
    G["Urutkan berdasarkan skor"]
    H["Ambil maksimal 3 metode"]
    I["Response rekomendasi"]

    A --> B --> C --> D
    D --> E
    D --> F
    E --> G
    F --> G
    G --> H --> I
~~~

Rekomendasi dapat menerima task_ids untuk membatasi tugas yang dinilai. Jika daftar ID tidak diberikan, Service menggunakan tugas aktif yang memenuhi ketentuan rekomendasi.

**2. Memulai sesi fokus**

~~~mermaid
flowchart TD
    A["SesiPomodoroController.store()"]
    B["SesiPomodoroService.mulaiSesi()"]
    C["sesiBerjalan()"]
    D{"Sudah ada sesi aktif?"}
    E["TugasService.cariTugas()"]
    F["PenilaianTugasService.nilaiTugas()"]
    G["PenjadwalanService.ambilBlokUntukTugas()"]
    H{"Tugas, metode, dan blok valid?"}
    I["Simpan FocusSession"]
    J["dataSesi()"]
    K["Response sesi"]

    A --> B --> C --> D
    D -->|"Ya"| X["Tolak sesi baru"]
    D -->|"Tidak"| E --> F --> G --> H
    H -->|"Tidak"| X
    H -->|"Ya"| I --> J --> K
~~~

Sebelum sesi dibuat, Backend memeriksa bahwa pengguna belum memiliki sesi aktif, tugas masih dapat dikerjakan, metode tersedia, dan blok jadwal sesuai untuk memulai sesi.

**3. Menyelesaikan sesi fokus**

~~~mermaid
flowchart TD
    A["SesiPomodoroController.selesaikan()"]
    B["SesiPomodoroService.selesaikanSesi()"]
    C["Hitung durasi aktual sesi"]
    D["Perbarui FocusSession menjadi Selesai"]
    E["TugasService.kurangiSisaEstimasi()"]
    F["Ambil kembali data tugas"]
    G["PenjadwalanService.susunUlang()"]
    H["formatSesi() dan formatTugas()"]
    I["Response hasil sesi"]

    A --> B --> C --> D --> E --> F
    F --> G --> H --> I
~~~

Durasi yang digunakan untuk mengurangi sisa estimasi dihitung oleh Backend dari data sesi. Frontend tidak menjadi sumber nilai durasi penyelesaian.

**4. Membatalkan dan menghapus sesi**

| Method utama | Hubungan pemanggilan | Hasil |
|---|---|---|
| batalkanSesi() | Memeriksa sesi, mengubah status sesi menjadi Batal, lalu memanggil PenjadwalanService.susunUlang(). | Sesi tidak dihitung sebagai durasi fokus selesai dan tidak mengurangi sisa estimasi tugas. |
| hapusSesi() | Mengambil sesi, memeriksa statusnya, mengembalikan estimasi melalui TugasService.tambahkanKembaliSisaEstimasi() jika sesi sebelumnya selesai, menghapus sesi, lalu menyusun ulang jadwal. | Riwayat sesi dihapus dan kontribusi durasi sesi selesai dikembalikan ke estimasi tugas. |

**5. Pengambilan statistik fokus**

Method statistik mengambil data sesi yang berstatus selesai. Ketiganya digunakan oleh DashboardService untuk menyusun ringkasan aktivitas fokus.

| Method | Fungsi |
|---|---|
| totalMenitFokus() | Menghitung total durasi sesi fokus yang telah selesai. |
| totalMenitFokusHariIni() | Menghitung total durasi sesi selesai yang berakhir pada hari ini. |
| jumlahSesiFokusHariIni() | Menghitung jumlah sesi selesai yang berakhir pada hari ini. |

---

**F. Alur Filter dan Pengurutan Tugas**

FilterTugasController menggunakan FilterTugasRequest untuk validasi parameter, kemudian meneruskan hasil validasi ke FilterTugasService.

~~~mermaid
flowchart TD
    A["HTTP GET /tasks/filter"]
    B["routes/web.php"]
    C["Laravel menyelesaikan FilterTugasRequest"]
    D["authorize(), rules(), withValidator()"]
    E["FilterTugasController.index()"]
    F["$request->validated()"]
    G["FilterTugasService.daftarTugasTerfilter()"]
    H["terapkanFilter()"]
    I["ambilNilai() dan normalisasi parameter"]
    J["terapkanPengurutan()"]
    K["Query Model Task"]
    L["Database"]
    M["JSON Response"]

    A --> B --> C --> D --> E --> F --> G
    G --> H --> I
    G --> J
    H --> K
    J --> K
    K --> L --> M
~~~

Hubungan method:

| Method | Memanggil atau menggunakan | Fungsi |
|---|---|---|
| daftarTugasTerfilter() | terapkanFilter(), terapkanPengurutan(), Model Task | Mengambil tugas berdasarkan pengguna dan menerapkan filter serta pengurutan melalui query Eloquent. |
| terapkanFilter() | ambilNilai(), normalisasiStatus(), normalisasiJenisPekerjaan(), normalisasiPrioritas() | Menambahkan kondisi penyaringan pada query. |
| terapkanPengurutan() | ambilNilai() | Menentukan kolom dan arah pengurutan yang diizinkan. |

Filter dapat menggunakan status, mata kuliah, jenis pekerjaan, prioritas, kata kunci, dan rentang deadline.

---

**G. Alur Pengambilan Data Dashboard**

DashboardService menggabungkan data tugas, jadwal, dan statistik sesi fokus. Data tugas dan jadwal mengikuti filter Dashboard, sedangkan statistik fokus tetap mencakup aktivitas pengguna secara keseluruhan.

~~~mermaid
flowchart TD
    A["HTTP GET /dashboard"]
    B["routes/web.php"]
    C["Laravel menyelesaikan FilterTugasRequest"]
    D["authorize(), rules(), withValidator()"]
    E["DashboardController.index()"]
    F["$request->validated()"]
    G["DashboardService.ringkasan(userId, filter)"]
    H["PenjadwalanService.daftarJadwal()"]
    I["FilterTugasService.daftarTugasTerfilter()"]
    J["Query Model Task"]
    K["normalisasiDeadline() dan formatTugas()"]
    L["Query ScheduleBlock sesuai ID tugas hasil filter"]
    M["SesiPomodoroService.totalMenitFokus()"]
    N["SesiPomodoroService.totalMenitFokusHariIni()"]
    O["SesiPomodoroService.jumlahSesiFokusHariIni()"]
    P["Gabungkan ringkasan Dashboard"]
    Q["View dashboard"]

    A --> B --> C --> D --> E --> F --> G
    G --> H
    G --> I --> J --> K
    G --> L
    G --> M
    G --> N
    G --> O
    H --> P
    K --> P
    L --> P
    M --> P
    N --> P
    O --> P
    P --> Q
~~~

| Method | Fungsi |
|---|---|
| DashboardService.ringkasan() | Menggabungkan tugas hasil filter, jadwal mendatang yang terkait dengan tugas hasil filter, dan statistik fokus. |
| PenjadwalanService.daftarJadwal() | Memastikan status blok tersinkron sebelum Dashboard mengambil jadwal. |
| FilterTugasService.daftarTugasTerfilter() | Menyediakan daftar tugas sesuai parameter filter Dashboard. |
| normalisasiDeadline() | Menyeragamkan nilai deadline untuk pemeriksaan dan tampilan. |
| formatTugas() | Membentuk data tugas menjadi array untuk View Dashboard. |
| SesiPomodoroService.totalMenitFokus() | Mengambil total durasi fokus pengguna. |
| SesiPomodoroService.totalMenitFokusHariIni() | Mengambil durasi fokus pengguna pada hari ini. |
| SesiPomodoroService.jumlahSesiFokusHariIni() | Mengambil jumlah sesi fokus yang selesai pada hari ini. |

---

**H. Alur Autentikasi dan Pendaftaran**

Proses autentikasi menggunakan AutentikasiService, sedangkan pembuatan akun menggunakan PendaftaranService.

~~~mermaid
flowchart TD
    A["AutentikasiController.login()"]
    B["Validasi email dan password"]
    C["AutentikasiService.login()"]
    D["Auth::guard('web')->attempt()"]
    E{"Login berhasil?"}
    F["Regenerasi session"]
    G["Redirect ke Dashboard"]
    X["Kembali ke halaman Login"]

    A --> B --> C --> D --> E
    E -->|"Ya"| F --> G
    E -->|"Tidak"| X

    H["PendaftaranController.store()"]
    I["Validasi data pendaftaran"]
    J["PendaftaranService.daftar()"]
    K["Periksa email pada Model User"]
    L["Buat akun melalui User"]
    M["Redirect ke halaman Login"]

    H --> I --> J --> K --> L --> M
~~~

| Class dan method | Hubungan |
|---|---|
| AutentikasiController.login() | Memvalidasi request dan memanggil AutentikasiService.login(). |
| AutentikasiService.login() | Memverifikasi kredensial melalui Laravel Auth dan meregenerasi session jika berhasil. |
| AutentikasiController.logout() | Memanggil AutentikasiService.logout(). |
| AutentikasiService.logout() | Mengakhiri autentikasi, menginvalidasi session, dan meregenerasi token CSRF. |
| PendaftaranController.store() | Memvalidasi data pendaftaran dan memanggil PendaftaranService.daftar(). |
| PendaftaranService.daftar() | Memeriksa email melalui Model User dan membuat akun apabila email belum terdaftar. |

---

**I. Ringkasan Method yang Menjadi Penghubung Antar-Fitur**

Method berikut menjadi penghubung proses beberapa fitur. Ketika salah satu method diubah, periksa kembali class yang menggunakannya.

| Method penghubung | Class pemilik | Digunakan oleh | Pengaruh perubahan |
|---|---|---|---|
| nilaiTugas() | PenilaianTugasService | TugasService, PenjadwalanService, SesiPomodoroService | Memengaruhi penilaian, prioritas, penyusunan jadwal, dan rekomendasi Pomodoro. |
| hitungTotalMenitLuangSampaiDeadline() | KetersediaanService | PenilaianTugasService | Memengaruhi rasio beban dan penentuan prioritas. |
| ambilSlotHarian() | KetersediaanService | PenjadwalanService dan hitungTotalMenitLuangSampaiDeadline() | Memengaruhi kapasitas waktu dan penempatan jadwal. |
| susunUlang() | PenjadwalanService | TugasService, KetersediaanController, JadwalController, SesiPomodoroService | Memengaruhi jadwal setelah perubahan tugas, ketersediaan, atau sesi fokus. |
| cariTugas() | TugasService | SesiPomodoroService dan TugasController | Memengaruhi pengambilan data tugas berdasarkan pengguna. |
| kurangiSisaEstimasi() | TugasService | SesiPomodoroService | Memengaruhi sisa estimasi setelah sesi fokus selesai. |
| tambahkanKembaliSisaEstimasi() | TugasService | SesiPomodoroService | Memengaruhi pengembalian estimasi ketika sesi selesai dihapus. |
| ambilBlokUntukTugas() | PenjadwalanService | SesiPomodoroService dan JadwalController | Memengaruhi pemilihan blok jadwal untuk aktivitas fokus. |
| totalMenitFokus() | SesiPomodoroService | DashboardService | Memengaruhi statistik durasi fokus pada Dashboard. |

**Cara menggunakan peta pemanggilan method:**

1. Mulai dari diagram class untuk mengetahui Service yang saling berhubungan.
2. Pilih diagram alur fitur yang sedang dikerjakan untuk mengikuti prosesnya.
3. Gunakan tabel method penghubung untuk mengetahui class lain yang mungkin terdampak.
4. Periksa implementasi method pada file PHP sebelum mengubah alur proses.

#### 1.3.5 Pemetaan Pemanggilan Method Antar-Service

Tabel berikut menunjukkan pemanggilan antar-Service yang membentuk alur proses bisnis KuyFokus.

| Service pemanggil | Method pemanggil | Service yang dipanggil | Method tujuan |
|---|---|---|---|
| `TugasService` | `buatTugas()`, `perbaruiTugas()` | `PenilaianTugasService` | `nilaiDataTugas()` |
| `TugasService` | `buatTugas()`, `perbaruiTugas()`, `tandaiSelesai()`, `hapusTugas()` | `PenjadwalanService` | `susunUlang()` |
| `TugasService` | `hitungPenilaian()` | `PenilaianTugasService` | `nilaiDenganKapasitas()` |
| `PenilaianTugasService` | `nilaiTugas()`, `nilaiDataTugas()` | `KetersediaanService` | `hitungTotalMenitLuangSampaiDeadline()` |
| `PenjadwalanService` | `susunUlang()` | `KetersediaanService` | `ambilSlotHarian()` |
| `PenjadwalanService` | `susunUlang()` | `PenilaianTugasService` | `nilaiTugas()`, `perbaruiPrioritas()` |
| `SesiPomodoroService` | `rekomendasiMetode()`, `mulaiSesi()` | `PenilaianTugasService` | `nilaiTugas()` |
| `SesiPomodoroService` | `mulaiSesi()` | `TugasService` | `cariTugas()` |
| `SesiPomodoroService` | `mulaiSesi()` | `PenjadwalanService` | `ambilBlokUntukTugas()` |
| `SesiPomodoroService` | `selesaikanSesi()` | `TugasService` | `cariTugas()`, `kurangiSisaEstimasi()` |
| `SesiPomodoroService` | `selesaikanSesi()`, `batalkanSesi()`, `hapusSesi()` | `PenjadwalanService` | `susunUlang()` |
| `SesiPomodoroService` | `hapusSesi()` | `TugasService` | `tambahkanKembaliSisaEstimasi()` |
| `DashboardService` | `ringkasan()` | `PenjadwalanService` | `daftarJadwal()` |
| `DashboardService` | `ringkasan()` | `FilterTugasService` | `daftarTugasTerfilter()` |
| `DashboardService` | `ringkasan()` | `SesiPomodoroService` | `totalMenitFokus()`, `totalMenitFokusHariIni()`, `jumlahSesiFokusHariIni()` |

Relasi pada tabel di atas berasal dari dependency injection dan pemanggilan method pada Service. Pemanggilan tersebut menunjukkan bahwa proses bisnis dibagi ke kelas yang bertanggung jawab terhadap fitur terkait, bukan dipindahkan ke Controller lain.

#### 1.3.6 Pemetaan Ketergantungan Antar-Service

| Service | Service lain yang digunakan | Alasan pemanggilan |
|---|---|---|
| `TugasService` | `PenilaianTugasService`, `PenjadwalanService` | Menilai data tugas dan menyusun ulang jadwal setelah perubahan tugas |
| `PenilaianTugasService` | `KetersediaanService` | Menghitung kapasitas waktu yang tersedia sebelum deadline |
| `PenjadwalanService` | `KetersediaanService`, `PenilaianTugasService` | Mengambil slot waktu dan menilai tugas sebelum menyusun jadwal |
| `SesiPomodoroService` | `TugasService`, `PenjadwalanService`, `PenilaianTugasService` | Memeriksa tugas dan jadwal, lalu memperbarui progres setelah sesi fokus |
| `DashboardService` | `PenjadwalanService`, `SesiPomodoroService`, `FilterTugasService` | Memperbarui status jadwal, mengambil ringkasan fokus, dan mengambil data tugas sesuai filter Dashboard |
| `FilterTugasService` | Model `Task` | Menjalankan query filter, pencarian, dan pengurutan data tugas |

Hubungan Service di atas menggunakan dependency injection. Service memanggil Service lain secara langsung jika proses bisnis memang membutuhkan fungsinya. Controller tidak dipanggil dari dalam Service.

#### 1.3.7 Alur Pemanggilan Filter Tugas

Filter Tugas memiliki dua jalur penggunaan. Keduanya menggunakan `FilterTugasService` yang sama sehingga aturan pencarian, penyaringan, dan pengurutan tidak perlu dibuat ulang.

**A. Filter melalui endpoint khusus**

```text
Frontend / Client
       |
       v
GET /tasks/filter?status=Terjadwal&...
       |
       v
routes/web.php
       |
       v
FilterTugasController@index
       |
       v
FilterTugasRequest
(validasi parameter)
       |
       v
FilterTugasService::daftarTugasTerfilter()
       |
       v
Task Model (Eloquent)
       |
       v
Database
       |
       v
JSON Response
```

Endpoint ini digunakan ketika Frontend memerlukan hasil filter dalam bentuk JSON.

**B. Filter pada halaman Dashboard**

```text
Pengguna membuka Dashboard dengan query filter
       |
       v
GET /dashboard?status=Terjadwal&...
       |
       v
DashboardController@index
       |
       v
FilterTugasRequest
(validasi parameter)
       |
       v
DashboardService::ringkasan($userId, $filter)
       |
       v
FilterTugasService::daftarTugasTerfilter()
       |
       v
Task Model (Eloquent)
       |
       v
Database
       |
       v
Ringkasan tugas dan daftar tugas Dashboard
       |
       v
resources/views/dashboard.blade.php
```

`DashboardService` mengirimkan parameter filter ke `FilterTugasService`. Hasilnya kemudian digunakan untuk menyusun daftar tugas aktif, tugas selesai, tugas berisiko, dan jumlah tugas pada ringkasan. Dengan demikian, Dashboard benar-benar menggunakan class filter, bukan hanya mencantumkannya pada dokumentasi.

Pada Dashboard, filter tugas juga digunakan untuk membatasi jadwal mendatang ke tugas yang termasuk dalam hasil filter. Ringkasan sesi fokus tetap merupakan ringkasan aktivitas pengguna dan tidak berubah hanya karena filter tugas.

**C. Satu sumber validasi**

`FilterTugasRequest` digunakan oleh `FilterTugasController` dan `DashboardController`. Aturan validasi parameter filter tidak ditulis ulang pada kedua Controller. Validasi rentang deadline juga dilakukan pada Form Request yang sama.

#### 1.3.8 Ringkasan Method Utama Service

Tabel ini membantu mencari method yang perlu diperiksa saat debugging. Detail implementasi dan parameter lengkap tetap mengacu pada file PHP masing-masing.

| Service | Method utama | Fungsi |
|---|---|---|
| `PendaftaranService` | `daftar()` | Memproses pendaftaran dan membuat akun |
| `AutentikasiService` | `login()`, `logout()` | Memverifikasi akun dan mengelola Session login |
| `TugasService` | `daftarTugas()`, `cariTugas()`, `buatTugas()`, `perbaruiTugas()`, `tandaiSelesai()`, `hapusTugas()` | Menjalankan operasi pengelolaan tugas |
| `TugasService` | `kurangiSisaEstimasi()`, `tambahkanKembaliSisaEstimasi()`, `perbaruiStatusPenjadwalan()` | Mengubah progres dan status tugas sesuai proses bisnis |
| `PenilaianTugasService` | `nilaiTugas()`, `nilaiDataTugas()`, `nilaiDenganKapasitas()` | Menghitung penilaian tugas dari data tugas dan kapasitas waktu |
| `PenilaianTugasService` | `hitungRasioBeban()`, `klasifikasiPrioritas()`, `perbaruiPrioritas()` | Menghitung rasio beban dan menentukan prioritas |
| `FilterTugasService` | `daftarTugasTerfilter()` | Mengambil daftar tugas pengguna yang sudah difilter dan diurutkan melalui query Eloquent |
| `FilterTugasService` | `terapkanFilter()`, `terapkanPengurutan()` | Menambahkan kondisi filter dan pengurutan pada query Eloquent |
| `FilterTugasService` | `normalisasiStatus()`, `normalisasiJenisPekerjaan()`, `normalisasiPrioritas()` | Menyeragamkan nilai filter dan menolak nilai yang tidak valid |
| `KetersediaanService` | `daftarMingguan()`, `daftarPengecualian()`, `simpanMingguan()`, `hapusMingguan()`, `simpanPengecualian()`, `hapusPengecualian()` | Mengelola data ketersediaan pengguna |
| `KetersediaanService` | `ambilSlotHarian()`, `hitungTotalMenitLuangSampaiDeadline()` | Mengambil slot dan menghitung waktu luang |
| `PenjadwalanService` | `daftarJadwal()`, `susunUlang()`, `tandaiBlokTerlewat()` | Mengambil dan menyusun ulang jadwal |
| `PenjadwalanService` | `ambilBlokUntukTugas()`, `tandaiBlokSelesai()` | Mengambil blok tugas dan memperbarui status blok |
| `SesiPomodoroService` | `rekomendasiMetode()`, `daftarSesi()`, `sesiBerjalan()`, `mulaiSesi()` | Menyiapkan rekomendasi dan memulai sesi fokus |
| `SesiPomodoroService` | `selesaikanSesi()`, `batalkanSesi()`, `hapusSesi()` | Mengelola hasil dan penghapusan sesi fokus |
| `SesiPomodoroService` | `totalMenitFokus()`, `jumlahSesiFokusHariIni()`, `totalMenitFokusHariIni()` | Menyediakan ringkasan aktivitas fokus |
| `DashboardService` | `ringkasan($userId, $filter = [])` | Menggabungkan tugas hasil filter, jadwal yang berkaitan, dan ringkasan aktivitas fokus |

#### 1.3.9 Hubungan Model dan Data

Diagram hubungan Model dan Database:

~~~mermaid
erDiagram
    USER ||--o{ TASK : memiliki
    USER ||--o{ AVAILABILITY_WEEKLY : memiliki
    USER ||--o{ AVAILABILITY_EXCEPTION : memiliki
    USER ||--o{ SCHEDULE_BLOCK : memiliki
    USER ||--o{ FOCUS_SESSION : memiliki

    TASK ||--o{ SCHEDULE_BLOCK : dijadwalkan
    TASK ||--o{ FOCUS_SESSION : dikerjakan
    SCHEDULE_BLOCK ||--o{ FOCUS_SESSION : digunakan
~~~

Hubungan Eloquent yang digunakan pada Model saat ini:

| Model | Relasi | Model terkait |
|---|---|---|
| `User` | `hasMany` | `Task`, `AvailabilityWeekly`, `AvailabilityException`, `ScheduleBlock`, `FocusSession` |
| `Task` | `belongsTo` | `User` |
| `Task` | `hasMany` | `ScheduleBlock`, `FocusSession` |
| `AvailabilityWeekly` | `belongsTo` | `User` |
| `AvailabilityException` | `belongsTo` | `User` |
| `ScheduleBlock` | `belongsTo` | `User`, `Task` |
| `ScheduleBlock` | `hasMany` | `FocusSession` |
| `FocusSession` | `belongsTo` | `User`, `Task`, `ScheduleBlock` |

Gambaran relasinya:

```text
User
 ├── hasMany Task
 │     ├── hasMany ScheduleBlock
 │     │       └── hasMany FocusSession
 │     └── hasMany FocusSession
 ├── hasMany AvailabilityWeekly
 ├── hasMany AvailabilityException
 ├── hasMany ScheduleBlock
 └── hasMany FocusSession
```

Relasi tersebut menunjukkan hubungan Eloquent. Detail foreign key, nullable, index, dan constraint tetap harus diperiksa pada migration yang disepakati tim.

#### 1.3.10 Referensi Cepat Saat Debugging

| Gejala yang diperiksa | File awal yang perlu dibuka |
|---|---|
| Pendaftaran tidak tersimpan | `PendaftaranController`, `PendaftaranService`, `User` |
| Login atau logout bermasalah | `AutentikasiController`, `AutentikasiService`, Middleware, konfigurasi Session |
| CRUD tugas tidak sesuai | `TugasController`, `TugasService`, `Task` |
| Prioritas atau risiko tidak sesuai | `PenilaianTugasService`, `KetersediaanService` |
| Filter endpoint tidak sesuai | `FilterTugasRequest`, `FilterTugasController`, `FilterTugasService` |
| Filter Dashboard tidak bekerja | `DashboardController`, `DashboardService`, `FilterTugasRequest`, `FilterTugasService` |
| Slot ketersediaan tidak sesuai | `KetersediaanController`, `KetersediaanService` |
| Jadwal bertabrakan atau tidak tersusun | `JadwalController`, `PenjadwalanService`, `KetersediaanService` |
| Sesi fokus gagal atau sisa estimasi tidak berubah | `SesiPomodoroController`, `SesiPomodoroService`, `TugasService` |
| Ringkasan Dashboard tidak sesuai | `DashboardController`, `DashboardService`, Service sumber datanya |

#### 1.3.11 Catatan Integrasi dan Penggunaan Kode

1. **Perhatikan pemisahan tanggung jawab.** Controller menangani request dan response, sedangkan logika bisnis ditempatkan pada Service. Hindari memindahkan perhitungan atau proses penjadwalan yang kompleks ke Controller.
2. **Perhatikan hubungan antar-Service.** Perubahan pada TugasService dapat memengaruhi PenilaianTugasService dan PenjadwalanService. Perubahan pada KetersediaanService dapat memengaruhi perhitungan kapasitas waktu dan penyusunan jadwal.
3. **Tidak semua method Controller merupakan endpoint Frontend.** Beberapa method bersifat helper internal. Endpoint yang dapat diakses tetap mengikuti route yang terdaftar di routes/web.php.
4. **Perhatikan namespace Service.** Implementasi Service saat ini menggunakan namespace App\Services, Controller menggunakan App\Http\Controllers, dan Model menggunakan App\Models.
5. **Perhatikan penggunaan FilterTugasRequest.** Form Request ini digunakan oleh FilterTugasController dan DashboardController agar validasi parameter filter menggunakan aturan yang sama.
6. **Perhatikan FilterTugasController.** Controller ini menggunakan FilterTugasService secara langsung. Filter tidak dilakukan dengan memanggil TugasController.
7. **Perhatikan filter pada Dashboard.** Filter tugas membatasi daftar tugas dan jadwal mendatang yang berkaitan dengan tugas hasil filter. Statistik sesi fokus tetap mencakup aktivitas pengguna dan tidak ikut berubah karena filter tugas.
8. **Bedakan route Web dan kontrak REST API.** Endpoint yang terdaftar pada routes/web.php merupakan route Web yang aktif. Dokumen api-contract.md adalah kontrak REST API dan tidak otomatis mendaftarkan endpoint tersebut pada route Web.

---

## 2. Controller dan Service

### 2.1 Controller

Controller menjadi penghubung antara request dan proses bisnis yang tersedia di Service.

Tanggung jawab Controller meliputi:

- Menerima request dari route.
- Melakukan validasi input melalui Form Request atau validasi Laravel.
- Mengambil informasi pengguna yang sedang login apabila diperlukan.
- Memanggil Service untuk menjalankan proses bisnis.
- Menentukan response yang diberikan kepada client.

Controller tidak seharusnya menampung seluruh logika bisnis apabila proses tersebut sudah menjadi tanggung jawab Service.

### 2.2 Service

Service berisi logika bisnis yang digunakan oleh fitur KuyFokus. Pemisahan ini membuat proses bisnis dapat digunakan dari beberapa Controller tanpa menyalin implementasi yang sama.

| Service | Tanggung Jawab |
|---|---|
| `PendaftaranService` | Menangani proses pendaftaran akun dan pembuatan data pengguna. |
| `AutentikasiService` | Menangani verifikasi akun, password, Session login, dan logout. |
| `TugasService` | Menangani pengelolaan tugas, perubahan sisa estimasi, dan proses bisnis tugas. |
| `PenilaianTugasService` | Menghitung penilaian tugas, rasio beban, prioritas, dan risiko tugas. |
| `FilterTugasService` | Menangani penyaringan, pencarian, dan pengurutan tugas dari Model `Task`. |
| `KetersediaanService` | Menangani ketersediaan mingguan, pengecualian tanggal, serta perhitungan waktu luang. |
| `PenjadwalanService` | Menangani penyusunan ulang jadwal dan pengelolaan blok jadwal. |
| `SesiPomodoroService` | Menangani sesi fokus, penyelesaian sesi, pembatalan, dan perubahan sisa waktu tugas. |
| `DashboardService` | Menyiapkan data ringkasan tugas, jadwal, dan informasi aktivitas fokus untuk Dashboard. |

Seluruh file Service ditempatkan pada direktori `app/Services/` dan menggunakan namespace `App\Services`. Controller yang membutuhkan Service harus mengimpor kelas dari namespace tersebut, misalnya `use App\Services\FilterTugasService;`. Jangan menggunakan namespace `App\Http\Services` untuk kelas yang berada di direktori `app/Services/`.

### 2.3 Controller.php sebagai Parent Class

`app/Http/Controllers/Controller.php` merupakan parent class untuk Web Controller.

File ini menyediakan fungsi umum yang dapat digunakan oleh Controller turunannya, seperti:

- `idPenggunaSaatIni()`: mengambil ID pengguna yang sedang login.
- `penggunaSaatIni()`: mengambil informasi pengguna yang sedang login.
- `responsTidakTerautentikasi()`: menyediakan respons ketika pengguna belum terautentikasi.
- `responsTidakDitemukan()`: menyediakan respons ketika data tidak ditemukan.

Controller yang mewarisi `Controller` dapat memanggil fungsi tersebut menggunakan `$this->namaFungsi()` tanpa membuat ulang implementasinya.

Fungsi yang bersifat khusus untuk suatu fitur tetap ditempatkan pada Controller atau Service yang bersangkutan. Parent class tidak digunakan untuk memaksakan seluruh proses bisnis masuk ke satu tempat.

---

## 3. Autentikasi Pengguna

Autentikasi digunakan untuk mengelola akun dan identitas pengguna yang sedang mengakses aplikasi.

### 3.1 Pendaftaran

Pendaftaran ditangani oleh `PendaftaranController`, `PendaftaranService`, dan Model `User`.

Alur pendaftaran:

1. Pengguna mengirimkan data melalui form register.
2. `PendaftaranController` melakukan validasi input.
3. Controller memanggil `PendaftaranService`.
4. Service memeriksa email melalui Model `User`.
5. Jika email belum digunakan, Service membuat akun baru.
6. Eloquent menyimpan data akun ke Database.
7. Pengguna diarahkan ke halaman login setelah pendaftaran berhasil.

Data pendaftaran meliputi nama, email, password, dan konfirmasi password. Atribut nama dari form dipetakan ke atribut `name` pada Model `User`.

### 3.2 Login

Login ditangani oleh `AutentikasiController` dan `AutentikasiService`.

Alur login:

1. Pengguna mengirimkan email dan password.
2. Controller melakukan validasi input.
3. Controller memanggil `AutentikasiService`.
4. Service mencari akun berdasarkan email menggunakan Model `User`.
5. Password diperiksa menggunakan `Hash::check()`.
6. Jika autentikasi berhasil, Session ID diregenerasi.
7. Identitas pengguna disimpan ke Session dengan key `pengguna_login`.
8. Pengguna diarahkan ke Dashboard.

Informasi identitas yang disimpan pada Session meliputi ID, nama, dan email pengguna. Password tidak dimasukkan ke dalam Session.

### 3.3 Logout

Logout dilakukan melalui `AutentikasiController` dan `AutentikasiService`.

Proses logout meliputi penghapusan Session `pengguna_login`, invalidasi Session, dan regenerasi token CSRF. Logout hanya mengakhiri Session login. Data akun yang tersimpan di Database tidak ikut dihapus.

### 3.4 Masa Berlaku Session

Pengaturan berikut digunakan pada lingkungan pengujian apabila kebijakan proyek mengharuskan cookie Session berakhir ketika browser ditutup:

```env
SESSION_EXPIRE_ON_CLOSE=true
```

QA perlu menguji perilaku Session biasa dan, apabila fitur Remember Me tersedia pada form login, menguji pilihan Remember Me aktif dan tidak aktif secara terpisah. Cookie Remember Me yang persisten dapat memiliki perilaku berbeda dari cookie Session biasa. Karena itu, hasil pengujian keduanya tidak boleh disimpulkan hanya dari pengaturan `SESSION_EXPIRE_ON_CLOSE`.

---

## 4. Pengelolaan dan Filter Tugas

Pengelolaan tugas ditangani oleh `TugasController` dan `TugasService`. Filter tugas ditangani oleh `FilterTugasController` dan `FilterTugasService`.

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

Perubahan estimasi dan penyelesaian sesi fokus perlu memperhatikan sisa waktu yang masih dimiliki tugas. Pengelolaan ini dilakukan melalui Service agar perubahan data mempertimbangkan proses bisnis lain yang berkaitan.

### 4.3 Penilaian Tugas

`PenilaianTugasService` menangani penilaian tugas berdasarkan aturan KuyFokus, meliputi:

- Perhitungan rasio beban tugas terhadap waktu luang.
- Penentuan prioritas tugas.
- Penilaian risiko keterlambatan.

Prioritas dihitung oleh Backend. Frontend tidak boleh mengirim nilai prioritas yang kemudian dipercaya begitu saja sebagai hasil penilaian sistem.

### 4.4 Filter Tugas

`FilterTugasService` menyediakan penyaringan berdasarkan parameter berikut:

| Parameter | Alias | Fungsi |
|---|---|---|
| `status` | - | Memfilter status tugas |
| `course_name` | `mata_kuliah`, `kategori` | Memfilter nama mata kuliah berdasarkan kecocokan sebagian teks |
| `work_type` | `jenis_pekerjaan` | Memfilter jenis Sprint atau Flexible |
| `priority` | `prioritas` | Memfilter prioritas Tinggi, Sedang, atau Rendah |
| `search` | `q` | Mencari kata pada judul, mata kuliah, atau catatan |
| `deadline_from` | - | Menentukan batas awal deadline |
| `deadline_to` | - | Menentukan batas akhir deadline |
| `sort_by` | - | Menentukan kolom pengurutan |
| `sort_direction` | - | Menentukan arah `asc` atau `desc` |

Filter diterapkan menggunakan query Eloquent pada Model `Task`. Query selalu dibatasi berdasarkan `user_id` pengguna yang sedang login.

Nilai `sort_by` yang diterima adalah `deadline`, `title`, `course_name`, `estimated_minutes`, `remaining_minutes`, `created_at`, `priority`, dan `prioritas`.

Parameter `deadline_from` tidak boleh lebih akhir daripada `deadline_to`. Validasi parameter dilakukan oleh `FilterTugasRequest` yang digunakan bersama oleh endpoint Filter Tugas dan halaman Dashboard.

### 4.5 Penggunaan Filter

Filter tersedia pada dua jalur:

1. `GET /tasks/filter`: menghasilkan respons JSON melalui `FilterTugasController`.
2. `GET /dashboard?...`: memproses query filter melalui `DashboardController`, lalu `DashboardService` memanggil `FilterTugasService` untuk menyiapkan daftar tugas dan ringkasan tugas yang sesuai.

Kedua jalur menggunakan `FilterTugasService` yang sama. Tidak ada proses filter yang perlu disalin ke `TugasController` atau `DashboardController`.

---

## 5. Ketersediaan Waktu

Ketersediaan waktu ditangani oleh `KetersediaanController` dan `KetersediaanService`.

### 5.1 Ketersediaan Mingguan

Ketersediaan mingguan menyimpan pola waktu yang berulang berdasarkan hari, jam mulai, dan jam selesai. Data tersebut menjadi dasar pencarian slot waktu yang dapat digunakan untuk penjadwalan.

### 5.2 Pengecualian Tanggal

Pengecualian tanggal digunakan ketika pola ketersediaan mingguan tidak berlaku pada tanggal tertentu. Pengecualian dapat menyatakan pengguna tidak tersedia atau memiliki rentang waktu khusus.

### 5.3 Validasi Ketersediaan

Backend perlu memvalidasi rentang jam dan mencegah data ketersediaan yang saling bertabrakan sesuai aturan Service. Perubahan ketersediaan dapat memicu penyusunan ulang jadwal yang terdampak.

---

## 6. Penjadwalan Otomatis

Penjadwalan ditangani oleh `JadwalController` dan `PenjadwalanService`.

Proses penjadwalan menggunakan data tugas, sisa estimasi, prioritas, deadline, dan slot ketersediaan pengguna.

### 6.1 Jenis Pengerjaan

- **Sprint:** pekerjaan direncanakan dalam satu blok yang memadai untuk kebutuhan estimasi pengerjaan sesuai aturan penjadwalan.
- **Flexible:** pekerjaan dapat dibagi menjadi beberapa blok fokus sesuai slot waktu yang tersedia.

### 6.2 Aturan Penjadwalan

- Penjadwalan menggunakan tugas yang belum selesai.
- Sistem mempertimbangkan prioritas, deadline, dan sisa estimasi tugas.
- Sistem menggunakan slot waktu yang tersedia.
- Sistem menghindari bentrokan dengan blok jadwal lain.
- Jika tidak tersedia slot yang sesuai sebelum deadline, sistem tidak boleh membuat jadwal palsu.
- Blok yang sedang berjalan atau sudah selesai perlu dipertahankan ketika jadwal disusun ulang.
- Blok yang terlewat ditangani sesuai aturan perubahan status dan perhitungan ulang.

### 6.3 Status Blok Jadwal

Status blok jadwal yang digunakan meliputi `Terjadwal`, `Berjalan`, `Selesai`, dan `Terlewat`.

Periksa `PenjadwalanService` untuk aturan transisi status dan pemicu penyusunan ulang yang berlaku pada implementasi terbaru.

---

## 7. Sesi Fokus dan Pomodoro

Sesi fokus ditangani oleh `SesiPomodoroController` dan `SesiPomodoroService`.

Fitur ini mencakup rekomendasi metode, memulai sesi, menyelesaikan sesi, membatalkan sesi, menghapus sesi, dan menghitung ringkasan aktivitas fokus.

### 7.1 Pemeriksaan Sebelum Memulai Sesi

Sesi harus terkait dengan tugas serta blok jadwal yang valid. Backend memeriksa status tugas, status blok jadwal, dan sesi lain yang sedang berjalan sesuai aturan yang diterapkan pada Service.

### 7.2 Perubahan Sisa Estimasi

Ketika sesi selesai, durasi aktual digunakan untuk memperbarui sisa estimasi tugas. Pembaruan ini dilakukan melalui `TugasService` agar perubahan progres tetap mengikuti aturan pengelolaan tugas.

Penyelesaian sesi fokus tidak otomatis menandai tugas sebagai selesai. Pengguna tetap menentukan penyelesaian akhir tugas melalui aksi yang tersedia.

### 7.3 Status Sesi

Status sesi yang digunakan adalah `SedangBerlangsung`, `Selesai`, dan `Dibatalkan` sesuai nilai yang digunakan pada implementasi Backend. Periksa validasi dan normalisasi status pada `SesiPomodoroService` sebelum menguji perubahan status.

---

## 8. Dashboard

Dashboard ditangani oleh `DashboardController` dan `DashboardService`.

`DashboardService` menyiapkan:

- Jumlah seluruh tugas sesuai filter yang aktif.
- Jumlah tugas aktif.
- Jumlah tugas selesai.
- Jumlah tugas berisiko.
- Daftar tugas aktif, selesai, dan berisiko.
- Jadwal terdekat dan jadwal mendatang yang berkaitan dengan hasil filter tugas.
- Total durasi fokus.
- Durasi fokus hari ini.
- Jumlah sesi fokus hari ini.

### 8.1 Pemanggilan Filter pada Dashboard

`DashboardController@index` menerima `FilterTugasRequest`, kemudian mengirimkan `$request->validated()` ke `DashboardService::ringkasan()`.

`DashboardService` memanggil `FilterTugasService::daftarTugasTerfilter()`. Hasil filter menjadi sumber daftar tugas dan ringkasan tugas. Dengan cara ini, class filter benar-benar digunakan oleh proses Dashboard.

Jika tidak ada parameter filter, Dashboard menampilkan seluruh data tugas milik pengguna yang sedang login. Jika parameter filter diisi, jumlah dan daftar tugas disesuaikan dengan hasil filter tersebut.

---

## 9. Struktur File Utama

Berikut lokasi file utama Backend (+ folder dari database yaitu Models/ yang dimana harus di pull dari fetch/database bukan dari branch ini). Direktori Service mengikuti struktur `app/Services/`.

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── Controller.php
│   │   ├── PendaftaranController.php
│   │   ├── AutentikasiController.php
│   │   ├── TugasController.php
│   │   ├── FilterTugasController.php
│   │   ├── DashboardController.php
│   │   ├── KetersediaanController.php
│   │   ├── JadwalController.php
│   │   └── SesiPomodoroController.php
│   └── Requests/
│       └── FilterTugasRequest.php
│
├── Models/
│   ├── User.php
│   ├── Task.php
│   ├── AvailabilityWeekly.php
│   ├── AvailabilityException.php
│   ├── ScheduleBlock.php
│   └── FocusSession.php
│
└── Services/
    ├── PendaftaranService.php
    ├── AutentikasiService.php
    ├── TugasService.php
    ├── PenilaianTugasService.php
    ├── FilterTugasService.php
    ├── KetersediaanService.php
    ├── PenjadwalanService.php
    ├── SesiPomodoroService.php
    └── DashboardService.php

routes/
└── web.php

docs/
└── api-contract.md
```

Struktur ini menunjukkan lokasi komponen utama. File lain seperti Middleware, migration, konfigurasi aplikasi, View, factory, dan seeder tetap mengikuti struktur Laravel yang digunakan pada proyek.

---

## 10. Status dan Catatan Integrasi

Pengerjaan Backend mencakup beberapa bagian yang saling berkaitan:

- Pendaftaran akun, login, dan logout.
- Penggunaan Model `User` dan Eloquent untuk penyimpanan akun.
- Pengelolaan identitas login melalui Laravel Session.
- Pemisahan Controller dan Service.
- Pengelolaan tugas dan sisa estimasi.
- Penilaian prioritas dan risiko tugas.
- Filter tugas melalui endpoint khusus dan Dashboard.
- Pengelolaan ketersediaan.
- Penyusunan jadwal.
- Pengelolaan sesi fokus/Pomodoro.
- Penyediaan data Dashboard.

### 10.1 Catatan Route

Route Web yang sedang digunakan berada di `routes/web.php`. Endpoint REST API yang tercantum pada `docs/api-contract.md` tidak otomatis menjadi route aktif hanya karena tercantum pada dokumen kontrak.

### 10.2 Catatan Model dan Database

Struktur Model serta relasinya perlu diselaraskan dengan migration yang telah disetujui tim. Migration yang masih berupa rancangan sementara tidak boleh dianggap sebagai struktur Database final.

### 10.3 Catatan Filter Tugas

Implementasi filter menggunakan `FilterTugasRequest` sebagai validasi bersama dan `FilterTugasService` sebagai satu tempat penerapan aturan filter. `FilterTugasController` digunakan oleh endpoint JSON, sedangkan `DashboardService` menggunakan Service yang sama untuk menyiapkan data Dashboard.

### 10.4 Catatan Pengujian

Pengujian harus memperhatikan kepemilikan data berdasarkan pengguna yang sedang login. Dua akun uji perlu digunakan untuk memastikan satu pengguna tidak dapat membaca atau mengubah data pengguna lain.

Perubahan konfigurasi `.env` harus diuji pada lingkungan lokal atau Database khusus pengujian, bukan pada Database produksi atau data bersama tanpa persetujuan tim.

---

## 11. Persiapan Lingkungan Pengujian QA

Bagian ini menjadi panduan persiapan sebelum QA menjalankan skenario pengujian Backend.

### 11.1 Prasyarat

Pastikan perangkat pengujian memiliki:

- Source code Backend pada branch yang akan diuji.
- PHP dan Composer dengan versi yang memenuhi persyaratan pada `composer.json`.
- Database lokal atau Database khusus pengujian.
- Browser untuk menguji halaman Web.
- Postman atau Insomnia untuk menguji request HTTP.
- Akses ke log Laravel dan alat untuk memeriksa data Database.

QA tidak perlu mengubah kode Backend untuk menjalankan pengujian. Jika ditemukan dugaan kesalahan implementasi, catat hasil dan bukti pengujiannya.

### 11.2 Menyiapkan Aplikasi

Jalankan perintah berikut dari direktori utama proyek:

```bash
composer install
```

Salin file konfigurasi lingkungan. Pada Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

Pada Linux atau macOS:

```bash
cp .env.example .env
```

Atur koneksi Database pada `.env` agar mengarah ke Database khusus pengujian. Jangan menggunakan Database produksi.

Buat application key apabila belum tersedia:

```bash
php artisan key:generate
```

Jika ada perubahan konfigurasi, bersihkan cache konfigurasi:

```bash
php artisan optimize:clear
```

Periksa migration yang tersedia (pastikan migration dan model yang tersedia harus yang sudah dibikin oleh fathi):

```bash
php artisan migrate:status
```

**Jangan menjalankan `php artisan migrate:fresh` pada Database bersama atau Database yang berisi data penting.** Perintah tersebut menghapus tabel sebelum membuatnya kembali.

### 11.3 Menjalankan Aplikasi dan Memeriksa Route

Jalankan server lokal:

```bash
php artisan serve
```

Periksa route aktif:

```bash
php artisan route:list
```

Pastikan route yang akan diuji sesuai dengan `routes/web.php`. Jika route tidak muncul, jangan langsung menganggap endpoint tersedia hanya berdasarkan README atau kontrak REST API.

### 11.4 Konfigurasi Session

Untuk menguji cookie Session yang berakhir ketika browser ditutup, periksa konfigurasi berikut pada `.env`:

```env
SESSION_EXPIRE_ON_CLOSE=true
```

Setelah mengubah `.env`, jalankan `php artisan optimize:clear` agar konfigurasi lama tidak terus digunakan.

Apabila fitur Remember Me tersedia, QA harus menjalankan dua skenario terpisah: Remember Me tidak dipilih dan Remember Me dipilih. Periksa cookie Session dan cookie Remember Me secara terpisah karena keduanya dapat memiliki masa berlaku yang berbeda.

### 11.5 Menyiapkan Akun dan Data Uji

Siapkan data yang cukup agar setiap filter dan proses bisnis dapat diuji:

| Data uji | Kebutuhan |
|---|---|
| Akun A dan Akun B | Menguji autentikasi dan pemisahan kepemilikan data |
| Tugas aktif | Mewakili tugas yang belum selesai |
| Tugas selesai | Menguji status selesai |
| Tugas berisiko | Menguji penilaian risiko |
| Variasi mata kuliah | Menguji filter nama mata kuliah |
| Variasi jenis pengerjaan | Menguji Sprint dan Flexible |
| Variasi prioritas | Menguji Tinggi, Sedang, dan Rendah |
| Deadline berbeda | Menguji rentang tanggal dan pengurutan |
| Ketersediaan mingguan | Menguji slot waktu berulang |
| Pengecualian tanggal | Menguji perubahan ketersediaan pada tanggal tertentu |
| Blok jadwal dan sesi fokus | Menguji penjadwalan serta Pomodoro |

Catat identitas data uji yang digunakan pada laporan agar hasil dapat direproduksi. Jangan memakai akun atau data pribadi anggota tim tanpa izin.

### 11.6 Alat Pengujian HTTP

Postman atau Insomnia dapat digunakan untuk mengirim request ke route Web. Untuk route yang dilindungi autentikasi Session:

1. Login menggunakan browser atau client HTTP yang sama.
2. Simpan cookie Session dari respons login.
3. Gunakan cookie tersebut untuk request berikutnya.
4. Sertakan token CSRF untuk request yang memerlukan perlindungan CSRF.
5. Jangan mencampur cookie dari Akun A dan Akun B.

Jika menguji melalui browser, periksa halaman, Network, Console, dan respons request. Simpan log atau screenshot yang relevan tanpa menampilkan password, token, atau data sensitif.

---

## 12. Ketentuan Pelaksanaan dan Pelaporan QA

### 12.1 Aturan Pelaksanaan

- Jalankan pengujian pada branch dan commit yang telah ditentukan oleh tim (yakni branch lu sendiri).
- Gunakan Database pengujian, bukan Database produksi.
- Catat akun, data uji, parameter, dan waktu pengujian.
- Jalankan skenario sesuai langkah yang ditentukan.
- Bandingkan hasil aktual dengan hasil yang diharapkan.
- Jangan mengubah data atau konfigurasi di tengah pengujian tanpa mencatat perubahan tersebut.
- Jika skenario tidak dapat dijalankan karena prasyarat tidak tersedia, tandai sebagai **Blocked**, bukan **Pass**.
- Setelah perbaikan kode tersedia, jalankan ulang skenario yang gagal dan skenario regresi yang berkaitan.
- Pastikan tiap kode yang sudah pasti benar yakni tidak ada error maupun bug maka push ke feat/dev

### 12.2 Status Hasil Pengujian

| Status | Arti | Kapan digunakan |
|---|---|---|
| **Pass** | Hasil aktual sesuai hasil yang diharapkan | Seluruh langkah skenario berjalan sesuai ketentuan |
| **Fail** | Hasil aktual tidak sesuai hasil yang diharapkan | Terjadi kesalahan yang dapat direproduksi |
| **Blocked** | Pengujian belum dapat dilakukan | Prasyarat, akses, data, atau layanan pendukung belum tersedia |
| **Retest** | Skenario perlu diuji ulang | Ada perubahan kode atau konfigurasi yang memperbaiki temuan sebelumnya |
| **Not Run** | Belum dijalankan | Skenario belum masuk pelaksanaan pengujian |

### 12.3 Tingkat Keparahan Temuan

| Severity | Arti |
|---|---|
| Critical | Mengakibatkan kebocoran data, akses tanpa izin, kehilangan data penting, atau aplikasi tidak dapat digunakan secara keseluruhan |
| High | Fitur utama gagal digunakan atau menghasilkan perubahan data yang salah secara signifikan |
| Medium | Sebagian fungsi terganggu tetapi masih ada alur alternatif |
| Low | Masalah minor pada validasi, tampilan pesan, atau perilaku yang tidak menghambat fungsi utama |

Tingkat severity ditentukan berdasarkan dampak masalah, bukan berdasarkan seberapa sulit masalah ditemukan.

### 12.4 Format Laporan Bug

Setiap temuan **Fail** harus memiliki informasi berikut:

| Elemen | Isi yang perlu dicatat |
|---|---|
| ID temuan | Identitas unik temuan |
| Judul | Ringkasan masalah yang spesifik |
| Tanggal dan waktu | Kapan masalah ditemukan |
| Tester | Orang yang menjalankan skenario |
| Branch dan commit | Versi kode yang diuji |
| Lingkungan | OS, browser, versi PHP/Laravel jika relevan |
| Akun/data uji | Akun dan data yang digunakan, tanpa mencantumkan password |
| Fitur/endpoint | Halaman, route, HTTP method, atau komponen yang diuji |
| Langkah reproduksi | Urutan langkah untuk memunculkan masalah |
| Hasil yang diharapkan | Perilaku yang seharusnya terjadi |
| Hasil aktual | Perilaku yang benar-benar terjadi |
| Severity | Critical, High, Medium, atau Low |
| Bukti | Screenshot, respons HTTP, log, atau query pemeriksaan yang relevan |
| Status | Fail, Blocked, atau Retest sesuai kondisi |

Jangan memasukkan password, token CSRF, cookie Session, atau kredensial ke dalam laporan bug.

### 12.5 Kriteria Penyelesaian QA

Satu fitur dapat dinyatakan siap dari sisi pengujian apabila seluruh skenario wajib telah dijalankan, tidak ada temuan Critical atau High yang belum diselesaikan, temuan yang diperbaiki sudah melewati Retest, dan hasil pengujian telah dicatat.

---

## 13. Panduan Pengujian Backend untuk QA

QA tidak harus mempelajari seluruh implementasi internal pada bagian 1.3 sebelum mulai menguji. Bagian 1.3 disediakan sebagai referensi untuk menelusuri alur kelas ketika diperlukan. Untuk pelaksanaan pengujian, bagian utama yang perlu diikuti adalah bagian 11, 12, dan 13.

### 13.1 Autentikasi dan Kepemilikan Data

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| QA-AUTH-01 | Membuka halaman register | Halaman register dapat ditampilkan |
| QA-AUTH-02 | Mendaftar dengan data valid | Akun berhasil dibuat dan tersimpan |
| QA-AUTH-03 | Mendaftar dengan email yang sudah digunakan | Pendaftaran ditolak dan pesan validasi ditampilkan |
| QA-AUTH-04 | Login dengan kredensial valid | Pengguna berhasil login dan diarahkan ke Dashboard |
| QA-AUTH-05 | Login dengan password salah | Login ditolak tanpa membuat Session login yang valid |
| QA-AUTH-06 | Logout | Session login diakhiri dan halaman terlindungi tidak dapat diakses tanpa login ulang |
| QA-AUTH-07 | Membuka route terlindungi tanpa login | Request ditolak atau diarahkan ke halaman login sesuai mekanisme aplikasi |
| QA-AUTH-08 | Akun A mencoba mengakses data Akun B | Data milik Akun B tidak dapat dibaca atau diubah oleh Akun A |
| QA-AUTH-09 | Menguji request mutasi tanpa token CSRF yang valid | Request ditolak oleh perlindungan CSRF Laravel |
| QA-AUTH-10 | Menguji masa berlaku Session | Hasil sesuai pengaturan Session dan perilaku Remember Me apabila fitur tersebut tersedia |

### 13.2 Pengelolaan Tugas

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| QA-TASK-01 | Mengambil daftar tugas | Hanya tugas milik pengguna yang sedang login yang ditampilkan |
| QA-TASK-02 | Membuat tugas dengan data valid | Tugas tersimpan dan sisa estimasi awal sesuai estimasi awal |
| QA-TASK-03 | Membuat tugas dengan input tidak valid | Validasi menolak data yang tidak sesuai |
| QA-TASK-04 | Mengambil detail tugas yang dimiliki | Detail tugas yang benar dikembalikan |
| QA-TASK-05 | Mengambil detail tugas pengguna lain | Data tidak diberikan kepada pengguna yang tidak memiliki tugas tersebut |
| QA-TASK-06 | Memperbarui detail tugas | Perubahan tersimpan dan aturan penjadwalan yang terkait dijalankan |
| QA-TASK-07 | Memperbarui tugas yang sedang memiliki sesi/blok berjalan | Perubahan yang dilarang ditolak sesuai aturan bisnis |
| QA-TASK-08 | Menandai tugas selesai | Status berubah menjadi selesai dan sisa estimasi mengikuti aturan penyelesaian |
| QA-TASK-09 | Menghapus tugas | Tugas dihapus dan data turunan ditangani sesuai aturan relasi |
| QA-TASK-10 | Mengirim prioritas melalui request perubahan tugas | Backend tidak menerima prioritas yang seharusnya dihitung otomatis |

### 13.3 Filter Tugas dan Dashboard

Uji parameter satu per satu, kemudian uji kombinasi beberapa parameter.

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| QA-FILTER-01 | Membuka `GET /tasks/filter` tanpa parameter | Semua tugas milik pengguna yang login dikembalikan dengan pengurutan default |
| QA-FILTER-02 | Filter berdasarkan `status` | Hanya tugas dengan status yang dipilih yang dikembalikan |
| QA-FILTER-03 | Filter berdasarkan `course_name` atau alias | Hasil mencakup kecocokan sebagian nama mata kuliah |
| QA-FILTER-04 | Filter berdasarkan `work_type` atau alias | Hasil hanya berisi jenis Sprint atau Flexible yang dipilih |
| QA-FILTER-05 | Filter berdasarkan `priority` atau alias | Hasil hanya berisi prioritas yang dipilih |
| QA-FILTER-06 | Pencarian menggunakan `search` atau `q` | Pencarian memeriksa judul, mata kuliah, dan catatan |
| QA-FILTER-07 | Filter menggunakan `deadline_from` | Hasil tidak berisi deadline sebelum batas awal |
| QA-FILTER-08 | Filter menggunakan `deadline_to` | Hasil tidak berisi deadline setelah batas akhir |
| QA-FILTER-09 | Mengirim `deadline_from` lebih besar dari `deadline_to` | Validasi menolak rentang tanggal tersebut |
| QA-FILTER-10 | Mengurutkan berdasarkan kolom yang diizinkan | Hasil terurut sesuai kolom dan arah yang diminta |
| QA-FILTER-11 | Mengirim `sort_by` atau `sort_direction` yang tidak diizinkan | Validasi menolak parameter tersebut |
| QA-FILTER-12 | Menggabungkan status, mata kuliah, prioritas, dan pencarian | Semua kondisi diterapkan pada query yang sama |
| QA-FILTER-13 | Akun A memfilter daftar tugas | Hasil tidak mencakup tugas milik Akun B |
| QA-FILTER-14 | Membuka Dashboard tanpa query filter | Ringkasan dan daftar tugas menampilkan seluruh tugas milik pengguna |
| QA-FILTER-15 | Membuka Dashboard dengan query filter | Daftar dan jumlah tugas pada ringkasan berubah sesuai hasil filter |
| QA-FILTER-16 | Menggunakan filter pada Dashboard dan endpoint filter dengan parameter sama | Keduanya menerapkan aturan penyaringan yang konsisten |

Contoh request endpoint filter:

```text
GET /tasks/filter?status=Terjadwal&course_name=Pemrograman&work_type=Flexible&priority=Tinggi
```

Contoh URL Dashboard:

```text
GET /dashboard?status=Terjadwal&course_name=Pemrograman&work_type=Flexible&priority=Tinggi
```

### 13.4 Ketersediaan Waktu

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| QA-AV-01 | Menambahkan ketersediaan mingguan valid | Data ketersediaan tersimpan |
| QA-AV-02 | Memperbarui ketersediaan mingguan | Data berubah sesuai input yang valid |
| QA-AV-03 | Menghapus ketersediaan mingguan | Data yang dipilih terhapus |
| QA-AV-04 | Menambahkan pengecualian tanggal | Pengecualian tersimpan pada tanggal yang diminta |
| QA-AV-05 | Menambahkan rentang waktu yang tidak valid | Validasi menolak rentang waktu |
| QA-AV-06 | Menambahkan slot yang bertabrakan | Backend menolak bentrokan sesuai aturan Service |
| QA-AV-07 | Menguji tanggal dengan pengecualian | Pengecualian diterapkan terhadap pola mingguan sesuai aturan |
| QA-AV-08 | Akun A mengakses ketersediaan Akun B | Data pengguna lain tidak dapat diakses |

### 13.5 Penjadwalan Otomatis

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| QA-SCH-01 | Mengambil jadwal pengguna | Jadwal yang ditampilkan hanya milik pengguna yang login |
| QA-SCH-02 | Menyusun jadwal dengan tugas Sprint | Blok mengikuti aturan pengerjaan Sprint |
| QA-SCH-03 | Menyusun jadwal dengan tugas Flexible | Blok dapat dibagi sesuai aturan Flexible |
| QA-SCH-04 | Memiliki beberapa blok pada waktu yang sama | Backend tidak membuat bentrokan jadwal |
| QA-SCH-05 | Slot tersedia tidak cukup sebelum deadline | Tugas tidak diberi jadwal palsu dan status/alasan sesuai aturan |
| QA-SCH-06 | Menyusun ulang ketika ada blok yang sedang berjalan | Blok berjalan dipertahankan sesuai aturan |
| QA-SCH-07 | Menyusun ulang ketika ada blok selesai | Blok selesai dipertahankan sesuai aturan |
| QA-SCH-08 | Mengubah deadline atau estimasi tugas | Jadwal yang terdampak dihitung ulang sesuai aturan |
| QA-SCH-09 | Mengubah ketersediaan pengguna | Jadwal yang terdampak disesuaikan |
| QA-SCH-10 | Memeriksa blok yang sudah terlewat | Status blok dan tindak lanjut sesuai aturan penjadwalan |

### 13.6 Sesi Fokus dan Pomodoro

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| QA-POM-01 | Meminta rekomendasi metode Pomodoro | Rekomendasi dikembalikan sesuai data yang tersedia |
| QA-POM-02 | Memulai sesi pada tugas dan blok yang valid | Sesi berhasil dibuat |
| QA-POM-03 | Memulai sesi tanpa relasi tugas/blok yang valid | Request ditolak |
| QA-POM-04 | Memulai sesi kedua ketika masih ada sesi berjalan | Backend menerapkan batas satu sesi berjalan sesuai aturan |
| QA-POM-05 | Menyelesaikan sesi dengan durasi valid | Sesi selesai dan sisa estimasi tugas diperbarui |
| QA-POM-06 | Membatalkan sesi | Status sesi berubah menjadi dibatalkan dan perubahan progres mengikuti aturan |
| QA-POM-07 | Menghapus sesi yang selesai | Riwayat terhapus dan pengembalian estimasi berjalan sesuai aturan penghapusan |
| QA-POM-08 | Memulai sesi untuk tugas yang sudah selesai | Request ditolak |
| QA-POM-09 | Memeriksa ringkasan fokus hari ini | Total durasi dan jumlah sesi sesuai data sesi selesai |

### 13.7 Dashboard dan Integrasi Umum

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| QA-DASH-01 | Membuka Dashboard setelah login | Halaman menampilkan ringkasan dan data pengguna |
| QA-DASH-02 | Memeriksa total dan kategori tugas | Jumlah sesuai data tugas yang dimiliki pengguna |
| QA-DASH-03 | Memeriksa jadwal terdekat | Jadwal terdekat sesuai blok yang memenuhi kriteria |
| QA-DASH-04 | Memeriksa tugas berisiko | Daftar berisi tugas yang memenuhi aturan risiko |
| QA-DASH-05 | Memeriksa ringkasan aktivitas fokus | Total fokus dan sesi hari ini sesuai data |
| QA-DASH-06 | Memfilter Dashboard | Data berbasis tugas mengikuti filter yang dikirim |
| QA-DASH-07 | Menghapus semua parameter filter | Dashboard kembali menampilkan seluruh tugas pengguna |
| QA-INT-01 | Membuat tugas lalu memeriksa Dashboard | Tugas baru muncul sesuai status dan perhitungan Dashboard |
| QA-INT-02 | Menyelesaikan sesi fokus lalu memeriksa tugas | Sisa estimasi dan informasi terkait diperbarui |
| QA-INT-03 | Mengubah ketersediaan lalu memeriksa jadwal | Jadwal menyesuaikan aturan perubahan ketersediaan |
| QA-INT-04 | Menguji seluruh fitur dengan dua akun | Tidak terjadi kebocoran atau perubahan data lintas pengguna |

### 13.8 Pemeriksaan Teknis Setelah Pengujian

Setelah menjalankan skenario, periksa hal-hal berikut:

- Tidak ada error yang tidak tertangani pada halaman atau respons request.
- Tidak ada exception yang tidak dijelaskan pada log Laravel.
- Status HTTP dan bentuk respons sesuai jalur Web atau endpoint JSON yang diuji.
- Perubahan Database sesuai dengan hasil operasi.
- Tidak ada data milik pengguna lain yang ikut muncul atau berubah.
- Validasi gagal tidak meninggalkan perubahan data parsial.
- Tidak ada token, password, atau cookie Session yang ikut disimpan pada bukti laporan.
---

## 14. Pemetaan Integrasi Frontend dan Backend

Bagian ini menjadi acuan integrasi antara Frontend dan Backend KuyFokus. Pemetaan mencakup fitur, file yang terlibat, route yang digunakan, parameter request, struktur response, serta ketentuan pertukaran data agar kedua bagian menggunakan kontrak yang konsisten.

### 14.1 Pemetaan File dan Route

Tabel berikut menunjukkan hubungan fitur Frontend dengan route dan file Backend yang menangani setiap proses.

| Fitur | File Frontend | Route Backend | File Backend |
|---|---|---|---|
| Login | Menyesuaikan file FE | `POST /login` | `AutentikasiController.php`, `AutentikasiService.php` |
| Register | Menyesuaikan file FE | `POST /register` | `PendaftaranController.php`, `PendaftaranService.php` |
| Logout | Menyesuaikan file FE | `POST /logout` | `AutentikasiController.php`, `AutentikasiService.php` |
| Dashboard | Menyesuaikan file FE | `GET /dashboard` | `DashboardController.php`, `DashboardService.php`, `FilterTugasRequest.php` |
| Filter tugas | Menyesuaikan file FE | `GET /tasks/filter` | `FilterTugasController.php`, `FilterTugasRequest.php`, `FilterTugasService.php` |
| Daftar tugas | Menyesuaikan file FE | `GET /tasks` | `TugasController.php`, `TugasService.php` |
| Tambah tugas | Menyesuaikan file FE | `POST /tasks` | `TugasController.php`, `TugasService.php` |
| Detail tugas | Menyesuaikan file FE | `GET /tasks/{id}` | `TugasController.php`, `TugasService.php` |
| Ubah tugas | Menyesuaikan file FE | `PATCH /tasks/{id}` | `TugasController.php`, `TugasService.php` |
| Selesaikan tugas | Menyesuaikan file FE | `PATCH /tasks/{id}/complete` | `TugasController.php`, `TugasService.php` |
| Hapus tugas | Menyesuaikan file FE | `DELETE /tasks/{id}` | `TugasController.php`, `TugasService.php` |
| Pengambilan data ketersediaan | Menyesuaikan file FE | `GET /availability` | `KetersediaanController.php`, `KetersediaanService.php` |
| Tambah ketersediaan mingguan | Menyesuaikan file FE | `POST /availability/weekly` | `KetersediaanController.php`, `KetersediaanService.php` |
| Ubah ketersediaan mingguan | Menyesuaikan file FE | `PATCH /availability/weekly/{id}` | `KetersediaanController.php`, `KetersediaanService.php` |
| Hapus ketersediaan mingguan | Menyesuaikan file FE | `DELETE /availability/weekly/{id}` | `KetersediaanController.php`, `KetersediaanService.php` |
| Tambah pengecualian ketersediaan | Menyesuaikan file FE | `POST /availability/exceptions` | `KetersediaanController.php`, `KetersediaanService.php` |
| Ubah pengecualian ketersediaan | Menyesuaikan file FE | `PATCH /availability/exceptions/{id}` | `KetersediaanController.php`, `KetersediaanService.php` |
| Hapus pengecualian ketersediaan | Menyesuaikan file FE | `DELETE /availability/exceptions/{id}` | `KetersediaanController.php`, `KetersediaanService.php` |
| Pengambilan jadwal | Menyesuaikan file FE | `GET /schedule` | `JadwalController.php`, `PenjadwalanService.php` |
| Penyusunan ulang jadwal | Menyesuaikan file FE | `POST /schedule/rebuild` | `JadwalController.php`, `PenjadwalanService.php` |
| Rekomendasi Pomodoro | Menyesuaikan file FE | `GET /focus-sessions/recommendations` | `SesiPomodoroController.php`, `SesiPomodoroService.php` |
| Riwayat sesi fokus | Menyesuaikan file FE | `GET /focus-sessions` | `SesiPomodoroController.php`, `SesiPomodoroService.php` |
| Mulai sesi fokus | Menyesuaikan file FE | `POST /focus-sessions` | `SesiPomodoroController.php`, `SesiPomodoroService.php` |
| Selesaikan sesi fokus | Menyesuaikan file FE | `PATCH /focus-sessions/{id}/complete` | `SesiPomodoroController.php`, `SesiPomodoroService.php` |
| Batalkan sesi fokus | Menyesuaikan file FE | `PATCH /focus-sessions/{id}/cancel` | `SesiPomodoroController.php`, `SesiPomodoroService.php` |
| Hapus riwayat sesi | Menyesuaikan file FE | `DELETE /focus-sessions/{id}` | `SesiPomodoroController.php`, `SesiPomodoroService.php` |

Seluruh route tersebut terdaftar pada `routes/web.php`.

Route halaman awal, login, dan register menggunakan middleware `guest`. Route lainnya menggunakan middleware `auth`, sehingga memerlukan pengguna yang sudah login.

Route login, register, dan logout menangani proses autentikasi melalui redirect. `GET /dashboard` menghasilkan halaman View, sedangkan endpoint tugas, filter, ketersediaan, jadwal, dan sesi fokus menyediakan response JSON.

### 14.2 Pemetaan Nama Parameter Request

Nama field yang dikirim Frontend harus mengikuti nama parameter yang diterima dan divalidasi Backend.

#### A. Parameter autentikasi

| Fitur | Nama Parameter | Keterangan |
|---|---|---|
| Login | `email`, `password`, `remember` | Data autentikasi pengguna. `remember` bersifat opsional. |
| Register | `nama`, `email`, `password`, `password_confirmation` | Data pendaftaran pengguna. `password_confirmation` digunakan untuk memastikan password yang diketik sama. |
| Logout | Tidak ada | Proses menggunakan Session login yang sedang aktif. |

`password_confirmation` hanya digunakan untuk validasi kesesuaian password. Field tersebut tidak disimpan sebagai atribut Model atau kolom Database.

#### B. Parameter pengelolaan tugas

| Fitur | Nama Parameter | Keterangan |
|---|---|---|
| Tambah Tugas | `title`, `course_name`, `deadline`, `estimated_minutes`, `work_type`, `notes` | Data tugas baru. `notes` bersifat opsional. |
| Ubah Tugas | `title`, `course_name`, `deadline`, `estimated_minutes`, `work_type`, `notes` | Field yang dikirim dapat berupa sebagian data tugas yang ingin diubah. Minimal satu field yang valid harus dikirim. |
| Selesaikan Tugas | Tidak ada | ID tugas dikirim melalui path parameter `{id}`. |
| Hapus Tugas | Tidak ada | ID tugas dikirim melalui path parameter `{id}`. |

Ketentuan input tugas:
- `title` wajib berupa teks dengan maksimal 255 karakter.
- `course_name` wajib berupa teks dengan maksimal 100 karakter.
- `deadline` wajib berupa tanggal yang valid.
- `estimated_minutes` wajib berupa bilangan bulat minimal 1.
- `work_type` hanya menerima `Sprint` atau `Flexible`.
- `notes` dapat dikosongkan dan memiliki batas maksimal 2.000 karakter.
- `priority` tidak boleh dikirim sebagai input karena dihitung oleh Backend.
- `status` penjadwalan dikelola Backend. Penyelesaian tugas dilakukan melalui route khusus.

#### C. Parameter filter tugas dan Dashboard

| Nama Parameter | Nama Alternatif | Keterangan |
|---|---|---|
| `status` | - | Memfilter berdasarkan status tugas. |
| `course_name` | `mata_kuliah`, `kategori` | Memfilter berdasarkan nama mata kuliah. |
| `work_type` | `jenis_pekerjaan` | Memfilter berdasarkan jenis pekerjaan. |
| `priority` | `prioritas` | Memfilter berdasarkan prioritas tugas. |
| `search` | `q` | Pencarian berdasarkan judul, mata kuliah, dan catatan. |
| `deadline_from` | - | Batas awal tanggal deadline. |
| `deadline_to` | - | Batas akhir tanggal deadline. |
| `sort_by` | - | Kolom yang digunakan untuk pengurutan. |
| `sort_direction` | - | Arah pengurutan `asc` atau `desc`. |

Parameter tersebut digunakan pada:
- `GET /tasks/filter`
- `GET /dashboard`

Nilai `sort_by` yang diterima adalah `deadline`, `title`, `course_name`, `estimated_minutes`, `remaining_minutes`, `created_at`, `priority`, atau `prioritas`.

Rentang `deadline_from` dan `deadline_to` harus valid. Tanggal akhir tidak boleh lebih awal daripada tanggal awal.

#### D. Parameter ketersediaan

| Fitur | Nama Parameter | Keterangan |
|---|---|---|
| Ketersediaan mingguan | `day_of_week`, `start_time`, `end_time` | Hari dan rentang waktu luang. |
| Pengecualian ketersediaan | `exception_date`, `is_available`, `start_time`, `end_time`, `reason` | Pengaturan ketersediaan pada tanggal tertentu. |

Ketentuan input:
- `day_of_week` menggunakan angka 1 sampai 7.
- `start_time` dan `end_time` menggunakan format `HH:MM`.
- `end_time` harus lebih besar daripada `start_time`.
- `exception_date` harus berupa tanggal yang valid.
- `is_available` harus berupa nilai boolean.
- `start_time` dan `end_time` diwajibkan ketika `is_available` bernilai `true`.
- `reason` bersifat opsional.

#### E. Parameter jadwal

| Fitur | Nama Parameter | Keterangan |
|---|---|---|
| Pengambilan jadwal | Tidak ada | Backend mengambil jadwal berdasarkan pengguna yang login. |
| Penyusunan ulang jadwal | Tidak ada | Backend menyusun ulang jadwal berdasarkan data tugas dan ketersediaan pengguna. |

#### F. Parameter sesi fokus dan Pomodoro

| Fitur | Nama Parameter | Keterangan |
|---|---|---|
| Rekomendasi Pomodoro | `task_ids[]` | Daftar ID tugas yang dimintakan rekomendasi. Bersifat opsional. |
| Mulai sesi fokus | `task_id`, `schedule_block_id`, `method` | ID tugas, ID blok jadwal, dan metode Pomodoro. |
| Selesaikan sesi fokus | Tidak ada | ID sesi dikirim melalui path parameter `{id}`. |
| Batalkan sesi fokus | Tidak ada | ID sesi dikirim melalui path parameter `{id}`. |
| Hapus sesi fokus | Tidak ada | ID sesi dikirim melalui path parameter `{id}`. |

`task_ids[]` apabila dikirim harus berupa array yang berisi ID bilangan bulat dan tidak boleh duplikat.

Metode Pomodoro yang tersedia:

- `Micro`
- `Klasik`
- `Akademik`
- `JamEfektif`
- `DeskTime`
- `DeepWork`

Untuk memulai sesi fokus, `task_id` dan `schedule_block_id` harus mengacu pada data yang valid. Blok jadwal harus sedang berlangsung dan metode yang dipilih harus termasuk dalam rekomendasi yang tersedia untuk tugas tersebut.

#### G. Nama alternatif yang diterima Backend

Backend masih menerima beberapa nama field alternatif untuk kompatibilitas dengan penamaan sebelumnya.

| Nama Field Utama | Nama Alternatif yang Diterima |
|---|---|
| `title` | `judul` |
| `course_name` | `mata_kuliah` |
| `estimated_minutes` | `estimasi_menit` |
| `work_type` | `jenis_pekerjaan` |
| `notes` | `catatan` |
| `task_id` | `tugas_id` |
| `schedule_block_id` | `jadwal_id` |

Nama alternatif untuk data tugas dan sesi fokus dinormalisasi melalui Controller terkait. Sementara itu, nama alternatif filter diproses melalui `FilterTugasRequest` dan `FilterTugasService`.

Untuk integrasi baru, Frontend sebaiknya menggunakan nama field utama agar penamaan data tetap konsisten.

### 14.3 Pemetaan Struktur Response

Frontend harus membaca field sesuai struktur response dari masing-masing endpoint. Nama field, pembungkus response, dan struktur objek di dalamnya mengikuti implementasi Backend.

#### A. Response autentikasi

| Route | Bentuk Hasil | Keterangan |
|---|---|---|
| `POST /login` | Redirect | Berhasil login diarahkan ke Dashboard. Login gagal kembali ke halaman sebelumnya dengan pesan kesalahan. |
| `POST /register` | Redirect | Pendaftaran berhasil diarahkan ke halaman login. Pendaftaran gagal kembali dengan pesan kesalahan atau validasi. |
| `POST /logout` | Redirect | Session diakhiri dan pengguna diarahkan ke halaman login. |

Response autentikasi menggunakan mekanisme redirect dan flash message, bukan struktur JSON `success`, `message`, dan `data`.

#### B. Data tugas

Response tugas dari `GET /tasks`, `GET /tasks/{id}`, `POST /tasks`, `PATCH /tasks/{id}`, dan `PATCH /tasks/{id}/complete` menggunakan struktur utama:

| Field Response | Keterangan |
|---|---|
| `id` | ID tugas. |
| `title` | Judul tugas. |
| `course_name` | Nama mata kuliah. |
| `deadline` | Batas waktu tugas. |
| `estimated_minutes` | Estimasi waktu pengerjaan. |
| `remaining_minutes` | Sisa estimasi pengerjaan. |
| `work_type` | Jenis pekerjaan. |
| `priority` | Prioritas hasil perhitungan Backend. |
| `notes` | Catatan tugas. |
| `status` | Status penjadwalan tugas. |
| `load_ratio_percent` | Persentase rasio beban tugas. |
| `created_at` | Waktu pembuatan data. |
| `updated_at` | Waktu terakhir data diperbarui. |

Response penghapusan tugas menggunakan `data: null`.

Response daftar tugas memiliki pembungkus `success`, `message`, dan `data`, dengan `data` berupa array objek tugas.

#### C. Response filter tugas

`GET /tasks/filter` menghasilkan struktur:

| Field Response | Keterangan |
|---|---|
| `success` | Status keberhasilan request. |
| `message` | Pesan hasil proses. |
| `filter` | Parameter filter yang digunakan. |
| `jumlah_hasil` | Jumlah tugas yang ditemukan. |
| `data` | Daftar tugas hasil filter. |

Setiap objek tugas pada `data` memiliki field:

`id`, `title`, `course_name`, `deadline`, `estimated_minutes`, `remaining_minutes`, `work_type`, `priority`, `notes`, dan `status`.

Endpoint filter tidak menyertakan `load_ratio_percent`, `created_at`, dan `updated_at` seperti response CRUD tugas.

#### D. Data Dashboard

`GET /dashboard` menghasilkan halaman Dashboard dengan data yang disediakan melalui View, bukan response JSON.

| Variabel View | Isi Data |
|---|---|
| `pengguna` | Informasi pengguna yang sedang login. |
| `filterTugas` | Parameter filter yang digunakan. |
| `ringkasanTugas` | Jumlah total, aktif, selesai, dan berisiko. |
| `tugasAktif` | Daftar tugas aktif. |
| `tugasSelesai` | Daftar tugas selesai. |
| `tugasBerisiko` | Daftar tugas berisiko. |
| `jadwalTerdekat` | Jadwal terdekat atau `null`. |
| `jadwalMendatang` | Daftar jadwal mendatang. |
| `totalMenitFokus` | Total durasi fokus pengguna. |
| `menitFokusHariIni` | Total durasi fokus hari ini. |
| `jumlahSesiFokusHariIni` | Jumlah sesi fokus hari ini. |

Objek pada daftar tugas Dashboard menggunakan field:

`id`, `title`, `course_name`, `deadline`, `estimated_minutes`, `remaining_minutes`, `work_type`, `priority`, `notes`, dan `status`.

Objek `ringkasanTugas` berisi `total`, `aktif`, `selesai`, dan `berisiko`.

Objek jadwal pada Dashboard berisi `id`, `task_id`, `task_title`, `start_time`, `end_time`, dan `block_status`.

#### E. Response ketersediaan

`GET /availability` menghasilkan struktur:

| Field Response | Keterangan |
|---|---|
| `success` | Status keberhasilan request. |
| `message` | Pesan hasil proses. |
| `data.weekly` | Daftar ketersediaan mingguan. |
| `data.exceptions` | Daftar pengecualian ketersediaan. |

Objek pada `data.weekly` memuat data ketersediaan mingguan, termasuk `id`, `user_id`, `day_of_week`, `start_time`, dan `end_time`.

Objek pada `data.exceptions` memuat data pengecualian, termasuk `id`, `user_id`, `exception_date`, `is_available`, `start_time`, `end_time`, dan `reason`.

Response penambahan dan perubahan ketersediaan memiliki field:

`success`, `message`, `data`, dan `schedule`.

Response penghapusan ketersediaan memiliki field:

`success`, `message`, dan `schedule`.

Field `schedule` berisi hasil penyusunan ulang jadwal yang dijelaskan pada bagian berikutnya.

#### F. Response jadwal

`GET /schedule` menghasilkan:

| Field Response | Keterangan |
|---|---|
| `success` | Status keberhasilan request. |
| `message` | Pesan hasil proses. |
| `data` | Daftar blok jadwal pengguna. |

Setiap objek blok jadwal berisi:

`id`, `task_id`, `task_title`, `start_time`, `end_time`, dan `block_status`.

`POST /schedule/rebuild` menghasilkan:

| Field Response | Keterangan |
|---|---|
| `success` | Status keberhasilan request. |
| `message` | Pesan hasil penyusunan ulang. |
| `blocks_created` | Jumlah blok baru yang dibuat. |
| `tasks` | Hasil penjadwalan untuk setiap tugas. |
| `data` | Daftar blok jadwal setelah penyusunan ulang. |

Setiap objek pada `tasks` berisi `task_id`, `status`, `scheduled_minutes`, dan `remaining_minutes`.

#### G. Response rekomendasi Pomodoro

`GET /focus-sessions/recommendations` menghasilkan:

| Field Response | Keterangan |
|---|---|
| `success` | Status keberhasilan request. |
| `message` | Pesan hasil proses. |
| `data` | Daftar rekomendasi Pomodoro untuk tugas. |

Setiap objek pada `data` memiliki:

- `task`: informasi tugas yang dinilai.
- `recommended_methods`: daftar metode Pomodoro yang direkomendasikan.

Objek `task` berisi `id`, `title`, `course_name`, `deadline`, `remaining_minutes`, `work_type`, `priority`, `load_ratio_percent`, dan `available_minutes_until_deadline`.

Setiap objek dalam `recommended_methods` memiliki informasi metode, durasi fokus dan istirahat, rentang durasi, jumlah siklus, deskripsi, `score`, serta `reason`.

#### H. Response riwayat dan proses sesi fokus

Struktur objek sesi fokus:

| Field Response | Keterangan |
|---|---|
| `id` | ID sesi fokus. |
| `task_id` | ID tugas terkait. |
| `task_title` | Judul tugas terkait. |
| `schedule_block_id` | ID blok jadwal terkait. |
| `started_at` | Waktu mulai sesi. |
| `ended_at` | Waktu selesai sesi atau `null` jika belum selesai. |
| `duration_minutes` | Durasi sesi dalam menit. |
| `method` | Metode Pomodoro yang digunakan. |
| `session_status` | Status sesi fokus. |
| `pomodoro` | Detail konfigurasi metode Pomodoro. |

Pemetaan response setiap proses:

| Route | Field Response Utama |
|---|---|
| `GET /focus-sessions` | `success`, `message`, `data`, `active_session` |
| `GET /focus-sessions/recommendations` | `success`, `message`, `data` |
| `POST /focus-sessions` | `success`, `message`, `data` |
| `PATCH /focus-sessions/{id}/complete` | `success`, `message`, `data.session`, `data.duration_minutes`, `data.task` |
| `PATCH /focus-sessions/{id}/cancel` | `success`, `message`, `data` |
| `DELETE /focus-sessions/{id}` | `success`, `message`, `data` |

Pada `GET /focus-sessions`, `data` berisi daftar riwayat sesi dan `active_session` berisi sesi yang sedang berlangsung atau `null`.

Pada proses penyelesaian sesi, `data.session` berisi objek sesi yang telah selesai, `data.duration_minutes` berisi durasi yang dihitung Backend, dan `data.task` berisi informasi tugas setelah progres diperbarui.

Response penghapusan sesi menggunakan `data: null`.

### 14.4 Ketentuan Kesesuaian Data

Ketentuan berikut harus dipertahankan selama proses integrasi:

1. Nama file Frontend, nama variabel, parameter request, dan field response harus diselaraskan dengan implementasi Backend yang tercantum pada bagian ini.
2. Frontend tidak boleh mengirim `user_id` sebagai penentu kepemilikan data. Backend mengambil identitas pengguna melalui Session login.
3. `priority` dihitung otomatis oleh Backend dan tidak boleh dikirim sebagai input pembuatan atau perubahan tugas. `status` penjadwalan juga dikelola Backend.
4. Untuk menandai tugas selesai, Frontend menggunakan `PATCH /tasks/{id}/complete`.
5. Untuk menyelesaikan atau membatalkan sesi fokus, Frontend menggunakan route khusus yang telah disediakan.
6. Perubahan data ketersediaan akan memicu penyusunan ulang jadwal melalui Backend. Frontend menggunakan hasil response `schedule` untuk memperbarui informasi jadwal.
7. Untuk memulai sesi fokus, Frontend harus menggunakan tugas dan blok jadwal yang valid serta metode yang termasuk dalam rekomendasi Backend.
8. Seluruh route selain route publik autentikasi memerlukan Session login sesuai middleware `auth`.
9. Request yang mengubah data harus mengikuti perlindungan CSRF pada jalur Web Laravel.
10. Endpoint yang menghasilkan JSON harus ditangani sebagai response JSON. Jangan menyamakan redirect autentikasi, View Dashboard, dan response JSON endpoint fitur.
11. Jika terdapat perubahan nama field, parameter, route, struktur response, atau nama file pada salah satu bagian, dokumentasi pemetaan ini harus diperbarui agar kedua bagian tetap sesuai.

### 14.5 Referensi File Backend

Daftar berikut menunjukkan file Backend yang menjadi acuan ketika melakukan integrasi dan pemeriksaan kesesuaian data.

| Nama File | Kegunaan |
|---|---|
| `web.php` | Pemetaan URL, HTTP method, middleware, dan Controller yang menangani request Web. |
| `AutentikasiController.php` | Menangani proses login dan logout. |
| `AutentikasiService.php` | Menjalankan autentikasi dan pengelolaan Session. |
| `PendaftaranController.php` | Memvalidasi dan menangani pendaftaran pengguna. |
| `PendaftaranService.php` | Memproses pembuatan akun pengguna. |
| `DashboardController.php` | Menyiapkan data untuk halaman Dashboard. |
| `DashboardService.php` | Menggabungkan ringkasan tugas, jadwal, dan aktivitas fokus. |
| `FilterTugasController.php` | Menangani request filter tugas dan menghasilkan JSON. |
| `FilterTugasRequest.php` | Memvalidasi parameter filter tugas dan Dashboard. |
| `FilterTugasService.php` | Memproses filter dan pengurutan data tugas. |
| `TugasController.php` | Menangani CRUD, penyelesaian, dan response data tugas. |
| `TugasService.php` | Menjalankan operasi pengelolaan tugas dan progresnya. |
| `PenilaianTugasService.php` | Menghitung prioritas, rasio beban, dan penilaian tugas. |
| `KetersediaanController.php` | Menangani request pengelolaan ketersediaan. |
| `KetersediaanService.php` | Mengelola data ketersediaan mingguan dan pengecualian tanggal. |
| `JadwalController.php` | Menangani pengambilan dan penyusunan ulang jadwal. |
| `PenjadwalanService.php` | Menjalankan proses penyusunan dan sinkronisasi jadwal. |
| `SesiPomodoroController.php` | Menangani request rekomendasi dan pengelolaan sesi fokus. |
| `SesiPomodoroService.php` | Menjalankan proses rekomendasi, pembuatan, penyelesaian, pembatalan, dan penghapusan sesi. |
| `MetodePomodoro.php` | Menyediakan konfigurasi metode Pomodoro. |
| `Task.php` | Merepresentasikan data tugas. |
| `AvailabilityWeekly.php` | Merepresentasikan data ketersediaan mingguan. |
| `AvailabilityException.php` | Merepresentasikan data pengecualian ketersediaan. |
| `ScheduleBlock.php` | Merepresentasikan blok jadwal. |
| `FocusSession.php` | Merepresentasikan data sesi fokus. |
| `User.php` | Merepresentasikan akun pengguna dan relasi data pengguna. |
| `api-contract.md` | Kontrak integrasi untuk jalur REST API yang dibahas pada bagian 15. |

Nama dan lokasi file Frontend pada kolom pemetaan tetap mengikuti repository Frontend yang digunakan oleh tim. Perubahan implementasi Backend maupun kesepakatan integrasi baru harus diselaraskan dengan dokumentasi ini agar pemetaan tetap menjadi acuan bersama.


## 15. Panduan Integrasi untuk REST API Developer

Dokumentasi endpoint berada pada:

```text
docs/api-contract.md
```

File tersebut menjadi acuan komunikasi antara Backend dan REST API Developer.

### 15.1 Isi Kontrak API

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

Endpoint yang tertulis pada kontrak API tidak otomatis menjadi route aktif. Implementasi route API tetap perlu dilakukan dan diperiksa pada `routes/api.php`.

### 15.2 Penggunaan Service oleh API

Service yang tersedia pada Backend merupakan tempat implementasi logika bisnis. API Controller dapat memanggil Service yang relevan tanpa membuat ulang logika bisnis.

| Kebutuhan API | Service yang dapat digunakan |
|---|---|
| Pendaftaran akun | `PendaftaranService` jika sesuai dengan mekanisme API yang disepakati |
| Autentikasi | `AutentikasiService` atau alur autentikasi API yang telah disepakati |
| Pengelolaan tugas | `TugasService` |
| Penilaian tugas | `PenilaianTugasService`, melalui proses yang sesuai |
| Filter tugas | `FilterTugasService` |
| Ketersediaan waktu | `KetersediaanService` |
| Penjadwalan | `PenjadwalanService` |
| Sesi fokus | `SesiPomodoroService` |
| Ringkasan Dashboard | `DashboardService` |

Tidak semua API Controller harus memanggil seluruh Service. Pemilihan Service mengikuti kebutuhan masing-masing endpoint.

### 15.3 Tanggung Jawab REST API Developer

- Tidak membuat ulang logika bisnis yang sudah ditangani Service.
- Tidak mengubah struktur Service tanpa koordinasi dengan Backend.
- Membuat API Controller yang menangani request, autentikasi/otorisasi API, dan response JSON.
- Memastikan parameter dan response mengikuti `docs/api-contract.md`.
- Mengomunikasikan kebutuhan proses yang belum disediakan oleh Service kepada Backend.
- Menguji agar aturan bisnis Web dan REST API tetap konsisten.

### 15.4 Catatan Autentikasi API

Mekanisme autentikasi REST API harus mengikuti konfigurasi dan kesepakatan pada kontrak API. Jangan menyamakan Session `pengguna_login` milik Web dengan mekanisme autentikasi REST API tanpa memastikan keduanya memang terintegrasi.

---

**Tujuan struktur Backend ini adalah menjaga agar logika bisnis KuyFokus memiliki satu implementasi yang terpusat, sementara Web dan REST API dapat menyediakan jalur komunikasi yang berbeda untuk mengakses fitur yang sama.**