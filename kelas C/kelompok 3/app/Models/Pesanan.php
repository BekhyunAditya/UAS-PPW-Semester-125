<?php
namespace App\Models;

use App\Core\Database;
use App\Core\Model;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Pesanan — aturan bisnis pemesanan: hitung harga, skema bayar, jadwal, dan menyimpan pesanan.
 *
 * Controller hanya menerima input, memvalidasi, lalu memanggil method di sini.
 * hitungHarga() adalah fungsi murni (tanpa database) agar mudah diuji: lihat tests/PesananTest.php.
 */
class Pesanan extends Model
{
    protected static string $tabel = 'pesanan';
    // Kosong SENGAJA: pesanan tidak boleh dibuat lewat Model::buat() dari input mentah.
    // Status, harga, dan kolom turunan hanya diisi oleh method di bawah.
    protected static array $boleh  = [];

    public const JENIS_TEMPAT = ['rumah', 'kantor', 'acara'];
    public const UKURAN       = ['kecil', 'sedang', 'besar'];
    /** Pilihan kondisi di halaman booking => nama tingkat kotor di database. */
    public const KONDISI      = ['biasa' => 'ringan', 'sedang' => 'sedang', 'sangat' => 'berat'];

    private const ZONA_WAKTU  = 'Asia/Jakarta';

    // ------------------------------------------------------------------
    // Harga (fungsi murni)
    // ------------------------------------------------------------------

    /**
     * Menghitung harga satu pesanan.
     *
     *   dasar        = paket | jumlah(harga_area x unit) | tarif x luas_m2 | tarif x petugas x jam
     *   total_harga  = dasar x faktor_kotor + biaya_tambahan
     *
     * @param array $layanan     ['metode_hitung' => ..., 'tarif_dasar' => ...]
     * @param float $faktorKotor pengali harga tingkat kotor (ringan 1.0, sedang 1.3, berat 1.8)
     * @param array $param       luas_m2, jumlah_petugas, jam_kerja, area[['harga','jumlah']], zona_transport, butuh_sampah
     * @param array $atur        pengaturan: persen_dp, batas_dp, produktivitas_m2, transport_zona_N, biaya_sampah
     * @throws \InvalidArgumentException jika input tidak valid
     */
    public static function hitungHarga(array $layanan, float $faktorKotor, array $param, array $atur): array
    {
        if ($faktorKotor <= 0) {
            throw new \InvalidArgumentException('Faktor kotor tidak valid');
        }

        $metode = (string) ($layanan['metode_hitung'] ?? '');
        $tarif  = (float) ($layanan['tarif_dasar'] ?? 0);
        $petugasDisarankan = null;

        switch ($metode) {
            case 'paket':
                if ($tarif <= 0) {
                    throw new \InvalidArgumentException('Harga paket belum diisi');
                }
                $dasar = $tarif;
                break;

            case 'per_area':
                $daftarArea = $param['area'] ?? [];
                if (!$daftarArea) {
                    throw new \InvalidArgumentException('Pilih minimal satu area');
                }
                $dasar = 0.0;
                foreach ($daftarArea as $a) {
                    $jumlah = (int) ($a['jumlah'] ?? 0);
                    $harga  = (float) ($a['harga'] ?? -1);
                    if ($jumlah <= 0 || $harga < 0) {
                        throw new \InvalidArgumentException('Jumlah area harus lebih dari 0');
                    }
                    $dasar += $harga * $jumlah;
                }
                break;

            case 'per_m2':
                $luas = (float) ($param['luas_m2'] ?? 0);
                if ($luas <= 0) {
                    throw new \InvalidArgumentException('Luas harus lebih dari 0');
                }
                $dasar = $tarif * $luas;
                // Saran jumlah petugas: luas / (produktivitas m2 per jam-orang x 4 jam), dibulatkan ke atas
                $produktivitas     = (float) ($atur['produktivitas_m2'] ?? 30);
                $petugasDisarankan = (int) ceil($luas / ($produktivitas * 4));
                break;

            case 'per_jam_orang':
                $petugas = (int) ($param['jumlah_petugas'] ?? 0);
                $jam     = (float) ($param['jam_kerja'] ?? 0);
                if ($petugas <= 0 || $jam <= 0) {
                    throw new \InvalidArgumentException('Jumlah petugas dan jam kerja harus lebih dari 0');
                }
                $dasar = $tarif * $petugas * $jam;
                break;

            default:
                throw new \InvalidArgumentException('Metode hitung tidak dikenal');
        }

        // Biaya tambahan: diteruskan ke pelanggan dan tidak mengubah margin
        $tambahan = 0.0;
        $zona = $param['zona_transport'] ?? null;
        if ($zona !== null && $zona !== '') {
            $kunciZona = 'transport_zona_' . (int) $zona;
            if (!isset($atur[$kunciZona])) {
                throw new \InvalidArgumentException('Zona transport tidak dikenal');
            }
            $tambahan += (float) $atur[$kunciZona];
        }
        if (!empty($param['butuh_sampah'])) {
            $tambahan += (float) ($atur['biaya_sampah'] ?? 0);
        }

        $subtotal = (int) round($dasar * $faktorKotor);
        $biayaTambahan = (int) round($tambahan);
        $total = $subtotal + $biayaTambahan;

        $skema = self::skemaBayar($total, $atur);
        $dp = null;
        $pelunasan = null;
        if ($skema === 'dp_pelunasan') {
            $dp = (int) round($total * (float) ($atur['persen_dp'] ?? 30) / 100);
            $pelunasan = $total - $dp;
        }

        return [
            'dasar'              => (int) round($dasar),
            'faktor_kotor'       => $faktorKotor,
            'subtotal'           => $subtotal,
            'biaya_tambahan'     => $biayaTambahan,
            'total_harga'        => $total,
            'petugas_disarankan' => $petugasDisarankan,
            'skema_bayar'        => $skema,
            'dp'                 => $dp,
            'pelunasan'          => $pelunasan,
        ];
    }

