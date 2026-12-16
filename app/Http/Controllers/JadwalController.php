<?php

namespace App\Http\Controllers;

use App\Services\PenjadwalanService;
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

    public function destroy(Request $request, int|string $id): JsonResponse
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return $this->responsTidakTerautentikasi();
        }

        if (!$this->penjadwalanService->hapusBlokTerlewat($userId, $id)) {
            return $this->responsTidakDitemukan('Blok jadwal terlewat tidak ditemukan.');
        }

        return response()->json([
            'success' => true,
            'message' => 'Blok jadwal terlewat berhasil dihapus.',
            'data' => null,
        ]);
    }
}