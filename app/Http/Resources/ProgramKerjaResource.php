<?php

namespace App\Http\Resources;

use App\Models\ProgramKerja;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProgramKerjaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_program_kerja' => $this->id_program_kerja,
            'dibuat_oleh' => $this->dibuat_oleh,
            'judul' => $this->judul,
            'ringkasan' => $this->ringkasan,
            'deskripsi' => $this->deskripsi,
            'gambar' => $this->gambar,
            'gambar_url' => ProgramKerja::gambarUnggahan($this->gambar)
                ? route('api.proker.gambar', ['id' => $this->id_program_kerja], absolute: false)
                : ($this->gambar ? asset($this->gambar) : null),
            'kategori' => $this->kategori,
            'status' => $this->status,
            'tanggal_pelaksanaan' => $this->tanggal_pelaksanaan?->toDateString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
