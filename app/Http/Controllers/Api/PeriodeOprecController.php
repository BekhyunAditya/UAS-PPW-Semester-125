<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PeriodeOprecResource;
use App\Models\PeriodeOprec;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PeriodeOprecController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $now = now();

        $periods = PeriodeOprec::query()
            ->where('status', 'DIBUKA')
            ->where('tanggal_buka', '<=', $now)
            ->where('tanggal_tutup', '>=', $now)
            ->orderBy('tanggal_buka')
            ->orderBy('id_periode')
            ->get();

        return PeriodeOprecResource::collection($periods);
    }
}
