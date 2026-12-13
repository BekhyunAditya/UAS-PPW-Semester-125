# KuyFokus — REST API Contract

## 1. Pendahuluan

Dokumen ini menjelaskan rancangan REST API untuk menghubungkan aplikasi KuyFokus dengan Backend dan Database dalam mengelola tugas, jadwal, serta sesi fokus pengguna.

Pertukaran data menggunakan JSON. Data tugas dan seluruh sumber daya terkait harus dibatasi berdasarkan ID pengguna yang sedang terautentikasi.

## 2. Format Response

### Response berhasil

{
    "success": true,
    "message": "Data berhasil diambil",
    "data": []
}

### Response gagal

{
    "success": false,
    "message": "Data tidak ditemukan",
    "errors": null
}

## 3. Daftar Endpoint

| No. | Method | Endpoint | Fungsi |
|---|---|---|---|
| 1 | GET | `/api/tasks` | Mengambil daftar tugas |
| 2 | POST | `/api/tasks` | Menambahkan tugas |
| 3 | PATCH | `/api/tasks/{id}` | Mengubah informasi tugas |
| 4 | PATCH | `/api/tasks/{id}/complete` | Menandai tugas selesai secara manual |
| 5 | DELETE | `/api/tasks/{id}` | Menghapus tugas |
| 6 | GET | `/api/schedule` | Mengambil jadwal pengguna |
| 7 | POST | `/api/schedule/rebuild` | Menyusun ulang jadwal |
| 8 | POST | `/api/focus-sessions` | Memulai sesi fokus |
| 9 | PATCH | `/api/focus-sessions/{id}/complete` | Mengakhiri sesi fokus sebagai selesai |
| 10 | PATCH | `/api/focus-sessions/{id}/cancel` | Membatalkan sesi fokus |

Catatan: daftar endpoint ini merupakan kontrak integrasi. Pendaftaran route API dan implementasi API Controller tetap dikerjakan oleh anggota yang menangani REST API.

## 4. Detail Endpoint Tasks

### 4.1 GET /api/tasks

Mengambil daftar tugas milik pengguna yang sedang login.

Parameter query opsional untuk filter dan pengurutan:

| Parameter | Fungsi | Contoh |
|---|---|---|
| `status` | Memfilter status tugas | `status=Belum%20Terjadwal` |
| `course_name` | Memfilter nama mata kuliah, mendukung pencarian sebagian | `course_name=Pemrograman` |
| `work_type` | Memfilter jenis pekerjaan | `work_type=Flexible` |
| `priority` | Memfilter prioritas hasil perhitungan sistem | `priority=Tinggi` |
| `search` | Mencari judul, mata kuliah, atau catatan | `search=laporan` |
| `deadline_from` | Batas awal deadline | `deadline_from=2026-11-19` |
| `deadline_to` | Batas akhir deadline | `deadline_to=2026-11-30` |
| `sort_by` | Kolom pengurutan | `sort_by=deadline` |
| `sort_direction` | Arah pengurutan, `asc` atau `desc` | `sort_direction=asc` |

Parameter dapat digabungkan. Filter mata kuliah menggunakan pencocokan sebagian, sedangkan status dan jenis pekerjaan menggunakan pencocokan nilai yang sudah dinormalisasi.

**Response berhasil:**

{
    "success": true,
    "message": "Daftar tugas berhasil diambil",
    "data": [
        {
            "id": 1,
            "title": "Mengerjakan tugas PPW",
            "course_name": "Pemrograman Web",
            "deadline": "2026-11-20 23:59:00",
            "estimated_minutes": 120,
            "remaining_minutes": 120,
            "work_type": "Flexible",
            "priority": "Tinggi",
            "notes": "Menyelesaikan REST API",
            "status": "Belum Terjadwal"
        }
    ]
}

### 4.2 POST /api/tasks

Menambahkan tugas baru.

**Request JSON:**

{
    "title": "Mengerjakan tugas PPW",
    "course_name": "Pemrograman Web",
    "deadline": "2026-11-20 23:59:00",
    "estimated_minutes": 120,
    "work_type": "Flexible",
    "notes": "Menyelesaikan REST API"
}

**Response berhasil:**

{
    "success": true,
    "message": "Tugas berhasil ditambahkan",
    "data": {
        "id": 1,
        "title": "Mengerjakan tugas PPW",
        "course_name": "Pemrograman Web",
        "remaining_minutes": 120,
        "status": "Terjadwal"
    }
}

Ketentuan:
- `remaining_minutes` diinisialisasi Backend dengan nilai yang sama seperti `estimated_minutes`.
- `user_id` diambil dari pengguna yang sedang login, bukan dari request.
- `priority` dihitung otomatis oleh Backend berdasarkan rasio beban dan deadline.
- Setelah tugas dibuat, Service memicu penyusunan ulang jadwal pengguna.

### 4.3 PATCH /api/tasks/{id}

Mengubah informasi tugas berdasarkan ID.

**Request JSON:**

