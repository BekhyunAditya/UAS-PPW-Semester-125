<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class StrukturResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_struktur' => $this->id_struktur,
            'nama' => $this->nama,
            'jabatan' => $this->jabatan?->value ?? $this->jabatan,
            'foto' => $this->foto,
            'foto_url' => $this->fotoUrl(),
            'urutan' => $this->urutan,
        ];
    }

    private function fotoUrl(): ?string
    {
        if (! $this->foto) {
            return null;
        }

        if (str_starts_with($this->foto, 'http://') || str_starts_with($this->foto, 'https://')) {
            return $this->foto;
        }

        return Storage::disk('public')->url($this->foto);
    }
}
