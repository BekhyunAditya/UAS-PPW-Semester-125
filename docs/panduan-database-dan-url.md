# Panduan Database & URL Aset SIPENA

Catatan untuk seluruh anggota tim. Terakhir diperbarui: 12 Desember 2026.

## Ringkasan perubahan

- Database sekarang memakai **migration** (`database/migrations/`), jadi tidak perlu drop database dan impor ulang setiap ada perubahan skema.
- File SQL contoh (`sipena_db.sql` dan `seed_demo.sql`) sekarang **idempoten**, aman dijalankan/diimpor berulang kali.
- Path gambar, CSS, dan link **tidak lagi hardcode** ke nama folder `seminar-information-website`. Base URL dideteksi otomatis oleh `config/app.php`.
- Kredensial database tetap bisa berbeda per laptop lewat environment variable, termasuk `DB_PORT`.

---

## 1. Database

### 1.1 File penting

| File | Fungsi |
|---|---|
| `database/migrate.php` | Runner migration. Membuat database kalau belum ada, lalu menerapkan migration yang belum jalan. |
| `database/migrations/*.sql` | Perubahan skema berurutan. File yang sudah diterapkan dicatat di tabel `schema_migrations`. |
| `database/sipena_db.sql` | Skema + akun/seminar contoh untuk import manual (phpMyAdmin). |
| `database/seed_demo.sql` | Data demo tambahan (peserta & pendaftaran). Aman dijalankan berulang. |
| `config/database.php` | Koneksi PDO. Membaca `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`. |

### 1.2 Perintah harian

Jalankan dari folder `SIPENA`:

```bash
# clone baru / database kosong
php database/migrate.php --seed

# setelah git pull, kalau ada perubahan skema
php database/migrate.php

# lihat status, tidak mengubah database
php database/migrate.php --status
```

Di Windows/XAMPP, kalau `php` tidak dikenali:

```powershell
C:\xampp\php\php.exe database\migrate.php --status
```

### 1.3 Alur untuk anggota tim

**Pertama kali clone:**

```bash
cd SIPENA
php database/migrate.php --seed
```

Perintah ini membuat database `sipena_db`, menjalankan semua migration, lalu mengisi akun dan seminar demo.

**Setiap kali selesai `git pull`:**

```bash
cd SIPENA
php database/migrate.php --status   # lihat apakah ada migration baru
php database/migrate.php            # terapkan yang belum jalan
```

Kalau tidak ada migration baru, hasilnya `Tidak ada migration baru.` — tidak ada data yang dihapus.

### 1.4 Menambah perubahan skema

Jangan mengubah database lewat phpMyAdmin lalu diam-diam. Perubahan harus tercatat di repo supaya laptop lain ikut.

1. Buat file baru dengan nomor urut, contoh:

   ```text
   database/migrations/002_tambah_kolom_poster.sql
   ```

2. Tulis SQL-nya. Usahakan aman dijalankan ulang, misalnya memakai `IF NOT EXISTS` atau mengecek dulu.
3. Commit file tersebut.
4. Anggota tim lain cukup `git pull` lalu `php database/migrate.php`.

Aturan:

- **Jangan edit migration yang sudah pernah diterapkan.** Buat file baru.
- **Jangan mengandalkan `sipena_db.sql` untuk update skema.** File itu hanya alternatif import manual; sumber utama tetap `migrations/`.
- MySQL/MariaDB melakukan *implicit commit* untuk DDL, jadi migration yang gagal di tengah bisa meninggalkan sebagian perubahan. Buat SQL yang aman diulang.

### 1.5 Database lama yang sudah berbeda

Database yang dibuat sebelum ada migration tetap bisa dipakai:

```bash
php database/migrate.php
```

Baseline memakai `CREATE TABLE IF NOT EXISTS`, jadi tabel yang sudah ada tidak dihapus. Migration pertama akan dicatat sebagai sudah jalan.

Setelah itu cek:

```bash
php database/migrate.php --status
```

Kalau muncul peringatan seperti `Tabel users kurang kolom: ...`, artinya database lokal sudah berbeda dari skema resmi. Pilihan:

- Backup data, lalu tambahkan kolom yang kurang secara manual **dan** catat perubahannya sebagai migration baru; atau
- Kalau data lokal tidak penting: hapus database `sipena_db`, lalu jalankan `php database/migrate.php --seed`.

### 1.6 Kalau memakai phpMyAdmin

Urutannya:

1. Impor `database/sipena_db.sql`.
2. Impor `database/seed_demo.sql`.

Keduanya aman diimpor berulang kali. Tapi untuk perubahan skema berikutnya, tetap jalankan `php database/migrate.php` supaya tidak beda antar laptop.

### 1.7 Kredensial database

Default mengikuti XAMPP: `root`, tanpa password.

| Variable | Default | Keterangan |
|---|---|---|
| `DB_HOST` | `localhost` | Host MySQL/MariaDB |
| `DB_PORT` | `3306` | Port server |
| `DB_NAME` | `sipena_db` | Nama database |
| `DB_USER` | `root` | User database |
| `DB_PASS` | kosong | Password database |

Contoh kalau beda:

```bash
DB_USER=denis DB_PASS=password php database/migrate.php --status
```

PowerShell:

```powershell
$env:DB_USER="denis"; $env:DB_PASS="password"; php database/migrate.php --status
```

### 1.8 Akun demo

Password semua akun demo: `password`

