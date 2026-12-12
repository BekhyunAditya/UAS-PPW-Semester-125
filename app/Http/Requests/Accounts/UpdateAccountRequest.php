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
        return [
            'role' => [
                'required_without:status',
                'string',
                Rule::in(['STAFF', 'SEKRETARIS', 'BENDAHARA', 'ADMIN']),
            ],
            'status' => [
                'required_without:role',
                'string',
                Rule::in(['AKTIF', 'NONAKTIF']),
            ],
        ];
    }
}
