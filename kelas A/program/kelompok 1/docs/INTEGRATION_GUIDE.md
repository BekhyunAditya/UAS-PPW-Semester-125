# Integrasi source anggota kelompok

Paket Frontend/Backend/Database/REST adalah pembagian tanggung jawab, bukan aplikasi mandiri. Gunakan Full Project sebagai sumber utama untuk menjalankan sistem. Semua paket memakai relative path academic-care-v2/ agar dapat digabung konsisten. Jangan menimpa core/routes dengan versi v1 setelah mengimpor database V2.

Daftar kontrak ada di V2_SHARED_CONTRACT.md; kebutuhan asli V2 di V2_REQUIREMENTS.txt. AccountController, HelpController dan CatalogController menerima(PDO,actor). Root WebController memakai Auth dan shared domain services. AuditService::record(actor,action,object,id,details) menerima metadata allowlist, bukan payload request.

Full Project membutuhkan config/database.php atau environment. Hanya public yang dipublikasikan web; app/config/database/docs/evidence tidak boleh dapat diunduh lewat HTTP. Jangan membagikan database QA, session cookies, token reset, konfigurasi lokal atau log server mentah.
