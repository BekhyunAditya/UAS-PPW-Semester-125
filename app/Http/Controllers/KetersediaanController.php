<?php
/**
 * Controller untuk mengelola ketersediaan waktu pengguna.
 *
 * Mewarisi operasi CRUD dari CrudController dan menambahkan
 * aturan khusus untuk data ketersediaan, antara lain:
 *
 * - Menyimpan tanggal ketersediaan pengguna.
 * - Menentukan jam mulai dan jam selesai.
 * - Mengatur status apakah suatu waktu masih tersedia.
 * - Menyediakan data ketersediaan untuk proses penentuan jadwal.
 *
 * Data yang dikelola Controller ini akan digunakan oleh
 * JadwalController dalam mencari waktu pengerjaan tugas.
 *
 * Struktur data dan penyimpanan masih bersifat sementara
 * sampai disesuaikan dengan rancangan Database kelompok.
 */
namespace App\Http\Controllers;

use Illuminate\Http\Request;

class KetersediaanController extends CrudController
{
    protected function sessionKey(): string
    {
        return 'ketersediaan_uji';
    }

    protected function resourceName(): string
    {
        return 'Ketersediaan waktu';
    }

    protected function storeRules(): array
    {
        return [
            // Menggunakan tanggal agar jadwal dapat dibandingkan
            // dengan deadline tugas.
            // TODO: Sesuaikan dengan struktur database tim.
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => [
                'required',
                'date_format:H:i',
                'after:jam_mulai'
            ]
        ];
    }

    protected function updateRules(): array
    {
        return [
            'tanggal' => ['sometimes', 'required', 'date'],
            'jam_mulai' => ['sometimes', 'required', 'date_format:H:i'],
            'jam_selesai' => ['sometimes', 'required', 'date_format:H:i'],
            'tersedia' => ['sometimes', 'required', 'boolean']
        ];
    }

    protected function prepareStoreData(
        array $data,
        Request $request
    ): array {
        $data['tersedia'] = true;

        return $data;
    }
}