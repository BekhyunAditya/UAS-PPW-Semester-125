<?php

namespace App\Http\Requests\Accounts;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListAccountsRequest extends FormRequest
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
        ];
    }
}
