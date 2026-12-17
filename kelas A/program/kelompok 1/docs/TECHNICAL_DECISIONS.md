# Keputusan teknis V2

1. Refactor source v1 asli, bukan rebuild. Arsip dasar115file identik byte dengan source asal saat audit. Karena source bukan Git repository, salinan kerja dan arsip dasar menjadi snapshot; patch menggunakan manifestSHA256 untuk verifikasi kompatibilitas.
2. Monolit PHP Native MVC dan kontrak JSON v1 dipertahankan. MySQL/MariaDB tetap penyimpanan utama; tidak memakai framework/SPA/Sites hosting, sesuai target XAMPP lokal.
3. Role aktif hanya MAHASISWA/DOSEN/ADMIN_MASTER. mentor_id/dicairkan_* tetap sebagai nama atribut historis; tidak berarti ada role tambahan. Mapping legacy dijalankan hanya setelah backup dan persetujuan eksplisit admin.
4. Tidak menambah harga/checkout mahasiswa. Tarif hanya internal untuk snapshot honor; student tidak memperoleh data itu. Status honor diubah tanpa membuang metadata pembayaran historis.
5. NIM5–32digit string, bukan aturan resmi UNJ. Tidak mengklaim verifikasi mahasiswa/email otomatis. NIM legacy yang belum ada tetap NULL agar tidak mengarang identitas.
6. Dosen mengelola modul sendiri; pembuat modul legacyNULL menjadi admin-only. Semua kategori akademik tetap dapat dikelola dosen sesuai brief, penghapusan dibatasi relasi. Semester modul didapat dari mata kuliah.
7. Token reset sekali pakai30menit, hash-only penyimpanan, handoff manual sesudah verifikasi. Tidak membuat fitur email pura-pura.
8. Sesi diperiksa keaktifan/versinya setiap request. Login/registrasi/reset dibatasi melalui database. Pengelolaan admin terakhir memakai stable role lock agar dua demosi tidak dapat menghapus semua admin.
9. Waktu data tersimpan UTC, tampilan/filter tanggal WIB. Fix batas tanggal honor telah dibuktikan tes gagal-lalu-lulus.
10. Plain text FAQ/balasan dan escaping menghindari dependensi sanitizer. FAQ maksimum15000karakter untuk tetap aman di TEXT utf8mb4. Upload modul digital tidak ditambahkan karena opsional, reservasi cetak tetap lengkap.
11. Identitas emerald/cream, CSS/JS dan komponen v1 dipertahankan. Perbaikan fokus navigasi, formulir, status, tabel dan mobile. Validasi visual memakai browser nyata, bukan screenshot buatan.
12. Lingkungan QA terpisah: MariaDB10.4.32, Apache2.4/PHP8.2 Windows, Chrome via Playwright. MySQL8 dan browser lain belum dijalankan. Tidak mengklaim bebas bug atau produksi teruji.

## Workflow yang benar-benar digunakan
Using Superpowers, Brainstorming (audit kebutuhan, tanpa membuka ulang keputusan eksplisit), Writing Plans (shared contract/plan), Dispatching Parallel Agents, Subagent Driven Development, Executing Plans pada bagian integrasi; Using Git Worktrees diperiksa tetapi source bukan Git sehingga memakai salinan terisolasi; Design Taste Frontend dan Impeccable untuk mempertahankan sistem UI; Test Driven Development pada fitur/bug yang memiliki bukti red/green; Systematic Debugging; Webapp Testing; Requesting/Receiving Code Review; Verification Before Completion. Theme Factory tidak diperlukan. Tidak semua perubahan markup diklaim melalui TDD.

Referensi PHP: https://www.php.net/manual/en/pdo.transactions.php (DDL MySQL dapat auto-commit), https://www.php.net/manual/en/function.password-hash.php dan https://www.php.net/manual/en/function.password-verify.php. Kontrak terbaru didokumentasikan berdasarkan source yang benar-benar dijalankan.
