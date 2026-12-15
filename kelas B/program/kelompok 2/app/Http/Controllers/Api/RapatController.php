<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rapat\ListRapatRequest;
use App\Http\Requests\Rapat\StoreRapatRequest;
use App\Http\Requests\Rapat\UpdateRapatRequest;
use App\Http\Resources\RapatResource;
use App\Models\Rapat;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class RapatController extends Controller
{
    public function index(ListRapatRequest $request): AnonymousResourceCollection
    {
        $bulan = $request->validated()['bulan'] ?? now()->format('Y-m');

        $awalBulan = CarbonImmutable::createFromFormat(
            'Y-m-d',
            "{$bulan}-01",
            config('app.timezone'),
        )->startOfDay();

        $rapat = Rapat::query()
            ->whereBetween('mulai', [$awalBulan, $awalBulan->endOfMonth()])
            ->orderBy('mulai')
            ->get();

        return RapatResource::collection($rapat);
    }

    public function show(string $id): RapatResource
    {
        return RapatResource::make(Rapat::query()->findOrFail($id));
    }

    public function store(StoreRapatRequest $request): JsonResponse
    {
        $attributes = $request->validated();
        $attributes['dibuat_oleh'] = $request->user()->getAuthIdentifier();

        $rapat = Rapat::query()->create($attributes)->refresh();

        return RapatResource::make($rapat)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateRapatRequest $request, string $id): RapatResource|JsonResponse
    {
        $rapat = Rapat::query()->findOrFail($id);

        if ($rapat->status !== 'TERJADWAL') {
            return response()->json([
                'message' => 'Rapat yang sudah berjalan, selesai, atau dibatalkan tidak dapat diubah.',
            ], Response::HTTP_CONFLICT);
        }

        $rapat->update($request->validated());

        return RapatResource::make($rapat->refresh());
    }

    public function destroy(string $id): JsonResponse|Response
    {
        $rapat = Rapat::query()->findOrFail($id);

        if (! in_array($rapat->status, ['TERJADWAL', 'DIBATALKAN'], true)) {
            return response()->json([
                'message' => 'Rapat yang sedang berlangsung atau sudah selesai tidak dapat dihapus.',
            ], Response::HTTP_CONFLICT);
        }

        if ($rapat->attendances()->exists()) {
            return response()->json([
                'message' => 'Rapat tidak dapat dihapus karena sudah memiliki data absensi.',
            ], Response::HTTP_CONFLICT);
        }

        $rapat->delete();

        return response()->noContent();
    }
}
