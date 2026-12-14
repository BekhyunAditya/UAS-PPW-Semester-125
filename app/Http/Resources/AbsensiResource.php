<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AbsensiResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_absensi' => $this->id_absensi,
            'id_rapat' => $this->id_rapat,
            'id_user' => $this->id_user,
            'nama_user' => $this->user?->name,
            'agenda_rapat' => $this->meeting?->agenda,
            'status' => $this->status,
            'waktu_absen' => $this->waktu_absen?->toISOString(),
            'dicatat_oleh' => $this->dicatat_oleh,
            'keterangan' => $this->keterangan,
        ];
    }
}
