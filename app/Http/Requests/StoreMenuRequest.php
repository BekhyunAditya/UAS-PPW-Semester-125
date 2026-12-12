<?php

namespace App\Http\Requests;

use App\Models\Menu;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Form Request untuk validasi tambah (POST) dan ubah (PUT/PATCH) data Menu.
 * Dipakai bersama oleh MenuApiController (API) dan AdminMenuController (Web)
 * agar aturan validasi konsisten di satu tempat (DRY).
 */
class StoreMenuRequest extends FormRequest
{
    /**
     * Defense-in-depth: hanya Admin/Dapur yang berhak mengelola katalog menu.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Aturan validasi input menu.
     * Pada metode PUT/PATCH, field bersifat 'sometimes' agar pembaruan sebagian tetap didukung.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $requiredRule = $this->isMethod('POST') ? ['required'] : ['sometimes', 'required'];

        return [
            'nama_menu' => [...$requiredRule, 'string', 'max:120'],
            'kategori' => [...$requiredRule, 'string', Rule::in(Menu::KATEGORI_LIST)],
            'deskripsi' => [...$requiredRule, 'string', 'max:1000'],
            'harga' => [...$requiredRule, 'integer', 'min:500', 'max:1000000'],
            'rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'gambar' => ['nullable', 'string', 'max:255'],
            'is_tersedia' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Pesan error validasi berbahasa Indonesia yang ramah pengguna & Postman.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_menu.required' => 'Nama menu wajib diisi.',
            'nama_menu.max' => 'Nama menu maksimal 120 karakter.',
            'kategori.required' => 'Kategori menu wajib dipilih.',
            'kategori.in' => 'Kategori harus salah satu dari: Makanan, Minuman, atau Snack.',
            'deskripsi.required' => 'Deskripsi menu wajib diisi.',
            'harga.required' => 'Harga menu wajib diisi.',
            'harga.integer' => 'Harga harus berupa bilangan bulat (Rupiah).',
            'harga.min' => 'Harga minimal Rp 500.',
            'rating.numeric' => 'Rating harus berupa angka.',
            'rating.min' => 'Rating minimal 0.',
            'rating.max' => 'Rating maksimal 5.0.',
            'is_tersedia.boolean' => 'Status ketersediaan harus bernilai true atau false.',
        ];
    }
}
