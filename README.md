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

### 9.3 File Backend dan Variabel yang Perlu Disesuaikan dengan Frontend

| File Backend | Nama Variabel | Penjelasan |
|---|---|---|
| `routes/web.php` | URL endpoint, HTTP method, route parameter | Menentukan alamat request dan jenis request (`GET`, `POST`, `PUT`, `DELETE`). URL dan method yang digunakan FE harus sesuai dengan route yang didaftarkan di BE. |
| `AutentikasiController.php` | `email`, `password`, `remember` | Data untuk login. `email` dan `password` digunakan untuk memverifikasi akun, sedangkan `remember` menentukan apakah pengguna ingin mempertahankan sesi login melalui fitur Ingat Saya. |
| `PendaftaranController.php` | `name`, `email`, `password`, `password_confirmation` | Data untuk membuat akun baru. `password_confirmation` harus berisi konfirmasi password yang sama dengan `password`. |
| `TugasController.php` | `task_id`, `title`, `description`, `course_id`, `work_type`, `deadline`, `estimated_minutes`, `remaining_minutes`, `status`, `priority` | `task_id` merupakan identitas tugas. `title` adalah nama tugas, `description` adalah deskripsi, `course_id` menunjukkan mata kuliah, `work_type` menentukan jenis pengerjaan (`Sprint` atau `Flexible`), `deadline` adalah batas pengumpulan, dan `estimated_minutes` adalah estimasi waktu pengerjaan. `remaining_minutes` menunjukkan estimasi waktu yang masih tersisa, sedangkan `status` dan `priority` menunjukkan kondisi serta tingkat prioritas tugas. Perlu diperhatikan bahwa `remaining_minutes` dan `priority` dikelola oleh BE, sehingga FE umumnya membaca nilainya dari response, bukan mengirimkannya saat membuat tugas. |
| `FilterTugasController.php` | `status`, `course_id`, `work_type` | Digunakan sebagai parameter filter tugas. `status` menyaring berdasarkan kondisi tugas, `course_id` berdasarkan mata kuliah, dan `work_type` berdasarkan jenis pengerjaan. |
| `KetersediaanController.php` | `day_of_week` | Menunjukkan hari ketersediaan pengguna menggunakan angka 1–7, yaitu Senin sampai Minggu. Untuk field waktu dan tanggal, FE harus mengikuti nama field yang digunakan pada validasi request di Controller, termasuk untuk pengaturan ketersediaan mingguan dan pengecualian tanggal tertentu. |
| `JadwalController.php` | `task_id`, `start_time`, `end_time`, `block_status` | `task_id` menunjukkan tugas yang dijadwalkan. `start_time` dan `end_time` menunjukkan waktu mulai dan selesai blok jadwal. `block_status` menunjukkan kondisi blok jadwal, misalnya terjadwal atau sedang berjalan. |
| `SesiPomodoroController.php` | `task_ids`, `task_id`, `schedule_block_id`, `method`, `duration_minutes`, `session_status` | `task_ids` merupakan daftar ID tugas yang dipilih untuk mendapatkan rekomendasi metode Pomodoro. `task_id` menunjukkan tugas yang dikerjakan dalam sesi, sedangkan `schedule_block_id` menghubungkan sesi dengan blok jadwal. `method` menentukan metode Pomodoro yang dipilih, `duration_minutes` menunjukkan durasi fokus dalam menit, dan `session_status` menunjukkan kondisi sesi, seperti `Selesai`, `SedangBerlangsung`, atau `Batal`. |
| `DashboardController.php` | Key response dashboard | FE perlu menyesuaikan nama properti yang dibaca dengan key JSON yang dikirim Controller. Data yang ditampilkan mencakup jumlah tugas aktif dan selesai, jadwal terdekat, tugas yang berisiko melewati deadline, serta total durasi fokus. |

**Catatan integrasi:**
1. Nama variabel pada request FE harus sama dengan nama field yang divalidasi oleh Controller BE.
2. Nama properti yang dibaca FE harus sama dengan key pada response JSON BE.
3. Nilai pilihan seperti `work_type` dan `method` harus menggunakan format yang diterima BE. Jangan mengganti penulisan nilainya secara sepihak.
4. Tidak semua variabel harus dikirim FE. Beberapa variabel, seperti `remaining_minutes`, `priority`, dan `session_status`, dapat dikelola oleh BE dan dikirimkan kembali sebagai response.
5. File Service dan Model tidak perlu disamakan namanya dengan variabel FE karena keduanya menangani proses internal BE. Penyesuaian komunikasi FE dan BE terutama dilakukan melalui Route, Controller, request, dan response.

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