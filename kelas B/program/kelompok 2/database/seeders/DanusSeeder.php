<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DanusSeeder extends Seeder
{
    /** @var array<int, int> stok berjalan per id_menu */
    private array $stok = [];

    public function run(): void
    {
        $bendahara = User::where('role', 'BENDAHARA')->firstOrFail()->id;

        $mulai = now()->startOfDay();
        $event = DB::table('pengaturan_danus')->insertGetId([
            'dibuat_oleh' => $bendahara,
            'nama_event' => 'Danus BEMP Ilmu Komputer (Demo)',
            'pemesanan_mulai' => $mulai,
            'pemesanan_tutup' => $mulai->copy()->addDays(7)->endOfDay(),
            'pengambilan_mulai' => $mulai->copy()->addDays(8)->setTime(10, 0),
            'pengambilan_selesai' => $mulai->copy()->addDays(8)->setTime(16, 0),
            'lokasi_pengambilan' => 'Sekretariat BEMP Ilmu Komputer, Gedung Dewi Sartika UNJ',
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
        // Stok awal mencakup pesanan contoh agar stok akhir sama dengan katalog.
        $data = [
            [
                'Es Teh Manis', 'MINUMAN', 5000, 'porsi', 34, 'tehmanis.jpg',
                'Minuman teh manis yang menyegarkan untuk menemani aktivitasmu.',
            ],
            [
                'Kopi Susu', 'MINUMAN', 12000, 'gelas', 14, '05_kopi_susu_katalog_900x600.png',
                'Minuman kopi susu dengan rasa yang nikmat untuk menemani kegiatanmu.',
            ],
            [
                'Air Mineral', 'MINUMAN', 3000, 'botol', 60, '02_air_mineral_katalog_900x600.png',
                'Air mineral untuk menemani aktivitas dan menjaga kebutuhan cairan tubuh.',
            ],
            [
                'Dimsum Ayam', 'MAKANAN', 15000, 'porsi', 16, 'DImsum.jpg',
                'Dimsum ayam dengan cita rasa gurih dan tekstur lembut. Cocok untuk camilan.',
            ],
            [
                'Brownies Cup', 'MAKANAN', 10000, 'porsi', 33, 'brownies cup.jpg',
                'Brownies dalam kemasan cup dengan rasa cokelat yang lezat.',
            ],
            [
                'Tote Bag', 'MERCHANDISE', 70000, 'pcs', 15, '03_tote_bag_katalog_900x600.png',
                'Tote bag merchandise BEMP yang praktis digunakan untuk membawa kebutuhan sehari-hari.',
            ],
            [
                'Kaos BEMP', 'MERCHANDISE', 95000, 'pcs', 2, '04_kaos_bemp_katalog_900x600.png',
                'Kaos merchandise BEMP Ilmu Komputer dengan desain identitas organisasi.',
            ],
            [
                'Stiker Pack', 'MERCHANDISE', 8000, 'pack', 5, '06_stiker_bemp_katalog_900x600.png',
                'Paket stiker bertema merchandise BEMP untuk melengkapi koleksimu.',
            ],
        ];

        $disk = Storage::disk('public');
        $menu = [];

        foreach ($data as [$nama, $kategori, $harga, $satuan, $stokAwal, $gambar, $deskripsi]) {
            $foto = 'menu-danus/'.str_replace(' ', '-', $gambar);
            if (! $disk->put($foto, file_get_contents(public_path('frontend/assets/'.$gambar)))) {
                throw new RuntimeException("Gagal menyimpan foto {$nama}.");
            }

            $id = DB::table('menu_danus')->insertGetId([
                'id_event' => $event,
                'nama_produk' => $nama,
                'kategori' => $kategori,
                'deskripsi' => $deskripsi,
                'foto' => $foto,
                'harga' => $harga,
                'stok' => 0,
                'satuan' => $satuan,
                'aktif' => true,
            ]);

            $menu[$nama] = ['id' => $id, 'harga' => $harga];
            $this->stok[$id] = 0;

            $this->mutasi($id, null, $bendahara, 'MASUK', 'STOK_AWAL', $stokAwal, 'Stok awal event', today());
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
                'pembeli' => 'Wira Dananjaya',
                'bayar' => 'LUNAS', 'status' => 'DIBUAT', 'metode' => 'QRIS', 'terima' => 'AMBIL',
                'item' => ['Es Teh Manis' => 10, 'Kopi Susu' => 4],
            ],
            [
                'pembeli' => 'Sinta Larasati',
                'bayar' => 'LUNAS', 'status' => 'DIBUAT', 'metode' => 'QRIS', 'terima' => 'AMBIL',
                'item' => ['Dimsum Ayam' => 5],
            ],
            [
                'pembeli' => 'Arya Bimantara',
                'bayar' => 'DITOLAK', 'status' => 'DIBATALKAN', 'metode' => 'QRIS', 'terima' => 'AMBIL',
                'item' => ['Tote Bag' => 2],
            ],
            [
                'pembeli' => 'Dewi Ratnasari',
                'bayar' => 'LUNAS', 'status' => 'DIBUAT', 'metode' => 'TUNAI', 'terima' => 'ANTAR',
                'jam' => '12:00', 'lokasi' => 'Lobi Gedung Dewi Sartika',
                'item' => ['Dimsum Ayam' => 8, 'Kopi Susu' => 8, 'Tote Bag' => 3],
            ],
            [
                'pembeli' => 'Hendra Kusumah',
                'bayar' => 'LUNAS', 'status' => 'DIBUAT', 'metode' => 'TUNAI', 'terima' => 'AMBIL',
                'item' => ['Brownies Cup' => 15, 'Stiker Pack' => 3],
            ],
            [
                'pembeli' => 'Putri Ambarwati',
                'bayar' => 'MENUNGGU', 'status' => 'DIBUAT', 'metode' => 'QRIS', 'terima' => 'ANTAR',
                'jam' => '15:30', 'lokasi' => 'Depan Ruang Kelas A-101',
                'item' => ['Kopi Susu' => 2, 'Stiker Pack' => 2],
            ],
        ];

        $waktu = now();
        foreach ($data as $i => $p) {
            $nomor = $i + 1;
            $kode = sprintf('D-%04d', $nomor);
            $total = 0;

            foreach ($p['item'] as $nama => $jumlah) {
                $total += $jumlah * $menu[$nama]['harga'];
            }

            $verifikasi = $p['bayar'] === 'MENUNGGU' ? null : $waktu;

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
