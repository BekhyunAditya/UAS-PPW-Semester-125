<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'nim' => $this->nim,
            'email' => $this->email,
            'no_whatsapp' => $this->no_whatsapp,
            'angkatan' => $this->angkatan,
            'role' => $this->role,
            'status' => $this->status,
            'id_divisi' => $this->id_divisi,
            'jabatan' => $this->jabatan,
            'must_change_password' => $this->must_change_password,
        ];
    }
}
