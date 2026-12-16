# Panduan backend

`public/index.php` adalah titik masuk. Periksa `routes/web.php` untuk navigasi dan POST formulir, lalu `routes/api.php` untuk REST. Controllers menerjemahkan request menjadi pemanggilan service. `DomainService::transaction()` membuka transaksi dan melakukan rollback saat gagal. Kegagalan deadlock atau lock timeout diulang sekali dari awal. Model mengerjakan query melalui `prepare()` dan `execute()`.

## Membaca transisi

| ID | Pemicu dan aktor | Perubahan utama |
| --- | --- | --- |
| T1 | `BUAT` oleh Mahasiswa | Pengajuan baru `DIAJUKAN`. Paket menyimpan modul dan jumlah tanpa mengubah saldo. |
| T2 | `TOLAK` oleh Admin Operasional | `DIAJUKAN → DITOLAK` dengan alasan. |
| T3 | `JADWALKAN` oleh Admin Operasional | `DIAJUKAN → TERJADWAL` dan satu sesi baru `TERJADWAL`. |
| T4 | `RESERVASI` oleh Admin Operasional | `DIAJUKAN → TERESERVASI` dengan reservasi `AKTIF` dan mutasi `RESERVASI`. |
| T5 | `SERAHKAN` oleh Admin Operasional | `TERESERVASI → SELESAI` dengan reservasi `DISERAHKAN` dan mutasi `SERAH`. |
| T6 | `BATALKAN` oleh pemilik atau Admin Operasional | `DIAJUKAN → DIBATALKAN` dengan alasan. |
| T7 | `BATALKAN` oleh pemilik atau Admin Operasional | Pengajuan dan sesi menjadi `DIBATALKAN` jika sesi masih `TERJADWAL`. Pemilik hanya dapat membatalkan sebelum jam mulai. |
| T8 | `BATALKAN` oleh pemilik atau Admin Operasional | `TERESERVASI → DIBATALKAN` dengan reservasi `DILEPAS` dan mutasi `LEPAS`. |
| T9 | `CATAT_TERLAKSANA` oleh mentor yang ditugaskan | Sesi `TERJADWAL → TERLAKSANA` setelah waktu mulai. Pengajuan tetap `TERJADWAL`. |
| T10 | `TUTUP_SESI` oleh Admin Operasional | Sesi dan pengajuan menjadi `SELESAI` dan satu honor `BELUM_DICAIRKAN` terbentuk. |
| T11 | Pencairan oleh Admin Keuangan | Honor `BELUM_DICAIRKAN → DICAIRKAN` dengan waktu dan ID petugas. |

T1–T10 menulis `riwayat_layanan` di transaksi yang sama. T11 menyimpan bukti pencairan pada baris honor. Status akhir serta urutan aksi diperiksa kembali setelah baris yang relevan dikunci.

## Telusuri kode sesuai kasus

- **Pengajuan dan agenda.** Baca `PengajuanService::create()`, `PengajuanService::transition()` dan `SesiModel::overlaps()`. Jadwal baru mengunci pengajuan dan akun mentor aktif. Dua interval bentrok bila masing-masing mulai sebelum interval yang lain berakhir. Sesi yang berbatasan tepat boleh dijadwalkan.
- **Pencatatan dan honor.** Baca `SesiService::transition()`, `HonorService::calculate()` dan `HonorModel::create()`. Pengajuan dikunci sebelum sesi. Tarif dan faktor disimpan sebagai snapshot pada T10. Durasi aktual tetap pada sesi terkait. Contoh Rp75.000 × 47 ÷ 60 × 1,25 menghasilkan Rp73.437,50 dan dibulatkan sekali menjadi Rp73.438. `HonorService::pay()` mengunci baris honor sebelum mengubah status.
- **Modul dan stok.** Baca `ModulService`, `PengajuanService::reserve()`, `PengajuanService::finishReservation()` dan `ModulModel`. Modul baru mulai dari saldo nol. `MASUK` menambah fisik dengan referensi unik. `RESERVASI` menambah terreservasi. `LEPAS` mengurangi terreservasi. `SERAH` mengurangi fisik dan terreservasi. Ketersediaan selalu dihitung dari fisik dikurangi terreservasi.
- **Hak akses.** `Auth` memeriksa akun aktif. `Session` memperbarui ID dan token ketika login. Controller menjaga rute dan service memeriksa kewenangan serta kepemilikan pada data yang diakses.
- **Validasi web.** `WebController` menangani jadwal dari input lokal WIB dan checkbox serah. `DomainInput` membatasi jenis, teks, jumlah, menit, jadwal dan faktor. Setelah kesalahan isian atau konflik, flash dan nilai yang aman diteruskan ke halaman asal. Kata sandi dikeluarkan dari nilai formulir tersimpan.

## Menelusuri kegagalan

Baca `HttpError` untuk menemukan status, kode dan kolom yang dikembalikan. Bedakan `INPUT_TIDAK_VALID` (422) dari `KONFLIK_STATUS`, `JADWAL_BENTROK`, dan `STOK_KURANG` (409). Tes unit kalkulasi dan validasi ada di `tests/unit/domain.php`. `tests/integration/domain.php` menjalankan transisi yang sama langsung terhadap MariaDB/MySQL melalui PDO. Perintah dan konfigurasi uji tersedia dalam [panduan integrasi](INTEGRATION_GUIDE.md).
