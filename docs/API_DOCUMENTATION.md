# REST API Academic Care V2

Empat endpoint inti tetap sama. Autentikasi memakai PHP Session cookie, bukan bearer token. Ambil CSRF dari GET /masuk, POST login form, lalu ambil token sesi baru dari meta csrf-token di GET /beranda. API mutasi wajib Content-Type:application/json dan X-CSRF-Token. Request ditolak jika token salah, tipeJSON keliru, identitas/role/ownership tidak sesuai.

| Metode | Path | Aktor dan input |
|---|---|---|
| POST | /api/pengajuan | MAHASISWA; jenis_layanan,topik,catatan opsional; PAKET_MODUL wajib modul_id/jumlah_modul integer |
| GET | /api/pengajuan/{id} | Mahasiswa pemilik, dosen sesi terkait, atau Admin Master |
| PATCH | /api/pengajuan/{id}/status | Admin: TOLAK/JADWALKAN/RESERVASI/SERAHKAN/BATALKAN; mahasiswa pemilik BATALKAN sesuai aturan |
| PATCH | /api/sesi/{id}/status | Dosen ditugaskan CATAT_TERLAKSANA; admin TUTUP_SESI |

JADWALKAN: mentor_id integer (dosen aktif), jadwal_mulai ISO8601 dengan offset, durasi_rencana_menit1–240. TOLAK/BATALKAN: alasan wajib. CATAT_TERLAKSANA: durasi_aktual_menit1–240,catatan_sesi. TUTUP_SESI: faktor_kesulitan angkaJSON1.00 atau1.25. Identitas mentor_id dipertahankan untuk kompatibilitas v1; nilainya merujuk akunDOSEN.

Sukses {"data":{...}}; error {"error":{"code":"AKSES_DITOLAK","message":"...","fields":{...}}}, fields hanya jika perlu. HTTP201 create,200 read/update,400 JSONrusak,401 login,403 role/ownership/CSRF,404 data,409 konflikstatus/stok/jadwal,422 validasi,429 pembatasan percobaan. CSRF diverifikasi sebelum bisnis. JSON objek dibatasi64KiB.

Fitur baru memakai routes MVC: GET/POST /daftar; GET/POST /profil dan POST /profil/password; /pengguna dan /pengguna/{id}/ubah,/reset untuk admin; /reset-password; /faq; /kelola-faq; /pusat-bantuan; /bantuan/{id} beserta /balas,/status,/tugaskan; /kategori-akademik dan /katalog-modul/{id}; /honor dan /honor/{id}/cairkan (nama route legacy, statusbaruSUDAH_DIBAYAR). Semua mutasiPOST+CSRF.

Koleksi Postman di postman/ mencakup endpoint inti, alur sesi, stok, batasakses, dan halaman publik V2. Jangan mengganti base_url ke layanan produksi untuk menjalankan tes mutasi. Hasil Newman terbaru berada di evidence/v2/postman-console.txt dan postman-summary.json.
