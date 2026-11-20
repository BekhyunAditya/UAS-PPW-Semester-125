<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class FilterTugasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return 
        [
            'status' => ['sometimes', 'nullable', 'string', 'max:40'],
            'course_name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'mata_kuliah' => ['sometimes', 'nullable', 'string', 'max:100'],
            'kategori' => ['sometimes', 'nullable', 'string', 'max:100'],
            'work_type' => ['sometimes', 'nullable', 'string', 'max:20'],
            'jenis_pekerjaan' => ['sometimes', 'nullable', 'string', 'max:20'],
            'priority' => ['sometimes', 'nullable', 'string', 'max:20'],
            'prioritas' => ['sometimes', 'nullable', 'string', 'max:20'],
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'q' => ['sometimes', 'nullable', 'string', 'max:100'],
            'deadline_from' => ['sometimes', 'nullable', 'date'],
            'deadline_to' => ['sometimes', 'nullable', 'date'],
            'sort_by' => 
            [
                'sometimes',
                'nullable',
                'in:deadline,title,course_name,estimated_minutes,remaining_minutes,created_at,priority,prioritas',
            ],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $deadlineMulai = $this->input('deadline_from');
            $deadlineAkhir = $this->input('deadline_to');

            if ( is_string($deadlineMulai) && is_string($deadlineAkhir) && strtotime($deadlineMulai) !== false && strtotime($deadlineAkhir) !== false 
                                           && strtotime($deadlineMulai) > strtotime($deadlineAkhir) ) {
                $validator->errors()->add( 'deadline_to', 'Tanggal akhir filter tidak boleh lebih awal dari tanggal mulai.' );
            }
        });
    }
}