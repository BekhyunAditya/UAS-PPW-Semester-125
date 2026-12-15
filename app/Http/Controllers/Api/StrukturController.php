<?php

namespace App\Http\Controllers\Api;

use App\Enums\JabatanStruktur;
use App\Http\Controllers\Controller;
use App\Http\Requests\Structure\StoreStrukturRequest;
use App\Http\Requests\Structure\UpdateStrukturRequest;
use App\Http\Resources\StrukturResource;
use App\Models\Struktur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class StrukturController extends Controller
{
    public function publik(): AnonymousResourceCollection
    {
        $jabatanPublik = array_map(
            fn (JabatanStruktur $jabatan) => $jabatan->value,
            JabatanStruktur::publik(),
        );

        $items = Struktur::query()
            ->whereIn('jabatan', $jabatanPublik)
            ->get();

        return StrukturResource::collection($this->terurut($items));
    }

    public function dashboard(): AnonymousResourceCollection
    {
        return StrukturResource::collection($this->terurut(Struktur::query()->get()));
    }

    public function show(string $id): StrukturResource
    {
        return StrukturResource::make(Struktur::query()->findOrFail($id));
    }

    public function store(StoreStrukturRequest $request): JsonResponse
    {
        $attributes = $request->validated();
        $attributes['urutan'] ??= 0;
        $attributes['foto'] = $this->storeFoto($request);

        $struktur = Struktur::query()->create($attributes);

        return StrukturResource::make($struktur)->response()->setStatusCode(201);
    }

    public function update(UpdateStrukturRequest $request, string $id): StrukturResource
    {
        $struktur = Struktur::query()->findOrFail($id);
        $attributes = $request->validated();

        if ($request->hasFile('foto')) {
            $this->deleteFoto($struktur->foto);
            $attributes['foto'] = $this->storeFoto($request);
        } else {
            unset($attributes['foto']);
        }

        $struktur->update($attributes);

        return StrukturResource::make($struktur->refresh());
    }

    public function destroy(string $id): JsonResponse
    {
        $struktur = Struktur::query()->findOrFail($id);
        $this->deleteFoto($struktur->foto);
        $struktur->delete();

        return response()->json(null, 204);
    }

    /**
     * @return Collection<int, Struktur>
     */
    private function terurut(Collection $items): Collection
    {
        return $items
            ->sortBy(fn (Struktur $item) => [$item->jabatan->hierarki(), $item->urutan, $item->nama])
            ->values();
    }

    private function storeFoto(StoreStrukturRequest|UpdateStrukturRequest $request): ?string
    {
        if (! $request->hasFile('foto')) {
            return null;
        }

        return $request->file('foto')->store('struktur', 'public');
    }

    private function deleteFoto(?string $foto): void
    {
        if (! $foto || str_starts_with($foto, 'http://') || str_starts_with($foto, 'https://')) {
            return;
        }

        Storage::disk('public')->delete($foto);
    }
}