| Email | Role |
|---|---|
| `panitia@sipena.test` | penyelenggara |
| `demo1@sipena.test` | peserta |
| `demo2@sipena.test` | peserta |
| `anggun@sipena.test` | peserta (dari `sipena_db.sql`) |
| `peserta3@sipena.test` | peserta (dari `sipena_db.sql`) |

### 1.9 Troubleshooting database

| Gejala | Kemungkinan penyebab | Solusi |
|---|---|---|
| `Access denied for user ...` | User/password beda | Set `DB_USER` / `DB_PASS` |
| `Unknown database` | `DB_NAME` salah dan belum dibuat | Biarkan `migrate.php` membuatnya, atau set `DB_NAME` yang benar |
| `could not find driver` | Ekstensi `pdo_mysql` mati | Aktifkan `pdo_mysql` di `php.ini`, restart Apache |
| `Table ... already exists` | Menjalankan SQL lama/manual | Pakai `php database/migrate.php`, jangan impor ulang dump lama |
| `Peringatan skema: kurang kolom` | Database lokal sudah beda | Backup lalu samakan, atau reset database |
| Migration gagal di tengah | SQL error | Perbaiki file migration, jalankan ulang; jangan edit file yang sudah tercatat |
| Tidak bisa konek ke `localhost` | MySQL/MariaDB belum jalan | Start MySQL/MariaDB di XAMPP |

---

## 2. URL dan aset

### 2.1 Cara kerja

`index.php` memuat `config/app.php`. File itu menghitung base URL dari `$_SERVER['SCRIPT_NAME']`, lalu membuat dua konstanta:

- `APP_URL` — URL `index.php`, dipakai untuk link halaman dan action form.
- `ASSET_URL` — URL folder `public`, dipakai untuk CSS, JS, gambar, dan upload.

Semua view sudah memakai konstanta ini. Tidak ada lagi path seperti `/seminar-information-website/SIPENA/public/...`.

### 2.2 Contoh penulisan yang benar

Di file view PHP:

```php
$baseUrl  = APP_URL;
$assetUrl = ASSET_URL;
```

Link halaman:

```html
<a href="<?= $baseUrl ?>?page=login">Masuk</a>
```

Gambar:

```html
<img src="<?= $assetUrl ?>/assets/logo.png" alt="SIPENA">
```

Form:

```html
<form action="<?= $baseUrl ?>" method="POST">
```

Di file CSS, path relatif terhadap file CSS itu sendiri:

```css
background-image: url("../assets/panah-bawah.jpeg");
```

Bukan:

```css
/* Jangan begini */
background-image: url("/seminar-information-website/SIPENA/public/assets/panah-bawah.jpeg");
background-image: url("assets/panah-bawah.jpeg"); /* ini jadi public/css/assets/... */
```

### 2.3 Hasil deteksi otomatis

| Cara akses | `ASSET_URL` |
|---|---|
| `http://localhost/seminar-information-website/SIPENA/index.php` | `/seminar-information-website/SIPENA/public` |
| `http://localhost/SIPENA/index.php` | `/SIPENA/public` |
| `php -S localhost:8000 -t SIPENA` lalu `/index.php` | `/public` |
| Di root domain | `/public` |

Jadi folder proyek boleh diganti namanya tanpa mengubah kode.

### 2.4 Override base path

Biasanya tidak perlu. Kalau aplikasi dipasang di belakang reverse proxy atau path khusus, set `APP_BASE_PATH`:

```bash
APP_BASE_PATH=/sipena php -S localhost:8000
```

Apache (`.htaccess` atau vhost, butuh `mod_env`):

```apache
SetEnv APP_BASE_PATH /sipena
```

PowerShell:

```powershell
$env:APP_BASE_PATH="/sipena"
```

Jangan set `APP_BASE_PATH` kalau deteksi otomatis sudah benar.

### 2.5 Aturan penting

- Jangan tulis `/seminar-information-website/...` di kode baru.
- Jangan pakai `public/assets/...` sebagai path relatif dari halaman; gunakan `<?= $assetUrl ?>`.
- Di CSS, gunakan `../assets/...`, bukan `assets/...` atau path absolut.
- Kalau menambah halaman/view baru, definisikan `$baseUrl` dan `$assetUrl` di bagian atas seperti view lain.
- Kalau menambah file JS, jangan hardcode base URL; oper lewat `data-*` attribute atau render dari PHP.

### 2.6 Troubleshooting aset

| Gejala | Cek | Solusi |
|---|---|---|
| Gambar/CSS 404 | Lihat URL di tab Network / page source | Pastikan bentuknya `.../public/assets/...`; kalau bukan, cek `config/app.php` |
| Link pindah ke folder salah | Lihat `href` di page source | Set `APP_BASE_PATH` kalau deteksi otomatis tidak cocok |
| CSS background tidak muncul | Buka file CSS, cek `url(...)` | Gunakan path relatif `../assets/...` |
| Aset lama masih muncul | Cache browser | Hard refresh `Ctrl+F5`, atau tambah `?v=...` |
| Jalan di Windows, rusak di hosting Linux | Nama file beda huruf besar/kecil | Samakan penulisan nama file (Linux case-sensitive) |

---

## 3. Checklist setelah `git pull`

1. `git pull`
2. `cd SIPENA`
3. `php database/migrate.php --status`
4. `php database/migrate.php`
5. Kalau database baru: `php database/migrate.php --seed`
6. Buka aplikasi, hard refresh (`Ctrl+F5`)
7. Cek gambar, CSS, dan navigasi
8. Kalau ada error, kirim: output `migrate.php`, versi PHP (`php -v`), dan screenshot/Network tab
