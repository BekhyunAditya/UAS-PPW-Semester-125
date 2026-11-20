<?php

namespace App\Http\Controllers;

use App\Services\KetersediaanService;
use App\Services\PenjadwalanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KetersediaanController extends Controller
{
    public function __construct( private KetersediaanService $ketersediaanService, private PenjadwalanService $penjadwalanService ) 
    {}

    public function index(Request $request): JsonResponse
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return $this->responsTidakTerautentikasi();
        }

        return response()->json(
        [
            'success' => true,
            'message' => 'Data ketersediaan berhasil diambil',
            'data' => [ 'weekly' => $this->ketersediaanService->daftarMingguan($userId), 'exceptions' => $this->ketersediaanService->daftarPengecualian($userId), ],
        ]);
    }

    public function storeMingguan(Request $request): JsonResponse
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return $this->responsTidakTerautentikasi();
        }

        $data = $request->validate(
        [
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        $pola = $this->ketersediaanService->simpanMingguan($userId, $data);
        $jadwal = $this->penjadwalanService->susunUlang($userId);

        return response()->json(
        [
            'success' => true,
            'message' => 'Pola waktu luang mingguan berhasil disimpan',
            'data' => $pola,
            'schedule' => $jadwal,
        ], 201);
    }

    public function updateMingguan(Request $request, int|string $id): JsonResponse
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return $this->responsTidakTerautentikasi();
        }

        $data = $request->validate(
        [
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        $pola = $this->ketersediaanService->simpanMingguan($userId, $data, $id);
        $jadwal = $this->penjadwalanService->susunUlang($userId);

        return response()->json(
        [
            'success' => true,
            'message' => 'Pola waktu luang mingguan berhasil diperbarui',
            'data' => $pola,
            'schedule' => $jadwal,
        ]);
    }

    public function destroyMingguan(Request $request, int|string $id): JsonResponse
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return $this->responsTidakTerautentikasi();
        }

        if (!$this->ketersediaanService->hapusMingguan($userId, $id)) {
            return $this->responsTidakDitemukan('Pola waktu luang mingguan tidak ditemukan.');
        }

        $jadwal = $this->penjadwalanService->susunUlang($userId);

        return response()->json(
        [
            'success' => true,
            'message' => 'Pola waktu luang mingguan berhasil dihapus',
            'schedule' => $jadwal,
        ]);
    }

    public function storePengecualian(Request $request): JsonResponse
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return $this->responsTidakTerautentikasi();
        }

        $data = $request->validate(
        [
            'exception_date' => ['required', 'date'],
            'is_available' => ['required', 'boolean'],
            'start_time' => ['required_if:is_available,1', 'nullable', 'date_format:H:i'],
            'end_time' => ['required_if:is_available,1', 'nullable', 'date_format:H:i', 'after:start_time'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $pengecualian = $this->ketersediaanService->simpanPengecualian($userId, $data);
        $jadwal = $this->penjadwalanService->susunUlang($userId);

        return response()->json(
        [
            'success' => true,
            'message' => 'Pengecualian ketersediaan berhasil disimpan',
            'data' => $pengecualian,
            'schedule' => $jadwal,
        ], 201);
    }

    public function updatePengecualian(Request $request, int|string $id): JsonResponse
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return $this->responsTidakTerautentikasi();
        }

        $data = $request->validate(
        [
            'exception_date' => ['required', 'date'],
            'is_available' => ['required', 'boolean'],
            'start_time' => ['required_if:is_available,1', 'nullable', 'date_format:H:i'],
            'end_time' => ['required_if:is_available,1', 'nullable', 'date_format:H:i', 'after:start_time'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $pengecualian = $this->ketersediaanService->simpanPengecualian( $userId, $data, $id );

        $jadwal = $this->penjadwalanService->susunUlang($userId);

        return response()->json(
        [
            'success' => true,
            'message' => 'Pengecualian ketersediaan berhasil diperbarui',
            'data' => $pengecualian,
            'schedule' => $jadwal,
        ]);
    }

    public function destroyPengecualian(Request $request, int|string $id): JsonResponse
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return $this->responsTidakTerautentikasi();
        }

        if (!$this->ketersediaanService->hapusPengecualian($userId, $id)) {
            return $this->responsTidakDitemukan('Pengecualian ketersediaan tidak ditemukan.');
        }

        $jadwal = $this->penjadwalanService->susunUlang($userId);

        return response()->json(
        [
            'success' => true,
            'message' => 'Pengecualian ketersediaan berhasil dihapus',
            'schedule' => $jadwal,
        ]);
    }}