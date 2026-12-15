> Arsip dokumentasi MATRAS sebelum penggabungan. Perintah, cakupan fitur, dan hasil tes di sini bukan hasil MATRA-FINAL. Gunakan ../FINAL.md untuk panduan terkini.

# Integrasi alur inti MATRA

13 Desember 2026. Branch lokal `integration/matra`, folder kerja `C:\Rapid\Code\MATRAS\MATRAS`.

Dokumen ini melanjutkan catatan login dan master data. Implementasi memakai keputusan tim dalam Rancangan PPW dan Notulensi PPW, beserta penegasan bahwa PJ boleh melepas ruang yang sudah dikonfirmasi pada hari H sebelum jam mulai. Tidak ada migrasi baru pada tahap integrasi.

## Hasil tiap tahap

| Tahap | Implementasi | Pengujian |
| --- | --- | --- |
| 1 | Branch integrasi dan kontrak data | Status Git dan integrasi sumber backend/frontend |
| 2 | Login email/password, cookie sesi, CSRF, `/api/me`, logout, dan akses role | Tes Laravel serta browser Admin/PJ, refresh, akses lintas role, dan logout |
| 3 | CRUD master data dan penugasan PJ | Tes role, periode penugasan, validasi, relasi, pagination, dan formulir browser |
| 4 | Jadwal mingguan, daftar pertemuan, konfirmasi, pelepasan, dan status waktu | Tes API per tahap, termasuk batas tenggat dan jam mulai, serta alur browser |
| 5 | Pencarian slot, pengajuan, detail/riwayat, persetujuan dan penolakan | Tes isolasi data PJ, pesaing, duplikasi, penolakan manual, serta transaksi keputusan |
| 6 | Pencarian publik, detail ruang, kalender, dashboard nyata, dan regresi | Browser tanpa login, pembatasan respons publik, mobile, 200% zoom, koneksi, sesi, serta pembacaan MySQL |

## Susunan kode

| Berkas | Tanggung jawab |
| --- | --- |
| `resources/views/frontend/*.blade.php` | Empat belas halaman aktif yang dirender melalui route Laravel |
| `public/assets/js/auth.js` | Permintaan JSON, cookie sesi, CSRF, login/logout, dan penerusan slot pilihan setelah login PJ |
| `public/assets/js/ui.js` | Format WIB, label status, tabel, pagination, formulir, modal, dan pembacaan semua halaman pilihan |
| `public/assets/js/index.js` | Navigasi umum, shell dashboard, pemeriksaan sesi/role, dan sidebar mobile |
| `public/assets/js/master-data.js` | Master data Admin serta identitas dan penugasan PJ |
| `public/assets/js/workflow.js` | Ringkasan, jadwal, konfirmasi/pelepasan, formulir booking, serta keputusan dan riwayat |
| `public/assets/js/rooms.js` | Pencarian, detail ruang, dan kalender publik/privat dengan data yang sama |
| `public/assets/css/style.css`, `public/assets/images` | Stylesheet dan gambar publik |
| `app/Support/FrontendData.php` | Pemetaan respons jadwal, pertemuan, dan booking; penyaringan atribut untuk publik |
| `app/Support/OccurrenceFilters.php` | Validasi dan filter tanggal, rentang, ruang, waktu, status, dan slot yang dapat diajukan |
| `app/Support/OccurrenceWindow.php` | Status efektif sesuai waktu dan batas peminjaman |
| `routes/occurrence-expiry.php` | Perintah sinkronisasi status dan jadwal tiap menit |

`public/assets/js/index.js` tidak menjalankan simulasi jadwal/booking atau menyimpan data dashboard pada localStorage. Data simulasi lama di browser diabaikan. URL lama yang tidak digunakan dialihkan menuju halaman aktif. Dua berkas HTML lama yang kosong telah dihapus bersama folder `frontend` setelah seluruh file aktif dipindahkan.

