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

### 1.3 Peta Arsitektur dan Alur Kerja Backend KuyFokus

Bagian ini menjelaskan hubungan antarclass dan alur kerja Backend KuyFokus. Tujuannya agar setiap anggota dapat mengetahui fungsi masing-masing file, memahami hubungan antara Controller, Service, dan Model, serta mengetahui method yang saling memanggil dalam proses aplikasi.

#### 1.3.1 Gambaran Umum Alur Backend

Backend KuyFokus menggunakan alur utama berikut:

```text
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
     v
Model
     |
     v
Database
```

Penjelasan setiap bagian:

| Bagian | Fungsi |
|---|---|
| `web.php` | Mendaftarkan URL, HTTP method, dan Controller yang menangani request. |
| Controller | Menerima request, melakukan validasi input, mengambil identitas pengguna, memanggil Service, dan mengembalikan response. |
| Service | Menjalankan logika bisnis, mengatur proses antarfitur, serta membaca dan mengubah data melalui Model. |
| Model | Merepresentasikan tabel database, atribut, tipe data, dan hubungan antartabel. |
| Database | Menyimpan seluruh data aplikasi. |

**Cara membaca hubungan kode:**

- Panah dari Controller menuju Service menunjukkan Service yang dipanggil oleh Controller.
- Panah dari Service menuju Service lain menunjukkan adanya ketergantungan atau pemanggilan fungsi antar-Service.
- Panah menuju Model menunjukkan penggunaan Model untuk membaca atau mengubah data database.
- Panah putus-putus menunjukkan hubungan pewarisan (*inheritance*).

#### 1.3.2 Peta Hubungan Seluruh Class

Diagram berikut menunjukkan hubungan utama antarclass Backend KuyFokus, mulai dari request Frontend hingga proses pengolahan data.

```mermaid
flowchart TB
    FE["Frontend"]
    ROUTE["web.php"]

    FE --> ROUTE

    subgraph CONTROLLERS["CONTROLLER"]
        BASE["Controller.php"]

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
```

**Catatan:** Diagram menunjukkan dependency dan alur utama, bukan berarti seluruh method dalam suatu class selalu dijalankan pada setiap request.

#### 1.3.3 Hubungan Controller dan Service

Controller bertugas menjadi penghubung antara request dan proses bisnis. Setiap Controller menggunakan Service sesuai dengan tanggung jawab fiturnya.

| Controller | Service yang Digunakan | Method Utama dan Tanggung Jawab |
|---|---|---|
| `AutentikasiController.php` | `AutentikasiService` | `login()` menangani proses login. `logout()` menangani proses keluar dari akun. |
| `PendaftaranController.php` | `PendaftaranService` | `store()` memvalidasi data pendaftaran dan meminta Service membuat akun pengguna. |
| `TugasController.php` | `TugasService`, `PenilaianTugasService` | `index()`, `store()`, `show()`, `update()`, `tandaiSelesai()`, dan `destroy()` menangani CRUD tugas. Method internalnya juga menyediakan data tugas dan membantu proses penilaian serta perubahan sisa estimasi. |
| `FilterTugasController.php` | `FilterTugasService` | `index()` menerima parameter filter. `filterkanDaftarTugas()` digunakan untuk memfilter data berbentuk array. |
| `KetersediaanController.php` | `KetersediaanService`, `PenjadwalanService` | Mengelola ketersediaan mingguan dan pengecualian tanggal. Setelah perubahan ketersediaan, Controller meminta penyusunan ulang jadwal. |
| `JadwalController.php` | `PenjadwalanService` | `index()` mengambil jadwal. `rekomendasi()` menjalankan penyusunan ulang jadwal. |
| `SesiPomodoroController.php` | `SesiPomodoroService` | `index()` mengambil riwayat sesi. `rekomendasi()` mengambil rekomendasi metode. `store()` memulai sesi. `selesaikan()`, `batalkan()`, dan `destroy()` mengelola siklus sesi. |
| `DashboardController.php` | `DashboardService` | `index()` mengambil informasi pengguna, meminta ringkasan dashboard, dan mengirimkan data ke view `dashboard`. |

**Parent Controller**

`Controller.php` merupakan Parent Controller yang diwarisi oleh seluruh Controller fitur.

| Method | Kegunaan |
|---|---|
| `penggunaSaatIni()` | Mengambil informasi pengguna yang sedang login, meliputi ID, nama, dan email. |
| `idPenggunaSaatIni()` | Mengambil ID pengguna yang sedang login. |
| `responsTidakTerautentikasi()` | Menghasilkan response JSON ketika pengguna belum login dengan HTTP 401. |
| `responsTidakDitemukan()` | Menghasilkan response JSON ketika data tidak ditemukan dengan HTTP 404. |

Method tersebut digunakan oleh Controller turunan untuk menghindari penulisan logika umum yang berulang.

#### 1.3.4 Peta Hubungan dan Pemanggilan Method Antar-Class

Bagian ini memperlihatkan hubungan pemanggilan method di dalam Backend KuyFokus. Setiap diagram menunjukkan urutan proses dari method awal, method yang dipanggil, hingga hasil prosesnya.

Dengan memahami diagram ini, anggota dapat mengetahui bahwa satu proses tidak selalu dikerjakan oleh satu class. Beberapa method dari Controller dan Service dapat saling bekerja sama untuk menyelesaikan satu fitur.

**A. Peta Hubungan Utama Antar-Service**

Diagram berikut menunjukkan hubungan pemanggilan method antar-Service. Nama method yang terdapat pada garis menunjukkan fungsi yang digunakan untuk menghubungkan kedua Service.

```mermaid
flowchart TD
    TASK["TugasService"]
    ASSESS["PenilaianTugasService"]
    AVAIL["KetersediaanService"]
    PLANNER["PenjadwalanService"]
    POMO["SesiPomodoroService"]
    DASH["DashboardService"]
    FILTER["FilterTugasService"]

    TASK -->|"nilaiDataTugas()<br/>nilaiDenganKapasitas()"| ASSESS
    TASK -->|"susunUlang()"| PLANNER

    ASSESS -->|"hitungTotalMenitLuangSampaiDeadline()"| AVAIL

    PLANNER -->|"perbaruiPrioritas()<br/>nilaiTugas()"| ASSESS
    PLANNER -->|"ambilSlotHarian()"| AVAIL

    POMO -->|"cariTugas()<br/>kurangiSisaEstimasi()<br/>tambahkanKembaliSisaEstimasi()"| TASK
    POMO -->|"nilaiTugas()"| ASSESS
    POMO -->|"ambilBlokUntukTugas()<br/>susunUlang()"| PLANNER

    DASH -->|"daftarJadwal()"| PLANNER
    DASH -->|"totalMenitFokus()<br/>totalMenitFokusHariIni()<br/>jumlahSesiFokusHariIni()"| POMO

    FILTER -->|"Query dan pengolahan filter"| TASK
```

Penjelasan hubungan:

| Pemanggil | Method yang Dipanggil | Tujuan |
|---|---|---|
| `TugasService` | `PenilaianTugasService.nilaiDataTugas()` | Menghitung penilaian awal saat tugas dibuat. |
| `TugasService` | `PenilaianTugasService.nilaiDenganKapasitas()` | Menghitung penilaian berdasarkan data dan kapasitas waktu yang tersedia. |
| `TugasService` | `PenjadwalanService.susunUlang()` | Menyusun ulang jadwal setelah perubahan tugas. |
| `PenilaianTugasService` | `KetersediaanService.hitungTotalMenitLuangSampaiDeadline()` | Mendapatkan total waktu luang untuk menghitung rasio beban tugas. |
| `PenjadwalanService` | `PenilaianTugasService.perbaruiPrioritas()` | Memperbarui prioritas tugas sebelum proses penjadwalan. |
| `PenjadwalanService` | `PenilaianTugasService.nilaiTugas()` | Mengambil hasil penilaian tugas untuk proses penyusunan jadwal. |
| `PenjadwalanService` | `KetersediaanService.ambilSlotHarian()` | Mendapatkan slot waktu luang untuk menempatkan tugas. |
| `SesiPomodoroService` | `TugasService.cariTugas()` | Mengambil tugas yang akan dikerjakan. |
| `SesiPomodoroService` | `TugasService.kurangiSisaEstimasi()` | Mengurangi sisa estimasi setelah sesi fokus selesai. |
| `SesiPomodoroService` | `TugasService.tambahkanKembaliSisaEstimasi()` | Mengembalikan estimasi ketika sesi selesai dihapus. |
| `SesiPomodoroService` | `PenjadwalanService.ambilBlokUntukTugas()` | Mengambil blok jadwal yang digunakan untuk memulai sesi. |
| `SesiPomodoroService` | `PenjadwalanService.susunUlang()` | Memperbarui jadwal setelah sesi selesai, dibatalkan, atau dihapus. |
| `DashboardService` | Method statistik `SesiPomodoroService` | Mengambil informasi aktivitas fokus untuk ditampilkan pada dashboard. |
| `DashboardService` | `PenjadwalanService.daftarJadwal()` | Memperbarui sinkronisasi jadwal dan mengambil informasi jadwal. |

`FilterTugasService` mengolah data tugas menggunakan Model `Task`. Service ini tidak memiliki dependency langsung dengan Service lainnya.

---

**B. Alur Pembuatan dan Perubahan Tugas**

Proses pengelolaan tugas melibatkan tiga Service utama, yaitu `TugasService`, `PenilaianTugasService`, dan `PenjadwalanService`.

```mermaid
flowchart TD
    A["TugasController.store()"]
    B["TugasService.buatTugas()"]
    C["PenilaianTugasService.nilaiDataTugas()"]
    D["PenilaianTugasService.nilaiTugas()"]
    E["KetersediaanService.hitungTotalMenitLuangSampaiDeadline()"]
    F["PenilaianTugasService.nilaiDenganKapasitas()"]
    G["hitungRasioBeban()"]
    H["klasifikasiPrioritas()"]
    I["hitungSkorUrgensi()"]
    J["Task disimpan"]
    K["TugasService.normalisasiJenisPekerjaan()"]
    L["PenjadwalanService.susunUlang()"]
    M["TugasController mengembalikan response"]

    A --> B
    B --> C --> D --> E --> F
    F --> G
    F --> H
    F --> I
    G --> J
    H --> J
    I --> J
    B --> K
    K --> J
    J --> L --> M
```

Urutan proses:

1. `TugasController.store()` menerima dan memvalidasi data tugas.
2. `TugasService.buatTugas()` membentuk data tugas baru.
3. `PenilaianTugasService.nilaiDataTugas()` meminta perhitungan penilaian awal.
4. `nilaiTugas()` mengambil total menit luang melalui `KetersediaanService`.
5. `nilaiDenganKapasitas()` menghitung rasio beban, prioritas, status penilaian, dan skor urgensi.
6. `TugasService` menyimpan tugas dengan `remaining_minutes` yang diinisialisasi sama dengan `estimated_minutes`.
7. `PenjadwalanService.susunUlang()` membuat jadwal berdasarkan tugas dan waktu luang pengguna.

**Hubungan saat memperbarui tugas:**

```mermaid
flowchart TD
    A["TugasController.update()"]
    B["TugasService.perbaruiTugas()"]
    C["cariTugas()"]
    D{"Mengubah deadline,<br/>estimasi, atau work_type?"}
    E["pastikanTugasTidakSedangBerjalan()"]
    F["normalisasiStatus()"]
    G["Perbarui data Task"]
    H["Hitung penilaian jika diperlukan"]
    I["PenjadwalanService.susunUlang()"]
    J["Response data tugas"]

    A --> B --> C --> D
    D -->|"Ya"| E --> F
    D -->|"Tidak"| F
    F --> G --> H --> I --> J
```

Apabila pengguna mengirim status `Selesai`, proses diarahkan ke `TugasService.tandaiSelesai()`. Prioritas tidak dapat diubah langsung melalui request karena dihitung otomatis oleh Backend.

Method pengelolaan tugas lainnya:

