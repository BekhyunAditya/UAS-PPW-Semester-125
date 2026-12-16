# Keputusan teknis

| Aspek | Keputusan dan alasan |
| --- | --- |
| Bentuk paket | Academic Care berjalan sebagai satu monolit PHP native. ZIP komponen memakai path relatif yang sama agar kelompok dapat menggabungkan berkas dan mengujinya pada satu instalasi. |
| Jumlah tabel | Satu kalimat dalam instruksi menyebut sembilan tabel. Daftar tabel dan ERD blueprint memuat sepuluh entitas, termasuk `riwayat_layanan`. Skema mengikuti kesepuluh entitas tersebut. |
| Batas publik | Apache mengarah ke `public/`. Web dan API dirutekan oleh front controller yang sama dengan definisi terpisah. Konfigurasi contoh dapat ditimpa lewat environment atau konfigurasi lokal di luar folder publik. |
| Autentikasi API | Integrasi Postman memakai formulir login dan cookie sesi yang sama dengan browser. Token diambil ulang setelah login karena PHP mengganti ID sesi dan CSRF. Endpoint REST hanya empat sesuai blueprint. |
| Tipe JSON dan form | JSON mengirim integer atau angka sesuai jenis field, dan kolom paket hanya dikirim untuk `PAKET_MODUL`. Form HTML mengirim angka sebagai string, sehingga service tetap memvalidasi dan mengonversi input form sesuai batas domain. |
| Penutupan paket | Pada situs, admin memberi konfirmasi eksplisit lewat checkbox dan dialog. Pada API, permintaan terautentikasi dengan aksi `SERAHKAN` merupakan konfirmasi penyerahan oleh Admin Operasional sesuai kontrak yang hanya memerlukan aksi. Seluruh jumlah diproses sekaligus. |
| T9 dan visibilitas | T9 mengubah status sesi dan menambahkan riwayat sementara status pengajuan tetap `TERJADWAL`. Pemilik dapat membaca topik, riwayat, alasan dan nama aktor. Catatan pelaksanaan internal tersedia bagi mentor terkait dan Admin Operasional. |
| Waktu dan interval | Tanggal PHP, PDO dan SQL dinormalisasi dalam UTC. Input form WIB diubah ke ISO 8601. API menerima ISO 8601 dengan offset dan mengembalikan jadwal dengan offset `+07:00`. Penyimpanan `DATETIME` memakai presisi detik. Interval bentrok memakai batas akhir terbuka sehingga dua sesi boleh bersambung tepat. |
| Jadwal serentak | Setelah mengunci pengajuan dan akun mentor, baca sesi yang relevan dengan locking read. Pemeriksaan menggunakan agenda terkini meskipun transaksi sebelumnya sudah membaca data master. |
| Transaksi | Gunakan satu koneksi PDO dan ikuti urutan kunci blueprint. Rollback terjadi saat exception. Deadlock atau lock timeout dicoba ulang satu kali dan seluruh syarat diperiksa kembali. Bila masih gagal, controller menyajikan konflik yang dapat dicoba lagi. |
| Tarif honor | T10 membaca tarif saat sesi ditutup, mengambil durasi aktual dari sesi yang terkunci dan memakai faktor integer 100 atau 125. Pembulatan sekali dengan `intdiv(tarif × menit × faktor_persen + 3000, 6000)` menghindari hasil pecahan floating-point. Snapshot tarif, faktor dan nominal tetap saat tarif master berubah. |
| Penerimaan dan reservasi | `ref_masuk` dari form mengikuti representasi UUID 36 karakter dan mempunyai unique constraint. Reservasi memiliki satu mutasi pembuka dan maksimal satu mutasi penutup melalui cek status `AKTIF` setelah kunci. |
| Perawatan master modul | Modul baru bersaldo nol. Modul bersejarah bisa dinonaktifkan setelah pengajuan aktif habis. Penghapusan fisik memerlukan saldo nol dan tiada referensi dari pengajuan atau mutasi penerimaan. |
| Jejak dan data demo | T1–T10 tercatat sebagai peristiwa riwayat, diurutkan berdasarkan waktu lalu ID. T11 memakai waktu dan akun petugas dalam tabel honor. Fixture dihitung relatif ke waktu impor dan memakai dua mahasiswa serta dua mentor agar batas kepemilikan dapat diuji. |

Lingkungan eksekusi terverifikasi memakai Windows dengan XAMPP, Apache 2.4.58, PHP 8.2.12 64-bit dan MariaDB 10.4.32. Versi minimum dan langkah instalasi tercantum di [README](../README.md). Hasil pengujian dan status skenario tercantum di [TEST_REPORT.md](TEST_REPORT.md).