HTML dirender dari `resources/views/frontend`, dan setiap referensi aset memakai `asset('assets/...')`. URL halaman/API tetap sama, sehingga alur pada panduan uji manual masih berlaku. Route khusus pengiriman file JS/CSS/gambar sudah dihapus karena aset berada di `public`. Dashboard tetap dirender melalui autentikasi/role, dan template Blade tidak berada pada direktori publik.

## Kontrak API yang ditambahkan atau dilengkapi

Semua permintaan memakai JSON, tanggal kalender `YYYY-MM-DD`, serta waktu slot `HH:mm:ss` dalam WIB. Timestamp memakai ISO 8601 dengan offset. Daftar mengikuti pagination Laravel dengan `data`, `current_page`, `last_page`, dan `total`. Respons satu objek memakai `data`.

| Endpoint | Akses dan perilaku |
| --- | --- |
| `GET /api/academic-schedules` | Admin, pola mingguan beserta nama mata kuliah/dosen, tanggal, dan jumlah pertemuan |
| `POST /api/academic-schedules` | Admin, membuat pola dan seluruh pertemuan dalam satu transaksi |
| `GET /api/occurrences` | Admin melihat semua yang cocok; PJ otomatis dibatasi ke mata kuliah dan periode tugasnya |
| `PATCH /api/occurrences/{id}/confirm` | PJ yang ditugaskan, hanya jika tenggat dan status mendukung |
| `PATCH /api/occurrences/{id}/release` | PJ yang ditugaskan, dari PENDING_CONFIRMATION atau CONFIRMED sebelum jam mulai |
| `GET /api/booking-requests` | Admin melihat semua, PJ hanya miliknya. Filter `status`, `date`, dan `occurrence_id` |
| `GET /api/booking-requests/{id}` | Admin atau pemohon sendiri, dengan detail ruang/waktu dan keputusan |
| `POST /api/booking-requests` | PJ, `occurrence_id`, `subject_code`, dan `purpose` |
| `PATCH /api/booking-requests/{id}/approve` | Admin, satu pemenang per slot dan penolakan pesaing dalam transaksi |
| `PATCH /api/booking-requests/{id}/reject` | Admin, wajib `rejection_reason` |
| `GET /api/public/rooms` | Publik, filter opsional `type` dengan nilai Ruang Kelas atau Lab Komputer |
| `GET /api/public/rooms/{code}` | Publik, spesifikasi ruang dari database |
| `GET /api/public/occurrences` | Publik, daftar pertemuan dengan status efektif dan `bookable` |
| `GET /api/public/occurrences/{id}` | Publik, satu slot untuk detail dan formulir pengajuan |
| `GET /api/dashboard` | Admin/PJ, hitungan sesuai role dan waktu pembaruan server |

Filter pertemuan memakai `date`, atau pasangan `from` dan `to` dengan maksimal 31 hari termasuk kedua batas. Filter waktu memakai pasangan `start_time` dan `end_time` dalam `HH:mm` dan mencari irisan interval. `bookable=1` membatasi hasil ke slot AVAILABLE yang belum dimulai. Pagination mengirim `page`.

Pertemuan privat memiliki `confirmation_deadline`, `can_confirm`, dan `can_release`. Tombol mengikuti izin tersebut, tetapi controller tetap memeriksa ulang saat perubahan dikirim.

Booking memiliki detail `occurrence`, `subject_name`, timestamp, alasan penolakan, serta `can_approve` dan `can_reject`. Identitas pemohon dan reviewer dibatasi ke ID/nama dan hanya dimuat pada respons Admin. Publik tidak menerima identitas akun, kontak, tujuan pengajuan, atau detail keputusan internal.

## Aturan dan keputusan rancangan

