<?php

namespace App\Http\Requests\Rapat;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ListRapatRequest extends FormRequest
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
            'bulan' => [
                'sometimes',
                'required',
                'string',
                'regex:/^\d{4}-(0[1-9]|1[0-2])$/',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bulan.required' => 'Bulan wajib diisi dengan format YYYY-MM.',
            'bulan.string' => 'Bulan harus berupa teks dengan format YYYY-MM.',
            'bulan.regex' => 'Format bulan harus YYYY-MM dengan bulan 01 sampai 12.',
        ];
    }
}