| Method | Hubungan Pemanggilan |
|---|---|
| `tandaiSelesai()` | `pastikanTugasTidakSedangBerjalan()` → mengubah status menjadi selesai → `PenjadwalanService.susunUlang()`. |
| `hapusTugas()` | `cariTugas()` → `pastikanTugasTidakSedangBerjalan()` → menghapus relasi `focusSessions()` dan `scheduleBlocks()` → `PenjadwalanService.susunUlang()`. |
| `kurangiSisaEstimasi()` | `cariTugas()` → `normalisasiStatus()` → memperbarui `remaining_minutes` → penyusunan ulang jadwal jika diperlukan. |
| `tambahkanKembaliSisaEstimasi()` | `cariTugas()` → `normalisasiStatus()` → menambahkan kembali `remaining_minutes` → penyusunan ulang jadwal jika diperlukan. |

---

**C. Alur Perhitungan Penilaian dan Ketersediaan**

Kedua Service ini saling terhubung. `PenilaianTugasService` membutuhkan informasi kapasitas waktu dari `KetersediaanService`.

```mermaid
flowchart TD
    A["PenilaianTugasService.nilaiTugas()"]
    B["KetersediaanService.hitungTotalMenitLuangSampaiDeadline()"]
    C["KetersediaanService.ambilSlotHarian()"]
    D{"Ada pengecualian<br/>pada tanggal tersebut?"}
    E["Gunakan AvailabilityException"]
    F["Gunakan AvailabilityWeekly"]
    G["kurangiBlokTerpakai()"]
    H["Slot waktu luang harian"]
    I["Total menit luang sampai deadline"]
    J["PenilaianTugasService.nilaiDenganKapasitas()"]
    K["hitungRasioBeban()"]
    L["klasifikasiPrioritas()"]
    M["hitungSkorUrgensi()"]
    N["Hasil penilaian tugas"]

    A --> B --> C --> D
    D -->|"Ya"| E
    D -->|"Tidak"| F
    E --> G
    F --> G
    G --> H --> I --> J
    J --> K
    J --> L
    J --> M
    K --> N
    L --> N
    M --> N
```

Penjelasan method yang terlibat:

| Method | Fungsi |
|---|---|
| `KetersediaanService.hitungTotalMenitLuangSampaiDeadline()` | Menghitung total kapasitas waktu luang dari hari ini sampai deadline. Method ini memanggil `ambilSlotHarian()` untuk setiap tanggal dalam rentang tersebut. |
| `KetersediaanService.ambilSlotHarian()` | Mengambil sumber waktu luang berdasarkan pengecualian tanggal atau pola mingguan. |
| `KetersediaanService.kurangiBlokTerpakai()` | Mengurangi slot waktu luang dengan blok jadwal yang sudah digunakan. |
| `KetersediaanService.normalisasiJam()` | Memvalidasi format jam ketika menyimpan atau memperbarui ketersediaan. |
| `PenilaianTugasService.nilaiDenganKapasitas()` | Menggabungkan data tugas dan kapasitas waktu untuk menghasilkan penilaian. |
| `PenilaianTugasService.hitungRasioBeban()` | Menghitung persentase rasio beban tugas. |
| `PenilaianTugasService.klasifikasiPrioritas()` | Menentukan prioritas berdasarkan rasio beban dan waktu tersisa sampai deadline. |
| `PenilaianTugasService.hitungSkorUrgensi()` | Menghasilkan skor urgensi berdasarkan prioritas, rasio beban, dan deadline. |

Hasil penilaian digunakan kembali oleh `TugasService`, `PenjadwalanService`, dan `SesiPomodoroService`.

---

**D. Alur Penyusunan Jadwal**

`PenjadwalanService` merupakan pusat pengaturan blok jadwal. Service ini menghubungkan hasil penilaian tugas dengan slot waktu luang dari `KetersediaanService`.

```mermaid
flowchart TD
    A["PenjadwalanService.susunUlang()"]
    B["sinkronkanStatusBlok()"]
    C["Ambil blok yang terkunci"]
    D["Ambil tugas aktif"]
    E["PenilaianTugasService.perbaruiPrioritas()"]
    F["Urutkan tugas berdasarkan prioritas"]
    G["PenilaianTugasService.nilaiTugas()"]
    H["KetersediaanService.ambilSlotHarian()"]
    I{"Jenis Pekerjaan?"}
    J["jadwalkanSprint()"]
    K["hitungDurasiBlokSprint()"]
    L["jadwalkanFlexible()"]
    M["buatBlok()"]
    N["Perbarui status tugas"]
    O["formatBlok()"]
    P["Hasil penyusunan jadwal"]

    A --> B --> C --> D --> E --> F
    F --> G --> H --> I
    I -->|"Sprint"| J --> K --> M
    I -->|"Flexible"| L --> M
    M --> N --> O --> P
```

Penjelasan method:

| Method | Memanggil Method | Fungsi |
|---|---|---|
| `daftarJadwal()` | `sinkronkanStatusBlok()`, `susunUlang()` jika diperlukan, `formatBlok()` | Mengambil daftar blok jadwal setelah memastikan statusnya sesuai waktu. |
| `susunUlang()` | `sinkronkanStatusBlok()`, `PenilaianTugasService.perbaruiPrioritas()`, `PenilaianTugasService.nilaiTugas()`, `KetersediaanService.ambilSlotHarian()`, `jadwalkanSprint()`, `jadwalkanFlexible()`, `formatBlok()` | Menjalankan proses penyusunan ulang seluruh jadwal pengguna. |
| `jadwalkanSprint()` | `hitungDurasiBlokSprint()`, `buatBlok()` | Mencari satu slot utuh untuk tugas Sprint. |
| `jadwalkanFlexible()` | `buatBlok()` | Membagi tugas Flexible menjadi beberapa blok fokus maksimal 25 menit. |
| `ambilBlokUntukTugas()` | `sinkronkanStatusBlok()`, `susunUlang()` jika diperlukan | Mengambil blok yang sesuai dengan tugas dan kebutuhan sesi fokus. |
| `sinkronkanStatusBlok()` | Query `FocusSession` dan `ScheduleBlock` | Menyesuaikan status blok yang terjadwal atau sedang berjalan. |
| `buatBlok()` | Model `ScheduleBlock` | Menyimpan blok jadwal baru ke database. |

Blok yang sedang berjalan dan sudah selesai dipertahankan saat proses penyusunan ulang. Blok lain dapat dihitung kembali berdasarkan kondisi terbaru.

---

**E. Alur Rekomendasi dan Pengelolaan Sesi Pomodoro**

`SesiPomodoroService` menghubungkan penilaian tugas, blok jadwal, dan aktivitas fokus pengguna.

**1. Meminta rekomendasi metode**

```mermaid
flowchart TD
    A["SesiPomodoroController.rekomendasi()"]
    B["SesiPomodoroService.rekomendasiMetode()"]
    C["PenilaianTugasService.nilaiTugas()"]
    D["susunRekomendasiMetode()"]
    E["detailMetodePomodoro()"]
    F["alasanRekomendasi()"]
    G["Urutkan berdasarkan score"]
    H["Ambil maksimal 3 metode"]
    I["Response rekomendasi"]

    A --> B --> C --> D
    D --> E
    D --> F
    E --> G
    F --> G
    G --> H --> I
```

`rekomendasiMetode()` dapat menerima `task_ids` untuk menentukan tugas yang ingin dinilai. Jika ID tidak dikirim, BE mengambil seluruh tugas aktif yang masih memiliki sisa estimasi.

Setiap tugas mendapatkan objek `task` dan daftar `recommended_methods`.

**2. Memulai sesi fokus**

```mermaid
flowchart TD
    A["SesiPomodoroController.store()"]
    B["SesiPomodoroService.mulaiSesi()"]
    C["sesiBerjalan()"]
    D{"Ada sesi aktif?"}
    E["TugasService.cariTugas()"]
    F["PenilaianTugasService.nilaiTugas()"]
    G["susunRekomendasiMetode()"]
    H["PenjadwalanService.ambilBlokUntukTugas()"]
    I{"Tugas, metode, dan blok valid?"}
    J["Simpan FocusSession"]
    K["formatSesi()"]
    L["Response sesi"]

    A --> B --> C --> D
    D -->|"Ya"| X["Tolak memulai sesi baru"]
    D -->|"Tidak"| E --> F --> G --> H --> I
    I -->|"Tidak"| X
    I -->|"Ya"| J --> K --> L
```

Sebelum sesi dibuat, BE memeriksa:
- Tidak ada sesi lain yang sedang berjalan.
- Tugas masih aktif dan memiliki sisa estimasi.
- Metode yang dipilih termasuk metode rekomendasi.
- Blok jadwal sedang berjalan dan masih memiliki waktu yang cukup.
- Metode yang digunakan sesuai batas durasi jenis pekerjaan.

**3. Menyelesaikan sesi fokus**

```mermaid
flowchart TD
    A["SesiPomodoroController.selesaikan()"]
    B["SesiPomodoroService.selesaikanSesi()"]
    C["Hitung durasi aktual sesi"]
    D["Perbarui FocusSession menjadi Selesai"]
    E["TugasService.kurangiSisaEstimasi()"]
    F["TugasService.cariTugas()"]
    G["Perbarui blok jadwal"]
    H["PenjadwalanService.susunUlang()"]
    I["formatSesi()"]
    J["formatTugas()"]
    K["Response hasil sesi"]

    A --> B --> C --> D --> E --> F
    F --> G --> H
    H --> I
    H --> J
    I --> K
    J --> K
```

Durasi sesi yang digunakan untuk mengurangi estimasi dihitung oleh Backend. FE tidak perlu mengirimkan `duration_minutes` sebagai nilai penyelesaian.

**4. Membatalkan dan menghapus sesi**

| Method Utama | Urutan Pemanggilan | Hasil |
|---|---|---|
| `batalkanSesi()` | Memeriksa sesi → memperbarui `session_status` menjadi `Batal` → memperbarui blok jadwal → `PenjadwalanService.susunUlang()` | Sesi tidak dihitung sebagai durasi fokus dan tidak mengurangi estimasi tugas. |
| `hapusSesi()` | Mengambil sesi → memeriksa status → jika selesai memanggil `TugasService.tambahkanKembaliSisaEstimasi()` → menghapus sesi → `PenjadwalanService.susunUlang()` | Riwayat sesi dihapus. Jika sesi sebelumnya selesai, kontribusi durasinya dikembalikan ke estimasi tugas. |

**5. Pengambilan statistik fokus**

Method statistik tidak bergantung pada method pengelolaan sesi lainnya. Ketiganya melakukan query berdasarkan data `FocusSession`.

| Method | Fungsi |
|---|---|
| `totalMenitFokus()` | Menghitung total durasi seluruh sesi yang berstatus `Selesai`. |
| `totalMenitFokusHariIni()` | Menghitung total durasi sesi selesai berdasarkan waktu penyelesaian hari ini. |
| `jumlahSesiFokusHariIni()` | Menghitung jumlah sesi selesai yang berakhir pada hari ini. |

---

**F. Alur Filter dan Pengurutan Tugas**

`FilterTugasController` menerima parameter filter dan meneruskannya kepada `FilterTugasService`.

```mermaid
flowchart TD
    A["FilterTugasController.index()"]
    B["ambilParameterFilter()"]
    C["nilaiFilter()"]
    D["FilterTugasService.daftarTugasTerfilter()"]
    E["terapkanFilter()"]
    F["ambilNilai()"]
    G["normalisasiStatus()"]
    H["normalisasiJenisPekerjaan()"]
    I["normalisasiPrioritas()"]
    J["terapkanPengurutan()"]
    K["Hasil daftar tugas"]

    A --> B --> C --> D --> E
    E --> F
    F --> G
    F --> H
    F --> I
    E --> J
    J --> F
    J --> K
```

Hubungan method:

