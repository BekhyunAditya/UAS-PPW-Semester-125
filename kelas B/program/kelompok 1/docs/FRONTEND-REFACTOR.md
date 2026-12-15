# Refactor frontend

## Ringkasan

Refactor ini menata ulang halaman Blade aktif, menghapus aturan stylesheet yang sudah tidak digunakan, dan memberi nama yang lebih jelas pada aset frontend bersama. Tujuannya agar struktur halaman lebih mudah ditemukan dan dirawat, sambil mempertahankan rute, konten, dan interaksi yang ada.

## Struktur direktori

```text
resources/views/frontend/
|-- pages/        View khusus setiap halaman
|-- layouts/      Kerangka dokumen bersama untuk halaman publik, dashboard, dan standalone
`-- components/   Komponen navigasi, footer, breadcrumb, formulir, dan layanan

public/assets/
|-- css/style.css             Stylesheet utama aplikasi
|-- images/                   Gambar dan logo yang digunakan bersama
`-- js/                       Modul JavaScript browser berdasarkan tanggung jawab
    |-- index.js              Navigasi global dan shell dashboard
    |-- auth.js               Permintaan sesi dan login
    |-- extras.js             Panel password, audit, dan kalender dashboard
    |-- master-data.js        Halaman data master dashboard
    |-- password.js           Perilaku halaman lupa/reset password
    |-- rooms.js              Pencarian ruang dan kalender
    |-- ui.js                 Helper antarmuka bersama
    `-- workflow.js           Alur peminjaman dan jadwal
```

View halaman kini berada di `resources/views/frontend/pages/`. Karena itu, nama view Laravel menggunakan awalan `frontend.pages.*`. Layout dan komponen bersama tetap berada langsung di bawah `frontend` agar dapat digunakan oleh semua halaman.

## Perubahan dan alasannya

- Layout publik, dashboard, dan standalone mengelola metadata dokumen serta pemuatan aset bersama. Komponen memusatkan header publik, topbar, footer, navigasi dashboard, breadcrumb, serta markup login, password, dan layanan yang berulang.
- Kalender publik sekarang menggunakan layout, header, topbar, dan footer yang sama dengan halaman publik lainnya. Header dan footer khusus kalender dihapus agar navigasi dan identitas halaman konsisten.
- Nama berkas `style.css` dan `index.js` dipertahankan karena sudah menjadi path yang digunakan proyek. Pengelompokan aset berdasarkan tipe dan modul berdasarkan tanggung jawab membantu menemukan kode tanpa memerlukan nama berkas baru.
- Sebanyak 139 cabang selector CSS yang tidak digunakan dihapus. Beberapa nama class lama yang kurang jelas diganti dengan nama kebab-case yang deskriptif, beserta referensinya di stylesheet, template, dan skrip.
- Kode PHP di `app/` dan `routes/` dirapikan dengan Laravel Pint. Kode JavaScript untuk navigasi/shell dan helper frontend juga ditata agar lebih mudah dibaca, tanpa tujuan mengubah perilaku.
- Utility Tailwind tidak ditambahkan ke halaman aktif. Halaman tersebut memuat `public/assets/css/style.css` secara langsung, sedangkan bundle Vite/Tailwind terpisah dan tidak diperlukan untuk menjalankan MATRA.

## Validasi

Template Blade berhasil dikompilasi. Pemeriksaan sintaks PHP, JavaScript, Python, dan CSS berhasil, begitu juga `git diff --check`. Suite pengujian Laravel dan browser tidak dijalankan dalam refactor ini.
