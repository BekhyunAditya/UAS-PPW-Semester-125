<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class KasSeeder extends Seeder
{
    public function run(): void
    {
        $bendahara = User::where('role', 'BENDAHARA')->firstOrFail()->id;

        $daftarKategori = [
            'Penjualan Danus' => 'MASUK',
            'Iuran Anggota' => 'MASUK',
            'Sponsorship' => 'MASUK',
            'Konsumsi' => 'KELUAR',
            'Perlengkapan' => 'KELUAR',
        ];

        $kategori = [];

        foreach ($daftarKategori as $nama => $jenis) {
            $kategori[$nama] = [
                'id' => DB::table('kategori_kas')->insertGetId(['nama_kategori' => $nama, 'jenis' => $jenis]),
                'jenis' => $jenis,
            ];
        }

        $catat = function (string $nama, int|string $jumlah, Carbon $tanggal, string $keterangan, int $pencatat, ?int $idPesanan = null) use ($kategori): void {
            DB::table('kas')->insertGetId([
                'id_pesanan' => $idPesanan,
                'dicatat_oleh' => $pencatat,
                'tanggal' => $tanggal->toDateString(),
                'jenis' => $kategori[$nama]['jenis'],
                'keterangan' => $keterangan,
                'jumlah' => $jumlah,
                'id_kategori' => $kategori[$nama]['id'],
            ]);
        };

        $lunas = DB::table('pesanan_danus')->where('status_pembayaran', 'LUNAS')->orderBy('id_pesanan')->get();

        foreach ($lunas as $p) {
            $catat('Penjualan Danus', $p->total, Carbon::parse($p->waktu_verifikasi), "Pembayaran pesanan {$p->kode_pesanan}", $p->diverifikasi_oleh, $p->id_pesanan);
        }

        $lainnya = [
            ['Iuran Anggota', 260000, 55, 'Iuran bulanan anggota (periode 1)'],
            ['Sponsorship', 1500000, 50, 'Dukungan sponsor fiktif untuk program kerja'],
            ['Konsumsi', 150000, 45, 'Konsumsi rapat pleno'],
            ['Perlengkapan', 225000, 35, 'Pembelian alat tulis dan banner'],
            ['Iuran Anggota', 260000, 25, 'Iuran bulanan anggota (periode 2)'],
            ['Konsumsi', 180000, 14, 'Konsumsi rapat persiapan danus'],
            ['Perlengkapan', 90000, 5, 'Kemasan produk danus'],
        ];

        foreach ($lainnya as [$nama, $jumlah, $hari, $keterangan]) {
            $catat($nama, $jumlah, now()->subDays($hari), $keterangan, $bendahara);
        }
    }
}