| Method | Memanggil Method | Fungsi |
|---|---|---|
| `daftarTugasTerfilter()` | `terapkanFilter()`, `terapkanPengurutan()` | Mengambil tugas berdasarkan pengguna dan menerapkan filter serta pengurutan. |
| `terapkanFilter()` | `ambilNilai()`, `normalisasiStatus()`, `normalisasiJenisPekerjaan()`, `normalisasiPrioritas()` | Mengolah seluruh parameter filter. |
| `terapkanPengurutan()` | `ambilNilai()` | Menentukan kolom dan arah pengurutan. |
| `filterArray()` | `ambilNilai()`, method normalisasi | Memproses filter terhadap data tugas yang sudah berbentuk array. |

Filter dapat dilakukan melalui status, mata kuliah, jenis pekerjaan, prioritas, kata kunci, dan rentang deadline.

---

**G. Alur Pengambilan Data Dashboard**

`DashboardService` tidak menghitung semua informasi sendiri. Service ini mengambil hasil dari Service lain dan menggabungkannya menjadi data dashboard.

```mermaid
flowchart TD
    A["DashboardController.index()"]
    B["DashboardService.ringkasan()"]
    C["PenjadwalanService.daftarJadwal()"]
    D["sinkronkanStatusBlok()"]
    E["Query Task"]
    F["normalisasiDeadline()"]
    G["formatTugas()"]
    H["Query ScheduleBlock"]
    I["Penjadwalan terdekat"]
    J["SesiPomodoroService.totalMenitFokus()"]
    K["SesiPomodoroService.totalMenitFokusHariIni()"]
    L["SesiPomodoroService.jumlahSesiFokusHariIni()"]
    M["Gabungkan ringkasan dashboard"]
    N["View dashboard"]

    A --> B
    B --> C --> D
    B --> E --> F --> G
    B --> H --> I
    B --> J
    B --> K
    B --> L
    D --> M
    G --> M
    I --> M
    J --> M
    K --> M
    L --> M
    M --> N
```

Method yang digunakan:

| Method | Memanggil Method | Fungsi |
|---|---|---|
| `DashboardService.ringkasan()` | `PenjadwalanService.daftarJadwal()` | Menyinkronkan dan mengambil informasi jadwal. |
| `DashboardService.ringkasan()` | `SesiPomodoroService.totalMenitFokus()` | Mengambil total durasi fokus. |
| `DashboardService.ringkasan()` | `SesiPomodoroService.totalMenitFokusHariIni()` | Mengambil durasi fokus hari ini. |
| `DashboardService.ringkasan()` | `SesiPomodoroService.jumlahSesiFokusHariIni()` | Mengambil jumlah sesi selesai hari ini. |
| `normalisasiDeadline()` | Digunakan oleh `ringkasan()` dan `formatTugas()` | Memastikan tanggal deadline dapat diproses dan ditampilkan dengan format yang sesuai. |
| `formatTugas()` | `normalisasiDeadline()` | Membentuk data tugas menjadi array untuk dashboard. |

---

**H. Alur Autentikasi dan Pendaftaran**

Kedua proses ini lebih sederhana karena tidak membutuhkan hubungan dengan Service penjadwalan atau Pomodoro.

```mermaid
flowchart TD
    A["AutentikasiController.login()"]
    B["Request validation"]
    C["AutentikasiService.login()"]
    D["Auth.guard('web').attempt()"]
    E{"Login berhasil?"}
    F["Regenerasi session"]
    G["Redirect dashboard"]

    A --> B --> C --> D --> E
    E -->|"Ya"| F --> G
    E -->|"Tidak"| H["Kembali ke halaman login"]

    I["PendaftaranController.store()"]
    J["Request validation"]
    K["PendaftaranService.daftar()"]
    L["Periksa email pada User"]
    M["User.create()"]
    N["Redirect login"]

    I --> J --> K --> L --> M --> N
```

| Class dan Method | Hubungan |
|---|---|
| `AutentikasiController.login()` | Memanggil `AutentikasiService.login()`. |
| `AutentikasiService.login()` | Memanggil `Auth::guard('web')->attempt()`. |
| `AutentikasiController.logout()` | Memanggil `AutentikasiService.logout()`. |
| `PendaftaranController.store()` | Memanggil `PendaftaranService.daftar()`. |
| `PendaftaranService.daftar()` | Memeriksa email melalui Model `User`, kemudian menggunakan `User.create()` apabila email belum terdaftar. |

---

**I. Ringkasan Method yang Menjadi Penghubung Antar-Fitur**

Tabel ini menunjukkan method yang paling sering menjadi penghubung dalam proses Backend. Ketika salah satu method ini mengalami perubahan, perhatikan juga class lain yang menggunakannya.

| Method Penghubung | Class Pemilik | Digunakan Oleh | Pengaruh Perubahan |
|---|---|---|---|
| `nilaiTugas()` | `PenilaianTugasService` | `TugasService`, `PenjadwalanService`, `SesiPomodoroService` | Dapat memengaruhi prioritas, penyusunan jadwal, dan rekomendasi Pomodoro. |
| `hitungTotalMenitLuangSampaiDeadline()` | `KetersediaanService` | `PenilaianTugasService` | Memengaruhi rasio beban dan penentuan prioritas. |
| `ambilSlotHarian()` | `KetersediaanService` | `PenjadwalanService`, `hitungTotalMenitLuangSampaiDeadline()` | Memengaruhi kapasitas waktu dan penempatan jadwal. |
| `susunUlang()` | `PenjadwalanService` | `TugasService`, `KetersediaanController`, `JadwalController`, `SesiPomodoroService` | Memengaruhi jadwal setelah perubahan tugas, ketersediaan, atau sesi fokus. |
| `cariTugas()` | `TugasService` | `SesiPomodoroService`, `TugasController` | Memengaruhi pengambilan data tugas berdasarkan pengguna. |
| `kurangiSisaEstimasi()` | `TugasService` | `SesiPomodoroService` | Memengaruhi sisa estimasi setelah sesi fokus selesai. |
| `tambahkanKembaliSisaEstimasi()` | `TugasService` | `SesiPomodoroService` | Memengaruhi pengembalian estimasi setelah sesi selesai dihapus. |
| `ambilBlokUntukTugas()` | `PenjadwalanService` | `SesiPomodoroService`, `JadwalController` | Memengaruhi pemilihan blok jadwal untuk aktivitas fokus. |
| `totalMenitFokus()` | `SesiPomodoroService` | `DashboardService` | Memengaruhi statistik durasi fokus pada dashboard. |

**Cara menggunakan peta ini:**

1. Mulai dari diagram utama untuk mengetahui Service yang saling berhubungan.
2. Pilih diagram alur fitur yang sedang dikerjakan untuk mengikuti urutan pemanggilan method.
3. Gunakan tabel ringkasan method penghubung untuk mengetahui file lain yang mungkin terdampak.
4. Periksa implementasi method pada file aslinya sebelum melakukan perubahan agar alur proses yang sudah ada tetap terjaga.

Dengan peta pemanggilan method ini, anggota dapat memahami hubungan antarclass sekaligus menelusuri proses dari satu fungsi ke fungsi lainnya tanpa harus membaca seluruh file Backend secara berurutan.

#### 1.3.5 Fungsi dan Method Penting Setiap Service

Bagian ini berisi ringkasan fungsi setiap Service beserta method yang tersedia di dalamnya. Gunakan tabel ini sebagai referensi ketika ingin mengetahui tugas suatu method. Untuk melihat urutan pemanggilan antar-method, gunakan diagram pada subbab **1.3.4 Peta Hubungan dan Pemanggilan Method Antar-Class**.

**A. TugasService.php**

Bertanggung jawab mengelola data dan siklus hidup tugas, termasuk perubahan estimasi serta status tugas.

| Method | Fungsi |
|---|---|
| `daftarTugas()` | Mengambil seluruh tugas milik pengguna berdasarkan ID pengguna. |
| `cariTugas()` | Mengambil satu tugas berdasarkan ID tugas dan ID pemiliknya. |
| `buatTugas()` | Membuat tugas baru, menetapkan sisa estimasi awal, menghitung penilaian, dan meminta penyusunan jadwal. |
| `perbaruiTugas()` | Memperbarui informasi tugas dan menghitung ulang penilaian jika diperlukan. |
| `tandaiSelesai()` | Menandai tugas selesai secara manual dan mengubah sisa estimasinya menjadi 0. |
| `hapusTugas()` | Menghapus tugas beserta data sesi fokus dan blok jadwal yang berkaitan. |
| `hitungPenilaian()` | Menghitung penilaian tugas berdasarkan data dan kapasitas waktu yang diberikan. |
| `perbaruiPenilaian()` | Memperbarui prioritas dan status tugas berdasarkan hasil penilaian. |
| `kurangiSisaEstimasi()` | Mengurangi `remaining_minutes` berdasarkan durasi sesi fokus yang selesai. |
| `tambahkanKembaliSisaEstimasi()` | Mengembalikan sisa estimasi ketika sesi fokus yang sudah selesai dihapus. |
| `perbaruiStatusPenjadwalan()` | Memperbarui status penjadwalan tugas. |
| `pastikanTugasTidakSedangBerjalan()` | Memeriksa apakah tugas masih memiliki sesi fokus atau blok jadwal yang sedang berjalan sebelum tindakan tertentu dilakukan. |
| `normalisasiStatus()` | Menyeragamkan nilai status tugas agar sesuai dengan format yang digunakan Backend. |
| `normalisasiJenisPekerjaan()` | Memvalidasi dan menyeragamkan jenis pekerjaan menjadi `Sprint` atau `Flexible`. |

**B. PenilaianTugasService.php**

Bertanggung jawab menghitung rasio beban, prioritas, status risiko, dan skor urgensi tugas.

| Method | Fungsi |
|---|---|
| `nilaiTugas()` | Menghitung penilaian berdasarkan data tugas dan total waktu luang sampai deadline. |
| `nilaiDataTugas()` | Membentuk data tugas dari array menjadi objek `Task` sementara, kemudian menjalankan penilaian. |
| `nilaiDenganKapasitas()` | Menghasilkan data penilaian berdasarkan informasi tugas dan total menit yang tersedia. |
| `hitungRasioBeban()` | Menghitung persentase perbandingan sisa estimasi dengan total waktu luang. |
| `klasifikasiPrioritas()` | Menentukan prioritas tugas menjadi `Tinggi`, `Sedang`, atau `Rendah`. |
| `perbaruiPrioritas()` | Menghitung ulang dan menyimpan prioritas serta status risiko tugas ke database. |
| `hitungSkorUrgensi()` | Menghitung skor urgensi berdasarkan prioritas, rasio beban, dan deadline. |
| `waktuDeadline()` | Mengubah deadline menjadi objek `DateTimeImmutable` dan menyesuaikan deadline yang tidak memiliki jam. |

**C. KetersediaanService.php**

Bertanggung jawab mengelola waktu luang pengguna berdasarkan pola mingguan, pengecualian tanggal, dan blok jadwal yang sudah digunakan.

| Method | Fungsi |
|---|---|
| `daftarMingguan()` | Mengambil daftar ketersediaan mingguan pengguna. |
| `daftarPengecualian()` | Mengambil daftar pengecualian ketersediaan pada tanggal tertentu. |
| `simpanMingguan()` | Menambahkan atau memperbarui pola ketersediaan mingguan. |
| `hapusMingguan()` | Menghapus pola ketersediaan mingguan berdasarkan ID. |
| `simpanPengecualian()` | Menambahkan atau memperbarui pengecualian ketersediaan pada tanggal tertentu. |
| `hapusPengecualian()` | Menghapus pengecualian ketersediaan berdasarkan ID. |
| `ambilSlotHarian()` | Menghasilkan daftar slot waktu luang pada tanggal tertentu setelah mempertimbangkan pengecualian dan blok jadwal yang sudah digunakan. |
| `hitungTotalMenitLuangSampaiDeadline()` | Menghitung total menit waktu luang pengguna dari tanggal saat ini sampai deadline tugas. |
| `kurangiBlokTerpakai()` | Mengurangi slot waktu luang berdasarkan waktu yang sudah digunakan oleh blok jadwal. |
| `tanggalWaktu()` | Mengubah nilai tanggal dan waktu dari data blok menjadi objek tanggal untuk proses perhitungan. |
| `normalisasiJam()` | Memvalidasi dan menyeragamkan format jam menjadi `HH:MM:SS`. |