{
    "title": "Menyelesaikan laporan PPW",
    "deadline": "2026-11-22 23:59:00",
    "estimated_minutes": 150,
    "work_type": "Sprint",
    "notes": "Memeriksa kembali hasil laporan"
}

Ketentuan:
- Field yang tidak dikirim tidak diubah.
- Jika `estimated_minutes` berubah, Backend menyesuaikan `remaining_minutes` berdasarkan selisih estimasi baru dan lama.
- Prioritas tidak dapat dikirim sebagai input karena dihitung Backend.
- Perubahan tugas memicu penyusunan ulang jadwal.
- Status penjadwalan dikelola sistem.

**Response berhasil:**

{
    "success": true,
    "message": "Tugas berhasil diperbarui",
    "data": {
        "id": 1,
        "title": "Menyelesaikan laporan PPW",
        "estimated_minutes": 150,
        "remaining_minutes": 150,
        "priority": "Sedang",
        "status": "Terjadwal"
    }
}

### 4.4 PATCH /api/tasks/{id}/complete

Menandai tugas selesai berdasarkan tindakan pengguna, bukan berdasarkan nilai sisa estimasi.

Tidak memerlukan body request.

**Response berhasil:**

{
    "success": true,
    "message": "Tugas berhasil ditandai selesai",
    "data": {
        "id": 1,
        "remaining_minutes": 0,
        "status": "Selesai"
    }
}

Ketentuan:
- Backend mengubah status menjadi `Selesai`.
- `remaining_minutes` diubah menjadi 0.
- Sisa estimasi yang mencapai 0 setelah sesi fokus tidak otomatis menandai tugas selesai.
- Tugas yang masih mempunyai sesi fokus atau blok jadwal berjalan tidak dapat ditandai selesai.
- Penyusunan ulang jadwal dilakukan setelah tugas ditandai selesai.

### 4.5 DELETE /api/tasks/{id}

Menghapus tugas berdasarkan ID.

Penghapusan dibatasi pada tugas milik pengguna yang sedang login. Data turunan yang terkait dengan tugas dihapus untuk menjaga konsistensi relasi.

**Response berhasil:**

{
    "success": true,
    "message": "Tugas berhasil dihapus",
    "data": null
}

## 5. Detail Endpoint Schedule

### 5.1 GET /api/schedule

Mengambil blok jadwal pengguna dari Model `ScheduleBlock`.

**Response berhasil:**

{
    "success": true,
    "message": "Jadwal berhasil diambil",
    "data": [
        {
            "id": 1,
            "task_id": 1,
            "start_time": "2026-11-19 09:00:00",
            "end_time": "2026-11-19 11:00:00",
            "block_status": "Terjadwal"
        }
    ]
}

### 5.2 POST /api/schedule/rebuild

Meminta Backend menyusun ulang jadwal berdasarkan tugas, prioritas, deadline, dan ketersediaan pengguna.

Ketentuan:
- Sprint harus ditempatkan sebagai satu blok utuh dalam satu hari.
- Flexible dibagi menjadi blok fokus maksimal 25 menit.
- Blok yang sedang Berjalan atau sudah Selesai dipertahankan.
- Blok yang belum dimulai dapat dihitung ulang.
- Tugas yang tidak dapat seluruhnya ditempatkan diberi status Berisiko.

**Response berhasil:**

{
    "success": true,
    "message": "Penyusunan ulang jadwal selesai",
    "data": []
}

## 6. Detail Endpoint Focus Sessions

### 6.1 GET /api/focus-sessions/recommendations

Mengambil rekomendasi metode Pomodoro untuk tugas aktif pengguna. Jika `task_ids` tidak dikirim, Backend mengembalikan rekomendasi untuk seluruh tugas aktif. Pengguna juga dapat mengirim satu atau beberapa ID tugas.

Contoh query:

`GET /api/focus-sessions/recommendations?task_ids[]=1&task_ids[]=2`

Setiap tugas mendapatkan beberapa pilihan metode yang diurutkan berdasarkan kesesuaian dengan prioritas, deadline, rasio beban, sisa estimasi, jenis pekerjaan, dan informasi tugas.

| Metode | Waktu Fokus | Istirahat | Istirahat Panjang |
|---|---:|---:|---:|
| Micro | 10–15 menit | 2–5 menit | 15 menit |
| Klasik | 25 menit | 5 menit | 15–30 menit |
| Akademik | 45 menit | 15 menit | 30 menit |
| JamEfektif | 50 menit | 10 menit | 20–30 menit |
| DeskTime | 52 menit | 17 menit | 30 menit |
| DeepWork | 90 menit | 20–30 menit | 45–60 menit |

Istirahat panjang diberikan setiap 4 siklus. Backend mengirimkan durasi fokus dan istirahat default beserta rentangnya agar Frontend dapat menampilkan konfigurasi timer.

Untuk tugas Flexible, rekomendasi dibatasi pada metode dengan waktu fokus maksimal 25 menit karena blok jadwal Flexible dibuat maksimal 25 menit.

### 6.2 POST /api/focus-sessions

Memulai sesi fokus yang terhubung dengan tugas dan blok jadwal. Pengguna harus memilih salah satu metode dari rekomendasi sistem.

