# Backend KuyFokus

Branch ini berisi pengerjaan **Back-End** untuk proyek **KuyFokus**, aplikasi web yang membantu mahasiswa mengelola tugas akademik, ketersediaan waktu, penjadwalan otomatis, serta pencatatan sesi fokus menggunakan teknik Pomodoro.

## Status Pengerjaan

> **STATUS: IMPLEMENTASI REGISTER, LOGIN, LOGOUT, DAN MIDDLEWARE MENGGUNAKAN MODEL/ELOQUENT DAN SESSION LOGIN**

Pada tahap ini, pengerjaan Backend mencakup implementasi alur autentikasi dasar menggunakan Laravel. Penyimpanan data akun dilakukan melalui Model `User` yang berinteraksi dengan Database menggunakan Eloquent.

Sementara itu, Laravel Session tetap digunakan untuk menyimpan identitas pengguna yang sedang login. Dengan demikian, data akun dan status login memiliki fungsi penyimpanan yang berbeda.

Fitur yang sudah dikerjakan:

- Pendaftaran akun melalui `PendaftaranController`.
- Login melalui `AutentikasiController`.
- Logout melalui `AutentikasiController`.
- Pemisahan logika bisnis autentikasi ke dalam `PendaftaranService` dan `AutentikasiService`.
- Penyimpanan data akun menggunakan Model `User` dan Eloquent.
- Pemeriksaan email sebelum akun didaftarkan untuk mencegah penggunaan email yang sudah terdaftar.
- Penyimpanan password dalam bentuk hash menggunakan fitur cast `hashed` pada Model `User`.
- Verifikasi password saat login menggunakan `Hash::check()`.
- Penyimpanan identitas pengguna yang sedang login menggunakan Laravel Session.
- Regenerasi Session ID setelah login berhasil.
- Middleware custom `CekLogin` untuk memeriksa identitas pengguna yang sedang login.
- Perlindungan route yang membutuhkan autentikasi menggunakan middleware `cek.login`.
- Pengaturan route register, login, logout, dan halaman yang membutuhkan login di `routes/web.php`.
- Validasi input register dan login menggunakan fitur validasi Laravel.

Implementasi ini sudah menggunakan Model/Eloquent untuk penyimpanan akun. Namun, pengerjaan autentikasi tetap merupakan bagian dari keseluruhan Backend yang masih dikembangkan dan diselaraskan dengan kebutuhan aplikasi.

### Komponen yang Terlibat

| File | Tanggung Jawab |
|---|---|
| `app/Http/Controllers/PendaftaranController.php` | Menerima request pendaftaran, melakukan validasi input, memanggil Service, dan menentukan respons setelah pendaftaran diproses. |
| `app/Http/Controllers/AutentikasiController.php` | Menerima request login dan logout, melakukan validasi input, memanggil Service, serta menentukan respons berdasarkan hasil autentikasi. |
| `app/Http/Services/PendaftaranService.php` | Menangani logika pendaftaran, pemeriksaan email, dan pembuatan data akun menggunakan Model `User`. |
| `app/Http/Services/AutentikasiService.php` | Menangani pemeriksaan akun, verifikasi password, pengelolaan Session login, dan proses logout. |
| `app/Models/User.php` | Menjadi representasi data pengguna dan penghubung aplikasi dengan tabel pengguna melalui Eloquent. |
| `app/Http/Middleware/CekLogin.php` | Memeriksa apakah pengguna memiliki identitas login yang valid pada Session. |
| `routes/web.php` | Mengatur route register, login, logout, dan route yang dilindungi middleware `cek.login`. |
| `bootstrap/app.php` | Mendaftarkan alias middleware `cek.login` agar dapat digunakan pada route. |

## Pemisahan Tanggung Jawab Controller dan Service

Pada implementasi ini, Controller dan Service memiliki tanggung jawab yang berbeda.

**Controller** menangani request dari pengguna, melakukan validasi input, memanggil Service, dan menentukan respons seperti redirect atau pesan kesalahan.

**Service** menangani logika bisnis yang berkaitan dengan proses autentikasi serta interaksi dengan Model.

Pemisahan ini membuat Controller tidak perlu menangani seluruh proses bisnis secara langsung.

Alur umumnya:

```text
Request
   ↓
Controller
   ↓
Service
   ↓
Model (Eloquent)
   ↓
Database
```

Untuk proses yang memerlukan Session login, Service juga berinteraksi dengan Laravel Session.

