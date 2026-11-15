<?php
/**
 * Controller untuk mengelola data tugas pengguna.
 *
 * Mewarisi operasi CRUD dari CrudController, dengan penyesuaian
 * khusus untuk kebutuhan pengelolaan tugas, antara lain:
 *
 * - Mengatur data judul, deskripsi, prioritas, deadline,
 *   jenis pengerjaan, estimasi waktu, dan status tugas.
 * - Memberikan status awal ketika tugas dibuat.
 * - Menghitung skor urgensi berdasarkan prioritas dan deadline.
 * - Mengurutkan daftar tugas berdasarkan tingkat urgensinya.
 *
 * Setiap tugas dikelola menggunakan ID agar sistem dapat
 * mengenali data yang ingin ditampilkan, diperbarui, atau dihapus.
 *
 * Penyimpanan saat ini masih menggunakan Session sementara.
 */
namespace App\Http\Controllers;

use Illuminate\Http\Request;

class TugasController extends CrudController
{
    protected function sessionKey(): string
    {
        return 'tugas_uji';
    }

    protected function resourceName(): string
    {
        return 'Tugas';
    }

    protected function storeRules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'prioritas' => ['required', 'integer', 'min:1', 'max:5'],
            'deadline' => ['required', 'date'],

            // TODO: Sesuaikan pilihan jenis pekerjaan dengan kesepakatan tim.
            'jenis_pekerjaan' => ['required', 'in:sprint,flexible'],

            'estimasi_menit' => ['required', 'integer', 'min:1']
        ];
    }

    protected function updateRules(): array
    {
        return [
            'judul' => ['sometimes', 'required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'prioritas' => ['sometimes', 'required', 'integer', 'min:1', 'max:5'],
            'deadline' => ['sometimes', 'required', 'date'],
            'jenis_pekerjaan' => ['sometimes', 'required', 'in:sprint,flexible'],
            'estimasi_menit' => ['sometimes', 'required', 'integer', 'min:1'],
            'status' => [
                'sometimes',
                'required',
                'in:belum_selesai,dikerjakan,selesai'
            ]
        ];
    }

    protected function prepareStoreData(
        array $data,
        Request $request
    ): array {
        $data['status'] = 'belum_selesai';

        return $data;
    }

    protected function prepareResponseData(array $data): array
    {
        $data['skor_urgensi'] = $this->hitungSkorUrgensi($data);

        return $data;
    }

    protected function prepareList(array $data): array
    {
        usort($data, function ($a, $b) {
            $skorA = $this->hitungSkorUrgensi($a);
            $skorB = $this->hitungSkorUrgensi($b);

            if ($skorA !== $skorB) {
                return $skorB <=> $skorA;
            }

            return strtotime($a['deadline']) <=> strtotime($b['deadline']);
        });

        return $data;
    }

    private function hitungSkorUrgensi(array $tugas): int
    {
        $prioritas = (int) $tugas['prioritas'];

        $deadline = strtotime($tugas['deadline']);
        $hariIni = strtotime(date('Y-m-d'));

        $selisihHari = (int) floor(
            ($deadline - $hariIni) / 86400
        );

        $skorPrioritas = $prioritas * 8;

        if ($selisihHari < 0) {
            $skorDeadline = 60;
        } elseif ($selisihHari === 0) {
            $skorDeadline = 55;
        } elseif ($selisihHari <= 1) {
            $skorDeadline = 45;
        } elseif ($selisihHari <= 3) {
            $skorDeadline = 35;
        } elseif ($selisihHari <= 7) {
            $skorDeadline = 20;
        } else {
            $skorDeadline = 10;
        }

        return min($skorPrioritas + $skorDeadline, 100);
    }
    
}