<?php

namespace App\Http\Requests\Accounts;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAnggotaRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'nim' => ['required', 'string', 'max:20', 'unique:users,nim'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'no_whatsapp' => ['required', 'string', 'max:20'],
            'angkatan' => ['required', 'integer', 'min:1990', 'max:2100'],
            'id_divisi' => [
                'required',
                'integer',
                Rule::exists('divisi', 'id_divisi')->where('aktif', true),
            ],
            'jabatan' => [
                'nullable',
                'string',
                Rule::in(['Ketua BEMP', 'Wakil Ketua', 'Sekretaris', 'Bendahara', 'Ketua Divisi', 'Staf']),
            ],
        ];
    }
}
