<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApplicantResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_pendaftaran' => $this->id_pendaftaran,
            'id_periode' => $this->id_periode,
            'id_user' => $this->id_user,
            'nama' => $this->nama,
            'nim' => $this->nim,
            'email' => $this->email,
            'no_whatsapp' => $this->no_whatsapp,
            'angkatan' => $this->angkatan,
            'alasan' => $this->alasan,
            'status' => $this->status,
            'catatan_seleksi' => $this->catatan_seleksi,
            'berkas_cv' => $this->berkas_cv,
            'berkas_krs' => $this->berkas_krs,
            'tautan_berkas' => $this->tautan_berkas,
            'created_at' => $this->created_at?->toIso8601String(),
            'divisi_1' => $this->whenLoaded('firstChoiceDivision', fn () => [
                'id_divisi' => $this->firstChoiceDivision->id_divisi,
                'nama_divisi' => $this->firstChoiceDivision->nama_divisi,
            ]),
            'divisi_2' => $this->whenLoaded('secondChoiceDivision', fn () => $this->secondChoiceDivision === null ? null : [
                'id_divisi' => $this->secondChoiceDivision->id_divisi,
                'nama_divisi' => $this->secondChoiceDivision->nama_divisi,
            ]),
            'divisi_diterima' => $this->whenLoaded('acceptedDivision', fn () => $this->acceptedDivision === null ? null : [
                'id_divisi' => $this->acceptedDivision->id_divisi,
                'nama_divisi' => $this->acceptedDivision->nama_divisi,
            ]),
        ];
    }
}
