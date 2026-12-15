<?php

namespace App\Http\Requests\Accounts;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountRequest extends FormRequest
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
        $accountId = $this->route('id');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($accountId),
            ],
            'role' => [
                'sometimes',
                'required',
                'string',
                Rule::in(['STAFF', 'SEKRETARIS', 'BENDAHARA', 'ADMIN']),
            ],
            'status' => [
                'sometimes',
                'required',
                'string',
                Rule::in(['AKTIF', 'NONAKTIF']),
            ],
            'jabatan' => ['sometimes', 'nullable', 'string', 'max:100'],
            'id_divisi' => ['sometimes', 'nullable', 'integer', 'exists:divisi,id_divisi'],
            'no_whatsapp' => ['sometimes', 'nullable', 'string', 'max:20'],
            'angkatan' => ['sometimes', 'nullable', 'integer', 'min:1990', 'max:2100'],
        ];
    }
}
