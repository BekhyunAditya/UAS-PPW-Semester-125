# KuyFokus — REST API Contract

## 1. Pendahuluan   
Dokumen ini menjelaskan rancangan REST API yang digunakan pada aplikasi KuyFokus. API berfungsi sebagai penghubung antara aplikasi dengan database untuk mengelola tugas, jadwal, dan sesi fokus pengguna.

Format pertukaran data menggunakan JSON.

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
| 1 | GET | `/api/tasks` | Mengambil daftar tugas |
| 2 | POST | `/api/tasks` | Menambahkan tugas |
| 3 | PATCH | `/api/tasks/{id}` | Mengubah tugas |
| 4 | DELETE | `/api/tasks/{id}` | Menghapus tugas |
| 5 | GET | `/api/schedule` | Mengambil jadwal pengguna |
| 6 | POST | `/api/schedule/rebuild` | Membuat ulang jadwal |
| 7 | POST | `/api/focus-sessions` | Menyimpan sesi fokus |

## 4. Detail Endpoint Tasks

### 4.1 GET /api/tasks
Mengambil daftar tugas milik pengguna.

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
    "priority": "Tinggi",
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
        "status": "Belum Terjadwal"
    }
}

Catatan: `remaining_minutes` diinisialisasi dari `estimated_minutes`, sedangkan `user_id` diambil dari pengguna yang sedang login. Ketentuan ini perlu disepakati dengan tim Back-End.

### 4.3 PATCH /api/tasks/{id}
Mengubah informasi tugas berdasarkan ID.

**Request JSON:**
{
    "title": "Menyelesaikan laporan PPW",
    "priority": "Sedang",
    "status": "Terjadwal"
}

**Response berhasil:**
{
    "success": true,
    "message": "Tugas berhasil diperbarui",
    "data": {
        "id": 1,
        "title": "Menyelesaikan laporan PPW",
        "priority": "Sedang",
        "status": "Terjadwal"
    }
}

### 4.4 DELETE /api/tasks/{id}
Menghapus tugas berdasarkan ID.
**Response berhasil:**
{
    "success": true,
    "message": "Tugas berhasil dihapus",
    "data": null
}

## 5. Detail Endpoint Schedule

### 5.1 GET /api/schedule
Mengambil jadwal pengguna yang tersimpan pada tabel `schedule_blocks`.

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
            "status": "Terjadwal"
        }
    ]
}

### 5.2 POST /api/schedule/rebuild

Meminta sistem membuat ulang jadwal berdasarkan data tugas dan ketersediaan waktu pengguna.
**Response berhasil:**
{
    "success": true,
    "message": "Jadwal berhasil dibuat ulang",
    "data": []
}
Catatan: Mekanisme pembuatan jadwal perlu disesuaikan dengan logika penjadwalan yang dikembangkan tim.

## 6. Detail Endpoint Focus Sessions

### 6.1 POST /api/focus-sessions
Menyimpan sesi fokus pengguna yang berkaitan dengan tugas dan jadwal.

**Request JSON:**
{
    "task_id": 1,
    "schedule_block_id": 1,
    "started_at": "2026-11-19 09:00:00",
    "ended_at": "2026-11-19 09:25:00",
    "duration_minutes": 25,
    "session_status": "Selesai"
}

**Response berhasil:**
{
    "success": true,
    "message": "Sesi fokus berhasil disimpan",
    "data": {
        "id": 1,
        "task_id": 1,
        "schedule_block_id": 1,
        "duration_minutes": 25,
        "session_status": "Selesai"
    }
}

## 7. HTTP Status Code
| Status Code | Keterangan |
| 200 | Permintaan berhasil |
| 201 | Data berhasil dibuat |
| 401 | Pengguna belum terautentikasi |
| 403 | Pengguna tidak memiliki akses |
| 404 | Data tidak ditemukan |
| 422 | Validasi data gagal |
| 500 | Terjadi kesalahan pada server |

## 8. Validasi Data
Validasi dilakukan sebelum data diproses oleh API.
Beberapa ketentuan validasi:
- `title` wajib diisi.
- `course_name` wajib diisi.
- `deadline` harus berupa tanggal dan waktu yang valid.
- `estimated_minutes` harus berupa angka positif.
- `work_type` hanya menerima `Sprint` atau `Flexible`.
- `priority` hanya menerima `Tinggi`, `Sedang`, atau `Rendah`.
- `status` harus sesuai dengan pilihan yang tersedia pada database.
- Relasi `task_id` dan `schedule_block_id` harus mengarah ke data yang valid.

## 9. Catatan Pengembangan
Dokumentasi ini merupakan rancangan awal kontrak REST API KuyFokus. Implementasi endpoint, autentikasi, validasi, dan format response akan disesuaikan dengan struktur database serta kesepakatan tim Back-End dan Database.
