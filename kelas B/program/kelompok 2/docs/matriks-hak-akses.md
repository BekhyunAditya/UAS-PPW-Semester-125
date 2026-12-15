# Draf Matriks Hak Akses WebBemp

> **Status: DISETUJUI (12 Desember 2026).**
>
> Matriks ini telah disetujui. Persetujuan dokumen tidak berarti semua grup route di bawah sudah diimplementasikan; route yang belum ada tetap belum dibuat atau dilindungi.

## Matriks hak akses

| Grup route/fitur | Role yang diizinkan | Dasar |
|---|---|---|
| Portal publik: baca profil, program kerja, pengumuman, dan kalender | Publik, tanpa login | Keputusan |
| Kirim pendaftaran open recruitment | Publik, tanpa login | Keputusan |
| Kirim pesanan Danus | Publik, tanpa login | Keputusan |
| Kirim kritik dan saran | Publik, tanpa login | Keputusan |
| Login | Publik | Keputusan |
| Logout, `GET /api/me`, dan ganti password | Semua pengguna yang login | Keputusan |
| Daftar anggota tanpa WhatsApp dan email | Semua pengguna yang login | Keputusan |
| Daftar anggota dengan WhatsApp | SEKRETARIS, ADMIN | Keputusan |
| Lihat jadwal rapat | Semua pengguna yang login | Keputusan |
| Buat, ubah, dan hapus rapat | SEKRETARIS, ADMIN | Keputusan |
| Buka dan tutup sesi absensi | SEKRETARIS, ADMIN | Keputusan |
| Isi absensi menggunakan kode | Semua pengguna yang login | Keputusan |
| Lihat rekap kehadiran | SEKRETARIS, ADMIN | Keputusan |
| Lihat pendaftar open recruitment dan mengubah status seleksi | ADMIN | Keputusan |
| Membuat akun staf dari pendaftar yang lolos | ADMIN | Keputusan |
| Kelola akun: daftar, tambah, ubah role, dan ubah status | ADMIN | Keputusan |
| Kelola pengumuman | SEKRETARIS, ADMIN | Keputusan |
| Kelola profil BEMP dan program kerja | ADMIN | Keputusan |
| Lihat kritik dan saran | ADMIN | Keputusan |
| Kelola kas dan kategori kas | BENDAHARA, ADMIN | Keputusan |
| Kelola menu, pengaturan, dan pesanan Danus | BENDAHARA, ADMIN | Keputusan |

`Publik` berarti route tidak mensyaratkan login; ini bukan nilai role yang disimpan di kolom `users.role`.

## Catatan kecocokan dengan migrasi dan kode saat ini

- Nilai role pada matriks untuk akun (`STAFF`, `SEKRETARIS`, `BENDAHARA`, `ADMIN`) sesuai dengan enum di [`2026_11_28_000002_add_bemp_fields_to_users_table.php`](../database/migrations/2026_11_28_000002_add_bemp_fields_to_users_table.php). Tidak ada role `calon` di rancangan ini.
- Pendaftaran open recruitment dibedakan dari akun pengguna. Migrasi [`2026_11_28_000004_create_pendaftaran_table.php`](../database/migrations/2026_11_28_000004_create_pendaftaran_table.php) memiliki status `LOLOS` dan `id_user` nullable, sehingga skema menyediakan hubungan untuk mengaitkan pendaftar lolos dengan akun. Proses pembuatan akun tersebut belum tersedia sebagai endpoint.
- [`routes/api.php`](../routes/api.php) mendefinisikan login, logout, `GET /api/me`, serta manajemen akun (`GET/POST /api/akun` dan `PATCH /api/akun/{id}`). Endpoint manajemen akun dilindungi `auth:sanctum`, `role:ADMIN`, dan pemeriksaan status aktif. Route ganti password, anggota, rapat, absensi, pendaftar, pengumuman, profil, program kerja, kritik-saran, dan Danus belum didefinisikan di file itu.
- Alias middleware role tersedia di [`bootstrap/app.php`](../bootstrap/app.php) dan saat ini hanya dipasang pada grup route manajemen akun. Matriks untuk grup lain belum diterapkan.
- [`UserResource.php`](../app/Http/Resources/UserResource.php) saat ini tidak menyertakan email atau WhatsApp. Matriks menyebut WhatsApp, tetapi belum menentukan apakah email boleh ditampilkan atau role mana yang boleh melihatnya. Hal ini perlu diputuskan sebelum membuat daftar anggota; daftar anggota tidak termasuk perubahan pada tahap ini.
- Kolom `must_change_password` tersedia pada tabel users, tetapi endpoint ganti password belum ada. Keberadaan kolom tersebut tidak berarti alur ganti password sudah berjalan.

## Catatan implementasi

Walaupun matriks telah disetujui, hanya fitur yang diminta untuk dikerjakan pada tahap berjalan yang boleh ditambahkan. Persetujuan ini tidak mengizinkan pembuatan endpoint fitur lain atau pemasangan middleware pada route yang belum ada.
