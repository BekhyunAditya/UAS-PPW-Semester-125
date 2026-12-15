<?php

namespace App\Http\Requests\Accounts;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAccountRequest extends FormRequest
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
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => [
                'required',
                'string',
                Rule::in(['STAFF', 'SEKRETARIS', 'BENDAHARA', 'ADMIN']),
            ],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'id_divisi' => ['nullable', 'integer', 'exists:divisi,id_divisi'],
            'no_whatsapp' => ['nullable', 'string', 'max:20'],
            'angkatan' => ['nullable', 'integer', 'min:1990', 'max:2100'],
        ];
    }
}
