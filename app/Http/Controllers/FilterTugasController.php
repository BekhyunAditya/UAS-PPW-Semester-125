<?php

namespace App\Http\Controllers;

use App\Http\Controllers\TugasController as TugasData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FilterTugasController extends Controller
{
    public function __construct(
        private TugasData $tugasController
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $daftarTugas = $this->tugasController->ambilDataTugas($request);
        $hasil = $this->filterkanDaftarTugas($request, $daftarTugas);

        return response()->json([
            'pesan' => 'Daftar tugas berhasil difilter',
            'filter' => $this->ambilParameterFilter($request),
            'jumlah_hasil' => count($hasil),
            'data' => $hasil,
        ]);
    }

    /*
     * Method ini juga dipakai DashboardController agar sumber data tugas tetap satu.
     */
    public function filterkanDaftarTugas(Request $request, array $daftarTugas): array
    {
        $filter = $this->ambilParameterFilter($request);

        $hasil = array_filter($daftarTugas, function (array $tugas) use ($filter): bool {
            if (!$this->sesuaiFilterTepat($filter['status'], $tugas['status'] ?? null)) {
                return false;
            }

            $kategoriTugas = $tugas['mata_kuliah'] ?? $tugas['kategori'] ?? null;
            if (!$this->sesuaiFilterSebagian($filter['kategori'], $kategoriTugas)) {
                return false;
            }

            if (!$this->sesuaiFilterTepat(
                $filter['jenis_pekerjaan'],
                $tugas['jenis_pekerjaan'] ?? null
            )) {
                return false;
            }

            if (!$this->sesuaiFilterTepat($filter['prioritas'], $tugas['prioritas'] ?? null)) {
                return false;
            }

            return true;
        });

        return array_values($hasil);
    }

    private function ambilParameterFilter(Request $request): array
    {
        $filter = $request->validate([
            'status' => [
                'sometimes',
                'nullable',
                'in:belum_terjadwalkan,terjadwal,berisiko_deadline,selesai',
            ],
            'kategori' => ['sometimes', 'nullable', 'string', 'max:100'],
            'mata_kuliah' => ['sometimes', 'nullable', 'string', 'max:100'],
            'jenis_pekerjaan' => ['sometimes', 'nullable', 'in:sprint,Sprint,flexible,Flexible'],
            'prioritas' => ['sometimes', 'nullable', 'in:tinggi,sedang,rendah'],
        ]);

        return [
            'status' => $this->normalisasiFilter($filter['status'] ?? null),
            'kategori' => $this->normalisasiFilter(
                $filter['kategori'] ?? $filter['mata_kuliah'] ?? null
            ),
            'jenis_pekerjaan' => $this->normalisasiFilter(
                $filter['jenis_pekerjaan'] ?? null
            ),
            'prioritas' => $this->normalisasiFilter($filter['prioritas'] ?? null),
        ];
    }

    private function normalisasiFilter(mixed $nilai): ?string
    {
        if (!is_scalar($nilai)) {
            return null;
        }

        $nilai = trim((string) $nilai);
        return $nilai === '' ? null : $nilai;
    }

    private function sesuaiFilterTepat(?string $filter, mixed $nilai): bool
    {
        if ($filter === null) {
            return true;
        }
        if (!is_scalar($nilai)) {
            return false;
        }

        return strcasecmp($filter, trim((string) $nilai)) === 0;
    }

    private function sesuaiFilterSebagian(?string $filter, mixed $nilai): bool
    {
        if ($filter === null) {
            return true;
        }
        if (!is_scalar($nilai)) {
            return false;
        }

        return str_contains(
            mb_strtolower(trim((string) $nilai)),
            mb_strtolower($filter)
        );
    }
}
