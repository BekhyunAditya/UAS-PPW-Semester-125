<?php

namespace App\Http\Requests\Recruitment;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePeriodeOprecRequest extends FormRequest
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
            'nama_periode' => ['required', 'string', 'max:120'],
            'tanggal_buka' => ['required', 'date'],
            'tanggal_tutup' => ['required', 'date', 'after_or_equal:tanggal_buka'],
            'persyaratan' => ['nullable', 'string', 'max:5000'],
            'status' => [
                'nullable',
                'string',
                Rule::in(['DRAFT', 'DIBUKA', 'DITUTUP']),
            ],
        ];
    }
}
