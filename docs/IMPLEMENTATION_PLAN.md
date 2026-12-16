# Rencana implementasi Academic Care

**Tujuan.** Menyediakan proyek UAS PPW dan Basis Data yang dapat didemonstrasikan dari pengajuan hingga penutupan layanan.

**Arsitektur.** Apache menerima permintaan melalui `public/index.php`. Route web dan REST berbagi service bisnis dan PDO. HTML dirender oleh PHP Views dengan CSS dan JavaScript lokal. MariaDB/MySQL menyimpan data InnoDB dalam UTC.

| Tahap | Komponen | Kriteria penerimaan |
|---|---|---|
| 1 | Blueprint bab II–III dan matriks di bawah | T1–T11, cakupan peran, kontrak API, dan transaksi terpetakan |
| 2 | Skema, demo, Core dan konfigurasi | Impor, koneksi, akun demo, routing, dan constraint dapat diverifikasi |
| 3 | Database, service/model dan antarmuka dalam direktori terpisah | Kontrak PDO, status/domain, DTO, nama route, view, dan form cocok |
| 4 | Controller, bootstrap, endpoint, Postman | Semua workspace mengambil data asli dan endpoint menangani hasil serta kegagalan yang sesuai |
| 5 | Unit, integrasi, browser, dan uji serentak | Verifikasi transaksi, keamanan defensif, saldo, jadwal dan honor dengan data demo |
| 6 | Peninjauan responsif dan review kode | Cek pada 390, 768, 1366, dan 1920 px serta koreksi temuan |
| 7 | Dokumentasi, bukti, dan arsip | Full project dan enam paket terpisah, arsip dibuka dan diverifikasi |

## Matriks kebutuhan

| ID | Implementasi | Bukti penerimaan |
|---|---|---|
| F-01 | Sesi PHP, auth, dashboard dan penjagaan peran | Semua akun, password salah, logout, lintas peran |
| F-02 | Pengajuan, detail, riwayat dan pembatalan (T1–T8) | Tiga jenis layanan dan ownership |
| F-03 | Penjadwalan, agenda, catat pelaksanaan, verifikasi (T3, T7, T9, T10) | Batas waktu, penugasan, bentrok dan sambungan jadwal |
| F-04 | Snapshot honor serta pencairan (T10–T11) | Rp73.438, satu honor dan satu pencairan |
| F-05 | Master modul, saldo, mutasi dan reservasi (T4, T5, T8) | CRUD, saldo rekonsiliasi dan dua reservasi serentak |
| F-06 | Empat route REST, JSON, cookie/CSRF, Postman | Status 200, 201, 400, 401, 403, 404, 409, 422 |

## Pemeriksaan lintas komponen

- ID, angka, interval, zona waktu, dan nilai kosong tervalidasi di server.
- Halaman hanya membaca DTO, sementara role, ownership, status, dan syarat waktu tetap diperiksa di service.
- Proses stok dan honor yang gagal tidak meninggalkan perubahan sebagian.
- Perubahan dilakukan pada salinan data demo khusus pengujian.
