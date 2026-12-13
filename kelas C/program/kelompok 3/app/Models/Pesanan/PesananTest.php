<?php
/**
 * Uji fungsi murni Pesanan (tanpa database).  Jalankan:  php tests/PesananTest.php
 * Angka kunci diambil dari contoh di Dokumen Rancangan (Bagian 3.6 dan 3.8) dan dari preset booking.
 */

use App\Models\Pesanan;

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Core/Autoloader.php';
App\Core\Autoloader::register(BASE_PATH);

$lulus = 0;
$gagal = 0;

function cek(string $nama, $aktual, $harapan): void
{
    global $lulus, $gagal;
    if ($aktual === $harapan) {
        $lulus++;
        echo "  LULUS  $nama\n";
    } else {
        $gagal++;
        echo "  GAGAL  $nama\n         harapan: " . var_export($harapan, true) . "\n         aktual : " . var_export($aktual, true) . "\n";
    }
}

function cekError(string $nama, callable $kerja): void
{
    global $lulus, $gagal;
    try {
        $kerja();
        $gagal++;
        echo "  GAGAL  $nama (seharusnya melempar InvalidArgumentException)\n";
    } catch (\InvalidArgumentException $e) {
        $lulus++;
        echo "  LULUS  $nama\n";
    }
}

$atur = [
    'persen_dp' => '30', 'batas_dp' => '2000000', 'produktivitas_m2' => '30',
    'transport_zona_1' => '50000', 'transport_zona_2' => '100000', 'transport_zona_3' => '150000',
    'biaya_sampah' => '150000', 'min_hari_pesan' => '1',
];
$paketKecil = ['metode_hitung' => 'paket',         'tarif_dasar' => '350000.000'];
$perArea    = ['metode_hitung' => 'per_area',      'tarif_dasar' => null];
$kantor     = ['metode_hitung' => 'per_m2',        'tarif_dasar' => '3000.000'];
$acara      = ['metode_hitung' => 'per_jam_orang', 'tarif_dasar' => '35000.000'];

echo "Harga: contoh di dokumen\n";
$h = Pesanan::hitungHarga($perArea, 1.0, ['area' => [['harga' => 60000, 'jumlah' => 2], ['harga' => 75000, 'jumlah' => 1]]], $atur);
cek('sebagian rumah (2 kamar mandi + 1 dapur, ringan) = 195000', $h['total_harga'], 195000);
cek('  skema bayar penuh di muka', $h['skema_bayar'], 'penuh_di_muka');

$h = Pesanan::hitungHarga($kantor, 1.3, ['luas_m2' => 500, 'zona_transport' => 2], $atur);
cek('kantor 500 m2 sedang zona 2: dasar 1.500.000', $h['dasar'], 1500000);
cek('  total 2.050.000', $h['total_harga'], 2050000);
cek('  petugas disarankan 5', $h['petugas_disarankan'], 5);
cek('  skema DP', $h['skema_bayar'], 'dp_pelunasan');
cek('  DP 615.000', $h['dp'], 615000);
cek('  pelunasan 1.435.000', $h['pelunasan'], 1435000);

$h = Pesanan::hitungHarga($acara, 1.3, ['jumlah_petugas' => 6, 'jam_kerja' => 4, 'butuh_sampah' => true], $atur);
cek('pasca-acara 6 x 4 jam sedang + sampah = 1.242.000', $h['total_harga'], 1242000);
cek('  biaya tambahan 150.000', $h['biaya_tambahan'], 150000);

