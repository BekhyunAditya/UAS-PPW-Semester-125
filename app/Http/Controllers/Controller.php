<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class Controller
{
    //mengambil informasi pengguna yang sedang login.
    protected function penggunaSaatIni(Request $request): ?array
    {
        $penggunaTerautentikasi = $request->user();
        if ($penggunaTerautentikasi === null) {
            return null;
        }

        return 
            [ 'id' => $penggunaTerautentikasi->getAuthIdentifier(),
            'nama' => $penggunaTerautentikasi->name,
            'email' => $penggunaTerautentikasi->email, ];

        if (!$request->hasSession()) {
            return null;
        }
    }

    // Mengambil ID pengguna yang sedang login.
    protected function idPenggunaSaatIni(Request $request): ?int
    {
        $penggunaTerautentikasi = $this->penggunaSaatIni($request);

         return $penggunaTerautentikasi !== null ? (int) $penggunaTerautentikasi['id'] : null;
    }

    protected function responsTidakTerautentikasi(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Kamu harus login terlebih dahulu.',
            'errors' => null,
        ], 401);
    }

    protected function responsTidakDitemukan( string $pesan = 'Data tidak ditemukan.' ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $pesan,
            'errors' => null,
        ], 404);
    }
}