<?php

namespace App\Http\Requests\Absensi;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreManualAbsensiRequest extends FormRequest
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
            'id_user' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('status', 'AKTIF'),
            ],
            'status' => ['required', 'string', Rule::in(['IZIN', 'ALPA'])],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_user.required' => 'Anggota wajib dipilih.',
            'id_user.exists' => 'Anggota yang dipilih tidak ditemukan atau tidak aktif.',
            'status.required' => 'Status kehadiran wajib dipilih.',
            'status.in' => 'Status manual hanya boleh IZIN atau ALPA.',
            'keterangan.max' => 'Keterangan maksimal 255 karakter.',
        ];
    }
}
