# Catatan perbaikan V2

| Temuan | Dampak | Perbaikan dan bukti |
|---|---|---|
| Filter tanggal honor memakai UTC sementara tampilanWIB | Sesi dini hari hilang dari rentang tanggal yang dipilih | BatasWIB dikonversi UTC, end eksklusif; honor-date-red.txt / honor-green.txt |
| WebController menyimpan semua field scalar selain password ke session old | Field rahasia tambahan bisa tertahan setelah login gagal | Allowlist field aman; login-old-red.txt / login-old-green.txt |
| FAQ panjang multibyte dapat melewati kapasitas TEXT | Simpan FAQ tertentu gagal DB | Maks15000karakter server/form; help-unicode-red.txt / help-green.txt |
| Draft FAQ, tiket lintas pengguna, honor/modul dosen lain | Kebocoran atau perubahan data jika tanpa ownership | Guard service dan pengujian IDOR aktual |
| Dua admin menonaktifkan diri bersamaan | Dapat menyisakan nol admin tanpa lock | Stable-role+active-admin locks; admin-concurrency-green.txt |
| Favicon hilang | Console404 di browser | Asset lokal dan linkfavicon, uji browser ulang |

Temuan pemeriksaan pengujian (bukan bug aplikasi): pemeriksaan NIM harus membaca input.value; respons asset304 adalah cache valid. Test browser telah dikoreksi. Tidak ada temuan penting terbuka pada review akhir; hasil tersebut tidak menjamin ketiadaan bug. Batas deployment ada di README/TEST_REPORT.
