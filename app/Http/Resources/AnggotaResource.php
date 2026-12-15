<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnggotaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'nim' => $this->nim,
            'role' => $this->role,
            'status' => $this->status,
            'jabatan' => $this->jabatan,
            'id_divisi' => $this->id_divisi,
            'divisi' => $this->whenLoaded('division', fn () => $this->division === null ? null : [
                'id_divisi' => $this->division->id_divisi,
                'nama_divisi' => $this->division->nama_divisi,
            ]),
            'must_change_password' => $this->must_change_password,
        ];
    }
}
