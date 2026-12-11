<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DanusSeeder extends Seeder
{
    /** @var array<int, int> stok berjalan per id_menu */
    private array $stok = [];

    public function run(): void
    {
        $bendahara = User::where('role', 'BENDAHARA')->firstOrFail()->id;

        $event = DB::table('pengaturan_danus')->insertGetId([
            'dibuat_oleh' => $bendahara,
            'nama_event' => 'Danus Akhir Tahun (Demo)',
            'pemesanan_mulai' => now()->subDays(14),
            'pemesanan_tutup' => now()->addDays(7),
            'pengambilan_mulai' => now()->subDays(11),
            'pengambilan_selesai' => now()->addDays(9),
            'lokasi_pengambilan' => 'Sekretariat Gedung Contoh, Lantai 1',
            'gambar_qris' => 'qris/qris-demo.png',
            'status' => 'DIBUKA',
        ]);

        $menu = $this->menu($event, $bendahara);
        $this->pesanan($event, $bendahara, $menu);

        // Stok akhir menu = stok_sesudah mutasi terakhirnya.
        foreach ($this->stok as $idMenu => $stok) {
            DB::table('menu_danus')->where('id_menu', $idMenu)->update(['stok' => $stok]);
        }
    }

    /**
     * @return array<string, array{id: int, harga: int}>
     */
    private function menu(int $event, int $bendahara): array
    {
        // [nama, kategori, harga, satuan, stok awal]
        $data = [
            ['Risoles Mayo', 'MAKANAN', 5000, 'pcs', 60],
            ['Nasi Ayam Sambal', 'MAKANAN', 15000, 'porsi', 40],
            ['Es Kopi Susu', 'MINUMAN', 10000, 'botol', 50],
            ['Stiker Himpunan', 'MERCHANDISE', 8000, 'pack', 100],
            ['Tote Bag Himpunan', 'MERCHANDISE', 45000, 'pcs', 6],
        ];

        $menu = [];

        foreach ($data as [$nama, $kategori, $harga, $satuan, $stokAwal]) {
            $id = DB::table('menu_danus')->insertGetId([
                'id_event' => $event,
                'nama_produk' => $nama,
                'kategori' => $kategori,
                'deskripsi' => "{$nama} untuk penggalangan dana.",
                'harga' => $harga,
                'stok' => 0,
                'satuan' => $satuan,
                'aktif' => true,
            ]);

            $menu[$nama] = ['id' => $id, 'harga' => $harga];
            $this->stok[$id] = 0;

            $this->mutasi($id, null, $bendahara, 'MASUK', 'STOK_AWAL', $stokAwal, 'Stok awal event', now()->subDays(14));
        }

        return $menu;
    }

    /**
     * @param  array<string, array{id: int, harga: int}>  $menu
     */
    private function pesanan(int $event, int $bendahara, array $menu): void
    {
        $data = [
            [
                'pembeli' => 'Wira Dananjaya', 'waktu' => now()->subDays(12),
                'bayar' => 'LUNAS', 'status' => 'DIAMBIL', 'metode' => 'QRIS', 'terima' => 'AMBIL',
                'item' => ['Risoles Mayo' => 10, 'Es Kopi Susu' => 4],
            ],
            [
                'pembeli' => 'Sinta Larasati', 'waktu' => now()->subDays(10),
                'bayar' => 'LUNAS', 'status' => 'TIDAK_DIAMBIL', 'metode' => 'QRIS', 'terima' => 'AMBIL',
                'item' => ['Nasi Ayam Sambal' => 5],
            ],
            [
                'pembeli' => 'Arya Bimantara', 'waktu' => now()->subDays(7),
                'bayar' => 'DITOLAK', 'status' => 'DIBATALKAN', 'metode' => 'QRIS', 'terima' => 'AMBIL',
                'item' => ['Tote Bag Himpunan' => 2],
            ],
            [
                'pembeli' => 'Dewi Ratnasari', 'waktu' => now()->subDays(4),
                'bayar' => 'LUNAS', 'status' => 'DIAMBIL', 'metode' => 'TUNAI', 'terima' => 'ANTAR',
                'jam' => '12:00', 'lokasi' => 'Lobi Gedung Contoh B',
                'item' => ['Nasi Ayam Sambal' => 8, 'Es Kopi Susu' => 8, 'Tote Bag Himpunan' => 3],
            ],
            [
                'pembeli' => 'Hendra Kusumah', 'waktu' => now()->subDays(2),
                'bayar' => 'LUNAS', 'status' => 'SIAP_DIAMBIL', 'metode' => 'TUNAI', 'terima' => 'AMBIL',
                'item' => ['Risoles Mayo' => 15, 'Stiker Himpunan' => 3],
            ],
            [
                'pembeli' => 'Putri Ambarwati', 'waktu' => now()->subHours(3),
                'bayar' => 'MENUNGGU', 'status' => 'DIBUAT', 'metode' => 'QRIS', 'terima' => 'ANTAR',
                'jam' => '15:30', 'lokasi' => 'Depan Ruang Kelas A-101',
                'item' => ['Es Kopi Susu' => 2, 'Stiker Himpunan' => 2],
            ],
        ];

        foreach ($data as $i => $p) {
            $nomor = $i + 1;
            $kode = sprintf('D-%04d', $nomor);
            $waktu = $p['waktu'];
            $total = 0;

            foreach ($p['item'] as $nama => $jumlah) {
                $total += $jumlah * $menu[$nama]['harga'];
            }

            $verifikasi = $p['bayar'] === 'MENUNGGU' ? null : $waktu->copy()->addHour();

            $idPesanan = DB::table('pesanan_danus')->insertGetId([
                'id_event' => $event,
                'kode_pesanan' => $kode,
                'nama_pembeli' => $p['pembeli'],
                'no_whatsapp' => sprintf('0812000000%02d', 50 + $nomor),
                'total' => $total,
                'metode_pembayaran' => $p['metode'],
                'metode_penerimaan' => $p['terima'],
                'jam_penerimaan' => $p['jam'] ?? null,
                'lokasi_pengantaran' => $p['lokasi'] ?? null,
                'status_pembayaran' => $p['bayar'],
                'status_pesanan' => $p['status'],
                'bukti_pembayaran' => $p['metode'] === 'QRIS' ? "bukti/bukti-demo-{$nomor}.jpg" : null,
                'batas_waktu_bayar' => $p['metode'] === 'QRIS' ? $waktu->copy()->addDay() : null,
                'diverifikasi_oleh' => $verifikasi ? $bendahara : null,
                'waktu_verifikasi' => $verifikasi,
                'diambil_pada' => $p['status'] === 'DIAMBIL' ? $waktu->copy()->addDay() : null,
                'dibatalkan_pada' => $p['status'] === 'DIBATALKAN' ? $verifikasi : null,
                'catatan' => $p['status'] === 'DIBATALKAN' ? 'Bukti pembayaran tidak valid.' : null,
                'created_at' => $waktu,
            ]);

            foreach ($p['item'] as $nama => $jumlah) {
                DB::table('item_pesanan')->insertGetId([
                    'id_pesanan' => $idPesanan,
                    'id_menu' => $menu[$nama]['id'],
                    'jumlah' => $jumlah,
                    'harga_satuan' => $menu[$nama]['harga'],
                    'created_at' => $waktu,
                ]);

                $this->mutasi($menu[$nama]['id'], $idPesanan, null, 'KELUAR', 'PESANAN', $jumlah, "Pesanan {$kode}", $waktu);
            }

            if ($p['status'] === 'DIBATALKAN') {
                foreach ($p['item'] as $nama => $jumlah) {
                    $this->mutasi($menu[$nama]['id'], $idPesanan, $bendahara, 'MASUK', 'PEMBATALAN', $jumlah, "Pembatalan {$kode}", $verifikasi);
                }
            }
        }
    }

    private function mutasi(int $idMenu, ?int $idPesanan, ?int $pencatat, string $jenis, string $aktivitas, int $jumlah, string $keterangan, Carbon $waktu): void
    {
        $sebelum = $this->stok[$idMenu];
        $this->stok[$idMenu] = $jenis === 'MASUK' ? $sebelum + $jumlah : $sebelum - $jumlah;

        DB::table('mutasi_stok')->insertGetId([
            'id_menu' => $idMenu,
            'id_pesanan' => $idPesanan,
            'dicatat_oleh' => $pencatat,
            'jenis' => $jenis,
            'aktivitas' => $aktivitas,
            'jumlah' => $jumlah,
            'stok_sebelum' => $sebelum,
            'stok_sesudah' => $this->stok[$idMenu],
            'keterangan' => $keterangan,
            'created_at' => $waktu,
        ]);
    }
}
