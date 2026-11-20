<?php

namespace App\Http\Controllers;

use App\Services\PenjadwalanService;
use App\Models\ScheduleBlock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JadwalController extends Controller
{
    public function __construct( private PenjadwalanService $penjadwalanService ) 
    {}

    public function index(Request $request): JsonResponse
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return $this->responsTidakTerautentikasi();
        }

        $jadwal = $this->penjadwalanService->daftarJadwal($userId);

        return response()->json(
        [
            'success' => true,
            'message' => 'Jadwal berhasil diambil',
            'data' => $jadwal,
        ]);
    }

    public function rekomendasi(Request $request): JsonResponse
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return $this->responsTidakTerautentikasi();
        }

        $hasil = $this->penjadwalanService->susunUlang($userId);

        return response()->json(
        [
            'success' => true,
            'message' => $hasil['message'],
            'blocks_created' => $hasil['blocks_created'],
            'tasks' => $hasil['tasks'],
            'data' => $hasil['data'],
        ]);
    }

    public function ambilDataJadwal(Request $request): array
    {
        $userId = $this->idPenggunaSaatIni($request);

        return $userId === null ? [] : $this->penjadwalanService->daftarJadwal($userId);
    }

    public function ambilBlokUntukTugas( Request $request, int|string $idTugas, int|string|null $idJadwal = null, bool $harusSedangBerjalan = false ): ?array {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return null;
        }

        $blok = $this->penjadwalanService->ambilBlokUntukTugas( $userId, $idTugas, $idJadwal, $harusSedangBerjalan );

        return $blok === null ? null : 
        [
            'id' => $blok->id,
            'tugas_id' => $blok->task_id,
            'tanggal' => $blok->start_time?->format('Y-m-d'),
            'jam_mulai' => $blok->start_time?->format('H:i'),
            'jam_selesai' => $blok->end_time?->format('H:i'),
            'status' => $blok->block_status,
        ];
    }

    public function perbaruiBlokSetelahSesiFokus( Request $request, int|string $idJadwal, string $jenisPekerjaan, int $sisaEstimasi ): void {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return;
        }

        $blok = ScheduleBlock::query()->where('user_id', $userId)->whereKey($idJadwal)->first();

        if ($blok === null) {
            return;
        }

        if (strtolower($jenisPekerjaan) === 'flexible' || $sisaEstimasi <= 0) {
            $blok->block_status = 'Selesai';
            $blok->save();
        }
    }}