**Catatan:** Pengecualian tanggal memiliki prioritas di atas pola mingguan. Jika suatu tanggal memiliki pengecualian, Backend menggunakan aturan pengecualian tersebut. Jika pengguna dinyatakan tidak tersedia, slot waktu luang untuk tanggal itu menjadi kosong.

**D. PenjadwalanService.php**

Bertanggung jawab menyusun, mengambil, dan memperbarui blok jadwal berdasarkan tugas, prioritas, serta waktu luang pengguna.

| Method | Fungsi |
|---|---|
| `daftarJadwal()` | Mengambil seluruh blok jadwal pengguna dan memastikan status blok sesuai dengan waktu saat ini. |
| `susunUlang()` | Menyusun ulang jadwal berdasarkan tugas aktif, prioritas, sisa estimasi, deadline, dan ketersediaan waktu. |
| `sinkronkanStatusBlok()` | Menyesuaikan status blok menjadi `Berjalan` atau `Terlewat` berdasarkan waktu dan sesi fokus aktif. |
| `tandaiBlokTerlewat()` | Mengubah status blok jadwal menjadi `Terlewat`. |
| `ambilBlokUntukTugas()` | Mengambil blok jadwal yang terhubung dengan tugas tertentu, termasuk pemeriksaan status blok. |
| `tandaiBlokSelesai()` | Mengubah status blok jadwal menjadi `Selesai`. |
| `jadwalkanSprint()` | Menempatkan pekerjaan Sprint pada satu slot waktu yang cukup untuk seluruh kebutuhan durasinya. |
| `jadwalkanFlexible()` | Membagi pekerjaan Flexible menjadi beberapa blok fokus dengan durasi maksimal 25 menit. |
| `buatBlok()` | Membuat dan menyimpan blok jadwal baru ke database. |
| `hitungDurasiBlokSprint()` | Menghitung total durasi blok Sprint, termasuk jeda Pomodoro yang disediakan di dalam blok. |
| `durasiBlokMenit()` | Menghitung durasi sebuah blok jadwal dalam satuan menit. |
| `formatBlok()` | Mengubah data blok jadwal menjadi array yang digunakan oleh Controller dan proses lainnya. |

**E. SesiPomodoroService.php**

Bertanggung jawab mengelola rekomendasi metode Pomodoro, sesi fokus, serta statistik aktivitas fokus pengguna.

| Method | Fungsi |
|---|---|
| `daftarMetodePomodoro()` | Mengambil daftar nama metode Pomodoro yang tersedia. |
| `detailMetodePomodoro()` | Mengambil informasi durasi fokus dan istirahat dari metode yang dipilih. |
| `rekomendasiMetode()` | Menghasilkan rekomendasi metode Pomodoro untuk satu atau beberapa tugas berdasarkan penilaian masing-masing tugas. |
| `susunRekomendasiMetode()` | Menghitung skor setiap metode berdasarkan kondisi tugas, mengurutkannya, dan mengambil maksimal tiga rekomendasi. |
| `alasanRekomendasi()` | Menghasilkan alasan mengapa suatu metode Pomodoro direkomendasikan. |
| `daftarSesi()` | Mengambil riwayat sesi fokus milik pengguna. |
| `sesiBerjalan()` | Mengambil sesi yang sedang berlangsung. |
| `dataSesiBerjalan()` | Mengubah informasi sesi aktif menjadi array yang dapat digunakan Controller. |
| `mulaiSesi()` | Memeriksa tugas, metode, dan blok jadwal sebelum membuat sesi fokus baru. |
| `selesaikanSesi()` | Menyelesaikan sesi, menghitung durasi aktual, mengurangi sisa estimasi tugas, dan memperbarui jadwal. |
| `batalkanSesi()` | Membatalkan sesi yang sedang berjalan tanpa mengurangi sisa estimasi tugas. |
| `hapusSesi()` | Menghapus riwayat sesi. Jika sesi sebelumnya selesai, durasinya dikembalikan ke sisa estimasi tugas. |
| `totalMenitFokus()` | Menghitung total durasi seluruh sesi yang sudah selesai. |
| `jumlahSesiFokusHariIni()` | Menghitung jumlah sesi yang selesai pada hari ini. |
| `totalMenitFokusHariIni()` | Menghitung total durasi sesi yang selesai pada hari ini. |
| `dataSesi()` | Mengambil dan membentuk informasi sesi menjadi array. |
| `formatSesi()` | Membentuk informasi sesi, termasuk detail metode Pomodoro yang digunakan. |
| `formatTugas()` | Membentuk ringkasan tugas setelah sesi fokus selesai. |

**F. FilterTugasService.php**

Bertanggung jawab memproses penyaringan dan pengurutan daftar tugas.

| Method | Fungsi |
|---|---|
| `daftarTugasTerfilter()` | Mengambil tugas milik pengguna, kemudian menerapkan filter dan pengurutan. |
| `terapkanFilter()` | Menyaring tugas berdasarkan status, mata kuliah, jenis pekerjaan, prioritas, kata kunci, dan rentang deadline. |
| `terapkanPengurutan()` | Mengurutkan tugas berdasarkan kolom dan arah pengurutan yang dipilih. |
| `filterArray()` | Menerapkan filter pada daftar tugas yang sudah berbentuk array. |
| `normalisasiStatus()` | Menyeragamkan nilai status sebelum digunakan dalam proses filter. |
| `normalisasiJenisPekerjaan()` | Menyeragamkan nilai jenis pekerjaan menjadi `Sprint` atau `Flexible`. |
| `normalisasiPrioritas()` | Menyeragamkan nilai prioritas menjadi `Tinggi`, `Sedang`, atau `Rendah`. |
| `ambilNilai()` | Mengambil nilai filter dari nama parameter yang tersedia, termasuk nama alternatifnya. |

**G. DashboardService.php**

Bertanggung jawab mengumpulkan dan mengolah data tugas, jadwal, serta aktivitas fokus untuk ditampilkan pada dashboard.

| Method | Fungsi |
|---|---|
| `ringkasan()` | Menggabungkan jumlah tugas, daftar tugas berdasarkan kondisi, jadwal terdekat, dan statistik fokus pengguna. |
| `normalisasiDeadline()` | Menyeragamkan tanggal deadline agar dapat digunakan dalam perhitungan dan tampilan. |
| `formatTugas()` | Membentuk data tugas menjadi array yang digunakan oleh halaman dashboard. |

**H. AutentikasiService.php dan PendaftaranService.php**

Bertanggung jawab menangani autentikasi dan pembuatan akun pengguna.

| Class dan Method | Fungsi |
|---|---|
| `AutentikasiService.login()` | Memverifikasi email dan password menggunakan Laravel `Auth::guard('web')->attempt()`, kemudian meregenerasi session setelah login berhasil. |
| `AutentikasiService.logout()` | Mengakhiri autentikasi pengguna, menginvalidasi session, dan meregenerasi CSRF token. |
| `PendaftaranService.daftar()` | Memeriksa email pengguna dan membuat akun baru melalui Model `User` jika email belum terdaftar. |

---

#### 1.3.6 Hubungan Antar-Model dan Database

Model digunakan oleh Service untuk membaca dan mengubah data. Relasi antar-Model membantu mengakses data yang saling berhubungan.

```mermaid
erDiagram
    USER ||--o{ TASK : memiliki
    USER ||--o{ AVAILABILITY_WEEKLY : memiliki
    USER ||--o{ AVAILABILITY_EXCEPTION : memiliki
    USER ||--o{ SCHEDULE_BLOCK : memiliki
    USER ||--o{ FOCUS_SESSION : memiliki

    TASK ||--o{ SCHEDULE_BLOCK : dijadwalkan
    TASK ||--o{ FOCUS_SESSION : dikerjakan
    SCHEDULE_BLOCK ||--o{ FOCUS_SESSION : digunakan
```

| Model | Relasi | Kegunaan |
|---|---|---|
| `User` | `tasks()`, `availabilityWeeklies()`, `availabilityExceptions()`, `scheduleBlocks()`, `focusSessions()` | Menghubungkan seluruh data milik pengguna. |
| `Task` | `user()`, `scheduleBlocks()`, `focusSessions()` | Menghubungkan tugas dengan pemilik, blok jadwal, dan sesi fokus. |
| `AvailabilityWeekly` | `user()` | Menghubungkan pola ketersediaan mingguan dengan pengguna. |
| `AvailabilityException` | `user()` | Menghubungkan pengecualian ketersediaan dengan pengguna. |
| `ScheduleBlock` | `user()`, `task()`, `focusSessions()` | Menghubungkan blok jadwal dengan pemilik, tugas, dan sesi fokus. |
| `FocusSession` | `user()`, `task()`, `scheduleBlock()` | Menghubungkan sesi fokus dengan pemilik, tugas, dan blok jadwal. |

#### 1.3.7 Panduan Cepat Menentukan File yang Harus Dibuka

Gunakan panduan ini ketika ingin memahami, memperbaiki, atau mengembangkan suatu fitur. Mulailah dari Controller atau Service utama yang menangani fitur tersebut, kemudian periksa file lain yang berkaitan dengan prosesnya.

| Fitur atau Perubahan | Mulai dari File | File Lain yang Berkaitan |
|---|---|---|
| **Login dan Logout** | `AutentikasiController.php` | `AutentikasiService.php`, `User.php`, `web.php` |
| **Pendaftaran Akun** | `PendaftaranController.php` | `PendaftaranService.php`, `User.php`, `web.php` |
| **Menampilkan dan Mengelola Tugas** | `TugasController.php` | `TugasService.php`, `Task.php`, `web.php` |
| **Menambah atau Memperbarui Tugas** | `TugasController.php`, `TugasService.php` | `PenilaianTugasService.php`, `PenjadwalanService.php`, `Task.php` |
| **Menandai atau Menghapus Tugas** | `TugasController.php`, `TugasService.php` | `PenjadwalanService.php`, `Task.php`, `ScheduleBlock.php`, `FocusSession.php` |
| **Mengubah Prioritas dan Rasio Beban** | `PenilaianTugasService.php` | `KetersediaanService.php`, `Task.php` |
| **Filter dan Pengurutan Tugas** | `FilterTugasController.php` | `FilterTugasService.php`, `Task.php` |
| **Ketersediaan Mingguan** | `KetersediaanController.php`, `KetersediaanService.php` | `AvailabilityWeekly.php`, `ScheduleBlock.php`, `PenjadwalanService.php` |
| **Pengecualian Ketersediaan Tanggal** | `KetersediaanController.php`, `KetersediaanService.php` | `AvailabilityException.php`, `AvailabilityWeekly.php`, `ScheduleBlock.php`, `PenjadwalanService.php` |
| **Menghitung Slot Waktu Luang** | `KetersediaanService.php` | `AvailabilityWeekly.php`, `AvailabilityException.php`, `ScheduleBlock.php` |
| **Menyusun Ulang Jadwal** | `PenjadwalanService.php` | `KetersediaanService.php`, `PenilaianTugasService.php`, `Task.php`, `ScheduleBlock.php`, `FocusSession.php` |
| **Mengubah Tampilan atau Pengambilan Jadwal** | `JadwalController.php`, `PenjadwalanService.php` | `ScheduleBlock.php`, `Task.php` |
| **Rekomendasi Metode Pomodoro** | `SesiPomodoroController.php`, `SesiPomodoroService.php` | `PenilaianTugasService.php`, `Task.php` |
| **Memulai Sesi Pomodoro** | `SesiPomodoroController.php`, `SesiPomodoroService.php` | `TugasService.php`, `PenjadwalanService.php`, `Task.php`, `ScheduleBlock.php`, `FocusSession.php` |
| **Menyelesaikan Sesi Pomodoro** | `SesiPomodoroService.php` | `TugasService.php`, `PenjadwalanService.php`, `Task.php`, `ScheduleBlock.php`, `FocusSession.php` |
| **Membatalkan atau Menghapus Sesi** | `SesiPomodoroController.php`, `SesiPomodoroService.php` | `TugasService.php`, `PenjadwalanService.php`, `Task.php`, `ScheduleBlock.php`, `FocusSession.php` |
| **Statistik Durasi Fokus** | `SesiPomodoroService.php` | `FocusSession.php`, `DashboardService.php` |
| **Informasi Dashboard** | `DashboardController.php`, `DashboardService.php` | `PenjadwalanService.php`, `SesiPomodoroService.php`, `Task.php`, `ScheduleBlock.php` |
| **Mengubah URL atau HTTP Method** | `web.php` | Controller yang menjadi tujuan route tersebut. |
| **Mengubah Helper Umum Controller** | `Controller.php` | Controller yang menggunakan helper tersebut. |
| **Mengubah Relasi Antar-Model** | Model yang bersangkutan | Model terkait lainnya dan migration yang mendefinisikan foreign key. |

