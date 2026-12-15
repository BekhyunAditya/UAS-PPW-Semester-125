<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Recruitment\ListPendaftaranRequest;
use App\Http\Requests\Recruitment\UpdatePendaftaranStatusRequest;
use App\Http\Resources\ApplicantResource;
use App\Http\Resources\UserResource;
use App\Models\Pendaftaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    public function show(string $id): ApplicantResource
    {
        $applicant = Pendaftaran::query()
            ->with(['firstChoiceDivision', 'secondChoiceDivision', 'acceptedDivision'])
            ->findOrFail($id);

        return ApplicantResource::make($applicant);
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

    public function downloadBerkas(string $id, string $type): StreamedResponse|JsonResponse
    {
        $applicant = Pendaftaran::query()->findOrFail($id);
        $path = $type === 'cv' ? $applicant->berkas_cv : $applicant->berkas_krs;

        if ($path === null || $path === '' || ! Storage::disk('local')->exists($path)) {
            return response()->json(['message' => 'Berkas tidak ditemukan.'], 404);
        }

        return Storage::disk('local')->download($path);
    }

    public function storeAccount(string $id): JsonResponse
    {
        $applicant = Pendaftaran::query()->findOrFail($id);

        if ($applicant->status !== 'LOLOS') {
            return response()->json([
                'message' => 'Akun staf hanya dapat dibuat untuk pendaftar berstatus LOLOS.',
            ], 422);
        }

        if ($applicant->id_user !== null) {
            return response()->json([
                'message' => 'Pendaftar ini sudah memiliki akun staf.',
            ], 409);
        }

        $existingUser = User::query()
            ->where('nim', $applicant->nim)
            ->orWhere('email', $applicant->email)
            ->first();

        if ($existingUser !== null) {
            return response()->json([
                'message' => 'Akun dengan NIM atau email tersebut sudah ada.',
            ], 409);
        }

        $user = DB::transaction(function () use ($applicant): User {
            $user = User::query()->create([
                'name' => $applicant->nama,
                'email' => $applicant->email,
                'password' => (string) config('bemp.staff_temp_password', 'bemp-staf-2026'),
                'nim' => $applicant->nim,
                'no_whatsapp' => $applicant->no_whatsapp,
                'angkatan' => $applicant->angkatan,
                'id_divisi' => $applicant->id_divisi_diterima,
                'role' => 'STAFF',
                'status' => 'AKTIF',
                'must_change_password' => true,
            ]);

            $applicant->update(['id_user' => $user->id]);

            return $user->refresh();
        });

        return UserResource::make($user)
            ->additional(['message' => 'Akun staf berhasil dibuat.'])
            ->response()
            ->setStatusCode(201);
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

        $idDivisi = $filters['id_divisi'] ?? null;

        if ($idDivisi !== null && $idDivisi !== '') {
            $query->where(function (Builder $inner) use ($idDivisi): void {
                $inner->where('id_divisi_1', $idDivisi)
                    ->orWhere('id_divisi_2', $idDivisi)
                    ->orWhere('id_divisi_diterima', $idDivisi);
            });
        }

        if ($keyword !== '') {
            $query->where(function (Builder $inner) use ($keyword): void {
                $inner->where('nama', 'like', "%{$keyword}%")
                    ->orWhere('nim', 'like', "%{$keyword}%");
            });
        }
    }
}
