<?php

namespace App\Http\Requests\Announcements;

use App\Enums\KategoriPengumuman;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePengumumanRequest extends FormRequest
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
            'judul' => ['sometimes', 'required', 'string', 'max:180'],
            'isi' => ['sometimes', 'required', 'string'],
            'kategori' => ['sometimes', 'required', Rule::enum(KategoriPengumuman::class)],
            'status' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(['DRAFT', 'AKTIF', 'ARSIP']),
            ],
            'visibilitas' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(['PUBLIK', 'INTERNAL']),
            ],
            'gambar' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'tanggal_publikasi' => ['sometimes', 'nullable', 'date'],
        ];
    }
}