## Pendaftaran

Pendaftaran ditangani oleh `PendaftaranController`, sedangkan logika proses pendaftarannya berada pada `PendaftaranService`.

Data pendaftaran yang diproses meliputi:

- Nama pengguna.
- Email.
- Password.
- Konfirmasi password.

### Alur Pendaftaran

1. Pengguna mengirimkan data melalui form register.
2. `PendaftaranController` menerima request dan melakukan validasi input.
3. Controller memanggil `PendaftaranService` dengan membawa data yang sudah divalidasi.
4. Service memeriksa apakah email sudah digunakan oleh akun lain.
5. Jika email sudah terdaftar, Service mengembalikan hasil bahwa pendaftaran tidak dapat dilakukan.
6. Jika email belum terdaftar, Service membuat akun baru menggunakan Model `User`.
7. Eloquent menyimpan data akun ke Database.
8. Pengguna diarahkan ke halaman login setelah pendaftaran berhasil.

### Penyimpanan Data Akun

Pendaftaran menggunakan Model:

```text
app/Models/User.php
```

Model `User` memiliki pengaturan atribut yang dapat diisi melalui:

```php
#[Fillable(['name', 'email', 'password'])]
```

Nama yang diterima dari form menggunakan atribut `nama`, kemudian dipetakan ke atribut `name` pada Model ketika akun dibuat.

Contoh data yang diberikan kepada Model:

```php
User::create([
    'name' => $data['nama'],
    'email' => $data['email'],
    'password' => $data['password']
]);
```

Data tersebut disimpan melalui Eloquent ke tabel pengguna pada Database.

### Password Hashing

Model `User` memiliki pengaturan cast berikut:

```php
'password' => 'hashed',
```

Pengaturan tersebut membuat Laravel melakukan hashing terhadap password ketika atribut password disimpan melalui Model.

Dengan demikian, proses pendaftaran tidak perlu memanggil `Hash::make()` secara manual pada `PendaftaranService`.

Password tidak disimpan dalam bentuk plaintext.

### Pemeriksaan Email

Sebelum membuat akun, `PendaftaranService` memeriksa apakah email sudah digunakan.

Pemeriksaan dilakukan menggunakan Model `User`, sehingga sumber data yang digunakan adalah Database, bukan daftar akun pada Session seperti implementasi pengujian sebelumnya.

## Login

Login ditangani oleh `AutentikasiController`, sedangkan logika autentikasinya berada pada `AutentikasiService`.

Data login yang diproses meliputi:

- Email.
- Password.

### Alur Login

1. Pengguna mengirimkan email dan password melalui form login.
2. `AutentikasiController` menerima request dan melakukan validasi input.
3. Controller memanggil `AutentikasiService`.
4. Service mencari akun berdasarkan email menggunakan Model `User`.
5. Jika akun ditemukan, password yang diberikan diperiksa menggunakan `Hash::check()`.
6. Jika akun tidak ditemukan atau password tidak sesuai, Service mengembalikan hasil login gagal.
7. Jika autentikasi berhasil, Session ID diregenerasi.
8. Identitas pengguna disimpan pada Session dengan key `pengguna_login`.
9. Pengguna diarahkan ke halaman Dashboard.

### Verifikasi Password

Password saat login diperiksa menggunakan:

```php
Hash::check($data['password'], $penggunaDitemukan->password)
```

`Hash::check()` membandingkan password yang dimasukkan pengguna dengan password yang sudah tersimpan dalam bentuk hash di Database.

Password tidak perlu di-hash kembali ketika pengguna melakukan login.

### Penyimpanan Identitas Login

Setelah autentikasi berhasil, identitas pengguna disimpan menggunakan Session:

```text
pengguna_login
```

Data yang disimpan meliputi:

```php
$dataLogin = [
    'id' => $penggunaDitemukan->id,
    'nama' => $penggunaDitemukan->name,
    'email' => $penggunaDitemukan->email
];
```

Session tersebut digunakan untuk mengetahui identitas pengguna yang sedang aktif.

Password tidak disimpan kembali ke dalam Session login.

**Perbedaan penyimpanan data akun dan Session login:**

| Penyimpanan | Fungsi |
|---|---|
| Database melalui Model `User` | Menyimpan data akun pengguna secara permanen. |
| Session `pengguna_login` | Menyimpan identitas pengguna yang sedang login. |