**Cara menggunakan tabel:**

1. Tentukan fitur yang ingin diubah.
2. Buka file pada kolom **Mulai dari File** terlebih dahulu.
3. Periksa file pada kolom **File Lain yang Berkaitan** apabila perubahan memengaruhi proses atau data yang digunakan file tersebut.
4. Periksa kembali diagram pemanggilan method pada subbab 1.3.4 untuk mengetahui urutan proses yang terlibat.

**Catatan:** Tidak semua file pada kolom terakhir harus selalu diubah. File tersebut hanya menunjukkan bagian yang memiliki hubungan dengan fitur terkait. Lakukan perubahan hanya apabila kebutuhan fitur memang mengharuskannya.

#### 1.3.8 Panduan Cepat Menentukan File yang Harus Dibuka

Gunakan tabel berikut ketika ingin memeriksa atau mengembangkan suatu fitur. Dengan demikian, anggota tidak perlu mencari file satu per satu dari awal.

| Kebutuhan atau Perubahan | File yang Perlu Diperiksa |
|---|---|
| Mengubah proses login atau logout | `AutentikasiController.php`, `AutentikasiService.php`, `User.php` |
| Mengubah proses pendaftaran akun | `PendaftaranController.php`, `PendaftaranService.php`, `User.php` |
| Menambah atau mengubah CRUD tugas | `TugasController.php`, `TugasService.php`, `Task.php` |
| Mengubah perhitungan prioritas tugas | `PenilaianTugasService.php`, `TugasService.php` |
| Mengubah perhitungan rasio beban tugas | `PenilaianTugasService.php`, `KetersediaanService.php` |
| Mengubah filter atau pengurutan tugas | `FilterTugasController.php`, `FilterTugasService.php` |
| Mengubah ketersediaan mingguan | `KetersediaanController.php`, `KetersediaanService.php`, `AvailabilityWeekly.php` |
| Mengubah pengecualian ketersediaan tanggal | `KetersediaanController.php`, `KetersediaanService.php`, `AvailabilityException.php` |
| Mengubah pembentukan slot waktu luang | `KetersediaanService.php` |
| Mengubah algoritma penyusunan jadwal | `PenjadwalanService.php`, `KetersediaanService.php`, `PenilaianTugasService.php` |
| Mengubah format atau pengambilan jadwal | `JadwalController.php`, `PenjadwalanService.php`, `ScheduleBlock.php` |
| Mengubah rekomendasi metode Pomodoro | `SesiPomodoroController.php`, `SesiPomodoroService.php`, `PenilaianTugasService.php` |
| Mengubah proses mulai atau selesai sesi fokus | `SesiPomodoroController.php`, `SesiPomodoroService.php`, `TugasService.php`, `PenjadwalanService.php` |
| Mengubah pembatalan atau penghapusan sesi | `SesiPomodoroController.php`, `SesiPomodoroService.php`, `TugasService.php` |
| Mengubah statistik durasi fokus | `SesiPomodoroService.php`, `DashboardService.php` |
| Mengubah informasi dashboard | `DashboardController.php`, `DashboardService.php`, Service sumber data terkait |
| Mengubah URL atau HTTP method endpoint | `web.php` |
| Mengubah fungsi umum Controller | `Controller.php` |

#### 1.3.9 Catatan Integrasi dan Penggunaan Kode

1. **Perhatikan pemisahan tugas setiap lapisan.** Controller menangani request dan response, sedangkan logika bisnis berada di Service. Hindari menempatkan proses perhitungan atau penyusunan jadwal yang kompleks langsung di Controller.

2. **Perhatikan hubungan antar-Service.** Perubahan pada `TugasService` dapat memengaruhi `PenilaianTugasService` dan `PenjadwalanService`. Perubahan pada `KetersediaanService` dapat memengaruhi penilaian beban maupun penyusunan jadwal.

3. **Tidak semua method Controller merupakan endpoint Frontend.** Beberapa method publik disediakan untuk kebutuhan internal Backend. Endpoint yang dapat diakses Frontend tetap mengikuti pendaftaran route di `web.php`.

4. **Perhatikan penggunaan dependency.** `FilterTugasController` saat ini memiliki dependency `TugasController` pada constructor, tetapi belum digunakan oleh method yang ada. Jangan menganggap dependency tersebut sudah menjadi alur pemanggilan aktif.

5. **Perhatikan namespace Service.** Pada implementasi saat ini, class Service menggunakan namespace `App\Http\Services`, Controller menggunakan `App\Http\Controllers`, dan Model menggunakan `App\Models`.

6. **Perhatikan perbedaan route aktif dengan kontrak REST API.** Endpoint aplikasi yang saat ini terdaftar berada di `web.php`. Sementara `api-contract.md` merupakan dokumen rancangan kontrak REST API dan endpoint `/api/...` di dalamnya belum didaftarkan pada `web.php`.

7. **Perhatikan perilaku autentikasi saat ini.** `AutentikasiService.login()` menggunakan `attempt(..., true)`, sehingga Remember Me masih selalu diaktifkan oleh Backend dan belum dikendalikan oleh input checkbox dari Frontend.

Dengan memahami peta ini, setiap anggota dapat mengetahui titik awal ketika membaca kode, mengikuti pemanggilan fungsi antarclass, dan mengidentifikasi file lain yang mungkin terdampak ketika suatu fitur mengalami perubahan.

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
| `AutentikasiService` | Menangani verifikasi akun, password, autentikasi Laravel, Session login, Remember Me, dan logout. |
| `TugasService` | Menangani proses pengelolaan tugas, perubahan sisa estimasi, dan proses bisnis yang berkaitan dengan tugas. |
| `PenilaianTugasService` | Menghitung penilaian tugas, termasuk rasio beban, prioritas, dan risiko tugas. |
| `FilterTugasService` | Menangani penyaringan, pencarian, dan pengurutan tugas. |
| `KetersediaanService` | Menangani ketersediaan waktu mingguan, pengecualian tanggal, dan perhitungan waktu luang. |
| `PenjadwalanService` | Menangani penyusunan ulang jadwal dan pengelolaan blok jadwal berdasarkan aturan KuyFokus. |
| `SesiPomodoroService` | Menangani proses sesi fokus, rekomendasi metode Pomodoro, penyelesaian sesi, pembatalan, dan perubahan sisa waktu tugas. |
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

Implementasi autentikasi menggunakan Model `User` dan Eloquent untuk penyimpanan akun, sedangkan **Laravel Authentication dengan `web` guard dan Session** digunakan untuk mempertahankan identitas pengguna yang telah berhasil login.

Laravel Authentication digunakan agar status login dapat dikelola melalui mekanisme autentikasi Laravel, termasuk pengambilan pengguna melalui `$request->user()`.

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

Login menggunakan Laravel Authentication melalui `Auth::guard('web')`.

Alur login:

1. Pengguna mengirimkan email dan password.
2. Controller melakukan validasi input.
3. Controller memanggil `AutentikasiService`.
4. Service menggunakan kredensial yang diberikan untuk melakukan autentikasi melalui Laravel `web` guard.
5. Jika autentikasi berhasil, Laravel mempertahankan status login melalui Session.
6. Pengguna diarahkan ke Dashboard.

### 3.3 Remember Me

Login menyediakan pilihan **Remember Me** agar pengguna dapat menentukan apakah login perlu dipertahankan setelah Session biasa berakhir.

Perilaku login:

- Jika **Remember Me tidak dipilih**, autentikasi menggunakan Session biasa dan tidak mengaktifkan mekanisme Remember Me.
- Jika **Remember Me dipilih**, Laravel menggunakan mekanisme Remember Me sehingga pengguna dapat tetap terautentikasi setelah Session biasa tidak lagi tersedia.
- Remember Me menggunakan `remember_token` pada Model `User` untuk mendukung mekanisme autentikasi persisten.
- Durasi Remember Me yang digunakan oleh aplikasi dikonfigurasi untuk sekitar satu bulan.

Dengan demikian, penggunaan Laravel `web` guard tidak berarti aplikasi selalu menggunakan Remember Me. Remember Me hanya digunakan ketika pengguna memilih opsi tersebut saat login.

### 3.4 Akses Halaman Saat Sudah Login

Pengguna yang sudah terautentikasi tidak perlu kembali ke halaman login atau register.

Alur yang digunakan:

```text
Belum login
    |
    +--> /          -> Landing Page
    +--> /login     -> Login
    +--> /register  -> Register


Sudah login
    |
    +--> /          -> Dashboard
    +--> /login     -> Dashboard
    +--> /register  -> Dashboard
```

Halaman yang membutuhkan autentikasi menggunakan middleware autentikasi Laravel.

### 3.5 Logout

Logout dilakukan melalui `AutentikasiController` dan `AutentikasiService`.

Proses logout menggunakan mekanisme logout Laravel Authentication dan mengakhiri Session autentikasi pengguna.

Logout hanya mengakhiri status login. Data akun yang tersimpan di Database tidak ikut dihapus.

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

Sisa estimasi berfungsi sebagai waktu pengerjaan yang masih diperlukan oleh tugas. Ketika sesi fokus yang berhasil diselesaikan dicatat, durasi fokus dapat mengurangi `remaining_minutes`.

`remaining_minutes` tidak otomatis mengubah status tugas menjadi selesai hanya karena nilainya mencapai `0`. Penyelesaian tugas tetap dilakukan melalui proses penandaan selesai oleh pengguna.

Pengelolaan ini dilakukan melalui Service agar perubahan data tidak hanya memperbarui atribut tugas, tetapi juga mempertimbangkan proses bisnis yang berkaitan.

### 4.3 Penilaian Tugas

`PenilaianTugasService` menangani penilaian tugas berdasarkan aturan yang digunakan KuyFokus.

Penilaian mencakup:

- Perhitungan rasio beban tugas terhadap waktu luang.
- Penentuan prioritas tugas.
- Penilaian risiko keterlambatan.

Prioritas tidak seharusnya ditentukan secara bebas oleh Frontend atau dikirim sebagai nilai yang dipercaya begitu saja. Backend bertanggung jawab menjalankan mekanisme penilaian sesuai aturan aplikasi.

Hasil penilaian tersebut digunakan oleh proses penjadwalan untuk menentukan urutan tugas yang perlu mendapatkan alokasi waktu terlebih dahulu.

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

## 5. Ketersediaan Waktu

Pengelolaan ketersediaan waktu ditangani oleh `KetersediaanController` dan `KetersediaanService`.

Ketersediaan digunakan sebagai dasar bagi sistem ketika menentukan waktu yang dapat digunakan untuk menyusun jadwal pengerjaan tugas.

### 5.1 Ketersediaan Mingguan

Pengguna dapat menyimpan pola waktu luang berdasarkan hari dalam satu minggu.

Hari menggunakan nilai:

```text
1 = Senin
2 = Selasa
3 = Rabu
4 = Kamis
5 = Jumat
6 = Sabtu
7 = Minggu
```

Data ketersediaan mingguan dapat digunakan berulang pada minggu berikutnya.

