# Matriks hak akses V2

| Kemampuan | MAHASISWA | DOSEN | ADMIN_MASTER |
|---|---|---|---|
| Registrasi publik | Ya, otomatis mahasiswa | Tidak | Tidak |
| Mengubah profil/password | Sendiri, NIM tidak diubah sendiri | Sendiri | Sendiri |
| Pengajuan layanan gratis | Buat, baca, batalkan milik sendiri sesuai status | Baca pengajuan terkait sesi tugas | Semua keputusan/pengajuan |
| Sesi | Baca sendiri | Baca/catat sesi yang ditugaskan | Jadwalkan/verifikasi/tutup |
| Katalog publik | Baca aktif | Baca aktif | Baca aktif |
| Modul dan stok | Tidak | Buat; ubah/stok modul buatan sendiri | Semua |
| Semester/mata kuliah | Tidak | Buat/ubah, penghapusan dibatasi relasi | Buat/ubah, penghapusan dibatasi relasi |
| FAQ | Baca terbit | Buat/ubah/publikasi sendiri | Semua, kategori, arsip |
| Tiket | Buat/baca/balas sendiri selama aktif | Tiket akademik yang ditugaskan saja | Semua, penugasan, status, buka kembali |
| Honor | Tidak | Baca milik sendiri | Semua, filter, catat pembayaran |
| Akun pengguna/audit log | Tidak | Tidak | Kelola akun dan baca audit |
| Hash password | Tidak | Tidak | Tidak |

Peran MENTOR v1 menjadi DOSEN hanya sebagai penyesuaian simulasi. ADMIN_OPERASIONAL dan ADMIN_KEUANGAN v1 menjadi ADMIN_MASTER setelah persetujuan pemetaan. Nama kolom historis mentor_id dan dicairkan_* dipertahankan demi kompatibilitas data; ini bukan role tambahan. Admin aktif terakhir dilindungi dari deaktivasi/demosi melalui lock set admin. Mahasiswa tidak dapat mengubah role lewat registrasi/profil.
