# Panduan backend

PHP 8.1+ 64-bit, PDO MySQL, mbstring dan session. Router mempertahankan empat endpoint REST. Service dipakai web dan API agar transisi T1–T11 tidak diduplikasi.

| Aturan | Service | Peran V2 |
|---|---|---|
| T1 kirim | PengajuanService::create | MAHASISWA |
| T2 tolak, T3 jadwalkan, T4 reservasi, T5 serahkan | PengajuanService::transition | ADMIN_MASTER |
| T6–T8 batal sesuai status | PengajuanService::transition | Pemilik atau ADMIN_MASTER |
| T9 catat durasi dan catatan | SesiService::transition | DOSEN yang ditugaskan |
| T10 verifikasi/tutup | SesiService::transition | ADMIN_MASTER |
| T11 catat pembayaran honor | HonorService::pay | ADMIN_MASTER |

AccountService menangani registrasi, profil, password, akun, pemulihan dan audit. RateLimiter memakai tabel tersendiri, hash key IP/identitas, login 40/IP dan10/IP+email/15menit, registrasi10/IP/jam, reset15/IP/15menit. Nilai ini batas demo yang perlu disetel berdasarkan lingkungan deployment. Tidak mempercayai header proxy dari pengguna.

FaqService hanya menampilkan publikasi PUBLIK; kepemilikan ditegakkan pada update. SupportService mengunci tiket sebelum balasan/status/assignment; dosen harus ditugaskan dan kategori harus akademik. CatalogService menjaga relasi dan kategori aktif, ModulService membatasi dosen ke pembuat sendiri. Pemakaian modul tidak aktif lewat POST ditolak; reservasi historis tetap dapat diselesaikan.

HonorService hanya admin/dosen terkait. Student DTO tidak mengandung tarif/honor. Status honor BELUM_DIBAYAR/SUDAH_DIBAYAR, metadata pembayaran server dan petugas disimpan, pembayaran ulang ditolak. Tariff snapshot, faktor, durasi dan pembulatan rupiah v1 dipertahankan.

Data sensitif tidak dimasukkan ke session old/flash/audit. Admin reset memakai token acak 32byte, hash SHA256 di database, berlaku30menit, satu kali. Identitas pemilik diverifikasi manual, tautan diserahkan langsung; aplikasi tidak mengirim email. Semua sesi lama diakhiri saat reset diterbitkan dan digunakan.