### 5.2 Pengecualian Tanggal

Selain pola mingguan, pengguna dapat menentukan pengecualian untuk tanggal tertentu.

Pengecualian digunakan ketika ketersediaan pada suatu tanggal berbeda dari pola mingguan.

Contohnya, pengguna biasanya tersedia pada hari Senin, tetapi pada tanggal tertentu pengguna tidak memiliki waktu luang. Data pengecualian tanggal digunakan untuk menggantikan pola mingguan pada tanggal tersebut.

Dengan demikian:

```text
Pola mingguan
      |
      v
Tanggal tertentu memiliki pengecualian?
      |
   +--+--+
   |     |
  Tidak  Ya
   |     |
   v     v
Gunakan  Gunakan
pola     pengecualian
mingguan tanggal
```

### 5.3 Pemicu Penyusunan Ulang Jadwal

Perubahan ketersediaan dapat memengaruhi jadwal yang sudah dibuat.

Oleh karena itu, setelah data ketersediaan yang berkaitan dengan jadwal diperbarui, sistem dapat memicu proses penyusunan ulang jadwal.

Hal ini membuat jadwal dapat menyesuaikan perubahan waktu luang pengguna tanpa harus membuat seluruh jadwal secara manual.

## 6. Penjadwalan Otomatis

Penjadwalan otomatis ditangani terutama oleh `PenjadwalanService`.

Service ini menggunakan data tugas, penilaian tugas, ketersediaan waktu, dan blok jadwal untuk menentukan alokasi pengerjaan.

### 6.1 Penyusunan Ulang Jadwal

Penyusunan ulang dapat terjadi ketika terdapat perubahan pada data yang memengaruhi jadwal, seperti:

- Tugas ditambahkan.
- Tugas diperbarui.
- Tugas dihapus.
- Tugas ditandai selesai.
- Ketersediaan mingguan berubah.
- Pengecualian tanggal berubah.
- Penyusunan ulang diminta secara manual melalui fitur jadwal.

Ketika penyusunan ulang dilakukan, sistem menghitung kembali alokasi tugas berdasarkan data terbaru.

### 6.2 Blok Jadwal

Hasil penjadwalan disimpan sebagai `ScheduleBlock`.

Setiap blok memiliki informasi seperti:

- Tugas yang dikerjakan.
- Waktu mulai.
- Waktu selesai.
- Status blok.

Blok yang sudah **Berjalan** atau **Selesai** diperlakukan sebagai blok yang tidak boleh dihapus ketika penyusunan ulang dilakukan.

Blok lain yang masih dapat disusun ulang akan dihitung kembali berdasarkan kondisi terbaru.

### 6.3 Sprint dan Flexible

KuyFokus memiliki dua jenis pengerjaan tugas:

| Jenis | Aturan utama |
|---|---|
| `Sprint` | Satu tugas dialokasikan sebagai satu blok pengerjaan dalam satu hari. |
| `Flexible` | Pengerjaan dapat dibagi menjadi beberapa blok dengan durasi fokus maksimal 25 menit per blok. |

Pada `Flexible`, sistem juga memperhitungkan jeda antarblok agar blok fokus tidak ditempatkan secara bertumpuk tanpa jeda.

### 6.4 Prioritas Penjadwalan

Tugas aktif dinilai terlebih dahulu sebelum proses alokasi waktu dilakukan.

Urutan prioritas digunakan untuk memberikan kesempatan alokasi waktu kepada tugas yang memiliki prioritas lebih tinggi sebelum tugas dengan prioritas lebih rendah.

Deadline juga digunakan sebagai pertimbangan ketika menentukan urutan pengerjaan.

### 6.5 Status Berisiko

Apabila sisa waktu pengerjaan suatu tugas tidak dapat seluruhnya dialokasikan sampai batas deadline berdasarkan ketersediaan yang ada, tugas dapat diberikan status:

```text
Berisiko
```

Status tersebut menunjukkan bahwa waktu yang tersedia belum cukup untuk menempatkan seluruh sisa estimasi tugas sebelum deadline.

Status ini tidak berarti tugas sudah gagal atau selesai. Status tersebut digunakan sebagai indikator bahwa pengguna perlu memperhatikan tugas tersebut.

### 6.6 Jadwal yang Berubah

Ketika tugas atau ketersediaan berubah, sistem dapat menyusun ulang jadwal.

Dalam proses tersebut, blok yang sudah **Berjalan** atau **Selesai** tetap dipertahankan, sedangkan blok yang masih dapat diatur ulang akan dihitung kembali.

Dengan mekanisme tersebut, penyusunan ulang tidak menghapus progres yang sudah terjadi pada blok yang telah berjalan atau selesai.

## 7. Sesi Fokus dan Pomodoro

Pengelolaan sesi fokus ditangani oleh:

- `SesiPomodoroController.php`
- `SesiPomodoroService.php`
- Model `FocusSession.php`

Fitur ini digunakan untuk menjalankan sesi fokus berdasarkan tugas yang telah dipilih pengguna.

### 7.1 Metode Pomodoro

`FocusSession.method` digunakan untuk menyimpan metode Pomodoro yang dipilih pengguna.

Metode yang tersedia:

| Nama Template | Waktu Kerja | Waktu Istirahat | Istirahat Panjang (Tiap 4 Siklus) | Paling Cocok Untuk |
|---|---:|---:|---:|---|
| `Micro` | 10–15 menit | 2–5 menit | 15 menit | Mengatasi rasa malas, pemula, kelelahan mental |
| `Klasik` | 25 menit | 5 menit | 15–30 menit | Tugas harian, administrasi, menjaga konsistensi |
| `Akademik` | 45 menit | 15 menit | 30 menit | Belajar materi baru, membaca buku, mengerjakan soal |
| `JamEfektif` | 50 menit | 10 menit | 20–30 menit | Pekerjaan kantor, menulis artikel, desain |
| `DeskTime` | 52 menit | 17 menit | 30 menit | Pekerjaan kreatif dan analitis sepanjang hari |
| `DeepWork` | 90 menit | 20–30 menit | 45–60 menit | Coding, riset mendalam, strategi bisnis |

Metode tersebut tidak dipilih secara acak oleh sistem. Backend menggunakan informasi tugas untuk menentukan metode yang dianggap sesuai.

### 7.2 Rekomendasi Metode

Ketika pengguna masuk ke bagian Pomodoro, sistem dapat memberikan beberapa rekomendasi metode untuk tugas yang dipilih.

Rekomendasi mempertimbangkan informasi yang berkaitan dengan tugas, seperti:

- Prioritas tugas.
- Deadline.
- Sisa estimasi pengerjaan.
- Beban tugas.
- Jenis pengerjaan.
- Kondisi penjadwalan tugas.

Pengguna kemudian memilih salah satu metode yang direkomendasikan untuk digunakan pada sesi fokus.

Dengan demikian, `method` merupakan **metode fokus yang dipilih untuk sesi**, bukan status sesi.

### 7.3 Status Sesi

`FocusSession.session_status` digunakan untuk mengetahui kondisi sesi fokus.

Status yang digunakan:

| Status | Penggunaan |
|---|---|
| `Selesai` | Sesi telah selesai. |
| `SedangBerlangsung` | Timer sesi sedang berjalan. |
| `Batal` | Sesi dibatalkan oleh pengguna. |

`session_status` digunakan terpisah dari `method`.

Contohnya:

```text
method         = Klasik
session_status = SedangBerlangsung
```

berarti pengguna sedang menjalankan sesi menggunakan metode Klasik.

Sedangkan:

```text
method         = Klasik
session_status = Batal
```

berarti sesi menggunakan metode Klasik tersebut telah dibatalkan.

### 7.4 Penyelesaian dan Pembatalan Sesi

Ketika sesi fokus berhasil diselesaikan, durasi fokus yang tercatat digunakan untuk mengurangi `remaining_minutes` tugas.

Ketika sesi dibatalkan:

- Sesi ditandai `Batal`.
- Durasi tersebut tidak dianggap sebagai progres fokus yang berhasil.
- `remaining_minutes` tugas tidak dikurangi berdasarkan sesi yang dibatalkan.

Apabila sesi yang sudah selesai kemudian dihapus sesuai aturan Service, kontribusi durasinya dapat dikembalikan ke `remaining_minutes` tugas.

## 8. Dashboard

`DashboardService` menyiapkan data yang diperlukan Dashboard.

Data Dashboard dapat mencakup:

- Tugas aktif.
- Tugas selesai.
- Jadwal terdekat.
- Tugas yang memiliki risiko deadline.
- Total menit fokus.

Dashboard menggunakan Service agar proses pengambilan dan pengolahan data tidak harus ditempatkan seluruhnya di Controller.

## 9. Panduan Integrasi untuk Frontend

Bagian Frontend perlu memahami jalur komunikasi yang digunakan agar request dapat diproses oleh Backend dengan benar.

### 9.1 Integrasi Web

Untuk halaman yang menggunakan Laravel Blade, interaksi dilakukan melalui route di `routes/web.php`.

Perhatikan hal berikut:

1. Gunakan URL dan HTTP method sesuai route yang sudah didefinisikan.
2. Nama input pada form harus sesuai dengan aturan validasi Controller.
3. Form yang mengirim request POST, PATCH, PUT, atau DELETE melalui mekanisme Web harus mengikuti mekanisme CSRF Laravel.
4. Gunakan `@csrf` pada form yang memerlukan token CSRF.
5. Tampilkan kembali pesan validasi sesuai respons Laravel.
6. Gunakan output escaping Blade ketika menampilkan data dari pengguna.

Nama route dan atribut input harus disesuaikan dengan implementasi terbaru di `routes/web.php` dan Controller terkait.

### 9.2 Validasi

Validasi input dilakukan di Backend menggunakan fitur validasi Laravel.

Frontend boleh memberikan validasi awal untuk membantu pengguna, tetapi validasi Frontend tidak menggantikan validasi Backend.

Apabila input tidak memenuhi aturan, Backend mengembalikan hasil validasi sesuai jalur komunikasi yang digunakan.

### 9.3 Panduan Penyesuaian Frontend dengan Backend

Bagian ini menjadi acuan integrasi antara Frontend (FE) dan Backend (BE). Pastikan URL endpoint, HTTP method, nama field request, serta key response yang digunakan FE sesuai dengan implementasi pada file Backend.

