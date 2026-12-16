# Arsitektur Academic Care V2

Academic Care V2 melanjutkan aplikasi v1 PHP Native MVC. Front controller `public/index.php` memuat Session, PDO, Auth, router web atau API, lalu controller. Views tidak berisi query SQL. Controller menerima input dan memverifikasi CSRF; service menjadi otoritas RBAC, kepemilikan dan transaksi; model lama menangani query domain. Service baru FAQ/support/akun/katalog memakai PDO yang sama.

```mermaid
flowchart LR
 Browser --> Front[public/index.php]
 Front --> Auth[Session dan Auth]
 Auth --> Router
 Router --> Web[WebController + Account/Help/CatalogController]
 Router --> API[ApiController]
 Web --> Services[Shared domain services]
 API --> Services
 Services --> PDO[(MariaDB / MySQL)]
 Web --> Views[PHP Views + CSS + Vanilla JS]
```

Registrasi hanya MAHASISWA. Auth membaca ulang akun aktif dan auth_version pada setiap request; perubahan password/role/status membatalkan sesi lama. Service memeriksa kepemilikan walaupun URL atau input dimanipulasi. FAQ publik hanya PUBLIK; dosen mengubah FAQ/modul milik sendiri, membaca sesi dan honor sendiri, serta tiket akademik yang ditugaskan.

Transaksi T1–T11, row locking pengajuan/modul/dosen/sesi/honor, reservasi stok, mutasi dan histori v1 dipertahankan. Penutupan sesi menghasilkan satu honor unik. Pembayaran honor hanya catatan internal oleh admin, tanpa transfer bank. Filter tanggal honor memakai batas WIB yang dikonversi ke UTC.

CSRF berlaku untuk semua POST dan empat endpoint JSON. Output teks di-escape; CSP melarang inline script dan sumber eksternal. Password menggunakan password_hash/password_verify. Log audit tidak menyimpan password atau token reset. Halaman keuangan tidak tersedia bagi mahasiswa. Detail SQL/relasi ada di DATABASE.md.