echo "Harga: preset halaman booking\n";
cek('rumah paket kecil, ringan = 350000', Pesanan::hitungHarga($paketKecil, 1.0, [], $atur)['total_harga'], 350000);
cek('rumah paket kecil, berat = 630000', Pesanan::hitungHarga($paketKecil, 1.8, [], $atur)['total_harga'], 630000);
cek('kantor kecil 250 m2 ringan = 750000', Pesanan::hitungHarga($kantor, 1.0, ['luas_m2' => 250], $atur)['total_harga'], 750000);
cek('kantor sedang 500 m2 sedang = 1950000 (penuh)', Pesanan::hitungHarga($kantor, 1.3, ['luas_m2' => 500], $atur)['skema_bayar'], 'penuh_di_muka');
$h = Pesanan::hitungHarga($kantor, 1.8, ['luas_m2' => 750], $atur);
cek('kantor besar 750 m2 berat = 4050000', $h['total_harga'], 4050000);
cek('  DP 1.215.000', $h['dp'], 1215000);
cek('  pelunasan 2.835.000', $h['pelunasan'], 2835000);
cek('acara kecil 3 x 3 jam ringan = 315000', Pesanan::hitungHarga($acara, 1.0, ['jumlah_petugas' => 3, 'jam_kerja' => 3], $atur)['total_harga'], 315000);
cek('acara sedang 6 x 4 jam sedang = 1092000', Pesanan::hitungHarga($acara, 1.3, ['jumlah_petugas' => 6, 'jam_kerja' => 4], $atur)['total_harga'], 1092000);
cek('acara besar 10 x 5 jam berat = 3150000', Pesanan::hitungHarga($acara, 1.8, ['jumlah_petugas' => 10, 'jam_kerja' => 5], $atur)['total_harga'], 3150000);

echo "Skema bayar: batas\n";
cek('1.999.999 = penuh di muka', Pesanan::skemaBayar(1999999, $atur), 'penuh_di_muka');
cek('2.000.000 = DP', Pesanan::skemaBayar(2000000, $atur), 'dp_pelunasan');

echo "Input tidak valid\n";
cekError('luas 0', fn() => Pesanan::hitungHarga($kantor, 1.0, ['luas_m2' => 0], $atur));
cekError('luas negatif', fn() => Pesanan::hitungHarga($kantor, 1.0, ['luas_m2' => -5], $atur));
cekError('petugas 0', fn() => Pesanan::hitungHarga($acara, 1.0, ['jumlah_petugas' => 0, 'jam_kerja' => 4], $atur));
cekError('jam kerja 0', fn() => Pesanan::hitungHarga($acara, 1.0, ['jumlah_petugas' => 3, 'jam_kerja' => 0], $atur));
cekError('area kosong', fn() => Pesanan::hitungHarga($perArea, 1.0, ['area' => []], $atur));
cekError('zona transport tidak dikenal', fn() => Pesanan::hitungHarga($kantor, 1.0, ['luas_m2' => 100, 'zona_transport' => 9], $atur));
cekError('metode tidak dikenal', fn() => Pesanan::hitungHarga(['metode_hitung' => 'ngawur', 'tarif_dasar' => 1], 1.0, [], $atur));
cekError('faktor kotor 0', fn() => Pesanan::hitungHarga($paketKecil, 0.0, [], $atur));

echo "Jadwal\n";
$sekarang = new DateTimeImmutable('2026-12-12 23:30:00', new DateTimeZone('Asia/Jakarta'));
cek('hari ini ditolak (harus H+1)', Pesanan::tanggalValid('2026-12-12', $atur, $sekarang), false);
cek('besok diterima', Pesanan::tanggalValid('2026-12-13', $atur, $sekarang), true);
cek('tanggal lampau ditolak', Pesanan::tanggalValid('2026-12-01', $atur, $sekarang), false);
cek('30 Februari ditolak', Pesanan::tanggalValid('2027-02-30', $atur, $sekarang), false);
cek('format salah ditolak', Pesanan::tanggalValid('13-12-2026', $atur, $sekarang), false);
cek('slot 14:00 - 17:00', Pesanan::slotWaktu('14:00 - 17:00'), ['14:00:00', '17:00:00']);
cek('slot terbalik ditolak', Pesanan::slotWaktu('17:00 - 14:00'), null);
cek('slot ngawur ditolak', Pesanan::slotWaktu('sore'), null);
cek('slot jam 25 ditolak', Pesanan::slotWaktu('25:00 - 26:00'), null);

echo "\nLulus: $lulus   Gagal: $gagal\n";
exit($gagal > 0 ? 1 : 0);