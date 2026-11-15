<?php
/**
 * Controller untuk mengelola dan menghasilkan rekomendasi jadwal.
 *
 * Tidak mewarisi CrudController karena tanggung jawab utamanya
 * bukan melakukan CRUD terhadap satu jenis data.
 *
 * Controller ini menggabungkan informasi dari:
 *
 * - Daftar tugas yang belum selesai.
 * - Skor urgensi berdasarkan prioritas dan deadline.
 * - Ketersediaan waktu pengguna.
 * - Jenis pengerjaan Sprint atau Flexible.
 * - Rekomendasi durasi pengerjaan.
 *
 * Hasil pengolahan digunakan untuk menentukan urutan dan
 * penempatan tugas pada waktu yang tersedia.
 *
 * Algoritma saat ini masih berupa rancangan awal dan dapat
 * disesuaikan setelah kebutuhan penjadwalan kelompok disepakati.
 */
namespace App\Http\Controllers;

use Illuminate\Http\Request;

class JadwalController extends Controller
{
    public function index(Request $request)
    {
        $jadwal = $request->session()->get('jadwal_uji', []);

        return response()->json([
            'pesan' => 'Menampilkan jadwal pengguna',
            'data' => $jadwal
        ]);
    }

    public function rekomendasi(Request $request)
    {
        $daftarTugas = $request->session()->get('tugas_uji', []);
        $ketersediaan = $request->session()->get('ketersediaan_uji', []);

        $daftarTugas = array_filter($daftarTugas, function ($tugas) {
            return $tugas['status'] !== 'selesai';
        });

        if (empty($daftarTugas)) {
            return response()->json([
                'pesan' => 'Belum ada tugas yang perlu dijadwalkan',
                'data' => []
            ]);
        }

        if (empty($ketersediaan)) {
            return response()->json([
                'pesan' => 'Belum ada ketersediaan waktu pengguna',
                'data' => []
            ]);
        }

        usort($daftarTugas, function ($a, $b) {
            return $this->hitungSkorUrgensi($b) <=> $this->hitungSkorUrgensi($a);
        });

        usort($ketersediaan, function ($a, $b) {
            $tanggal = strcmp($a['tanggal'], $b['tanggal']);

            if ($tanggal !== 0) {
                return $tanggal;
            }

            return strcmp($a['jam_mulai'], $b['jam_mulai']);
        });

        $jadwal = [];
        $belumTerjadwal = [];

        foreach ($daftarTugas as $tugas) {
            $durasi = $this->tentukanDurasi($tugas);
            $berhasilDijadwalkan = false;

            foreach ($ketersediaan as $index => $slot) {
                if (!$slot['tersedia']) {
                    continue;
                }

                $waktuMulai = strtotime(
                    $slot['tanggal'] . ' ' . $slot['jam_mulai']
                );

                $waktuSelesaiSlot = strtotime(
                    $slot['tanggal'] . ' ' . $slot['jam_selesai']
                );

                $deadline = strtotime(
                    $tugas['deadline'] . ' 23:59:59'
                );

                // Jangan menjadwalkan pada waktu yang sudah lewat.
                $waktuSekarang = (int) (ceil(time() / 60) * 60);

                if ($waktuMulai < $waktuSekarang) {
                    $waktuMulai = $waktuSekarang;
                }

                $waktuSelesai = $waktuMulai + ($durasi * 60);

                if (
                    $waktuMulai > $deadline ||
                    $waktuSelesai > $waktuSelesaiSlot
                ) {
                    continue;
                }

                $jadwal[] = [
                    'tugas_id' => $tugas['id'],
                    'judul' => $tugas['judul'],
                    'jenis_pekerjaan' => $tugas['jenis_pekerjaan'],
                    'tanggal' => $slot['tanggal'],
                    'jam_mulai' => date('H:i', $waktuMulai),
                    'jam_selesai' => date('H:i', $waktuSelesai),
                    'durasi_menit' => $durasi,
                    'skor_urgensi' => $this->hitungSkorUrgensi($tugas)
                ];

                // Geser awal waktu slot agar tugas berikutnya
                // tidak menggunakan waktu yang sama.
                $ketersediaan[$index]['jam_mulai'] = date(
                    'H:i',
                    $waktuSelesai
                );

                if ($waktuSelesai >= $waktuSelesaiSlot) {
                    $ketersediaan[$index]['tersedia'] = false;
                }

                $berhasilDijadwalkan = true;

                break;
            }

            if (!$berhasilDijadwalkan) {
                $belumTerjadwal[] = [
                    'tugas_id' => $tugas['id'],
                    'judul' => $tugas['judul'],
                    'alasan' => 'Belum ditemukan slot yang sesuai.'
                ];
            }
        }

        $request->session()->put('jadwal_uji', $jadwal);

        return response()->json([
            'pesan' => 'Rekomendasi jadwal berhasil dibuat',
            'data' => $jadwal,
            'belum_terjadwal' => $belumTerjadwal
        ]);
    }

    private function tentukanDurasi(array $tugas): int
    {
        // TODO: Durasi Sprint dan Flexible masih asumsi awal.
        // Sesuaikan setelah mekanisme Pomodoro disepakati tim.

        $durasi = $tugas['jenis_pekerjaan'] === 'sprint'
            ? 25
            : 50;

        return min($durasi, (int) $tugas['estimasi_menit']);
    }

    private function hitungSkorUrgensi(array $tugas): int
    {
        $prioritas = (int) $tugas['prioritas'];

        $deadline = strtotime($tugas['deadline']);
        $hariIni = strtotime(date('Y-m-d'));

        $selisihHari = (int) floor(
            ($deadline - $hariIni) / 86400
        );

        $skorPrioritas = $prioritas * 8;

        if ($selisihHari < 0) {
            $skorDeadline = 60;
        } elseif ($selisihHari === 0) {
            $skorDeadline = 55;
        } elseif ($selisihHari <= 1) {
            $skorDeadline = 45;
        } elseif ($selisihHari <= 3) {
            $skorDeadline = 35;
        } elseif ($selisihHari <= 7) {
            $skorDeadline = 20;
        } else {
            $skorDeadline = 10;
        }

        return min($skorPrioritas + $skorDeadline, 100);
    }
}