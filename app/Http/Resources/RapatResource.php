<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RapatResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_rapat' => $this->id_rapat,
            'agenda' => $this->agenda,
            'deskripsi' => $this->deskripsi,
            'lokasi' => $this->lokasi,
            'mulai' => $this->mulai?->toISOString(),
            'selesai' => $this->selesai?->toISOString(),
            'status' => $this->status,
            'id_divisi' => $this->id_divisi,
            'dibuat_oleh' => $this->dibuat_oleh,
            'sesi_absensi_aktif' => (bool) $this->sesi_absensi_aktif,
            'absensi_dibuka_pada' => $this->absensi_dibuka_pada?->toISOString(),
            'absensi_ditutup_pada' => $this->absensi_ditutup_pada?->toISOString(),
        ];
    }
}
