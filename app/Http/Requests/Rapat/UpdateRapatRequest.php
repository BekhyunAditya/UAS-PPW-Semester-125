<?php

namespace App\Http\Requests\Rapat;

use App\Models\Rapat;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateRapatRequest extends FormRequest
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
            'agenda' => ['sometimes', 'required', 'string', 'max:160'],
            'deskripsi' => ['sometimes', 'nullable', 'string'],
            'lokasi' => ['sometimes', 'required', 'string', 'max:160'],
            'mulai' => ['sometimes', 'required', 'date', 'after_or_equal:today'],
            'selesai' => ['sometimes', 'required', 'date'],
            'id_divisi' => ['sometimes', 'nullable', 'integer', Rule::exists('divisi', 'id_divisi')],
            'status' => ['sometimes', 'required', 'string', Rule::in(['TERJADWAL', 'DIBATALKAN'])],
            'dibuat_oleh' => ['prohibited'],
            'kode_absensi_hash' => ['prohibited'],
            'absensi_dibuka_pada' => ['prohibited'],
            'absensi_ditutup_pada' => ['prohibited'],
            'sesi_absensi_aktif' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'agenda.required' => 'Agenda wajib diisi.',
            'agenda.max' => 'Agenda maksimal 160 karakter.',
            'lokasi.required' => 'Lokasi wajib diisi.',
            'lokasi.max' => 'Lokasi maksimal 160 karakter.',
            'mulai.required' => 'Waktu mulai wajib diisi.',
            'mulai.date' => 'Waktu mulai harus berupa tanggal dan waktu yang valid.',
            'mulai.after_or_equal' => 'Tanggal rapat tidak boleh di masa lalu.',
            'selesai.required' => 'Waktu selesai wajib diisi.',
            'selesai.date' => 'Waktu selesai harus berupa tanggal dan waktu yang valid.',
            'id_divisi.integer' => 'Divisi harus berupa angka.',
            'id_divisi.exists' => 'Divisi yang dipilih tidak ditemukan.',
            'status.required' => 'Status rapat wajib diisi.',
            'status.in' => 'Status rapat hanya boleh TERJADWAL atau DIBATALKAN.',
            'dibuat_oleh.prohibited' => 'Pembuat rapat diisi otomatis oleh sistem.',
            'kode_absensi_hash.prohibited' => 'Kolom absensi tidak boleh diubah lewat endpoint rapat.',
            'absensi_dibuka_pada.prohibited' => 'Kolom absensi tidak boleh diubah lewat endpoint rapat.',
            'absensi_ditutup_pada.prohibited' => 'Kolom absensi tidak boleh diubah lewat endpoint rapat.',
            'sesi_absensi_aktif.prohibited' => 'Kolom absensi tidak boleh diubah lewat endpoint rapat.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $rapat = Rapat::query()->find($this->route('id'));

            if ($rapat === null) {
                return;
            }

            $mulai = $this->has('mulai')
                ? Carbon::parse((string) $this->input('mulai'))
                : $rapat->mulai;

            $selesai = $this->has('selesai')
                ? Carbon::parse((string) $this->input('selesai'))
                : $rapat->selesai;

            if (! $selesai->greaterThan($mulai)) {
                $validator->errors()->add('selesai', 'Waktu selesai harus setelah waktu mulai.');
            }
        });
    }
}
