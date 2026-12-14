<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DivisiResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_divisi' => $this->id_divisi,
            'nama_divisi' => $this->nama_divisi,
            'deskripsi' => $this->deskripsi,
        ];
    }
}
