<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Recruitment\StorePeriodeOprecRequest;
use App\Http\Requests\Recruitment\UpdatePeriodeOprecRequest;
use App\Http\Resources\PeriodeOprecResource;
use App\Models\PeriodeOprec;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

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

    public function adminIndex(): AnonymousResourceCollection
    {
        $periods = PeriodeOprec::query()
            ->orderByDesc('tanggal_buka')
            ->orderByDesc('id_periode')
            ->get();

        return PeriodeOprecResource::collection($periods);
    }

    public function show(string $id): PeriodeOprecResource
    {
        return PeriodeOprecResource::make(PeriodeOprec::query()->findOrFail($id));
    }

    public function store(StorePeriodeOprecRequest $request): JsonResponse
    {
        $attributes = $request->validated();
        $attributes['status'] ??= 'DRAFT';

        $period = DB::transaction(function () use ($attributes): PeriodeOprec {
            $period = PeriodeOprec::query()->create($attributes);

            if ($period->status === 'DIBUKA') {
                $this->closeOtherOpenPeriods((int) $period->id_periode);
            }

            return $period->refresh();
        });

        return PeriodeOprecResource::make($period)->response()->setStatusCode(201);
    }

    public function update(UpdatePeriodeOprecRequest $request, string $id): PeriodeOprecResource
    {
        $attributes = $request->validated();

        $period = DB::transaction(function () use ($attributes, $id): PeriodeOprec {
            $period = PeriodeOprec::query()->findOrFail($id);
            $period->update($attributes);

            if (($attributes['status'] ?? $period->status) === 'DIBUKA') {
                $this->closeOtherOpenPeriods((int) $period->id_periode);
            }

            return $period->refresh();
        });

        return PeriodeOprecResource::make($period);
    }

    private function closeOtherOpenPeriods(int $exceptId): void
    {
        PeriodeOprec::query()
            ->where('status', 'DIBUKA')
            ->where('id_periode', '!=', $exceptId)
            ->update(['status' => 'DITUTUP']);
    }
}
