<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DivisiResource;
use App\Models\Divisi;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DivisiController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return DivisiResource::collection(
            Divisi::query()
                ->where('aktif', true)
                ->orderBy('nama_divisi')
                ->orderBy('id_divisi')
                ->get(),
        );
    }
}
