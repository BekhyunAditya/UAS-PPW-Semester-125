<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Recruitment\StorePendaftaranRequest;
use App\Http\Resources\PendaftaranResource;
use App\Models\Pendaftaran;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class PendaftaranController extends Controller
{
    public function store(StorePendaftaranRequest $request): JsonResponse
    {
        $attributes = $request->validated();
        $storedPaths = [];

        try {
            $cvPath = $request->file('berkas_cv')->store('oprec/cv', 'local');

            if ($cvPath === false) {
                throw new RuntimeException('CV gagal disimpan.');
            }

            $storedPaths[] = $cvPath;

            $krsPath = $request->file('berkas_krs')->store('oprec/krs', 'local');

            if ($krsPath === false) {
                throw new RuntimeException('KRS gagal disimpan.');
            }

            $storedPaths[] = $krsPath;

            $registration = DB::transaction(fn (): Pendaftaran => Pendaftaran::query()->create([
                'id_periode' => $attributes['id_periode'],
                'id_divisi_1' => $attributes['id_divisi_1'],
                'id_divisi_2' => $attributes['id_divisi_2'] ?? null,
                'nama' => $attributes['nama'],
                'nim' => $attributes['nim'],
                'email' => $attributes['email'],
                'no_whatsapp' => $attributes['no_whatsapp'],
                'angkatan' => $attributes['angkatan'],
                'alasan' => $attributes['alasan'],
                'berkas_cv' => $cvPath,
                'berkas_krs' => $krsPath,
                'status' => 'MENDAFTAR',
            ]));

            $storedPaths = [];
        } catch (UniqueConstraintViolationException) {
            Storage::disk('local')->delete($storedPaths);

            return response()->json([
                'message' => 'NIM ini sudah terdaftar pada periode tersebut.',
            ], 409);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);

            throw $exception;
        }

        return PendaftaranResource::make($registration)
            ->response()
            ->setStatusCode(201);
    }
}