1. Admin membuat jadwal mingguan maksimal 366 hari, dengan minimal satu hari perkuliahan. Hari memakai ISO 1 (Senin) sampai 7 (Minggu). Pertemuan pertama harus di masa mendatang.
2. Tenggat konfirmasi setiap pertemuan adalah H-1 pukul 23:59:59 WIB. Pada detik tenggat konfirmasi masih diterima, setelahnya slot efektif AVAILABLE.
3. Pelepasan dilakukan hanya ketika ruang pertemuan tidak jadi digunakan. Status CONFIRMED tetap dapat dilepas sebelum jam mulai, termasuk pada hari H.
4. Pengajuan dan persetujuan ditutup tepat saat jam mulai. Pemakaian mengikuti jam mulai dan jam selesai slot asal; belum ada peminjaman sebagian jam atau perpanjangan slot.
5. Pencarian waktu menggunakan interval setengah terbuka: jadwal yang selesai tepat pada waktu mulai pencarian tidak dianggap beririsan. Tombol pengajuan hanya ditampilkan jika slot dapat diajukan dan mencakup seluruh interval pencarian.
6. Ruang tanpa slot bukan otomatis dapat dipinjam. Formulir memerlukan ID schedule occurrence yang AVAILABLE.
7. PJ memilih mata kuliah dari penugasannya yang berlaku pada tanggal slot. Hak tersebut diperiksa kembali oleh backend.
8. Pengajuan PENDING tidak mengunci slot sebagai reservasi. Beberapa PJ dapat mengajukan sebelum keputusan. Pengajuan PENDING ganda dari akun yang sama ke slot yang sama ditolak.
9. Antrean PENDING ditampilkan dari ID paling awal sebagai urutan penerimaan. Urutan ini membantu peninjauan, sedangkan keputusan tetap dibuat Admin; sistem tidak memaksakan persetujuan otomatis kepada urutan pertama.
10. Persetujuan memakai lock dan transaksi yang sudah ada. Slot menjadi RESERVED, pemenang APPROVED, dan pesaing PENDING menjadi REJECTED.
11. Penolakan manual wajib memiliki alasan dan mempertahankan ketersediaan slot. Booking PENDING yang waktunya berlalu tidak otomatis dibatalkan; Admin dapat menolaknya, sementara persetujuan sudah ditutup.
12. Saat RESERVED dipakai oleh mata kuliah peminjam, tampilan publik menampilkan mata kuliah peminjam sebagai kegiatan saat ini. Alokasi mata kuliah asal tetap tersedia sebagai `original_subject_code` dan `original_subject_name`.
13. CONFIRMED/RESERVED menjadi IN_PROGRESS saat jam mulai, lalu COMPLETED saat jam selesai. Slot lain yang waktu akhirnya telah lewat juga ditampilkan sebagai COMPLETED, yang berarti periode slot selesai, bukan bukti ruangan benar-benar dipakai.
14. API menghitung status efektif saat membaca. Scheduler menyimpan perubahan tanpa bergantung pada kunjungan pengguna. Perintah lama `occurrences:release-expired` tetap tersedia; jadwal tiap menit memakai `occurrences:sync-status`.
15. Akun PJ dibuat dan ditugaskan Admin. Halaman pendaftaran lama diganti informasi prosedur tersebut. Login memakai email/password, dengan cookie sesi Laravel.

```mermaid
stateDiagram-v2
    [*] --> PENDING_CONFIRMATION: Jadwal dibuat sebelum tenggat
    PENDING_CONFIRMATION --> CONFIRMED: PJ konfirmasi sampai H-1 23.59.59
    PENDING_CONFIRMATION --> AVAILABLE: Lewat tenggat atau PJ melepas
    CONFIRMED --> AVAILABLE: PJ melepas sebelum jam mulai
    AVAILABLE --> RESERVED: Admin menyetujui satu booking
    CONFIRMED --> IN_PROGRESS: Jam mulai
    RESERVED --> IN_PROGRESS: Jam mulai
    IN_PROGRESS --> COMPLETED: Jam selesai
    AVAILABLE --> COMPLETED: Periode slot selesai
```

## Cara mencoba melalui browser

