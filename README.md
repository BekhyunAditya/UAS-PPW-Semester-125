# Backend KuyFokus <font color="red">⚠️ PERINGATAN: INI BUKAN KODE FIX, INI HANYA KODE BERISIKAN GAMBARAN UMUM SAJA</font>

Branch ini berisi pengerjaan **Back-End** untuk proyek **KuyFokus**, aplikasi web yang membantu mahasiswa mengelola tugas akademik, ketersediaan waktu, penjadwalan otomatis, serta pencatatan sesi fokus menggunakan teknik Pomodoro.

## Status Pengerjaan

> **STATUS: IMPLEMENTASI REGISTER, LOGIN, LOGOUT, DAN MIDDLEWARE DENGAN SESSION SEMENTARA — BELUM TERINTEGRASI FINAL**

Pada tahap ini, branch Backend sedang difokuskan pada **alur autentikasi dasar** menggunakan Laravel Session sebagai penyimpanan sementara.

Fitur yang sudah dikerjakan:

- Pendaftaran akun melalui `PendaftaranController`.
- Login melalui `AutentikasiController`.
- Logout melalui `AutentikasiController`.
- Penyimpanan data akun sementara menggunakan Laravel Session.
- Penyimpanan identitas pengguna yang sedang login menggunakan Session.
- Middleware custom `CekLogin` untuk memeriksa apakah pengguna sudah login.
- Perlindungan route yang membutuhkan autentikasi menggunakan middleware `cek.login`.
- Pengaturan route register, login, logout, dan halaman yang membutuhkan login di `routes/web.php`.
- Validasi input register dan login menggunakan fitur validasi Laravel.
- Password disimpan dalam bentuk hash menggunakan `Hash::make()`.
- Password saat login diverifikasi menggunakan `Hash::check()`.
- Session ID diregenerasi setelah login berhasil.

Implementasi ini **belum menggunakan Model/Eloquent atau Database sebagai penyimpanan akun final**. Session masih digunakan untuk menguji alur autentikasi secara mandiri sebelum integrasi dengan struktur data final.

### Komponen yang terlibat

| File | Tanggung Jawab |
|---|---|
| `app/Http/Controllers/PendaftaranController.php` | Menangani proses pendaftaran akun dan penyimpanan data akun sementara ke Session. |
| `app/Http/Controllers/AutentikasiController.php` | Menangani login, verifikasi password, penyimpanan identitas pengguna yang login, dan logout. |
| `app/Http/Middleware/CekLogin.php` | Memeriksa apakah terdapat identitas pengguna yang sedang login pada Session. |
| `routes/web.php` | Mengatur route register, login, logout, serta route yang dilindungi middleware `cek.login`. |
| `bootstrap/app.php` | Mendaftarkan alias middleware `cek.login` agar dapat digunakan oleh route. |

## Pendaftaran

Pendaftaran menggunakan `PendaftaranController`.

Data pendaftaran yang diproses saat ini meliputi:

- Nama pengguna.
- Email.
- Password.
- Konfirmasi password.

Password tidak disimpan dalam bentuk plaintext. Password diproses menggunakan:

```php
Hash::make($request->password)
```

Sebelum akun dibuat, email diperiksa untuk memastikan belum digunakan oleh akun lain yang tersimpan pada Session.

Validasi password saat ini mensyaratkan minimal 8 karakter dan konfirmasi password harus sesuai.

Data akun sementara disimpan pada Session dengan key:

```text
pengguna_uji
```

Struktur ini masih digunakan untuk kebutuhan pengujian dan **belum dianggap sebagai struktur Database final**.

## Login

Login ditangani oleh `AutentikasiController`.

Alur login saat ini:

