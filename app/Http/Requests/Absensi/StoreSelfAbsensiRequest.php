<?php

namespace App\Http\Requests\Absensi;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSelfAbsensiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('kode_absensi')) {
            $this->merge([
                'kode_absensi' => strtoupper(trim((string) $this->input('kode_absensi'))),
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kode_absensi' => ['required', 'string', 'size:6'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode_absensi.required' => 'Kode absensi wajib diisi.',
            'kode_absensi.size' => 'Kode absensi harus 6 karakter.',
        ];
    }
}
