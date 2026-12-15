<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdateProfilBempRequest;
use App\Http\Resources\ProfilBempResource;
use App\Models\ProfilBemp;
use Illuminate\Support\Facades\Storage;

class ProfilBempController extends Controller
{
    public function publik(): ProfilBempResource
    {
        $profil = ProfilBemp::query()->first()
            ?? new ProfilBemp(['nama_organisasi' => '', 'deskripsi' => '']);

        return ProfilBempResource::make($profil);
    }

    public function update(UpdateProfilBempRequest $request): ProfilBempResource
    {
        $attributes = $request->validated();
        $existing = ProfilBemp::query()->first();

        if ($request->hasFile('gambar')) {
            $this->deleteImage($existing?->gambar);
            $attributes['gambar'] = $request->file('gambar')->store('profil-bemp', 'public');
        } else {
            unset($attributes['gambar']);
        }

        $profil = ProfilBemp::query()->updateOrCreate(
            ['id_profil' => 1],
            array_merge(['nama_organisasi' => '', 'deskripsi' => ''], $attributes),
        );

        return ProfilBempResource::make($profil->refresh());
    }

    private function deleteImage(?string $gambar): void
    {
        if (! $gambar || str_starts_with($gambar, 'http://') || str_starts_with($gambar, 'https://')) {
            return;
        }

        Storage::disk('public')->delete($gambar);
    }
}
