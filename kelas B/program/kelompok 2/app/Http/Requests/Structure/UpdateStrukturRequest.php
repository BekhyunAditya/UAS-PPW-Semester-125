<?php

namespace App\Http\Requests\Structure;

use App\Enums\JabatanStruktur;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStrukturRequest extends FormRequest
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
            'nama' => ['sometimes', 'required', 'string', 'max:255'],
            'jabatan' => ['sometimes', 'required', Rule::enum(JabatanStruktur::class)],
            'foto' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'urutan' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }
}