1. User mengirim email dan password melalui form login.
2. Controller melakukan validasi input.
3. Controller mencari akun berdasarkan email pada Session `pengguna_uji`.
4. Password yang diberikan diperiksa menggunakan `Hash::check()`.
5. Jika berhasil, Session ID diregenerasi.
6. Identitas pengguna yang berhasil login disimpan pada Session `pengguna_login`.
7. User dapat mengakses route yang dilindungi middleware `cek.login`.

Data identitas login yang disimpan pada Session digunakan untuk mengetahui pengguna yang sedang aktif.

Session login menggunakan struktur:

```text
pengguna_login
```

Dengan data identitas pengguna yang diperlukan oleh aplikasi.

Password tidak disimpan kembali ke `pengguna_login`.

## Logout

Logout ditangani oleh `AutentikasiController`.

Proses logout hanya menghapus identitas pengguna yang sedang login:

```php
$request->session()->forget('pengguna_login');
```

Kemudian Session ID diregenerasi.

Data akun pada:

```text
pengguna_uji
```

tidak ikut dihapus karena data tersebut masih digunakan sebagai penyimpanan sementara akun untuk kebutuhan pengujian.

Dengan demikian, logout dari satu akun tidak menghapus daftar akun yang dapat digunakan untuk login kembali.

## Middleware `CekLogin`

Middleware custom berada di:

```text
app/Http/Middleware/CekLogin.php
```

Tugas middleware adalah memeriksa apakah pengguna memiliki data login yang valid pada Session `pengguna_login`.

Alur pemeriksaannya:

1. Memastikan request memiliki Session.
2. Mengambil data `pengguna_login`.
3. Mengambil ID pengguna dari data tersebut.
4. Memastikan ID tersedia dan valid.
5. Jika tidak valid, akses route ditolak.
6. Jika valid, request diteruskan ke route berikutnya.

Middleware ini digunakan untuk membatasi akses ke route yang membutuhkan login.

Alias middleware:

```text
cek.login
```

digunakan pada route sehingga tidak perlu menuliskan class `CekLogin` secara langsung pada setiap route.

## Pendaftaran Middleware

Alias `cek.login` didaftarkan pada:

```text
bootstrap/app.php
```

Contoh pendaftarannya:

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->alias([
        'cek.login' => \App\Http\Middleware\CekLogin::class,
    ]);
})
```

Setelah alias didaftarkan, `web.php` dapat menggunakan:

```php
Route::middleware('cek.login')
```

**Catatan:** Pada progress autentikasi ini, `bootstrap/app.php` hanya dicatat sebagai tempat pendaftaran alias middleware. Perubahan file tersebut tidak menjadi bagian dari perubahan utama Controller dan `web.php` pada progress ini.

## Route Autentikasi

Route autentikasi berada di:

```text
routes/web.php
```

Route yang berkaitan dengan autentikasi saat ini meliputi:

| HTTP Method | Endpoint | Fungsi | Middleware |
|---|---|---|---|
| GET | `/login` | Menampilkan halaman login | Tidak |
| POST | `/login` | Memproses login | Tidak |
| GET | `/register` | Menampilkan halaman register | Tidak |
| POST | `/register` | Memproses pendaftaran | Tidak |
| POST | `/logout` | Memproses logout | `cek.login` |
| GET | `/dashboard` | Menampilkan halaman yang membutuhkan login | `cek.login` |

Route register dan login tidak menggunakan middleware `cek.login` karena pengguna belum memiliki Session login pada tahap tersebut.

Route logout dan halaman yang membutuhkan akun login berada di dalam middleware `cek.login`.

Secara sederhana, alurnya:

```text
Register
    ↓
PendaftaranController
    ↓
Session: pengguna_uji
    ↓
Akun tersedia untuk login

Login
    ↓
AutentikasiController
    ↓
Cek email + Hash::check()
    ↓
Session: pengguna_login
    ↓
CekLogin
    ↓
Akses halaman yang dilindungi

Logout
    ↓
AutentikasiController
    ↓
forget('pengguna_login')
    ↓