| File Backend dan Endpoint | Nama Variabel / Key | Penjelasan dan Penyesuaian Frontend |
|---|---|---|
| **`routes/web.php`** | `GET /login` | Membuka halaman login (`auth.login`). |
| `routes/web.php` | `POST /login` | Mengirim data login ke `AutentikasiController`. Menggunakan field `email` dan `password`. |
| `routes/web.php` | `GET /register` | Membuka halaman pendaftaran (`auth.register`). |
| `routes/web.php` | `POST /register` | Mengirim data pendaftaran ke `PendaftaranController`. |
| `routes/web.php` | `POST /logout` | Mengakhiri sesi login pengguna. Tidak membutuhkan body request. |
| `routes/web.php` | `GET /dashboard` | Membuka dashboard. Endpoint ini mengembalikan halaman Blade, bukan JSON. |
| `routes/web.php` | `GET /tasks` | Mengambil seluruh daftar tugas pengguna. |
| `routes/web.php` | `POST /tasks` | Menambahkan tugas baru. |
| `routes/web.php` | `GET /tasks/{id}` | Mengambil detail tugas berdasarkan ID. `{id}` merupakan ID tugas. |
| `routes/web.php` | `PATCH /tasks/{id}` | Memperbarui informasi tugas berdasarkan ID. |
| `routes/web.php` | `PATCH /tasks/{id}/complete` | Menandai tugas selesai secara manual. Tidak membutuhkan body request. |
| `routes/web.php` | `DELETE /tasks/{id}` | Menghapus tugas berdasarkan ID. |
| `routes/web.php` | `GET /tasks/filter` | Mengambil daftar tugas berdasarkan parameter filter. |
| `routes/web.php` | `GET /availability` | Mengambil data ketersediaan mingguan dan pengecualian tanggal. |
| `routes/web.php` | `POST /availability/weekly` | Menambahkan pola ketersediaan mingguan. |
| `routes/web.php` | `PATCH /availability/weekly/{id}` | Memperbarui pola ketersediaan mingguan berdasarkan ID. |
| `routes/web.php` | `DELETE /availability/weekly/{id}` | Menghapus pola ketersediaan mingguan. |
| `routes/web.php` | `POST /availability/exceptions` | Menambahkan pengecualian ketersediaan pada tanggal tertentu. |
| `routes/web.php` | `PATCH /availability/exceptions/{id}` | Memperbarui pengecualian ketersediaan berdasarkan ID. |
| `routes/web.php` | `DELETE /availability/exceptions/{id}` | Menghapus pengecualian ketersediaan. |
| `routes/web.php` | `GET /schedule` | Mengambil seluruh blok jadwal pengguna. |
| `routes/web.php` | `POST /schedule/rebuild` | Meminta BE menyusun ulang jadwal pengguna. Tidak membutuhkan body request. |
| `routes/web.php` | `GET /focus-sessions/recommendations` | Mengambil rekomendasi metode Pomodoro berdasarkan tugas yang dipilih. |
| `routes/web.php` | `GET /focus-sessions` | Mengambil riwayat sesi fokus dan sesi yang sedang berjalan. |
| `routes/web.php` | `POST /focus-sessions` | Memulai sesi Pomodoro. |
| `routes/web.php` | `PATCH /focus-sessions/{id}/complete` | Menyelesaikan sesi fokus berdasarkan ID sesi. Tidak membutuhkan body request. |
| `routes/web.php` | `PATCH /focus-sessions/{id}/cancel` | Membatalkan sesi fokus berdasarkan ID sesi. Tidak membutuhkan body request. |
| `routes/web.php` | `DELETE /focus-sessions/{id}` | Menghapus riwayat sesi fokus berdasarkan ID sesi. |
| **`AutentikasiController.php`** | `email`, `password` | Field untuk login. `email` berisi email akun pengguna dan `password` berisi password akun. Login berhasil akan diarahkan ke dashboard. Login gagal akan kembali ke halaman login dengan pesan kesalahan. |
| **`PendaftaranController.php`** | `nama`, `email`, `password`, `password_confirmation` | Field untuk pendaftaran akun. Gunakan `nama`, bukan `name`, karena Controller memvalidasi field `nama`. `password_confirmation` harus sama dengan `password`. BE menyimpan `nama` ke kolom `name` pada database. Password minimal 8 karakter dan harus memiliki huruf besar, huruf kecil, angka, serta simbol. |
| **`TugasController.php`** | Request: `title`, `course_name`, `deadline`, `estimated_minutes`, `work_type`, `notes` | Field untuk menambahkan tugas. `title` adalah judul tugas, `course_name` adalah nama mata kuliah, `deadline` adalah batas pengumpulan, `estimated_minutes` adalah estimasi waktu pengerjaan dalam menit, `work_type` adalah jenis pengerjaan (`Sprint` atau `Flexible`), dan `notes` adalah catatan tambahan. |
| `TugasController.php` | Request alternatif: `judul`, `mata_kuliah`, `estimasi_menit`, `jenis_pekerjaan`, `catatan` | BE juga menerima beberapa nama field alternatif berbahasa Indonesia untuk input tugas. Namun, FE disarankan menggunakan nama field utama berbahasa Inggris pada baris sebelumnya agar konsisten dengan response BE. |
| `TugasController.php` | Response: `success`, `message`, `data` | Key utama response JSON. `success` menunjukkan keberhasilan request, `message` berisi pesan dari BE, dan `data` berisi hasil operasi tugas. |
| `TugasController.php` | `id`, `title`, `course_name`, `deadline`, `estimated_minutes`, `remaining_minutes`, `work_type`, `priority`, `notes`, `status`, `load_ratio_percent`, `created_at`, `updated_at` | Key objek tugas pada response. `id` adalah ID tugas. `remaining_minutes` adalah estimasi waktu yang masih tersisa. `priority` adalah prioritas otomatis (`Tinggi`, `Sedang`, `Rendah`). `status` menunjukkan kondisi tugas (`Belum Terjadwal`, `Terjadwal`, `Berisiko`, `Selesai`). `load_ratio_percent` adalah persentase rasio beban tugas terhadap waktu luang. `created_at` dan `updated_at` menunjukkan waktu pembuatan dan pembaruan data. |
| `TugasController.php` | `status`, `priority`, `remaining_minutes` | Jangan mengirim `priority` dan `remaining_minutes` saat membuat atau memperbarui tugas karena keduanya dikelola BE. `status` penjadwalan juga dikelola BE. Untuk menyelesaikan tugas, gunakan endpoint `/tasks/{id}/complete`, bukan mengubah status secara langsung. |
| **`FilterTugasController.php`** | `status`, `course_name`, `mata_kuliah`, `kategori`, `work_type`, `jenis_pekerjaan`, `priority`, `prioritas` | Parameter untuk menyaring daftar tugas. `status` menyaring kondisi tugas, `course_name`/`mata_kuliah`/`kategori` menyaring nama mata kuliah, `work_type`/`jenis_pekerjaan` menyaring jenis pengerjaan, serta `priority`/`prioritas` menyaring tingkat prioritas. Untuk setiap kelompok alias, gunakan satu nama parameter saja. |
| `FilterTugasController.php` | `search`, `q` | Parameter pencarian berdasarkan judul tugas, nama mata kuliah, atau catatan. Keduanya merupakan alternatif, sehingga FE cukup menggunakan salah satunya. |
| `FilterTugasController.php` | `deadline_from`, `deadline_to` | Membatasi daftar tugas berdasarkan rentang tanggal deadline. `deadline_from` adalah tanggal awal dan `deadline_to` adalah tanggal akhir. |
| `FilterTugasController.php` | `sort_by`, `sort_direction` | Mengatur pengurutan hasil. `sort_by` menerima `deadline`, `title`, `course_name`, `estimated_minutes`, `remaining_minutes`, `created_at`, `priority`, atau `prioritas`. `sort_direction` menerima `asc` atau `desc`. Jika tidak dikirim, BE menggunakan pengurutan deadline secara ascending. |
| `FilterTugasController.php` | Response: `success`, `message`, `filter`, `jumlah_hasil`, `data` | `filter` berisi parameter filter yang digunakan, `jumlah_hasil` menunjukkan jumlah tugas yang ditemukan, dan `data` berisi daftar tugas. Setiap objek tugas memiliki key `id`, `title`, `course_name`, `deadline`, `estimated_minutes`, `remaining_minutes`, `work_type`, `priority`, `notes`, dan `status`. |
| **`KetersediaanController.php`** | Response: `success`, `message`, `data.weekly`, `data.exceptions` | `weekly` berisi daftar ketersediaan mingguan pengguna, sedangkan `exceptions` berisi daftar pengecualian ketersediaan pada tanggal tertentu. |
| `KetersediaanController.php` | Request mingguan: `day_of_week`, `start_time`, `end_time` | Field untuk mengatur waktu luang berulang setiap minggu. `day_of_week` menggunakan angka 1–7 (Senin–Minggu), `start_time` adalah jam mulai, dan `end_time` adalah jam selesai. Format waktu harus `HH:MM`. Ketiga field wajib dikirim saat menambahkan maupun memperbarui data. |
| `KetersediaanController.php` | Request pengecualian: `exception_date`, `is_available`, `start_time`, `end_time`, `reason` | Field untuk mengatur ketersediaan pada tanggal tertentu. `exception_date` adalah tanggal pengecualian, `is_available` menentukan apakah pengguna tersedia (`true`/`false`), `start_time` dan `end_time` menentukan rentang waktu jika tersedia, serta `reason` berisi alasan pengecualian. Jika `is_available` bernilai `false`, waktu mulai dan selesai tidak wajib dikirim. |
| `KetersediaanController.php` | Response: `data`, `schedule` | Operasi tambah dan perbarui ketersediaan mengembalikan `data` berisi record ketersediaan yang disimpan dan `schedule` berisi hasil penyusunan ulang jadwal. Operasi hapus mengembalikan `schedule` tanpa key `data`. |
| **`JadwalController.php`** | Response: `success`, `message`, `data` | `data` berisi daftar blok jadwal. Setiap blok memiliki key `id`, `task_id`, `task_title`, `start_time`, `end_time`, dan `block_status`. |
| `JadwalController.php` | `id`, `task_id`, `task_title`, `start_time`, `end_time`, `block_status` | `id` adalah ID blok jadwal, `task_id` adalah ID tugas yang dijadwalkan, `task_title` adalah judul tugas, `start_time` dan `end_time` adalah waktu mulai dan selesai, sedangkan `block_status` menunjukkan kondisi blok, seperti `Terjadwal`, `Berjalan`, `Selesai`, atau `Terlewat`. |
| `JadwalController.php` | Response penyusunan ulang: `success`, `message`, `blocks_created`, `tasks`, `data` | `blocks_created` menunjukkan jumlah blok baru yang dibuat. `tasks` berisi hasil penjadwalan tiap tugas dengan key `task_id`, `status`, `scheduled_minutes`, dan `remaining_minutes`. `data` berisi daftar blok jadwal setelah penyusunan ulang. |
| **`SesiPomodoroController.php`** | Request rekomendasi: `task_ids` | Array berisi ID tugas yang dipilih untuk mendapatkan rekomendasi metode Pomodoro. Setiap ID harus berupa integer dan tidak boleh duplikat. Jika tidak dikirim, BE memberikan rekomendasi untuk seluruh tugas aktif yang masih memiliki sisa estimasi. Contoh query: `/focus-sessions/recommendations?task_ids[]=1&task_ids[]=2`. |
| `SesiPomodoroController.php` | Response rekomendasi: `success`, `message`, `data` | `data` berisi daftar rekomendasi untuk setiap tugas. Setiap item memiliki objek `task` dan array `recommended_methods`. |
| `SesiPomodoroController.php` | `task.id`, `task.title`, `task.course_name`, `task.deadline`, `task.remaining_minutes`, `task.work_type`, `task.priority`, `task.load_ratio_percent`, `task.available_minutes_until_deadline` | Informasi tugas yang digunakan FE untuk menampilkan konteks rekomendasi. `load_ratio_percent` menunjukkan persentase rasio beban, sedangkan `available_minutes_until_deadline` menunjukkan total menit luang sampai deadline. |
| `SesiPomodoroController.php` | `recommended_methods.method`, `focus_minutes`, `focus_range`, `short_break_minutes`, `short_break_range`, `long_break_minutes`, `long_break_range`, `long_break_after_cycles`, `description`, `score`, `reason` | Informasi metode Pomodoro yang direkomendasikan. `focus_minutes` adalah durasi fokus, `focus_range` adalah rentang durasinya, field `short_break` dan `long_break` menunjukkan durasi istirahat, `long_break_after_cycles` menunjukkan jumlah siklus sebelum istirahat panjang, `score` adalah nilai kesesuaian metode, dan `reason` menjelaskan alasan rekomendasi. |
| `SesiPomodoroController.php` | Request mulai sesi: `task_id`, `schedule_block_id`, `method` | Field untuk memulai sesi fokus. `task_id` menunjukkan tugas yang dikerjakan, `schedule_block_id` menunjukkan blok jadwal yang digunakan, dan `method` adalah metode Pomodoro yang dipilih dari rekomendasi BE. BE juga menerima alias `tugas_id` untuk `task_id` dan `jadwal_id` untuk `schedule_block_id`. Disarankan menggunakan nama field utama berbahasa Inggris. |
| `SesiPomodoroController.php` | `method` | Nilai metode yang diterima adalah `Micro`, `Klasik`, `Akademik`, `JamEfektif`, `DeskTime`, dan `DeepWork`. Untuk tugas `Flexible`, BE hanya menerima metode dengan durasi fokus maksimal 25 menit. FE harus menggunakan pilihan metode yang dikirim melalui rekomendasi BE. |
| `SesiPomodoroController.php` | Response sesi: `id`, `task_id`, `task_title`, `schedule_block_id`, `started_at`, `ended_at`, `duration_minutes`, `method`, `session_status`, `pomodoro` | Informasi sesi fokus. `id` adalah ID sesi, `started_at` dan `ended_at` adalah waktu mulai dan selesai, `duration_minutes` adalah durasi aktual yang dihitung BE, `session_status` menunjukkan kondisi sesi, dan `pomodoro` berisi detail metode serta durasi fokus dan istirahat. |
| `SesiPomodoroController.php` | `session_status` | Nilai status sesi dikelola BE, yaitu `SedangBerlangsung`, `Selesai`, atau `Batal`. FE tidak perlu mengirim status sesi secara manual. |
| `SesiPomodoroController.php` | Response riwayat: `success`, `message`, `data`, `active_session` | `data` berisi riwayat sesi fokus, sedangkan `active_session` berisi data sesi yang sedang berlangsung. Nilainya dapat berupa `null` jika pengguna tidak memiliki sesi aktif. |
| `SesiPomodoroController.php` | Response penyelesaian: `data.session`, `data.duration_minutes`, `data.task` | Saat sesi selesai, `data.session` berisi informasi sesi yang telah diselesaikan, `data.duration_minutes` adalah durasi aktual, dan `data.task` berisi informasi tugas setelah sisa estimasinya diperbarui. Objek `task` memiliki key `id`, `title`, `remaining_minutes`, dan `status`. |
| `SesiPomodoroController.php` | Response pembatalan dan penghapusan | Pembatalan mengembalikan objek sesi pada key `data`. Penghapusan mengembalikan `data: null`. Sesi yang dibatalkan tidak mengurangi sisa estimasi tugas, sedangkan penghapusan sesi yang sudah selesai mengembalikan kontribusi durasinya ke sisa estimasi. |
| **`DashboardController.php` dan `DashboardService.php`** | `pengguna.id`, `pengguna.nama`, `pengguna.email` | Informasi pengguna yang dikirimkan ke halaman Blade dashboard. Gunakan `pengguna.nama` untuk menampilkan nama pengguna. Data ini berasal dari pengguna yang sedang login. |
| `DashboardController.php` dan `DashboardService.php` | `ringkasanTugas.total`, `ringkasanTugas.aktif`, `ringkasanTugas.selesai`, `ringkasanTugas.berisiko` | Ringkasan jumlah seluruh tugas, tugas aktif, tugas selesai, dan tugas berisiko. |
| `DashboardController.php` dan `DashboardService.php` | `tugasAktif`, `tugasSelesai`, `tugasBerisiko` | Array daftar tugas berdasarkan kelompoknya. Setiap objek tugas memiliki key `id`, `title`, `course_name`, `deadline`, `estimated_minutes`, `remaining_minutes`, `work_type`, `priority`, `notes`, dan `status`. |
| `DashboardController.php` dan `DashboardService.php` | `jadwalTerdekat`, `jadwalMendatang` | `jadwalTerdekat` berisi blok jadwal paling dekat atau `null` jika tidak ada. `jadwalMendatang` berisi maksimal lima blok jadwal. Setiap blok memiliki key `id`, `task_id`, `task_title`, `start_time`, `end_time`, dan `block_status`. |
| `DashboardController.php` dan `DashboardService.php` | `totalMenitFokus`, `menitFokusHariIni`, `jumlahSesiFokusHariIni` | Statistik fokus pengguna. `totalMenitFokus` adalah total durasi seluruh sesi yang selesai, `menitFokusHariIni` adalah total durasi sesi yang selesai hari ini, dan `jumlahSesiFokusHariIni` adalah jumlah sesi selesai hari ini. Sesi yang dibatalkan atau masih berjalan tidak dihitung. |

