<?php

namespace App\Http\Controllers;

use App\Http\Controllers\FilterTugasController as FilterTugasData;
use App\Http\Controllers\JadwalController as JadwalData;
use App\Http\Controllers\SesiPomodoroController as SesiPomodoroData;
use App\Http\Controllers\TugasController as TugasData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private JadwalData $jadwalController,
        private SesiPomodoroData $sesiPomodoroController,
        private FilterTugasData $filterTugasController,
        private TugasData $tugasController
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        // Membaca jadwal terlebih dahulu karena proses ini juga memeriksa
        // perubahan tugas/ketersediaan dan menghitung ulang blok masa depan.
        $daftarJadwal = $this->jadwalController->ambilDataJadwal($request);
        $semuaTugas = $this->tugasController->ambilDataTugas($request);
        $daftarSesi = $this->sesiPomodoroController->ambilDataSesiPomodoro($request);
        $tugasSesuaiFilter = $this->filterTugasController->filterkanDaftarTugas(
            $request,
            $semuaTugas
        );

        $tugasAktif = $this->pisahkanTugasAktif($semuaTugas);
        $tugasSelesai = $this->pisahkanTugasSelesai($semuaTugas);
        $tugasBerisiko = $this->ambilTugasBerisiko($tugasAktif);
        $jadwalMendatang = $this->ambilJadwalMendatang($daftarJadwal);
        $ringkasanFokus = $this->hitungRingkasanFokus($daftarSesi);

        return response()->json([
            'pesan' => 'Ringkasan dashboard berhasil ditampilkan',
            'data' => [
                'ringkasan_tugas' => [
                    'total' => count($semuaTugas),
                    'aktif' => count($tugasAktif),
                    'selesai' => count($tugasSelesai),
                    'berisiko' => count($tugasBerisiko),
                ],
                'jadwal_terdekat' => $jadwalMendatang[0] ?? null,
                'jadwal_mendatang' => array_slice($jadwalMendatang, 0, 5),
                'tugas_berisiko_terlambat' => [
                    'jumlah' => count($tugasBerisiko),
                    'data' => array_slice($tugasBerisiko, 0, 5),
                ],
                'aktivitas_fokus' => $ringkasanFokus,
                'tugas_ditampilkan' => [
                    'jumlah' => count($tugasSesuaiFilter),
                    'data' => array_slice($tugasSesuaiFilter, 0, 5),
                ],
            ],
        ]);
    }

    private function pisahkanTugasAktif(array $daftarTugas): array
    {
        return array_values(array_filter(
            $daftarTugas,
            fn (array $tugas): bool => ($tugas['status'] ?? null) !== 'selesai'
        ));
    }

    private function pisahkanTugasSelesai(array $daftarTugas): array
    {
        return array_values(array_filter(
            $daftarTugas,
            fn (array $tugas): bool => ($tugas['status'] ?? null) === 'selesai'
        ));
    }

    private function ambilTugasBerisiko(array $tugasAktif): array
    {
        $sekarang = time();

        $hasil = array_filter($tugasAktif, function (array $tugas) use ($sekarang): bool {
            if (($tugas['status'] ?? null) === 'berisiko_deadline') {
                return true;
            }

            if (empty($tugas['deadline'])) {
                return false;
            }

            $deadline = $this->waktuDeadline($tugas['deadline']);
            return $deadline !== null && $deadline < $sekarang;
        });

        usort($hasil, fn (array $a, array $b): int =>
            ($this->waktuDeadline($a['deadline'] ?? null) ?? PHP_INT_MAX) <=>
            ($this->waktuDeadline($b['deadline'] ?? null) ?? PHP_INT_MAX)
        );

        return array_values($hasil);
    }

    private function ambilJadwalMendatang(array $daftarJadwal): array
    {
        $sekarang = time();
        $hasil = array_filter($daftarJadwal, function (array $jadwal) use ($sekarang): bool {
            if (!in_array($jadwal['status'] ?? null, ['terjadwal', 'berjalan'], true)) {
                return false;
            }

            $selesai = strtotime(
                ($jadwal['tanggal'] ?? '') . ' ' . ($jadwal['jam_selesai'] ?? '')
            );

            return $selesai !== false && $selesai >= $sekarang;
        });

        usort($hasil, function (array $a, array $b): int {
            $waktuA = strtotime(($a['tanggal'] ?? '') . ' ' . ($a['jam_mulai'] ?? ''));
            $waktuB = strtotime(($b['tanggal'] ?? '') . ' ' . ($b['jam_mulai'] ?? ''));
            return ($waktuA ?: PHP_INT_MAX) <=> ($waktuB ?: PHP_INT_MAX);
        });

        return array_values($hasil);
    }

    private function hitungRingkasanFokus(array $daftarSesi): array
    {
        $totalMenit = 0;
        $jumlahSelesai = 0;
        $menitHariIni = 0;
        $jumlahHariIni = 0;
        $tanggalHariIni = date('Y-m-d');

        foreach ($daftarSesi as $sesi) {
            if (($sesi['status'] ?? null) !== 'selesai') {
                continue;
            }

            $durasi = (int) ($sesi['durasi_aktual_menit'] ?? $sesi['durasi_menit'] ?? 0);
            if ($durasi <= 0) {
                continue;
            }

            $totalMenit += $durasi;
            $jumlahSelesai++;

            $waktuSelesai = $sesi['selesai_pada'] ?? null;
            if (is_string($waktuSelesai) && str_starts_with($waktuSelesai, $tanggalHariIni)) {
                $menitHariIni += $durasi;
                $jumlahHariIni++;
            }
        }

        return [
            'jumlah_sesi_selesai' => $jumlahSelesai,
            'total_durasi_menit' => $totalMenit,
            'jumlah_sesi_hari_ini' => $jumlahHariIni,
            'durasi_hari_ini_menit' => $menitHariIni,
        ];
    }

    private function waktuDeadline(mixed $deadline): ?int
    {
        if (!is_string($deadline) || trim($deadline) === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline)) {
            $deadline .= ' 23:59:59';
        }

        $timestamp = strtotime($deadline);
        return $timestamp === false ? null : $timestamp;
    }
}
