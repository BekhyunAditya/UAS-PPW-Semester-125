<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class PengumumanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_pengumuman' => $this->id_pengumuman,
            'judul' => $this->judul,
            'isi' => $this->isi,
            'kategori' => $this->kategori?->value ?? $this->kategori,
            'kategori_label' => $this->kategori?->label(),
            'status' => $this->status,
            'visibilitas' => $this->visibilitas,
            'gambar' => $this->gambar,
            'gambar_url' => $this->gambarUrl(),
            'tanggal_publikasi' => $this->tanggal_publikasi?->toIso8601String(),
            'dibuat_oleh' => $this->dibuat_oleh,
            'penulis' => $this->whenLoaded('author', fn () => $this->author?->name),
        ];
    }

    private function gambarUrl(): ?string
    {
        if (! $this->gambar) {
            return null;
        }

        if (str_starts_with($this->gambar, 'http://') || str_starts_with($this->gambar, 'https://')) {
            return $this->gambar;
        }

        return Storage::disk('public')->url($this->gambar);
    }
}
