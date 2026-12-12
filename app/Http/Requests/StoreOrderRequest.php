<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Form Request untuk validasi checkout pesanan preorder.
 * Catatan keamanan: klien HANYA mengirim `menu_id` dan `qty`;
 * harga satuan dan total_harga WAJIB dihitung ulang di server dari tabel `menus`.
 */
class StoreOrderRequest extends FormRequest
{
    /**
     * Defense-in-depth: hanya akun Pembeli yang dapat membuat pesanan preorder.
     */
    public function authorize(): bool
    {
        return $this->user()?->isPembeli() ?? false;
    }

    /**
     * Aturan validasi payload checkout (baik dari REST API maupun Fetch API Web).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'pickup_time' => ['required', 'string', Rule::in(Order::PICKUP_TIMES)],
            'catatan' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.menu_id' => ['required', 'integer', 'distinct', 'exists:menus,id'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:50'],
        ];
    }

    /**
     * Pesan error validasi berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pickup_time.required' => 'Waktu pengambilan (pickup time) wajib dipilih.',
            'pickup_time.in' => 'Pilihan pickup time tidak valid. Gunakan jadwal istirahat/pulang resmi kantin.',
            'catatan.max' => 'Catatan dapur maksimal 500 karakter.',
            'items.required' => 'Keranjang pesanan tidak boleh kosong.',
            'items.array' => 'Format daftar item pesanan tidak valid.',
            'items.min' => 'Minimal pilih 1 menu untuk melakukan preorder.',
            'items.max' => 'Maksimal 50 jenis menu dalam satu pesanan.',
            'items.*.menu_id.required' => 'ID menu pada setiap item wajib diisi.',
            'items.*.menu_id.integer' => 'ID menu harus berupa angka.',
            'items.*.menu_id.distinct' => 'Menu yang sama tidak boleh dikirim dua kali; gabungkan jumlah qty-nya.',
            'items.*.menu_id.exists' => 'Salah satu menu yang dipilih tidak ditemukan di katalog.',
            'items.*.qty.required' => 'Jumlah (qty) pada setiap item wajib diisi.',
            'items.*.qty.integer' => 'Jumlah (qty) harus berupa bilangan bulat.',
            'items.*.qty.min' => 'Jumlah minimal setiap menu adalah 1.',
            'items.*.qty.max' => 'Jumlah maksimal per menu adalah 50 porsi.',
        ];
    }
}