**Request JSON:**

{
    "task_id": 1,
    "schedule_block_id": 1,
    "method": "Klasik"
}

**Response berhasil:**

{
    "success": true,
    "message": "Sesi fokus berhasil dimulai",
    "data": {
        "id": 1,
        "task_id": 1,
        "schedule_block_id": 1,
        "started_at": "2026-11-19 09:00:00",
        "ended_at": null,
        "method": "Klasik",
        "session_status": "SedangBerlangsung"
    }
}

Ketentuan:
- `started_at` ditentukan Backend ketika sesi dimulai.
- `method` hanya menerima `Micro`, `Klasik`, `Akademik`, `JamEfektif`, `DeskTime`, atau `DeepWork`.
- Metode yang dipilih disimpan pada kolom `method` dan tidak berubah ketika sesi dibatalkan.
- Sesi harus terhubung dengan blok jadwal yang sedang berjalan.
- Sisa waktu pada blok harus cukup untuk durasi fokus metode yang dipilih.
- Untuk tugas Flexible, metode yang dipilih tidak boleh melebihi 25 menit.
- Satu pengguna hanya boleh memiliki satu sesi fokus dengan `session_status` `SedangBerlangsung` pada satu waktu.

### 6.3 PATCH /api/focus-sessions/{id}/complete

Mengakhiri sesi fokus sebagai selesai.

Backend mengisi `ended_at` berdasarkan waktu penyelesaian dan mengubah `session_status` menjadi `Selesai`. Durasi sesi dibatasi oleh durasi fokus dari metode yang dipilih dan akhir blok jadwal.

Durasi aktual yang tercatat mengurangi `remaining_minutes` tugas. Pengurangan tersebut tidak otomatis mengubah status tugas menjadi Selesai.

### 6.4 PATCH /api/focus-sessions/{id}/cancel

Membatalkan sesi fokus yang sedang berlangsung. Backend mengisi `ended_at` dan mengubah `session_status` menjadi `Batal`.

Sesi yang dibatalkan tidak dihitung sebagai total menit fokus dan tidak mengurangi estimasi tugas. Nilai `method` tetap menyimpan metode Pomodoro yang dipilih pengguna.

### 6.5 DELETE /api/focus-sessions/{id}

Menghapus riwayat sesi fokus. Sesi yang masih berlangsung harus dibatalkan terlebih dahulu. Jika sesi berstatus `Selesai` dihapus, kontribusi durasinya dikembalikan ke `remaining_minutes`. Sesi berstatus `Batal` tidak mengubah sisa estimasi tugas.

**Status sesi fokus:**

| Nilai | Keterangan |
|---|---|
| `Selesai` | Timer telah diselesaikan |
| `SedangBerlangsung` | Timer sedang berjalan |
| `Batal` | Timer dibatalkan pengguna |

## 7. HTTP Status Code

| Status Code | Keterangan |
|---|---|
| 200 | Permintaan berhasil |
| 201 | Data berhasil dibuat |
| 401 | Pengguna belum terautentikasi |
| 403 | Pengguna tidak memiliki akses |
| 404 | Data tidak ditemukan |
| 422 | Validasi data gagal |
| 500 | Terjadi kesalahan pada server |

## 8. Validasi Data

Validasi dilakukan sebelum data diproses.

Ketentuan validasi tugas:
- `title` wajib diisi.
- `course_name` wajib diisi.
- `deadline` harus berupa tanggal dan waktu yang valid.
- `estimated_minutes` harus berupa bilangan bulat positif.
- `work_type` hanya menerima `Sprint` atau `Flexible`.
- `priority` merupakan hasil perhitungan Backend dengan nilai `Tinggi`, `Sedang`, atau `Rendah`, bukan input pengguna.
- `status` menggunakan `Belum Terjadwal`, `Terjadwal`, `Berisiko`, atau `Selesai`.
- `user_id` diperoleh dari identitas pengguna yang terautentikasi dan tidak dikirim oleh Frontend.

Ketentuan validasi relasi:
- `task_id` harus mengarah ke tugas milik pengguna yang sedang login.
- `schedule_block_id` harus mengarah ke blok jadwal milik pengguna dan sesuai dengan tugas yang dipilih.
- Tugas selesai tidak dapat menerima sesi fokus baru.
- Blok jadwal yang sudah berakhir tidak dapat digunakan untuk memulai sesi fokus.

## 9. Integrasi dengan Backend

Logika bisnis bersama disediakan melalui Service berikut:

| Service | Tanggung Jawab |
|---|---|
| `TugasService` | CRUD tugas, inisialisasi dan perubahan remaining minutes, serta tandai selesai manual |
| `PenilaianTugasService` | Rasio beban dan klasifikasi prioritas otomatis |
| `FilterTugasService` | Query filter dan pengurutan tugas |

API Controller menggunakan Service tersebut sebagai sumber logika bisnis agar tidak membuat ulang proses yang sama. API Controller, route API, autentikasi API, dan format response akhir tetap menjadi bagian integrasi REST API Developer.
