<?php
/**
 * Controller untuk mengelola sesi Pomodoro berdasarkan tugas.
 *
 * Mewarisi operasi CRUD dari CrudController dan menambahkan
 * proses khusus untuk:
 *
 * - Menghubungkan sesi Pomodoro dengan tugas melalui tugas_id.
 * - Memeriksa keberadaan tugas yang dipilih.
 * - Menentukan rekomendasi durasi berdasarkan jenis pengerjaan
 *   Sprint atau Flexible.
 * - Mengatur status sesi Pomodoro, seperti belum dimulai,
 *   berjalan, selesai, dan dibatalkan.
 *
 * Controller ini mengelola data sesi, bukan menjalankan
 * hitung mundur timer Pomodoro di browser.
 *
 * Ketentuan durasi dan hubungan data nantinya perlu disesuaikan
 * dengan kesepakatan tim Model/Database dan REST API.
 */
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SesiPomodoroController extends CrudController
{
    protected function sessionKey(): string
    {
        return 'pomodoro_uji';
    }

    protected function resourceName(): string
    {
        return 'Sesi Pomodoro';
    }

    protected function storeRules(): array
    {
        return [
            'tugas_id' => ['required', 'integer'],

            // Durasi boleh dikirim secara manual.
            // Jika tidak dikirim, sistem memberikan rekomendasi.
            'durasi_menit' => ['sometimes', 'integer', 'min:1', 'max:180']
        ];
    }

    protected function updateRules(): array
    {
        return [
            'durasi_menit' => ['sometimes', 'required', 'integer', 'min:1', 'max:180'],
            'status' => [
                'sometimes',
                'required',
                'in:belum_dimulai,berjalan,selesai,dibatalkan'
            ]
        ];
    }

    protected function prepareStoreData(
        array $data,
        Request $request
    ): array {
        $daftarTugas = $request->session()->get('tugas_uji', []);
        
        $tugasDitemukan = null;

        foreach ($daftarTugas as $tugas) {
            if ((int) $tugas['id'] === (int) $data['tugas_id']) {
                $tugasDitemukan = $tugas;
                break;
            }
        }

        if ($tugasDitemukan === null) {
            throw ValidationException::withMessages([
                'tugas_id' => 'Tugas yang dipilih tidak ditemukan.'
            ]);
        }

        // TODO: Konfirmasi durasi Sprint dan Flexible dengan tim.
        $durasi = $tugasDitemukan['jenis_pekerjaan'] === 'sprint'
            ? 25
            : 50;

        $data['durasi_menit'] = $data['durasi_menit'] ?? min(
            $durasi,
            $tugasDitemukan['estimasi_menit']
        );

        $data['status'] = 'belum_dimulai';

        // Data ini hanya untuk membantu response sementara.
        // Nanti hubungan tugas diambil melalui Eloquent Relationship.
        $data['judul_tugas'] = $tugasDitemukan['judul'];

        return $data;
    }
}