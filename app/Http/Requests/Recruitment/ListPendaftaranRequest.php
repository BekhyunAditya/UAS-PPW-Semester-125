<?php

namespace App\Http\Requests\Recruitment;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListPendaftaranRequest extends FormRequest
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
            'status' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(['MENDAFTAR', 'SELEKSI_BERKAS', 'WAWANCARA', 'LOLOS', 'DITOLAK']),
            ],
            'id_periode' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('periode_oprec', 'id_periode'),
            ],
            'id_divisi' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('divisi', 'id_divisi'),
            ],
            'q' => [
                'sometimes',
                'nullable',
                'string',
                'max:100',
            ],
        ];
    }
}
