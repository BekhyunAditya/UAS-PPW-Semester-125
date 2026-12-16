# Arsitektur Academic Care

Academic Care adalah monolit MVC dengan PHP native, PDO, dan PHP Views. Apache memakai `public/` sebagai document root. Apache, PHP, dan MariaDB/MySQL dapat berjalan dalam satu instalasi XAMPP. Halaman HTML dan empat endpoint REST memakai layanan bisnis serta skema InnoDB yang sama.

## Alur request

```mermaid
flowchart LR
    Browser[Browser dan Postman] --> Apache[Apache]
    Apache --> Entry[public/index.php]
    Entry --> Guard[Sesi, akun aktif, dan routing]
    Guard --> Web[WebController]
    Guard --> Api[ApiController]
    Web --> Services[Service bisnis]
    Api --> Services
    Services --> Models[Model PDO]
    Models --> DB[(MariaDB / MySQL)]
    Web --> Views[PHP Views dan aset lokal]
    Api --> JSON[Respons JSON]
```

1. Apache mengirim URL aplikasi ke `public/index.php` melalui `public/.htaccess`. CSS, JavaScript, dan gambar lokal dilayani sebagai berkas statis.
2. Front controller memulai sesi, membuka koneksi PDO dan memuat akun aktif. Router memilih definisi di `routes/web.php` atau `routes/api.php`.
3. Controller memeriksa metode, peran, format isian dan CSRF sesuai pintu masuk. Input web berupa form. API membaca objek JSON dan token dari header.
4. Service memeriksa ulang peran, kepemilikan, status dan kondisi data terkini. Satu operasi bisnis memakai satu transaksi PDO. Model menjalankan query terparameterisasi.
5. Controller web merender View atau mengarahkan kembali setelah POST. Controller API mengirim respons JSON. `HttpError` membawa status HTTP, kode API, pesan dan kesalahan per kolom.

## Tanggung jawab berkas

| Direktori | Tanggung jawab |
| --- | --- |
| `app/Core/` | Koneksi, router, pembacaan input, respons, dan struktur kesalahan |
| `app/Middleware/` | Cookie sesi, CSRF, login dan pengambilan profil akun aktif |
| `app/Controllers/Web/` | Halaman, formulir, dan redirect |
| `app/Controllers/Api/` | Batas REST, validasi format JSON, dan serialisasi kontrak |
| `app/Services/` | Kebijakan kepemilikan, status, honor, stok, dan transaksi |
| `app/Models/` | Query baca dan tulis PDO, termasuk pembacaan yang dikunci |
| `app/Validators/` | Validasi isian domain dan zona waktu pada input API |
| `app/Views/` | Penyajian server-side melalui layout dan komponen bersama |
| `app/Helpers/` | Base path, escaping tampilan, dan helper formulir web |
| `database/` | DDL, fixture demo, reset, dan query verifikasi |
| `postman/` | Collection dan environment yang menggunakan sesi web |

## Batas akses dan data

Peran Mahasiswa menyaring pengajuan dan sesi menurut akun pemilik. Mentor menyaring menurut penugasan. Admin Operasional menangani pengajuan, sesi, modul, dan stok. Admin Keuangan membaca honor beserta ringkasan sesi yang relevan, lalu mencatat pencairan simulasi. Riwayat pengajuan tersedia kepada pemilik, mentor yang ditugaskan, dan Admin Operasional. Catatan pelaksanaan sesi ditampilkan kepada mentor yang ditugaskan dan Admin Operasional.

Koneksi basis data dan operasi tulis memakai UTC. Waktu jadwal API dikembalikan dalam ISO 8601 dengan offset WIB. PHP Views menampilkan waktu dalam WIB. Constraint basis data menjaga hubungan, keunikan dan domain nilai. Service melengkapi constraint dengan aturan lintas tabel, hak akses, waktu dan urutan aksi.

Lihat [panduan backend](BACKEND_GUIDE.md), [dokumentasi basis data](DATABASE.md) dan [panduan integrasi](INTEGRATION_GUIDE.md).