Dengan demikian, data akun tidak bergantung pada Session dan tetap tersedia ketika pengguna melakukan logout.

## Logout

Logout ditangani oleh `AutentikasiController`, sedangkan proses pengelolaan Session dilakukan melalui `AutentikasiService`.

Alur logout:

1. Pengguna mengirimkan request logout.
2. Controller memanggil proses logout pada Service.
3. Service menghapus identitas login menggunakan:

```php
$request->session()->forget('pengguna_login');
```

4. Session di-invalidasi menggunakan:

```php
$request->session()->invalidate();
```

5. Token CSRF diregenerasi menggunakan:

```php
$request->session()->regenerateToken();
```

6. Pengguna diarahkan kembali ke halaman login.

Invalidasi Session mengakhiri Session pengguna yang sedang aktif. Namun, data akun yang sebelumnya tersimpan melalui Model `User` di Database tidak ikut dihapus.

Dengan demikian, pengguna tetap dapat login kembali menggunakan akun yang sudah didaftarkan.

## Middleware `CekLogin`

Middleware custom berada di:

```text
app/Http/Middleware/CekLogin.php
```

Tugas middleware adalah memeriksa apakah pengguna memiliki identitas login yang valid pada Session `pengguna_login`.

### Alur Pemeriksaan

1. Memastikan request memiliki Session.
2. Mengambil data `pengguna_login` dari Session.
3. Mengambil ID pengguna dari data tersebut.
4. Memastikan ID tersedia dan memiliki nilai yang valid.
5. Jika identitas login tidak valid, data `pengguna_login` dihapus dan pengguna diarahkan ke halaman login.
6. Jika identitas login valid, request diteruskan ke route berikutnya.

Middleware ini digunakan untuk membatasi akses ke halaman yang membutuhkan autentikasi.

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

**Catatan:** `bootstrap/app.php` digunakan untuk mendaftarkan alias middleware agar dapat dikenali oleh Laravel.

## Route Autentikasi

Route autentikasi berada di:

```text
routes/web.php
```

Route yang berkaitan dengan autentikasi meliputi:

| HTTP Method | Endpoint | Fungsi | Middleware |
|---|---|---|---|
| GET | `/login` | Menampilkan halaman login | Tidak |
| POST | `/login` | Memproses login | Tidak |
| GET | `/register` | Menampilkan halaman register | Tidak |
| POST | `/register` | Memproses pendaftaran | Tidak |
| POST | `/logout` | Memproses logout | `cek.login` |
| GET | `/dashboard` | Menampilkan halaman Dashboard | `cek.login` |

Route register dan login tidak menggunakan middleware `cek.login` karena pengguna belum perlu memiliki Session login untuk mengakses kedua halaman tersebut.

Route logout dan halaman yang membutuhkan akun login dilindungi menggunakan middleware `cek.login`.

### Alur Autentikasi

```text
REGISTER
    ↓
PendaftaranController
    ↓
PendaftaranService
    ↓
Model User
    ↓
Database
    ↓
Akun berhasil dibuat

LOGIN
    ↓
AutentikasiController
    ↓
AutentikasiService
    ↓
Model User
    ↓
Database
    ↓
Hash::check()
    ↓
Session ID diregenerasi
    ↓
Session: pengguna_login
    ↓
Dashboard

AKSES HALAMAN TERLINDUNGI
    ↓
Middleware CekLogin
    ↓
Memeriksa Session pengguna_login
    ↓
Identitas valid?
    ├── Ya → Request diteruskan
    └── Tidak → Redirect ke halaman login

LOGOUT
    ↓
AutentikasiController
    ↓
AutentikasiService
    ↓
Session login dihapus
    ↓
Session di-invalidasi
    ↓
Token CSRF diregenerasi
    ↓
Kembali ke halaman login
```

## View Autentikasi

Halaman register dan login menggunakan Blade sebagai template tampilan.

Controller bertugas mengembalikan View ketika pengguna mengakses halaman autentikasi.

Contoh:

```php
return view('auth.register');
```

Pemanggilan tersebut mengarah ke:

```text
resources/views/auth/register.blade.php
```

Sedangkan halaman login menggunakan:

```text
resources/views/auth/login.blade.php
```

Form register dan login mengirimkan data ke route yang sudah ditentukan pada `routes/web.php`.

Untuk setiap form yang mengirimkan request POST, token CSRF Laravel perlu disertakan menggunakan:

