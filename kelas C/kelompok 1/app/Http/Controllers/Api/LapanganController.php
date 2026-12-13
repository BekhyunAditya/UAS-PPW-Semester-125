<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Lapangan;
use Illuminate\Http\JsonResponse;

class LapanganController extends Controller
{
    public function index (Request $request): JsonResponse
    {
        $query = Lapangan::with('jenisOlahraga')->orderBy('nama_lapangan');

        if ($request->filled('jenis')) {
            $jenis = strtolower(trim($request->query('jenis')));
            $jenisNormalized = str_replace([' ', '-', '_'], '', $jenis);

            $query->where(function ($q) use ($jenis, $jenisNormalized) {
                $q->whereRaw('LOWER(id_jenis) = ?', [$jenis])
                  ->orWhereHas('jenisOlahraga', function ($sub) use ($jenisNormalized) {
                      $sub->whereRaw("REPLACE(LOWER(nama_jenis), ' ', '') = ?", [$jenisNormalized]);
                  });
            });
        }

        if ($request->filled('q')) {
            $keyword = '%' . strtolower(trim($request->query('q'))) . '%';

            $query->where(function ($q) use ($keyword) {
                $q->whereRaw('LOWER(nama_lapangan) LIKE ?', [$keyword])
                  ->orWhereRaw('LOWER(lokasi) LIKE ?', [$keyword])
                  ->orWhereHas('jenisOlahraga', function ($sub) use ($keyword) {
                      $sub->whereRaw('LOWER(nama_jenis) LIKE ?', [$keyword]);
                  });
            });
        }

        $limit = max(1, min((int) $request->query('limit', 6), 50));
        $lapangan = $query->paginate($limit);

        return response()->json([
            'success' => true,
            'message' => 'Daftar lapangan berhasil diambil.',
            'data' => $lapangan,
        ], 200);
    
    
    }

    public function show (Request $request, string $id): JsonResponse
    {
        $lapangan = Lapangan::with([
            'jenisOlahraga',
            'booking' => function ($q) use ($request) {
                $q->where('status', '!=', 'Dibatalkan')
                ->orderBy('tanggal')
                ->orderBy('jam_mulai');

                if ($request->filled('tanggal')){
                    $q->whereDate('tanggal', $request->query('tanggal'));
                }
            },
        ])->find($id);  

        if(!$lapangan) {
            return response()->json([
                'success' => false,
                'message' => 'Lapangan tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail Lapangan berhasil diambil.',
            'data' => $lapangan,
        ], 200);
    }
}
