<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Recruitment\ListPendaftaranRequest;
use App\Http\Requests\Recruitment\UpdatePendaftaranStatusRequest;
use App\Http\Resources\ApplicantResource;
use App\Models\Pendaftaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ApplicantController extends Controller
{
    public function index(ListPendaftaranRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $query = Pendaftaran::query()
            ->with(['firstChoiceDivision', 'secondChoiceDivision', 'acceptedDivision']);

        $this->applyFilters($query, $filters);

        $applicants = $query->orderByDesc('created_at')->orderByDesc('id_pendaftaran')->get();

        $base = Pendaftaran::query();

        $summary = [
            'total' => (clone $base)->count(),
            'mendaftar' => (clone $base)->where('status', 'MENDAFTAR')->count(),
            'seleksi_berkas' => (clone $base)->where('status', 'SELEKSI_BERKAS')->count(),
            'wawancara' => (clone $base)->where('status', 'WAWANCARA')->count(),
            'lolos' => (clone $base)->where('status', 'LOLOS')->count(),
            'ditolak' => (clone $base)->where('status', 'DITOLAK')->count(),
        ];

        return ApplicantResource::collection($applicants)
            ->additional(['summary' => $summary]);
    }

    public function update(UpdatePendaftaranStatusRequest $request, string $id): ApplicantResource|JsonResponse
    {
        $applicant = Pendaftaran::query()->findOrFail($id);
        $attributes = $request->validated();

        if ($attributes['status'] === 'LOLOS' && empty($attributes['id_divisi_diterima'])) {
            return response()->json([
                'message' => 'Pilih divisi yang diterima untuk status LOLOS.',
            ], 422);
        }

        if ($attributes['status'] !== 'LOLOS') {
            $attributes['id_divisi_diterima'] = null;
        }

        $applicant->update($attributes);

        return ApplicantResource::make(
            $applicant->refresh()->load(['firstChoiceDivision', 'secondChoiceDivision', 'acceptedDivision']),
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        $status = $filters['status'] ?? null;
        $idPeriode = $filters['id_periode'] ?? null;
        $keyword = trim((string) ($filters['q'] ?? ''));

        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }

        if ($idPeriode !== null && $idPeriode !== '') {
            $query->where('id_periode', $idPeriode);
        }

        if ($keyword !== '') {
            $query->where(function (Builder $inner) use ($keyword): void {
                $inner->where('nama', 'like', "%{$keyword}%")
                    ->orWhere('nim', 'like', "%{$keyword}%");
            });
        }
    }
}
