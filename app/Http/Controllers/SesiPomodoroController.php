<?php

namespace App\Http\Controllers;

use App\Http\Services\SesiPomodoroService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SesiPomodoroController extends Controller
{
    public function __construct(private SesiPomodoroService $sesiPomodoroService) {}

    public function index(Request $request): JsonResponse
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return $this->responsTidakTerautentikasi();
        }

        return response()->json(
        [
            'success' => true,
            'message' => 'Riwayat sesi fokus berhasil diambil',
            'data' => $this->sesiPomodoroService->daftarSesi($userId),
            'active_session' => $this->sesiPomodoroService->dataSesiBerjalan($userId),
        ]);
    }

    public function rekomendasi(Request $request): JsonResponse
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return $this->responsTidakTerautentikasi();
        }

        $data = $request->validate(
        [
            'task_ids' => ['sometimes', 'array', 'min:1'],
            'task_ids.*' => ['required', 'integer', 'distinct'],
        ]);

        return response()->json(
        [
            'success' => true,
            'message' => 'Rekomendasi Pomodoro berhasil diambil',
            'data' => $this->sesiPomodoroService->rekomendasiMetode( $userId, $data['task_ids'] ?? []
            ),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return $this->responsTidakTerautentikasi();
        }

        $request->merge(
        [
            'task_id' => $request->input('task_id', $request->input('tugas_id')),
            'schedule_block_id' => $request->input( 'schedule_block_id', $request->input('jadwal_id') ),
        ]);

        $data = $request->validate(
        [
            'task_id' => ['required', 'integer', 'exists:tasks,id'],
            'schedule_block_id' => ['required', 'integer', 'exists:schedule_blocks,id'],
            'method' => ['required', 'string', Rule::in($this->sesiPomodoroService->daftarMetodePomodoro())],
        ]);

        $sesi = $this->sesiPomodoroService->mulaiSesi( $userId, $data['task_id'], $data['schedule_block_id'], $data['method'] );

        return response()->json(
        [
            'success' => true,
            'message' => 'Sesi fokus berhasil dimulai',
            'data' => $this->sesiPomodoroService->dataSesi($sesi),
        ], 201);
    }

    public function selesaikan(Request $request, int|string $id): JsonResponse
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return $this->responsTidakTerautentikasi();
        }

        $hasil = $this->sesiPomodoroService->selesaikanSesi($userId, $id);

        return response()->json(
        [
            'success' => true,
            'message' => 'Sesi fokus berhasil diselesaikan',
            'data' => $hasil,
        ]);
    }

    public function batalkan(Request $request, int|string $id): JsonResponse
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return $this->responsTidakTerautentikasi();
        }

        $sesi = $this->sesiPomodoroService->batalkanSesi($userId, $id);

        return response()->json(
        [
            'success' => true,
            'message' => 'Sesi fokus berhasil dibatalkan',
            'data' => $this->sesiPomodoroService->dataSesi($sesi),
        ]);
    }

    public function destroy(Request $request, int|string $id): JsonResponse
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return $this->responsTidakTerautentikasi();
        }

        if (!$this->sesiPomodoroService->hapusSesi($userId, $id)) {
            return $this->responsTidakDitemukan('Sesi fokus tidak ditemukan.');
        }

        return response()->json(
        [
            'success' => true,
            'message' => 'Riwayat sesi fokus berhasil dihapus',
            'data' => null,
        ]);
    }

    public function ambilDataSesiPomodoro(Request $request): array
    {
        $userId = $this->idPenggunaSaatIni($request);

        return $userId === null ? [] : $this->sesiPomodoroService->daftarSesi($userId);
    }
}