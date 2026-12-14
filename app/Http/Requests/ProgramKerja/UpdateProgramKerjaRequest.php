<?php

namespace App\Http\Requests\ProgramKerja;

class UpdateProgramKerjaRequest extends StoreProgramKerjaRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        foreach (['judul', 'deskripsi', 'kategori'] as $field) {
            array_unshift($rules[$field], 'sometimes');
        }

        return $rules;
    }
}