1. Jalankan `artisan serve` dari folder repo. Buka `http://127.0.0.1:8000/`.
2. Pada terminal lain, jalankan `artisan schedule:work`. Untuk satu kali sinkronisasi, gunakan `artisan occurrences:sync-status`.
3. Login Admin. Siapkan mata kuliah, dosen, dan ruang melalui master data.
4. Siapkan akun PJ pemilik jadwal dan akun PJ peminjam. Tetapkan masing-masing mata kuliah dan periode tugas pada Daftar Penugasan PJ.
5. Buat jadwal mingguan untuk mata kuliah pemilik. Untuk mencoba konfirmasi, pilih pertemuan esok hari atau setelahnya agar tenggat belum lewat.
6. Login sebagai PJ pemilik dan buka Konfirmasi & Pelepasan. Konfirmasi satu pertemuan, lalu lepas jika ruang tidak jadi digunakan. Slot berubah AVAILABLE.
7. Buka pencarian tanpa login, pilih tanggal dan interval slot, kemudian buka detail atau kalender. Hanya slot yang dapat diajukan memiliki tautan pengajuan.
8. Login PJ peminjam dari tautan slot tersebut. Pilihan slot diteruskan setelah login. Isi mata kuliah yang ditugaskan dan tujuan penggunaan, kemudian kirim.
9. Jika ingin memeriksa pesaing, buat pengajuan dari akun PJ lain ke slot yang sama sebelum keputusan.
10. Login Admin, buka Pengajuan & Riwayat, lalu setujui salah satu pengajuan. Periksa pemenang APPROVED, pesaing REJECTED, dan slot RESERVED.
11. Pada slot lain yang tersedia, buat pengajuan dan tolak dengan alasan. Periksa bahwa slot tetap AVAILABLE serta alasan terlihat pada pemohon.

Data baru dimasukkan secara sengaja lewat UI saat mencoba langkah ini. Pengujian otomatis tidak memasukkan fixture ke MySQL lokal `uas_matra`.

## Pengujian dan bukti

`tests/Feature/WorkflowIntegrationTest.php` menambahkan lima skenario bisnis yang dijalankan setelah perubahan per tahap. Hasil suite akhir adalah **14 tes lulus, 198 assertions**, memakai SQLite in-memory.

Setelah pemindahan halaman ke Blade, tes akses halaman diperbarui untuk memeriksa view, referensi aset, dan proteksi template. Hasil terbaru **14 tes lulus, 212 assertions**. Kompilasi Blade dan pemeriksaan browser untuk struktur baru juga dilakukan.

Backend memeriksa jadwal berulang, penolakan bentrok, batas tenggat, konfirmasi lalu pelepasan sebelum mulai, periode penugasan, daftar privat, status/filter yang konsisten dengan scheduler, duplikasi pengajuan, penolakan akses pengguna lain, persetujuan tunggal dan pesaing, alasan penolakan, penutupan pengajuan/persetujuan saat jam mulai, dashboard nyata, serta penyaringan respons publik.

Pengujian browser memakai Chrome dan database SQLite QA terpisah di direktori sementara. Pengujian ini telah menjalankan:

- Tahap 4 PASS: formulir jadwal menghasilkan dua pertemuan pada tanggal yang tepat; jadwal bentrok ditolak; PJ mengonfirmasi lalu melepas slot terkonfirmasi.
- Publik PASS: pencarian tanpa login, detail ruang, kalender tujuh hari, navigasi pekan sebelumnya/berikutnya, dan ketiadaan data pribadi.
- Tahap 5 PASS: pilihan slot bertahan melewati login; pilihan mata kuliah sesuai penugasan; dua PJ mengajukan; persetujuan menolak pesaing; pemohon membaca detail/riwayat miliknya.
- Penolakan PASS: alasan wajib, keputusan tersimpan, slot tetap tersedia, filter status bekerja, dan dashboard menghitung semua pengajuan akun.
- Mobile PASS: kalender dan pencarian pada viewport 390 piksel tidak memperlebar halaman; tabel dapat digeser dalam panel; formulir muat dalam dialog; Escape menutup modal; pencarian diuji pada pembesaran 200%.
- Kesalahan PASS: koneksi terputus menampilkan pesan dan tombol coba ulang; sesi yang dibatalkan dari luar halaman mengarah ke login pada permintaan berikutnya.
- Regresi PASS: login/logout dan pengelolaan master data dari langkah sebelumnya diperiksa ulang.