    /** Semua pesanan dibayar penuh di muka (upfront payment). */
    public static function skemaBayar(int $total, array $atur): string
    {
        return 'penuh_di_muka';
    }

    // ------------------------------------------------------------------
    // Jadwal
    // ------------------------------------------------------------------

    /** Tanggal paling awal yang boleh dipesan (hari ini + min_hari_pesan), zona waktu Jakarta. */
    public static function tanggalMinimal(array $atur, ?DateTimeImmutable $sekarang = null): DateTimeImmutable
    {
        $zona    = new DateTimeZone(self::ZONA_WAKTU);
        $hariIni = ($sekarang ?? new DateTimeImmutable('now', $zona))->setTimezone($zona)->setTime(0, 0, 0);
        $hari    = max(0, (int) ($atur['min_hari_pesan'] ?? 1));
        return $hariIni->modify("+$hari day");
    }

    /** True jika $tanggal berformat YYYY-MM-DD yang nyata dan memenuhi aturan H+N. */
    public static function tanggalValid(string $tanggal, array $atur, ?DateTimeImmutable $sekarang = null): bool
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal, new DateTimeZone(self::ZONA_WAKTU));
        if (!$d || $d->format('Y-m-d') !== $tanggal) {
            return false;
        }
        return $d >= self::tanggalMinimal($atur, $sekarang);
    }

    /** Mengubah "14:00 - 17:00" menjadi ['14:00:00', '17:00:00']; null jika format salah. */
    public static function slotWaktu(string $slot): ?array
    {
        if (!preg_match('/^(\d{2}):(\d{2})\s*-\s*(\d{2}):(\d{2})$/', trim($slot), $m)) {
            return null;
        }
        [$jm, $mm, $js, $ms] = [(int) $m[1], (int) $m[2], (int) $m[3], (int) $m[4]];
        if ($jm > 23 || $js > 23 || $mm > 59 || $ms > 59 || ($jm * 60 + $mm) >= ($js * 60 + $ms)) {
            return null;
        }
        return [sprintf('%02d:%02d:00', $jm, $mm), sprintf('%02d:%02d:00', $js, $ms)];
    }

    // ------------------------------------------------------------------
    // Dari pilihan halaman booking
    // ------------------------------------------------------------------

    /**
     * Menerjemahkan pilihan booking (jenis tempat, ukuran, kondisi) menjadi layanan, parameter, dan harga.
     * Rumah memakai paket kecil/sedang/besar; kantor dan acara memakai angka preset dari tabel pengaturan.
     *
     * @throws \InvalidArgumentException jika pilihan di luar daftar
     * @throws \RuntimeException jika data master belum diisi (jalankan database/seed.sql)
     */
    public static function dariPilihan(string $jenis, string $ukuran, string $kondisi): array
    {
        if (!in_array($jenis, self::JENIS_TEMPAT, true) || !in_array($ukuran, self::UKURAN, true)
            || !array_key_exists($kondisi, self::KONDISI)) {
            throw new \InvalidArgumentException('Pilihan booking tidak valid');
        }

        $atur  = Pengaturan::semua();
        $kunci = $jenis === 'rumah' ? "booking_layanan_rumah_$ukuran" : "booking_layanan_$jenis";
        if (!isset($atur[$kunci])) {
            throw new \RuntimeException("Pengaturan '$kunci' belum ada. Jalankan database/seed.sql");
        }

        $layanan = Layanan::cari((int) $atur[$kunci]);
        if (!$layanan || !(int) $layanan['aktif']) {
            throw new \RuntimeException('Layanan untuk pilihan ini tidak tersedia');
        }

        $tingkat = TingkatKotor::cariNama(self::KONDISI[$kondisi]);
        if (!$tingkat) {
            throw new \RuntimeException('Data tingkat kotor belum ada. Jalankan database/seed.sql');
        }

        $param = [];
        if ($jenis === 'kantor') {
            $param['luas_m2'] = (float) ($atur["preset_kantor_$ukuran"] ?? 0);
        } elseif ($jenis === 'acara') {
            $param['jumlah_petugas'] = (int) ($atur["preset_acara_{$ukuran}_petugas"] ?? 0);
            $param['jam_kerja']      = (float) ($atur["preset_acara_{$ukuran}_jam"] ?? 0);
        }

        return [
            'layanan'    => $layanan,
            'tingkat'    => $tingkat,
            'param'      => $param,
            'harga'      => self::hitungHarga($layanan, (float) $tingkat['pengali_harga'], $param, $atur),
            'pengaturan' => $atur,
        ];
    }

    // ------------------------------------------------------------------
    // Menyimpan pesanan
    // ------------------------------------------------------------------

    /**
     * Membuat pesanan dari halaman booking. Harga dihitung ulang di server (angka dari browser
     * tidak dipercaya) lalu disalin ke pesanan sebagai snapshot. Status awal: menunggu_pembayaran.
     *
     * $in: jenis_tempat, ukuran, kondisi, tanggal (YYYY-MM-DD), jam_mulai, jam_selesai, alamat, catatan
     */
    public static function buatDariBooking(int $pelangganId, array $in): array
    {
        return Database::transaksi(function () use ($pelangganId, $in): array {
            $hasil   = self::dariPilihan($in['jenis_tempat'], $in['ukuran'], $in['kondisi']);
            $harga   = $hasil['harga'];
            $param   = $hasil['param'];
            $hariIni = (new DateTimeImmutable('now', new DateTimeZone(self::ZONA_WAKTU)))->format('Ymd');

            $id   = 0;
            $kode = '';
            for ($percobaan = 0; $percobaan < 5 && $id === 0; $percobaan++) {
                $kode  = self::kodeBerikut($hariIni);
                $baris = [
                    'kode'                 => $kode,
                    'pelanggan_id'         => $pelangganId,
                    'layanan_id'           => (int) $hasil['layanan']['id'],
                    'tingkat_kotor_id'     => (int) $hasil['tingkat']['id'],
                    'faktor_kotor'         => $harga['faktor_kotor'],
                    'luas_m2'              => $param['luas_m2'] ?? null,
                    'jumlah_petugas'       => $param['jumlah_petugas'] ?? $harga['petugas_disarankan'],
                    'jam_kerja'            => $param['jam_kerja'] ?? null,
                    'zona_transport'       => null,
                    'butuh_sampah'         => 0,
                    'biaya_tambahan'       => $harga['biaya_tambahan'],
                    'skema_bayar'          => $harga['skema_bayar'],
                    'tanggal'              => $in['tanggal'],
                    'jam_mulai'            => $in['jam_mulai'],
                    'jam_selesai_estimasi' => $in['jam_selesai'],
                    'alamat'               => $in['alamat'],
                    'catatan'              => $in['catatan'] !== '' ? $in['catatan'] : null,
                    'subtotal'             => $harga['subtotal'],
                    'total_harga'          => $harga['total_harga'],
                    'status'               => 'menunggu_pembayaran',
                ];
                try {
                    Database::kueri(
                        'INSERT INTO pesanan (' . implode(', ', array_keys($baris)) . ') VALUES ('
                        . implode(', ', array_fill(0, count($baris), '?')) . ')',
                        array_values($baris)
                    );
                    $id = (int) Database::koneksi()->lastInsertId();
                } catch (\PDOException $e) {
                    // Hanya kode ganda (1062) yang dicoba ulang; kesalahan lain dilempar apa adanya
                    if ((int) ($e->errorInfo[1] ?? 0) !== 1062) {
                        throw $e;
                    }
                }
            }
            if ($id === 0) {
                throw new \RuntimeException('Gagal membuat kode pesanan yang unik');
            }

            Database::kueri(
                'INSERT INTO riwayat_status (pesanan_id, status_lama, status_baru, diubah_oleh, catatan) VALUES (?, NULL, ?, ?, ?)',
                [$id, 'menunggu_pembayaran', $pelangganId, 'Pesanan dibuat oleh pelanggan']
            );

            return [
                'id'          => $id,
                'kode'        => $kode,
                'status'      => 'menunggu_pembayaran',
                'total_harga' => $harga['total_harga'],
                'skema_bayar' => $harga['skema_bayar'],
                'dp'          => $harga['dp'],
                'pelunasan'   => $harga['pelunasan'],
            ];
        });
    }

    /** Kode berikutnya: KLN-YYYYMMDD-NNN. Pembacaan memakai FOR UPDATE agar dua pesanan serentak tidak bentrok. */
    private static function kodeBerikut(string $tanggalYmd): string
    {
        $awalan = "KLN-$tanggalYmd-";
        $terakhir = Database::kueri(
            'SELECT kode FROM pesanan WHERE kode LIKE ? ORDER BY id DESC LIMIT 1 FOR UPDATE',
            [$awalan . '%']
        )->fetchColumn();

        $urut = $terakhir ? ((int) substr((string) $terakhir, strlen($awalan))) + 1 : 1;
        return $awalan . str_pad((string) $urut, 3, '0', STR_PAD_LEFT);
    }

    // ------------------------------------------------------------------
    // Membaca pesanan
    // ------------------------------------------------------------------

    /** Riwayat pesanan satu pelanggan (terbaru dulu). Nama kolom disesuaikan dengan tampilan Profil. */
    public static function riwayatPelanggan(int $pelangganId): array
    {
        return Database::kueri(
            'SELECT p.id, p.kode, p.tanggal, p.jam_mulai, p.jam_selesai_estimasi, p.alamat, p.total_harga, p.status,
                    l.jenis_tempat AS tipe_lokasi, l.nama AS ukuran, tk.nama AS tingkat_kotor
               FROM pesanan p
               LEFT JOIN layanan l ON l.id = p.layanan_id
               LEFT JOIN tingkat_kotor tk ON tk.id = p.tingkat_kotor_id
              WHERE p.pelanggan_id = ?
              ORDER BY p.id DESC',
            [$pelangganId]
        )->fetchAll();
    }

    /** Detail satu pesanan beserta riwayat statusnya; null jika tidak ada. */
    public static function detail(int $id): ?array
    {
        $p = Database::kueri(
            'SELECT p.*, l.nama AS layanan_nama, l.jenis_tempat, tk.nama AS tingkat_kotor_nama, u.nama AS nama_pelanggan
               FROM pesanan p
               LEFT JOIN layanan l ON l.id = p.layanan_id
               LEFT JOIN tingkat_kotor tk ON tk.id = p.tingkat_kotor_id
               LEFT JOIN users u ON u.id = p.pelanggan_id
              WHERE p.id = ?',
            [$id]
        )->fetch();
        if (!$p) {
            return null;
        }

        $p['riwayat'] = Database::kueri(
            'SELECT status_lama, status_baru, catatan, created_at FROM riwayat_status WHERE pesanan_id = ? ORDER BY id',
            [$id]
        )->fetchAll();
        return $p;
    }

    /** Daftar semua pesanan untuk dashboard admin (menunggu pembayaran di atas, lalu terbaru). */
    public static function daftarUntukAdmin(): array
    {
        $kolomFoto = User::punyaKolomFotoProfil() ? 'u.foto_profil AS foto_pelanggan' : 'NULL AS foto_pelanggan';
        return Database::kueri(
            "SELECT p.id, p.kode, p.tanggal, p.jam_mulai, p.jam_selesai_estimasi, p.alamat, p.catatan,
                    p.total_harga, p.status, p.created_at,
                    l.nama AS layanan_nama, l.jenis_tempat,
                    tk.nama AS tingkat_kotor,
                    u.nama AS nama_pelanggan, u.no_hp AS no_hp_pelanggan,
                    $kolomFoto
               FROM pesanan p
               LEFT JOIN layanan l ON l.id = p.layanan_id
               LEFT JOIN tingkat_kotor tk ON tk.id = p.tingkat_kotor_id
               LEFT JOIN users u ON u.id = p.pelanggan_id
              ORDER BY (p.status = ?) DESC, p.id DESC",
            ['menunggu_pembayaran']
        )->fetchAll();
    }

    /** Mengonfirmasi pembayaran pesanan oleh admin: status menjadi dibayar dan mencatat pembayaran + riwayat. */
    public static function konfirmasiPembayaran(int $pesananId, int $adminId): array
    {
        return Database::transaksi(function () use ($pesananId, $adminId): array {
            $p = Database::kueri(
                'SELECT id, kode, total_harga, status FROM pesanan WHERE id = ? FOR UPDATE',
                [$pesananId]
            )->fetch();

            if (!$p) {
                throw new \RuntimeException('Pesanan tidak ditemukan');
            }
            if ($p['status'] !== 'menunggu_pembayaran') {
                throw new \DomainException('Pesanan ini tidak lagi menunggu konfirmasi pembayaran');
            }

            Database::kueri('UPDATE pesanan SET status = ? WHERE id = ?', ['dibayar', $pesananId]);

            Database::kueri(
                'INSERT INTO pembayaran (pesanan_id, jenis, metode, jumlah, status, dikonfirmasi_oleh, dibayar_pada)
                 VALUES (?, ?, ?, ?, ?, ?, NOW())',
                [$pesananId, 'penuh', 'qris', (int) round((float) $p['total_harga']), 'dikonfirmasi', $adminId]
            );

            Database::kueri(
                'INSERT INTO riwayat_status (pesanan_id, status_lama, status_baru, diubah_oleh, catatan)
                 VALUES (?, ?, ?, ?, ?)',
                [$pesananId, 'menunggu_pembayaran', 'dibayar', $adminId, 'Pembayaran dikonfirmasi oleh admin']
            );

            return [
                'id'     => (int) $p['id'],
                'kode'   => $p['kode'],
                'status' => 'dibayar',
            ];
        });
    }

    /** Membatalkan pesanan oleh pelanggan sebelum ditugaskan/dikerjakan. */
    public static function batalkanOlehPelanggan(int $pesananId, int $pelangganId, string $alasan = ''): array
    {
        return Database::transaksi(function () use ($pesananId, $pelangganId, $alasan): array {
            $p = Database::kueri(
                'SELECT id, kode, pelanggan_id, status FROM pesanan WHERE id = ? FOR UPDATE',
                [$pesananId]
            )->fetch();

            if (!$p) {
                throw new \RuntimeException('Pesanan tidak ditemukan');
            }
            if ((int) $p['pelanggan_id'] !== $pelangganId) {
                throw new \InvalidArgumentException('Anda tidak memiliki akses ke pesanan ini');
            }
            if (!in_array($p['status'], ['menunggu_pembayaran', 'dibayar'], true)) {
                throw new \DomainException('Pesanan yang sudah ditugaskan atau selesai tidak dapat dibatalkan');
            }

            Database::kueri('UPDATE pesanan SET status = ? WHERE id = ?', ['dibatalkan', $pesananId]);

            $catatan = $alasan !== '' ? 'Dibatalkan pelanggan: ' . $alasan : 'Dibatalkan oleh pelanggan';
            Database::kueri(
                'INSERT INTO riwayat_status (pesanan_id, status_lama, status_baru, diubah_oleh, catatan)
                 VALUES (?, ?, ?, ?, ?)',
                [$pesananId, $p['status'], 'dibatalkan', $pelangganId, $catatan]
            );

            return [
                'id'     => (int) $p['id'],
                'kode'   => $p['kode'],
                'status' => 'dibatalkan',
            ];
        });
    }

    /** Menolak pembayaran oleh admin: status pesanan menjadi dibatalkan dan mencatat pembayaran ditolak. */
    public static function tolakPembayaran(int $pesananId, int $adminId, string $alasan = ''): array
    {
        return Database::transaksi(function () use ($pesananId, $adminId, $alasan): array {
            $p = Database::kueri(
                'SELECT id, kode, total_harga, status FROM pesanan WHERE id = ? FOR UPDATE',
                [$pesananId]
            )->fetch();

            if (!$p) {
                throw new \RuntimeException('Pesanan tidak ditemukan');
            }
            if ($p['status'] !== 'menunggu_pembayaran') {
                throw new \DomainException('Pesanan ini tidak lagi menunggu konfirmasi pembayaran');
            }

            Database::kueri('UPDATE pesanan SET status = ? WHERE id = ?', ['dibatalkan', $pesananId]);

            Database::kueri(
                'INSERT INTO pembayaran (pesanan_id, jenis, metode, jumlah, status, dikonfirmasi_oleh, dibayar_pada)
                 VALUES (?, ?, ?, ?, ?, ?, NOW())',
                [$pesananId, 'penuh', 'qris', (int) round((float) $p['total_harga']), 'ditolak', $adminId]
            );

            $catatan = $alasan !== '' ? 'Pembayaran ditolak admin: ' . $alasan : 'Pembayaran ditolak oleh admin';
            Database::kueri(
                'INSERT INTO riwayat_status (pesanan_id, status_lama, status_baru, diubah_oleh, catatan)
                 VALUES (?, ?, ?, ?, ?)',
                [$pesananId, 'menunggu_pembayaran', 'dibatalkan', $adminId, $catatan]
            );

            return [
                'id'     => (int) $p['id'],
                'kode'   => $p['kode'],
                'status' => 'dibatalkan',
            ];
        });
    }
}
