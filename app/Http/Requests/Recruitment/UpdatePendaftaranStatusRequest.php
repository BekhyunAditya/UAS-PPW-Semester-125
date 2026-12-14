<?php

namespace App\Http\Requests\Recruitment;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePendaftaranStatusRequest extends FormRequest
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
                'required',
                'string',
                Rule::in(['MENDAFTAR', 'SELEKSI_BERKAS', 'WAWANCARA', 'LOLOS', 'DITOLAK']),
            ],
            'catatan_seleksi' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'id_divisi_diterima' => [
                'nullable',
                'integer',
                Rule::exists('divisi', 'id_divisi'),
            ],
        ];
    }
}
