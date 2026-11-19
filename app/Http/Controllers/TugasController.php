<?php

namespace App\Http\Controllers;

use App\Services\PenilaianTugasService;
use App\Services\TugasService;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TugasController extends Controller
{
    public function __construct( private TugasService $tugasService, private PenilaianTugasService $penilaianTugasService) 
    {}

    public function index(Request $request): JsonResponse
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return $this->responsTidakTerautentikasi();
        }

        return response()->json(
          [ 'success' => true,
            'message' => 'Daftar tugas berhasil diambil',
            'data' => $this->tugasService->daftarTugas($userId)->map(fn (Task $tugas): array => $this->siapkanResponsTugas($tugas))->values(), ]
            );
    }

    public function store(Request $request): JsonResponse
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return $this->responsTidakTerautentikasi();
        }

        $this->normalisasiInputLama($request);

        $data = $request->validate(
          [ 'title' => ['required', 'string', 'max:255'],
            'course_name' => ['required', 'string', 'max:100'],
            'deadline' => ['required', 'date'],
            'estimated_minutes' => ['required', 'integer', 'min:1'],
            'work_type' => ['required', 'in:Sprint,Flexible,sprint,flexible'],
            'notes' => ['nullable', 'string', 'max:2000'], ]
            );

        $tugas = $this->tugasService->buatTugas($userId, $data);

        return response()->json(
          [ 'success' => true,
            'message' => 'Tugas berhasil ditambahkan',
            'data' => $this->siapkanResponsTugas(
                $this->tugasService->cariTugas($userId, $tugas->id)
            ), ], 201);
    }

    public function show(Request $request, int|string $id): JsonResponse
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return $this->responsTidakTerautentikasi();
        }

        $tugas = $this->tugasService->cariTugas($userId, $id);

        if ($tugas === null) {
            return $this->responsTidakDitemukan();
        }

        return response()->json([
            'success' => true,
            'message' => 'Tugas berhasil ditemukan',
            'data' => $this->siapkanResponsTugas($tugas),
        ]);
    }

    public function update(Request $request, int|string $id): JsonResponse
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return $this->responsTidakTerautentikasi();
        }

        $this->normalisasiInputLama($request);

        if ($request->has('status')) {
            $status = $this->tugasService->normalisasiStatus($request->input('status'));

            if ($status === 'Selesai') {
                return $this->tandaiSelesai($request, $id);
            }

            throw ValidationException::withMessages([ 'status' => 'Status penjadwalan dikelola sistem. Gunakan aksi tandai selesai untuk menyelesaikan tugas.', ]);
        }

        if ($request->has('priority')) {
            throw ValidationException::withMessages([ 'priority' => 'Prioritas dihitung otomatis oleh Backend dan tidak dapat dikirim sebagai input.', ]);
        }

        $data = $request->validate(
          [ 'title' => ['sometimes', 'required', 'string', 'max:255'],
            'course_name' => ['sometimes', 'required', 'string', 'max:100'],
            'deadline' => ['sometimes', 'required', 'date'],
            'estimated_minutes' => ['sometimes', 'required', 'integer', 'min:1'],
            'work_type' => ['sometimes', 'required', 'in:Sprint,Flexible,sprint,flexible'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'], ]
            );

        if ($data === []) {
            throw ValidationException::withMessages([
                'task' => 'Setidaknya satu data tugas harus dikirim untuk diperbarui.',
            ]);
        }

        $tugas = $this->tugasService->perbaruiTugas( $userId, $id, $data );

        if ($tugas === null) {
            return $this->responsTidakDitemukan();
        }

        return response()->json(
          [ 'success' => true,
            'message' => 'Tugas berhasil diperbarui',
            'data' => $this->siapkanResponsTugas( $this->tugasService->cariTugas($userId, $id) ), ]
            );
    }

    public function tandaiSelesai(Request $request, int|string $id): JsonResponse
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return $this->responsTidakTerautentikasi();
        }

        $tugas = $this->tugasService->tandaiSelesai($userId, $id);

        if ($tugas === null) {
            return $this->responsTidakDitemukan();
        }


        return response()->json(
          [ 'success' => true,
            'message' => 'Tugas berhasil ditandai selesai',
            'data' => $this->siapkanResponsTugas($tugas->refresh()), ]
            );
    }

    public function destroy(Request $request, int|string $id): JsonResponse
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return $this->responsTidakTerautentikasi();
        }

        if ($this->tugasService->cariTugas($userId, $id) === null) {
            return $this->responsTidakDitemukan();
        }

        $berhasil = $this->tugasService->hapusTugas($userId, $id);

        if (!$berhasil) {
            return $this->responsTidakDitemukan();
        }


        return response()->json(
          [ 'success' => true,
            'message' => 'Tugas berhasil dihapus',
            'data' => null, ]
            );
    }

    /* Method internal tetap menghasilkan array agar DashboardController,
     * JadwalController, dan SesiPomodoroController memiliki satu sumber data.
     */
    public function ambilDataTugas(Request $request): array
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return [];
        }

        return $this->tugasService->daftarTugas($userId)->map(fn (Task $tugas): array => $this->siapkanDataInternal($tugas, $userId))->all();
    }

    public function ambilTugasById(Request $request, int|string $id): ?array
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return null;
        }

        $tugas = $this->tugasService->cariTugas($userId, $id);

        return $tugas === null ? null : $this->siapkanDataInternal($tugas, $userId);
    }

    public function hitungUlangPenilaian(Request $request): array
    {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return [];
        }

        foreach ($this->tugasService->daftarTugas($userId) as $tugas) {
            if ($tugas->status === 'Selesai') {
                continue;
            }

            $penilaian = $this->penilaianTugasService->nilaiTugas( $tugas, $userId );

            $this->tugasService->perbaruiPenilaian( $userId, $tugas->id, $penilaian, true );
        }

        return $this->ambilDataTugas($request);
    }

    public function kurangiSisaEstimasi( Request $request, int|string $id, int $durasiMenit ): array {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            throw ValidationException::withMessages([ 'task_id' => 'Pengguna yang sedang login tidak ditemukan.', ]);
        }

        $tugas = $this->tugasService->kurangiSisaEstimasi( $userId, $id, $durasiMenit );

        return $this->ambilTugasById($request, $id);
    }

    public function tambahkanKembaliSisaEstimasi( Request $request, int|string $id, int $durasiMenit ): void {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId === null) {
            return;
        }

        $tugas = $this->tugasService->tambahkanKembaliSisaEstimasi( $userId, $id, $durasiMenit );

    }

    public function perbaruiStatusPenjadwalan( Request $request, int|string $id, string $status ): void {
        $userId = $this->idPenggunaSaatIni($request);

        if ($userId !== null) {
            $this->tugasService->perbaruiStatusPenjadwalan( $userId, $id, $status );
        }
    }
    private function normalisasiInputLama(Request $request): void
    {
        $padanan = 
          [ 'title' => 'judul',
            'course_name' => 'mata_kuliah',
            'estimated_minutes' => 'estimasi_menit',
            'work_type' => 'jenis_pekerjaan',
            'notes' => 'catatan', ];

        foreach ($padanan as $namaModel => $namaLama) {
            if (!$request->has($namaModel) && $request->has($namaLama)) {
                $request->merge([ $namaModel => $request->input($namaLama), ]);
            }
        }
    }

    private function siapkanResponsTugas(?Task $tugas): ?array
    {
        if ($tugas === null) {
            return null;
        }

        $data = $this->siapkanDataInternal( $tugas, (int) $tugas->user_id );

        return [
            'id' => $tugas->id,
            'title' => $tugas->title,
            'course_name' => $tugas->course_name,
            'deadline' => $data['deadline'],
            'estimated_minutes' => (int) $tugas->estimated_minutes,
            'remaining_minutes' => (int) $tugas->remaining_minutes,
            'work_type' => $tugas->work_type,
            'priority' => $tugas->priority,
            'notes' => $tugas->notes,
            'status' => $tugas->status,
            'load_ratio_percent' => $data['rasio_beban_persen'],
            'created_at' => $tugas->created_at?->toDateTimeString(),
            'updated_at' => $tugas->updated_at?->toDateTimeString(),
        ];
    }

    private function siapkanDataInternal(Task $tugas, int $userId): array
    {
        $penilaian = $this->penilaianTugasService->nilaiTugas( $tugas, $userId );

        $deadline = $tugas->deadline?->toDateTimeString();

        return [
            'id' => $tugas->id,
            'judul' => $tugas->title,
            'mata_kuliah' => $tugas->course_name,
            'deadline' => $deadline,
            'estimasi_menit' => (int) $tugas->estimated_minutes,
            'sisa_estimasi_menit' => (int) $tugas->remaining_minutes,
            'jenis_pekerjaan' => strtolower((string) $tugas->work_type),
            'prioritas' => strtolower((string) $tugas->priority),
            'status' => $this->normalisasiStatusInternal((string) $tugas->status),
            'status_api' => $tugas->status,
            'catatan' => $tugas->notes,
            'rasio_beban_persen' => $penilaian['rasio_beban'],
            'skor_urgensi' => $penilaian['urgency_score'],
            'menit_tersedia_sampai_deadline' => $penilaian['total_menit_luang'],
            'dibuat_pada' => $tugas->created_at?->toDateTimeString(),
            'diperbarui_pada' => $tugas->updated_at?->toDateTimeString(),
        ];
    }

    private function normalisasiStatusInternal(string $status): string
    {
        return match ($status) {
            'Belum Terjadwal' => 'belum_terjadwalkan',
            'Terjadwal' => 'terjadwal',
            'Berisiko' => 'berisiko_deadline',
            'Selesai' => 'selesai',
            default => strtolower(str_replace(' ', '_', $status)),
        };
    }}