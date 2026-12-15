<?php

namespace App\Http\Requests\ProgramKerja;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProgramKerjaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:180'],
            'ringkasan' => ['nullable', 'string', 'max:255'],
            'deskripsi' => ['bail', 'required', 'string', function (string $attribute, string $value, Closure $fail): void {
                if (strlen($value) > 65535) {
                    $fail('Deskripsi melebihi kapasitas kolom teks.');
                }
            }],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'kategori' => ['required', 'string', Rule::in(['AKADEMIK', 'SOSIAL', 'KREATIF'])],
            'status' => ['sometimes', 'required', 'string', Rule::in(['DRAFT', 'AKTIF', 'ARSIP'])],
            'tanggal_pelaksanaan' => ['nullable', 'date_format:Y-m-d'],
            'dibuat_oleh' => ['missing'],
        ];
    }

    public function messages(): array
    {
        return [
            'judul.required' => 'Judul wajib diisi.',
            'judul.max' => 'Judul maksimal 180 karakter.',
            'ringkasan.max' => 'Ringkasan maksimal 255 karakter.',
            'deskripsi.required' => 'Deskripsi wajib diisi.',
            'kategori.required' => 'Kategori wajib dipilih.',
            'kategori.in' => 'Kategori harus AKADEMIK, SOSIAL, atau KREATIF.',
            'status.in' => 'Status harus DRAFT, AKTIF, atau ARSIP.',
            'tanggal_pelaksanaan.date_format' => 'Tanggal harus berformat YYYY-MM-DD.',
            'gambar.image' => 'Gambar harus berupa file JPG atau PNG.',
            'gambar.mimes' => 'Gambar harus berupa file JPG atau PNG.',
            'gambar.max' => 'Ukuran gambar maksimal 2 MB.',
            'dibuat_oleh.missing' => 'Pembuat program diisi otomatis oleh sistem.',
        ];
    }
}
