<?php

namespace App\Http\Controllers;

use App\Services\FilterTugasService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class FilterTugasController extends Controller
{
    public function __construct( private TugasController $tugasController, private FilterTugasService $filterTugasService ) 
    {}

    public function index(Request $request): JsonResponse
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return $this->responsTidakTerautentikasi();
        }

        $filter = $this->ambilParameterFilter($request);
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

        return response()->json([
            'success' => true,
            'message' => 'Daftar tugas berhasil difilter',
            'filter' => $filter,
            'jumlah_hasil' => $data->count(),
            'data' => $data,
        ], 200);
    }

    public function filterkanDaftarTugas( Request $request, array $daftarTugas ): array {
        $filter = $this->ambilParameterFilter($request);

        return $this->filterTugasService->filterArray( $daftarTugas, $filter );
    }

    private function ambilParameterFilter(Request $request): array
    {
        $filter = $request->validate([
            'status' => ['sometimes', 'nullable', 'string', 'max:40'],
            'course_name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'mata_kuliah' => ['sometimes', 'nullable', 'string', 'max:100'],
            'kategori' => ['sometimes', 'nullable', 'string', 'max:100'],
            'work_type' => ['sometimes', 'nullable', 'string', 'max:20'],
            'jenis_pekerjaan' => ['sometimes', 'nullable', 'string', 'max:20'],
            'priority' => ['sometimes', 'nullable', 'string', 'max:20'],
            'prioritas' => ['sometimes', 'nullable', 'string', 'max:20'],
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'q' => ['sometimes', 'nullable', 'string', 'max:100'],
            'deadline_from' => ['sometimes', 'nullable', 'date'],
            'deadline_to' => ['sometimes', 'nullable', 'date'],
            'sort_by' => [
                'sometimes',
                'nullable',
                'in:deadline,title,course_name,estimated_minutes,remaining_minutes,created_at,priority,prioritas',
            ],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
        ]);

        $status = $this->nilaiFilter($filter, ['status']);
        $jenis = $this->nilaiFilter($filter, ['work_type', 'jenis_pekerjaan']);
        $prioritas = $this->nilaiFilter($filter, ['priority', 'prioritas']);

        if ($status !== null) {
            $this->filterTugasService->normalisasiStatus($status);
        }

        if ($jenis !== null) {
            $this->filterTugasService->normalisasiJenisPekerjaan($jenis);
        }

        if ($prioritas !== null) {
            $this->filterTugasService->normalisasiPrioritas($prioritas);
        }

        $deadlineMulai = $filter['deadline_from'] ?? null;
        $deadlineAkhir = $filter['deadline_to'] ?? null;

        if ( $deadlineMulai !== null && $deadlineAkhir !== null && strtotime($deadlineMulai) > strtotime($deadlineAkhir) ) {
            throw ValidationException::withMessages([ 'deadline_to' => 'Tanggal akhir filter tidak boleh lebih awal dari tanggal mulai.', ]);
        }

        return $filter;
    }

    private function nilaiFilter(array $filter, array $namaKolom): ?string
    {
        foreach ($namaKolom as $nama) {
            if (!array_key_exists($nama, $filter) || !is_scalar($filter[$nama])) {
                continue;
            }

            $nilai = trim((string) $filter[$nama]);

            if ($nilai !== '') {
                return $nilai;
            }
        }

        return null;
    }
}