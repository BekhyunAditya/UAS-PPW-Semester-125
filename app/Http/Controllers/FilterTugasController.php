<?php

namespace App\Http\Controllers;

use App\Http\Requests\FilterTugasRequest;
use App\Services\FilterTugasService;
use Illuminate\Http\JsonResponse;

class FilterTugasController extends Controller
{
    public function __construct( private FilterTugasService $filterTugasService ) 
    {}

    public function index(FilterTugasRequest $request): JsonResponse
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return $this->responsTidakTerautentikasi();
        }

        $filter = $request->validated();
        $daftarTugas = $this->filterTugasService->daftarTugasTerfilter( $userId, $filter );

        $data = $daftarTugas->map(function ($tugas): array {
            return [
                'id' => $tugas->id,
                'title' => $tugas->title,
                'course_name' => $tugas->course_name,
                'deadline' => $tugas->deadline?->toDateTimeString(),
                'estimated_minutes' => (int) $tugas->estimated_minutes,
                'remaining_minutes' => (int) $tugas->remaining_minutes,
                'work_type' => $tugas->work_type,
                'priority' => $tugas->priority,
                'notes' => $tugas->notes,
                'status' => $tugas->status,
            ];
        })->values();

        return response()->json(
        [
            'success' => true,
            'message' => 'Daftar tugas berhasil difilter',
            'filter' => $filter,
            'jumlah_hasil' => $data->count(),
            'data' => $data,
        ], 200);
    }
}