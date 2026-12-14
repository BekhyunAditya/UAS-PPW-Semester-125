<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProgramKerja\StoreProgramKerjaRequest;
use App\Http\Requests\ProgramKerja\UpdateProgramKerjaRequest;
use App\Http\Resources\ProgramKerjaResource;
use App\Models\ProgramKerja;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ProgramKerjaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $program = $this->programTerlihat($request, $request->query('semua') === '1')
            ->orderByDesc('tanggal_pelaksanaan')
            ->orderByDesc('id_program_kerja')
            ->get();

        return $this->successResponse(ProgramKerjaResource::collection($program)->resolve($request));
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $program = $this->programTerlihat($request)->findOrFail($id);

        return $this->successResponse(ProgramKerjaResource::make($program)->resolve($request));
    }

    public function gambar(Request $request, string $id): StreamedResponse
    {
        $path = $this->programTerlihat($request)->findOrFail($id)->gambar;
        $disk = Storage::disk('local');
        abort_unless(ProgramKerja::gambarUnggahan($path) && $disk->exists($path), 404);

        return $disk->response($path, headers: ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function store(StoreProgramKerjaRequest $request): JsonResponse
    {
        $program = new ProgramKerja(['dibuat_oleh' => $request->user()->getAuthIdentifier()]);
        $program = $this->simpan($program, $request->validated());

        return $this->successResponse(
            ProgramKerjaResource::make($program)->resolve($request),
            'Program kerja berhasil ditambahkan.',
            Response::HTTP_CREATED,
        );
    }

    public function update(UpdateProgramKerjaRequest $request, ProgramKerja $program): JsonResponse
    {
        $program = $this->simpan($program, $request->validated());

        return $this->successResponse(
            ProgramKerjaResource::make($program)->resolve($request),
            'Program kerja berhasil diperbarui.',
        );
    }

    public function destroy(ProgramKerja $program): JsonResponse
    {
        $gambar = DB::transaction(function () use ($program) {
            $program = ProgramKerja::query()->lockForUpdate()->findOrFail($program->getKey());
            $program->delete();

            return $program->gambar;
        });
        $this->hapusGambar($gambar);

        return $this->successResponse(message: 'Program kerja berhasil dihapus.');
    }

    private function programTerlihat(Request $request, bool $semua = true): Builder
    {
        $user = $semua ? $request->user('sanctum') : null;
        $query = ProgramKerja::query();

        if ($user?->role !== 'ADMIN' || $user->status !== 'AKTIF') {
            $query->where('status', 'AKTIF');
        }

        return $query;
    }

    private function simpan(ProgramKerja $program, array $data): ProgramKerja
    {
        $gambarBaru = null;
        if (isset($data['gambar'])) {
            $gambarBaru = $data['gambar']->store('proker', 'local');
            abort_if($gambarBaru === false, 500, 'Gambar gagal disimpan.');
            $data['gambar'] = $gambarBaru;
        }

        try {
            [$program, $gambarLama] = DB::transaction(function () use ($program, $data): array {
                if ($program->exists) {
                    $program = ProgramKerja::query()->lockForUpdate()->findOrFail($program->getKey());
                }

                $gambarLama = $program->gambar;
                $program->fill($data)->save();

                return [$program->refresh(), $gambarLama];
            });
        } catch (Throwable $exception) {
            $this->hapusGambar($gambarBaru);
            throw $exception;
        }

        // Gambar lama dihapus setelah perubahan tersimpan.
        if ($gambarLama !== $program->gambar) {
            $this->hapusGambar($gambarLama);
        }

        return $program;
    }

    private function hapusGambar(?string $path): void
    {
        if (ProgramKerja::gambarUnggahan($path)) {
            Storage::disk('local')->delete($path);
        }
    }
}