**Ketentuan Integrasi Frontend dan Backend:**

1. **Gunakan endpoint dari `routes/web.php`.** Endpoint yang aktif pada branch BE saat ini menggunakan URL seperti `/tasks`, `/schedule`, dan `/focus-sessions`, bukan URL dengan prefix `/api`. File `api-contract.md` merupakan rancangan kontrak REST API terpisah dan route `/api/...` di dalamnya belum didaftarkan pada `routes/web.php`.

2. **Perhatikan format request dan response.** Untuk request, gunakan nama field yang divalidasi Controller. Untuk response, baca key yang dikembalikan Controller. Contohnya, daftar tugas berada di dalam key `data`, bukan langsung di root response.

3. **Jangan mengirim data yang dikelola otomatis oleh BE.** Field seperti `user_id`, `priority`, `remaining_minutes`, `block_status`, dan `session_status` tidak perlu dikirim FE saat membuat atau memperbarui data. Nilai tersebut ditentukan melalui proses Backend. Pengecualian: `status` dapat digunakan sebagai parameter filter, tetapi bukan untuk mengatur status penjadwalan tugas secara langsung.

4. **Gunakan autentikasi dan CSRF dari Laravel.** Seluruh endpoint aplikasi pada `routes/web.php` menggunakan middleware `auth` untuk route yang dilindungi. Request melalui form harus menyertakan token CSRF (`@csrf`). Request AJAX perlu menyertakan token CSRF dan mempertahankan session cookie pengguna.

5. **Perhatikan jenis response.** Sebagian besar Controller fitur mengembalikan JSON, sedangkan login, pendaftaran, dan dashboard menggunakan halaman Blade serta redirect. Jangan memperlakukan seluruh endpoint sebagai response JSON.

6. **Perhatikan respons validasi.** Jika request tidak memenuhi aturan validasi, Laravel dapat mengembalikan response validasi dengan HTTP status `422` untuk request yang mengharapkan JSON. FE perlu menampilkan pesan dari response tersebut.

7. **Perhatikan field autentikasi yang tersedia.** Implementasi `AutentikasiController` saat ini hanya menerima `email` dan `password`. `remember` belum diterima sebagai input FE, dan `AutentikasiService` saat ini mengaktifkan Remember Me secara langsung. Jika FE membutuhkan checkbox Ingat Saya yang dapat dipilih pengguna, Controller dan Service BE harus disesuaikan terlebih dahulu.

## 10. Panduan Integrasi untuk REST API Developer

Dokumentasi endpoint berada pada:

```text
docs/api-contract.md
```

File tersebut menjadi acuan komunikasi antara client dan REST API.

### 10.1 Isi Kontrak API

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

### 10.2 Penggunaan Service oleh API

Service yang tersedia di `app/Services/` merupakan bagian dari implementasi logika bisnis BE.

API Controller dapat memanggil Service yang relevan tanpa harus membuat ulang logika bisnis.

Contoh pembagian:

| Kebutuhan API | Service yang dapat digunakan |
|---|---|
| Pengelolaan tugas | `TugasService` |
| Penilaian tugas | `PenilaianTugasService`, melalui proses yang sesuai |
| Filter tugas | `FilterTugasService` |
| Ketersediaan waktu | `KetersediaanService` |
| Penjadwalan | `PenjadwalanService` |
| Sesi Pomodoro | `SesiPomodoroService` |
| Dashboard | `DashboardService` |

Tidak semua API Controller harus memanggil seluruh Service. Pemilihan Service harus mengikuti kebutuhan masing-masing endpoint.

**Hal yang perlu diperhatikan:**

- REST API Developer tidak bertanggung jawab membuat ulang `app/Services/`.
- API Controller tidak seharusnya menyalin logika bisnis yang sudah ditangani Service.
- API Controller tetap bertanggung jawab atas request, validasi sesuai kontrak, autentikasi/otorisasi API, dan response JSON.
- Apabila Service belum menyediakan proses yang diperlukan suatu endpoint, komunikasikan kebutuhan tersebut kepada BE.
- BE bertanggung jawab menyesuaikan implementasi Service apabila perubahan memang diperlukan.

Nama method dan parameter aktual harus dilihat langsung pada file Service. README ini menjelaskan fungsi dan tanggung jawabnya, bukan menggantikan dokumentasi kode.

### 10.3 Autentikasi API

Mekanisme autentikasi REST API harus mengikuti konfigurasi dan kesepakatan yang ditentukan pada kontrak API.

Jangan menyamakan autentikasi REST API dengan autentikasi Web berbasis Laravel `web` guard tanpa memastikan keduanya memang terintegrasi.

## 11. Struktur File Utama

Berikut gambaran lokasi komponen Backend yang berkaitan dengan pengerjaan KuyFokus.

```text
app/
├── Http/
│   └── Controllers/
│       ├── Controller.php
│       ├── PendaftaranController.php
│       ├── AutentikasiController.php
│       ├── TugasController.php
│       ├── FilterTugasController.php
│       ├── KetersediaanController.php
│       ├── JadwalController.php
│       ├── SesiPomodoroController.php
│       └── DashboardController.php
│
├── Services/
│   ├── PendaftaranService.php
│   ├── AutentikasiService.php
│   ├── TugasService.php
│   ├── PenilaianTugasService.php
│   ├── FilterTugasService.php
│   ├── KetersediaanService.php
│   ├── PenjadwalanService.php
│   ├── SesiPomodoroService.php
│   └── DashboardService.php
│
│
routes/
└── web.php

docs/
└── api-contract.md
```

Struktur tersebut menunjukkan lokasi komponen utama. File lain seperti Middleware, konfigurasi aplikasi, dan View tetap mengikuti struktur Laravel yang digunakan pada proyek.

## 12. Status dan Catatan Integrasi

Pengerjaan Backend mencakup beberapa bagian yang saling berkaitan:

- Implementasi pendaftaran akun, login, dan logout.
- Penggunaan Model `User` dan Eloquent untuk penyimpanan akun.
- Penggunaan Laravel Authentication `web` guard dan Session.
- Implementasi Remember Me dengan pilihan pengguna.
- Pemisahan Controller dan Service.
- Penggunaan parent class `Controller` untuk fungsi umum.
- Pengelolaan tugas dan sisa estimasi.
- Penilaian prioritas dan risiko tugas.
- Filter tugas.
- Pengelolaan ketersediaan mingguan.
- Pengelolaan pengecualian tanggal.
- Penyusunan ulang jadwal secara otomatis ketika data yang berkaitan berubah.
- Penguncian blok yang sudah Berjalan atau Selesai ketika penyusunan ulang.
- Penandaan tugas sebagai Berisiko apabila sisa tugas tidak dapat seluruhnya dialokasikan sampai deadline.
- Pengelolaan sesi fokus/Pomodoro.
- Rekomendasi metode Pomodoro berdasarkan karakteristik tugas.
- Penggunaan `session_status` untuk membedakan sesi selesai, sedang berlangsung, dan batal.
- Penyediaan data Dashboard.

Pengerjaan dan integrasi seluruh bagian tetap perlu diselaraskan dengan struktur Model, Database, Frontend, dan REST API yang disepakati oleh tim.

Hal yang perlu diperiksa selama integrasi:

1. Perubahan struktur Model atau Database yang memengaruhi Service.
2. Kesesuaian nama input Frontend dengan validasi Backend.
3. Kesesuaian route Web dengan form dan navigasi Frontend.
4. Kesesuaian endpoint REST API dengan `docs/api-contract.md`.
5. Penggunaan Service oleh REST API agar tidak terjadi duplikasi logika bisnis.
6. Kepemilikan data berdasarkan pengguna yang sedang login.
7. Penggunaan `method` dan `session_status` pada sesi Pomodoro harus mengikuti fungsi masing-masing.
8. Pengujian alur fitur dari request sampai perubahan data di Database.
9. Pastikan `.env` memiliki konfigurasi berikut apabila memang diperlukan oleh konfigurasi Session aplikasi:

```env
SESSION_EXPIRE_ON_CLOSE=true
```

**Tujuan struktur Backend ini adalah menjaga agar logika bisnis KuyFokus memiliki satu implementasi yang terpusat, sementara Web dan REST API dapat menyediakan jalur komunikasi yang berbeda untuk mengakses fitur yang sama.**