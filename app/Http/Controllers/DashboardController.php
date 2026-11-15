<?php
/**
 * Controller untuk menyediakan ringkasan informasi dashboard pengguna.
 *
 * Menampilkan:
 * - Jumlah tugas aktif dan selesai.
 * - Jadwal terdekat yang belum berlangsung.
 * - Tugas yang deadline-nya sudah lewat atau tinggal tiga hari lagi.
 * - Ringkasan aktivitas fokus berdasarkan sesi Pomodoro yang tersimpan.
 *
 * Data masih dibaca dari Session sementara, mengikuti controller KuyFokus
 * yang saat ini belum diintegrasikan dengan Model dan Database.
 */
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    /**
     * Menampilkan ringkasan dashboard pengguna.
     */
    public function index(Request $request): JsonResponse
    {
        // Ambil data sementara dari Session.
        $daftarTugas = $request->session()->get('tugas_uji', []);
        $daftarJadwal = $request->session()->get('jadwal_uji', []);

        // Samakan key ini dengan sessionKey() di SesiPomodoroController.
        $daftarSesiPomodoro = $request->session()->get(
            'sesi_pomodoro_uji',
            []
        );

        // Pastikan data yang dibaca berbentuk array.
        $daftarTugas = is_array($daftarTugas) ? $daftarTugas : [];
        $daftarJadwal = is_array($daftarJadwal) ? $daftarJadwal : [];
        $daftarSesiPomodoro = is_array($daftarSesiPomodoro)
            ? $daftarSesiPomodoro
            : [];

        // Pisahkan tugas aktif dan tugas yang sudah selesai.
        $tugasAktif = array_filter($daftarTugas, function ($tugas) {
            return is_array($tugas)
                && ($tugas['status'] ?? null) !== 'selesai';
        });

        $tugasSelesai = array_filter($daftarTugas, function ($tugas) {
            return is_array($tugas)
                && ($tugas['status'] ?? null) === 'selesai';
        });

        // Tugas berisiko adalah tugas yang deadline-nya sudah lewat
        // atau jatuh tempo dalam tiga hari ke depan.
        // Batas tiga hari mengikuti rentang urgensi pada TugasController.
        $hariIni = strtotime(date('Y-m-d'));
        $batasRisiko = strtotime('+3 days', $hariIni);

        $tugasBerisiko = array_filter(
            $tugasAktif,
            function ($tugas) use ($batasRisiko) {
                if (empty($tugas['deadline'])) {
                    return false;
                }

                $deadline = strtotime($tugas['deadline']);

                return $deadline !== false && $deadline <= $batasRisiko;
            }
        );

        // Ambil jadwal yang waktu mulainya belum lewat.
        $jadwalMendatang = array_filter(
            $daftarJadwal,
            function ($jadwal) {
                if (
                    !is_array($jadwal) ||
                    empty($jadwal['tanggal']) ||
                    empty($jadwal['jam_mulai'])
                ) {
                    return false;
                }

                $waktuMulai = strtotime(
                    $jadwal['tanggal'] . ' ' . $jadwal['jam_mulai']
                );

                return $waktuMulai !== false && $waktuMulai >= time();
            }
        );

        // Urutkan jadwal dari waktu mulai paling dekat.
        usort($jadwalMendatang, function ($a, $b) {
            $waktuA = strtotime($a['tanggal'] . ' ' . $a['jam_mulai']);
            $waktuB = strtotime($b['tanggal'] . ' ' . $b['jam_mulai']);

            return $waktuA <=> $waktuB;
        });

        $jadwalTerdekat = $jadwalMendatang[0] ?? null;

        // Hitung aktivitas fokus berdasarkan sesi Pomodoro yang tercatat.
        // Mendukung nama field durasi_menit atau durasi.
        $totalDurasiFokus = 0;

        foreach ($daftarSesiPomodoro as $sesi) {
            if (!is_array($sesi)) {
                continue;
            }

            $durasi = $sesi['durasi_menit'] ?? $sesi['durasi'] ?? 0;

            if (is_numeric($durasi)) {
                $totalDurasiFokus += (int) $durasi;
            }
        }

        return response()->json([
            'pesan' => 'Ringkasan dashboard berhasil ditampilkan',
            'data' => [
                'ringkasan_tugas' => [
                    'total' => count($daftarTugas),
                    'aktif' => count($tugasAktif),
                    'selesai' => count($tugasSelesai)
                ],
                'jadwal_terdekat' => $jadwalTerdekat,
                'tugas_berisiko_terlambat' => [
                    'jumlah' => count($tugasBerisiko),
                    'data' => array_values($tugasBerisiko)
                ],
                'aktivitas_fokus' => [
                    'jumlah_sesi_tercatat' => count($daftarSesiPomodoro),
                    'total_durasi_menit' => $totalDurasiFokus
                ]
            ]
        ]);
    }
}