Session login dihapus
```

## Session yang Digunakan

Pada tahap pengujian autentikasi saat ini terdapat dua data Session utama:

| Session Key | Fungsi |
|---|---|
| `pengguna_uji` | Menyimpan daftar akun sementara yang telah didaftarkan. |
| `pengguna_login` | Menyimpan identitas pengguna yang sedang login. |

Keduanya memiliki fungsi berbeda.

`pengguna_uji` digunakan sebagai sumber data akun untuk proses login, sedangkan `pengguna_login` digunakan untuk menandai identitas pengguna yang sedang aktif.

Logout hanya menghapus `pengguna_login`, bukan `pengguna_uji`.

## Validasi dan Password

Validasi menggunakan fitur bawaan Laravel melalui:

```php
$request->validate(...)
```

Password diproses menggunakan Laravel Hash:

```php
Hash::make(...)
```

Saat login, password diverifikasi menggunakan:

```php
Hash::check(...)
```

`Hash::make()` digunakan saat membuat akun, sedangkan `Hash::check()` digunakan ketika mencocokkan password login dengan password yang sudah di-hash.

Password tidak perlu diproses menggunakan `htmlspecialchars()`. Perlindungan XSS dilakukan pada saat data ditampilkan kembali ke HTML, misalnya menggunakan output escaping bawaan Blade:

```blade
{{ $pengguna['nama'] }}
```

Bukan dengan mengubah password atau seluruh input menjadi hasil `htmlspecialchars()` saat penyimpanan.

## Perlindungan CSRF

Route autentikasi menggunakan `routes/web.php`, sehingga request POST menggunakan middleware `web` Laravel dan perlindungan CSRF bawaan.

Form register dan login perlu menggunakan token CSRF Laravel:

```blade
@csrf
```

Hal yang sama berlaku untuk form logout apabila logout dilakukan melalui POST.

## Kondisi Integrasi Saat Ini

Implementasi autentikasi saat ini masih merupakan **implementasi sementara untuk pengujian alur Backend**.

Yang sudah tersedia:

- Register.
- Login.
- Logout.
- Session akun sementara.
- Session identitas login.
- Password hashing.
- Password verification.
- Session regeneration setelah login.
- Middleware `CekLogin`.
- Alias middleware `cek.login`.
- Route yang dilindungi middleware.
- Validasi input.
- Perlindungan CSRF melalui route `web`.

Yang belum menjadi implementasi final:

1. Penggunaan Model/Eloquent untuk data akun.
2. Penggunaan Database sebagai penyimpanan akun permanen.
3. Penyesuaian struktur data akun dengan Model/Database final.
4. Penyesuaian autentikasi dengan kebutuhan Frontend final.
5. Penentuan mekanisme autentikasi final sesuai arsitektur kelompok.
6. Pengujian integrasi autentikasi dengan keseluruhan aplikasi.

**Catatan untuk anggota tim:** implementasi pada branch ini saat ini ditujukan untuk menunjukkan dan menguji **alur register → login → akses route → logout** menggunakan Session. Struktur Session dan penyimpanan akun masih sementara sehingga jangan dianggap sebagai struktur data final untuk Model/Database.

## File yang Diubah pada Progress Ini

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── PendaftaranController.php
│   │   └── AutentikasiController.php
│   │
│   └── Middleware/
│       └── CekLogin.php
│
└── ...

routes/
└── web.php
```

Pendaftaran alias middleware `cek.login` dilakukan di:

```text
bootstrap/app.php
```

File tersebut dicatat sebagai bagian dari konfigurasi middleware, sedangkan fokus perubahan pada progress ini berada pada Controller autentikasi, middleware `CekLogin`, dan route `web.php`.

**Tujuan progress ini adalah menyediakan alur autentikasi dasar KuyFokus yang dapat diuji secara mandiri menggunakan Session sebelum nantinya diselaraskan dengan Model, Database, Frontend, dan kebutuhan integrasi aplikasi.**