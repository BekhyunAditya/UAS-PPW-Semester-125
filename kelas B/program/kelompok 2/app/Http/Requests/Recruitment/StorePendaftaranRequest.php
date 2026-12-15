<?php

namespace App\Http\Requests\Recruitment;

use App\Models\PeriodeOprec;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePendaftaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, ValidationRule|object|string>>
     */
    public function rules(): array
    {
        return [
            'id_periode' => [
                'required',
                'integer',
                Rule::exists('periode_oprec', 'id_periode'),
            ],
            'nama' => ['required', 'string', 'max:120'],
            'nim' => [
                'required',
                'string',
                'max:20',
                Rule::unique('pendaftaran', 'nim')
                    ->where(fn ($query) => $query->where('id_periode', $this->input('id_periode'))),
            ],
            'email' => ['required', 'email', 'max:191'],
            'no_whatsapp' => ['required', 'string', 'max:20'],
            'angkatan' => [
                'required',
                'integer',
                Rule::in([now()->year, now()->year - 1, now()->year - 2]),
            ],
            'id_divisi_1' => [
                'required',
                'integer',
                Rule::exists('divisi', 'id_divisi')->where('aktif', true),
            ],
            'id_divisi_2' => [
                'nullable',
                'integer',
                'different:id_divisi_1',
                Rule::exists('divisi', 'id_divisi')->where('aktif', true),
            ],
            'alasan' => ['required', 'string', 'max:5000'],
            'berkas_cv' => ['required', 'file', 'mimes:pdf', 'max:2048'],
            'berkas_krs' => ['required', 'file', 'mimes:pdf', 'max:2048'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('id_periode')) {
                    return;
                }

                $now = now();
                $activePeriods = PeriodeOprec::query()
                    ->where('status', 'DIBUKA')
                    ->where('tanggal_buka', '<=', $now)
                    ->where('tanggal_tutup', '>=', $now)
                    ->get();

                if ($activePeriods->count() !== 1
                    || (int) $activePeriods->first()->id_periode !== $this->integer('id_periode')) {
                    $validator->errors()->add(
                        'id_periode',
                        'Periode pendaftaran tidak tersedia atau sudah ditutup.',
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_periode.required' => 'Periode pendaftaran sedang tidak tersedia.',
            'angkatan.in' => 'Pilih angkatan tahun berjalan atau dua tahun sebelumnya.',
            'id_divisi_2.different' => 'Divisi pilihan kedua harus berbeda dari pilihan pertama.',
            'nim.unique' => 'NIM ini sudah terdaftar pada periode tersebut.',
            'berkas_cv.mimes' => 'CV harus berupa file PDF.',
            'berkas_cv.max' => 'Ukuran CV maksimal 2 MB.',
            'berkas_krs.mimes' => 'KRS harus berupa file PDF.',
            'berkas_krs.max' => 'Ukuran KRS maksimal 2 MB.',
        ];
    }
}
