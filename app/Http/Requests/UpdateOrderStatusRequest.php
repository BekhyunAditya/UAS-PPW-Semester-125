<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Form Request untuk validasi pembaruan status antrean oleh Admin/Dapur.
 * Validasi urutan transisi (tidak boleh mundur/lompat) diperiksa lebih lanjut
 * di Controller melalui $order->canTransitionTo($status).
 */
class UpdateOrderStatusRequest extends FormRequest
{
    /**
     * Defense-in-depth: hanya Admin/Dapur yang berhak memajukan status antrean.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Status target yang diperbolehkan untuk aksi update dapur.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                Rule::in([
                    Order::STATUS_DISIAPKAN,
                    Order::STATUS_SIAP_DIAMBIL,
                    Order::STATUS_SELESAI,
                ]),
            ],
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
            'status.required' => 'Status target wajib diisi.',
            'status.in' => 'Status target harus salah satu dari: disiapkan, siap_diambil, atau selesai.',
        ];
    }
}