```blade
@csrf
```

Ketika menampilkan kembali data dari aplikasi ke HTML, gunakan output escaping bawaan Blade:

```blade
{{ $pengguna['nama'] }}
```

Password tidak perlu diproses menggunakan `htmlspecialchars()` sebelum disimpan. Perlindungan terhadap output HTML dilakukan ketika data ditampilkan kembali.

## Validasi dan Password

Validasi input menggunakan fitur bawaan Laravel melalui:

```php
$request->validate(...)
```

### Validasi Register

Data yang divalidasi meliputi nama, email, password, dan konfirmasi password.

Aturan password yang digunakan saat ini meliputi:

- Minimal 8 karakter.
- Memiliki huruf besar.
- Memiliki huruf kecil.
- Memiliki angka.
- Memiliki simbol.
- Konfirmasi password harus sesuai dengan password.

Contoh aturan validasi password:

```php
'password' => [
    'required',
    'string',
    'min:8',
    'confirmed',
    'regex:/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[\W_]).{8,}$/'
]
```

### Validasi Login

Login memvalidasi email dan password agar data yang diterima sesuai dengan format yang dibutuhkan sebelum proses autentikasi dilakukan.

### Pengelolaan Password

Terdapat dua proses yang berbeda:

| Proses | Mekanisme |
|---|---|
| Penyimpanan password | Cast `hashed` pada Model `User`. |
| Verifikasi password | `Hash::check()` pada `AutentikasiService`. |

Password tidak disimpan dalam bentuk plaintext dan tidak dimasukkan ke dalam Session login.

## Perlindungan CSRF

Route autentikasi menggunakan `routes/web.php`, sehingga request POST menggunakan middleware `web` Laravel dan perlindungan CSRF bawaan.

Form register dan login perlu menggunakan token CSRF Laravel:

```blade
@csrf
```

Hal yang sama berlaku untuk form logout apabila logout dilakukan melalui POST.

## Kondisi Integrasi Saat Ini

Implementasi autentikasi saat ini sudah menggunakan Model/Eloquent untuk penyimpanan akun dan Session untuk mempertahankan identitas pengguna yang sedang login.

Komponen yang telah tersedia dalam pengerjaan autentikasi:

- Register.
- Login.
- Logout.
- `PendaftaranController`.
- `AutentikasiController`.
- `PendaftaranService`.
- `AutentikasiService`.
- Model `User`.
- Penyimpanan akun melalui Database.
- Verifikasi password menggunakan `Hash::check()`.
- Password hashing melalui cast `hashed`.
- Session identitas login.
- Session regeneration setelah login berhasil.
- Middleware `CekLogin`.
- Alias middleware `cek.login`.
- Route yang dilindungi middleware.
- Validasi input.
- Perlindungan CSRF melalui route `web`.

Hal yang masih perlu diperhatikan dalam proses integrasi keseluruhan aplikasi:

1. Penyesuaian atribut Model `User` apabila terdapat perubahan kesepakatan struktur Database.
2. Penyesuaian halaman register dan login dengan kebutuhan Frontend.
3. Pengujian keseluruhan alur register, login, akses halaman terlindungi, dan logout.
4. Pengujian integrasi autentikasi dengan halaman dan fitur lain yang membutuhkan identitas pengguna.

**Catatan untuk anggota tim:** data akun disimpan melalui Model `User` ke Database, sedangkan Session `pengguna_login` hanya digunakan untuk menyimpan identitas pengguna yang sedang login. Kedua penyimpanan tersebut memiliki fungsi berbeda dan tidak boleh dianggap sebagai satu sumber penyimpanan yang sama.

## Struktur File Autentikasi

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── PendaftaranController.php
│   │   └── AutentikasiController.php
│   │
│   ├── Services/
│   │   ├── PendaftaranService.php
│   │   └── AutentikasiService.php
│   │
│   └── Middleware/
│       └── CekLogin.php
│
└── Models/
    └── User.php

resources/
└── views/
    └── auth/
        ├── login.blade.php
        └── register.blade.php

routes/
└── web.php

bootstrap/
└── app.php
```

**Tujuan progress ini adalah menyediakan alur autentikasi KuyFokus yang terstruktur dengan memisahkan tanggung jawab Controller dan Service, menggunakan Model `User` untuk penyimpanan akun melalui Database, serta menggunakan Laravel Session untuk mengelola identitas pengguna yang sedang login.**