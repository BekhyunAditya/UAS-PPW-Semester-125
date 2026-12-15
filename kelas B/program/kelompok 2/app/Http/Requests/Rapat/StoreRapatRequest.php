<?php

namespace App\Http\Requests\Rapat;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRapatRequest extends FormRequest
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
            'agenda' => ['required', 'string', 'max:160'],
            'deskripsi' => ['nullable', 'string'],
            'lokasi' => ['required', 'string', 'max:160'],
            'mulai' => ['required', 'date', 'after_or_equal:today'],
            'selesai' => ['required', 'date', 'after:mulai'],
            'id_divisi' => ['nullable', 'integer', Rule::exists('divisi', 'id_divisi')],
            'status' => ['prohibited'],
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
            'selesai.after' => 'Waktu selesai harus setelah waktu mulai.',
            'id_divisi.integer' => 'Divisi harus berupa angka.',
            'id_divisi.exists' => 'Divisi yang dipilih tidak ditemukan.',
            'status.prohibited' => 'Status rapat tidak boleh diisi saat membuat rapat.',
            'dibuat_oleh.prohibited' => 'Pembuat rapat diisi otomatis oleh sistem.',
            'kode_absensi_hash.prohibited' => 'Kolom absensi tidak boleh diubah lewat endpoint rapat.',
            'absensi_dibuka_pada.prohibited' => 'Kolom absensi tidak boleh diubah lewat endpoint rapat.',
            'absensi_ditutup_pada.prohibited' => 'Kolom absensi tidak boleh diubah lewat endpoint rapat.',
            'sesi_absensi_aktif.prohibited' => 'Kolom absensi tidak boleh diubah lewat endpoint rapat.',
        ];
    }
}
