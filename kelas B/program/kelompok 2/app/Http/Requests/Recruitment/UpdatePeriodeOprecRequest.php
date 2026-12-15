<?php

namespace App\Http\Requests\Recruitment;

use App\Models\PeriodeOprec;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdatePeriodeOprecRequest extends FormRequest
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
            'nama_periode' => ['sometimes', 'required', 'string', 'max:120'],
            'tanggal_buka' => ['sometimes', 'required', 'date'],
            'tanggal_tutup' => ['sometimes', 'required', 'date'],
            'persyaratan' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'status' => [
                'sometimes',
                'required',
                'string',
                Rule::in(['DRAFT', 'DIBUKA', 'DITUTUP']),
            ],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $id = $this->route('id');

                if ($id === null) {
                    return;
                }

                $period = PeriodeOprec::query()->find($id);

                if ($period === null) {
                    return;
                }

                $tanggalBuka = $this->input('tanggal_buka', $period->tanggal_buka);
                $tanggalTutup = $this->input('tanggal_tutup', $period->tanggal_tutup);

                if ($tanggalBuka === null || $tanggalTutup === null) {
                    return;
                }

                if (strtotime((string) $tanggalTutup) < strtotime((string) $tanggalBuka)) {
                    $validator->errors()->add(
                        'tanggal_tutup',
                        'Tanggal tutup harus setelah atau sama dengan tanggal buka.',
                    );
                }
            },
        ];
    }
}
