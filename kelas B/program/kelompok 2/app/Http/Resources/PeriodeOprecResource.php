<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PeriodeOprecResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_periode' => $this->id_periode,
            'nama_periode' => $this->nama_periode,
            'tanggal_buka' => $this->tanggal_buka->toIso8601String(),
            'tanggal_tutup' => $this->tanggal_tutup->toIso8601String(),
            'status' => $this->status,
            'persyaratan' => $this->persyaratan,
        ];
    }
}
