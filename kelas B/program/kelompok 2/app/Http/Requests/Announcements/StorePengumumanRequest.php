<?php

namespace App\Http\Requests\Announcements;

use App\Enums\KategoriPengumuman;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePengumumanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:180'],
            'isi' => ['required', 'string'],
            'kategori' => ['required', Rule::enum(KategoriPengumuman::class)],
            'status' => [
                'nullable',
                'string',
                Rule::in(['DRAFT', 'AKTIF', 'ARSIP']),
            ],
            'visibilitas' => [
                'nullable',
                'string',
                Rule::in(['PUBLIK', 'INTERNAL']),
            ],
            'gambar' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'tanggal_publikasi' => ['nullable', 'date'],
        ];
    }
}
