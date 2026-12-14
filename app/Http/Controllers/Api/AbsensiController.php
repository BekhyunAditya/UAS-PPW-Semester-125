<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Absensi\StoreManualAbsensiRequest;
use App\Http\Requests\Absensi\StoreSelfAbsensiRequest;
use App\Http\Resources\AbsensiResource;
use App\Http\Resources\RapatResource;
use App\Models\Absensi;
use App\Models\Rapat;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class AbsensiController extends Controller
{
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function openSession(string $id): JsonResponse
    {
        $result = DB::transaction(function () use ($id) {
            $rapat = Rapat::query()->lockForUpdate()->findOrFail($id);

            if ($rapat->status !== 'TERJADWAL' || $rapat->sesi_absensi_aktif) {
                return response()->json([
                    'message' => 'Sesi absensi hanya dapat dibuka untuk rapat terjadwal yang belum memiliki sesi aktif.',
                ], Response::HTTP_CONFLICT);
            }

            $kode = $this->generateUniqueCode();

            $rapat->update([
                'kode_absensi_hash' => Hash::make($kode),
                'absensi_dibuka_pada' => now(),
                'absensi_ditutup_pada' => null,
                'sesi_absensi_aktif' => true,
                'status' => 'BERLANGSUNG',
            ]);

            return response()->json([
                'data' => (new RapatResource($rapat->refresh()))->resolve(),
                'kode_absensi' => $kode,
            ], Response::HTTP_CREATED);
        });

        return $result;
    }

    public function closeSession(string $id): JsonResponse
    {
        return DB::transaction(function () use ($id) {
            $rapat = Rapat::query()->lockForUpdate()->findOrFail($id);

            if ($rapat->status !== 'BERLANGSUNG' || ! $rapat->sesi_absensi_aktif) {
                return response()->json([
                    'message' => 'Sesi absensi hanya dapat ditutup untuk rapat yang sedang berlangsung.',
                ], Response::HTTP_CONFLICT);
            }

            $rapat->update([
                'absensi_ditutup_pada' => now(),
                'sesi_absensi_aktif' => false,
                'status' => 'SELESAI',
            ]);

            return (new RapatResource($rapat->refresh()))->response();
        });
    }

    public function recap(string $id): JsonResponse
    {
        $rapat = Rapat::query()->findOrFail($id);

        if (! in_array($rapat->status, ['BERLANGSUNG', 'SELESAI'], true)) {
            return response()->json([
                'message' => 'Rekap absensi hanya tersedia untuk rapat yang sedang berlangsung atau sudah selesai.',
            ], Response::HTTP_CONFLICT);
        }

        $attendances = Absensi::query()
            ->with(['user'])
            ->where('id_rapat', $rapat->id_rapat)
            ->orderBy('status')
            ->orderBy('id_user')
            ->get();

        $members = User::query()
            ->where('status', 'AKTIF')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role']);

        $recordedUserIds = $attendances->pluck('id_user')->all();

        $notYet = $members->reject(
            fn (User $user) => in_array($user->id, $recordedUserIds, true)
        )->values();

        return response()->json([
            'data' => [
                'rapat' => (new RapatResource($rapat))->resolve(),
                'ringkasan' => [
                    'total_aktif' => $members->count(),
                    'hadir' => $attendances->where('status', 'HADIR')->count(),
                    'izin' => $attendances->where('status', 'IZIN')->count(),
                    'alpa' => $attendances->where('status', 'ALPA')->count(),
                    'belum' => $notYet->count(),
                ],
                'absensi' => AbsensiResource::collection($attendances)->resolve(),
                'belum_mengisi' => $notYet->map(fn (User $user) => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                ])->all(),
            ],
        ]);
    }

    public function storeSelf(StoreSelfAbsensiRequest $request): JsonResponse
    {
        $kode = $request->validated()['kode_absensi'];
        $user = $request->user();

        $candidates = Rapat::query()
            ->where('sesi_absensi_aktif', true)
            ->where('status', 'BERLANGSUNG')
            ->whereNotNull('kode_absensi_hash')
            ->get();

        $matched = $candidates->first(
            fn (Rapat $rapat) => Hash::check($kode, (string) $rapat->kode_absensi_hash)
        );

        if ($matched === null) {
            throw ValidationException::withMessages([
                'kode_absensi' => ['Kode absensi tidak valid atau sesi sudah ditutup.'],
            ]);
        }

        try {
            $absensi = DB::transaction(function () use ($matched, $user) {
                $rapat = Rapat::query()->lockForUpdate()->findOrFail($matched->id_rapat);

                if ($rapat->status !== 'BERLANGSUNG' || ! $rapat->sesi_absensi_aktif) {
                    throw ValidationException::withMessages([
                        'kode_absensi' => ['Sesi absensi rapat ini sudah ditutup.'],
                    ]);
                }

                $existing = Absensi::query()
                    ->where('id_rapat', $rapat->id_rapat)
                    ->where('id_user', $user->id)
                    ->exists();

                if ($existing) {
                    return null;
                }

                return Absensi::query()->create([
                    'id_rapat' => $rapat->id_rapat,
                    'id_user' => $user->id,
                    'status' => 'HADIR',
                    'waktu_absen' => now(),
                    'dicatat_oleh' => $user->id,
                    'keterangan' => null,
                ])->load('user');
            });
        } catch (QueryException) {
            $absensi = null;
        }

        if ($absensi === null) {
            return response()->json([
                'message' => 'Anda sudah mengisi absensi untuk rapat ini.',
            ], Response::HTTP_CONFLICT);
        }

        return (new AbsensiResource($absensi))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function storeManual(StoreManualAbsensiRequest $request, string $id): JsonResponse
    {
        $validated = $request->validated();

        return DB::transaction(function () use ($validated, $request, $id) {
            $rapat = Rapat::query()->lockForUpdate()->findOrFail($id);

            if ($rapat->status !== 'SELESAI') {
                return response()->json([
                    'message' => 'Penandaan manual hanya dapat dilakukan setelah sesi absensi ditutup.',
                ], Response::HTTP_CONFLICT);
            }

            $absensi = Absensi::query()
                ->where('id_rapat', $rapat->id_rapat)
                ->where('id_user', $validated['id_user'])
                ->lockForUpdate()
                ->first();

            $created = false;

            if ($absensi !== null && $absensi->status === 'HADIR') {
                return response()->json([
                    'message' => 'Absensi HADIR tidak dapat diubah secara manual.',
                ], Response::HTTP_CONFLICT);
            }

            if ($absensi === null) {
                $absensi = Absensi::query()->create([
                    'id_rapat' => $rapat->id_rapat,
                    'id_user' => $validated['id_user'],
                    'status' => $validated['status'],
                    'waktu_absen' => null,
                    'dicatat_oleh' => $request->user()->id,
                    'keterangan' => $validated['keterangan'] ?? null,
                ]);
                $created = true;
            } else {
                $absensi->update([
                    'status' => $validated['status'],
                    'waktu_absen' => null,
                    'dicatat_oleh' => $request->user()->id,
                    'keterangan' => $validated['keterangan'] ?? $absensi->keterangan,
                ]);
            }

            $absensi->load('user');

            return (new AbsensiResource($absensi->refresh()))
                ->response()
                ->setStatusCode($created ? Response::HTTP_CREATED : Response::HTTP_OK);
        });
    }

    private function generateUniqueCode(): string
    {
        $activeHashes = Rapat::query()
            ->where('sesi_absensi_aktif', true)
            ->whereNotNull('kode_absensi_hash')
            ->pluck('kode_absensi_hash');

        do {
            $kode = '';

            for ($i = 0; $i < 6; $i++) {
                $kode .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }

            $collision = $activeHashes->contains(
                fn ($hash) => Hash::check($kode, (string) $hash)
            );
        } while ($collision);

        return $kode;
    }
}