Pemeriksaan baca MySQL lokal berhasil pada sembilan kombinasi controller/role: ScheduleOccurrenceController, BookingRequestController, dan DashboardController masing-masing sebagai Admin/PJ, PublicController rooms/occurrences, serta daftar AcademicScheduleController.

Suite perubahan data pada MySQL uji belum dijalankan. Akun `matras_local` tidak memiliki izin membuat database QA baru, sehingga percobaan pembuatan database ditolak. Tidak ada pengujian RefreshDatabase yang diarahkan ke `uas_matra`. Pengujian SQLite dan pembacaan controller MySQL memiliki batas ini; uji transaksi paralel pada MySQL belum diulang dalam tahap integrasi.

Pemeriksaan format PHP, sintaks JavaScript, dan `git diff --check` juga dijalankan. Tidak ada migrasi atau perubahan konfigurasi koneksi database lokal.

## Pemeriksaan tampilan

Arah tampilan mengikuti MATRA yang sudah ada: warna hijau untuk aksi utama, Poppins untuk kesinambungan frontend, panel/formulir/tabel untuk pekerjaan Admin dan PJ. ENERGY 1, RHYTHM 1, MOTION 1. Kalender disajikan sebagai daftar pertemuan tujuh hari agar setiap baris mengacu ke slot nyata, tanpa sel jadwal simulasi. Tidak ada aset visual baru.

- Hard Gate PASS: kontrol jadwal, filter, modal, konfirmasi, pelepasan, pengajuan, keputusan, detail, pagination, kalender, dan login/logout menjalankan aksi nyata. Keadaan kosong, memuat, dan gagal memiliki teks. Respons API dirender sebagai teks yang di-escape.
- Purpose Gate PASS: warna/font mengikuti frontend tim. Tabel dipakai untuk membandingkan ruang, waktu, dan status; modal menjaga konteks satu keputusan; badge menunjukkan status server. Tidak ada statistik atau ilustrasi tambahan yang dibuat sebagai hiasan.
- Liveliness PASS: aksi utama setiap halaman mengikuti tugas pengguna, yaitu membuat jadwal, mengonfirmasi, mencari slot, atau memutuskan pengajuan. Spasi memisahkan filter, hasil, dan tindakan dengan pola panel MATRA.
- Craftsmanship PASS: pengujian browser mencakup aksi inti, keadaan gagal, viewport sempit, dan pembesaran 200%. Sidebar mobile memiliki keadaan expanded, penanganan fokus, Escape, serta pembatasan fokus pada menu yang terbuka. Fokus formulir memiliki outline yang terlihat.
- Kontras PASS untuk warna yang ditambahkan/diperbaiki: teks #46586b pada putih 7,32:1, putih pada aksi #006569 6,85:1, dan batas input #718096 pada putih 4,02:1 untuk komponen. Label status selalu memakai teks. Angka Web Vitals tidak diukur.

## Di luar alur inti yang disepakati

Pelaporan ketidaksesuaian, penutupan ruang, pemindahan alokasi, audit aktivitas, dan pembatalan booking memerlukan keputusan tambahan atau penyimpanan yang belum tersedia. Halaman demo terkait sudah diganti keterangan belum tersedia. Tidak ada tombol yang mengaku menyimpan laporan atau menutup ruang hanya di browser.

Pola kelas hybrid/bergantian, perubahan atau penghapusan jadwal yang sudah menghasilkan reservasi, serta reset password lewat halaman Admin juga belum diperluas. Jadwal pada integrasi ini dibuat sebagai pola mingguan sebagaimana controller yang ditugaskan.
