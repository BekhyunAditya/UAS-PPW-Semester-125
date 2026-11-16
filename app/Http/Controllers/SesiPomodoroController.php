<?php

namespace App\Http\Controllers;

use App\Http\Controllers\JadwalController as JadwalData;
use App\Http\Controllers\TugasController as TugasData;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SesiPomodoroController extends CrudController
{
    public function __construct(
        private TugasData $tugasController,
        private JadwalData $jadwalController
    ) {
    }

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
            'jadwal_id' => ['sometimes', 'integer'],
            'durasi_menit' => ['required', 'integer', 'min:1', 'max:25'],
        ];
    }

    protected function updateRules(): array
    {
        return [
            'status' => ['required', 'in:selesai,dibatalkan'],
            'durasi_aktual_menit' => ['sometimes', 'integer', 'min:1', 'max:25'],
        ];
    }

    protected function prepareStoreData(array $data, Request $request): array
    {
        $tugas = $this->tugasController->ambilTugasById($request, $data['tugas_id']);
        if ($tugas === null) {
            throw ValidationException::withMessages([
                'tugas_id' => 'Tugas yang dipilih tidak ditemukan.',
            ]);
        }

        if (($tugas['status'] ?? null) === 'selesai') {
            throw ValidationException::withMessages([
                'tugas_id' => 'Tugas yang sudah selesai tidak dapat menerima sesi fokus baru.',
            ]);
        }

        $sisaEstimasi = (int) ($tugas['sisa_estimasi_menit'] ?? 0);
        if ($sisaEstimasi <= 0) {
            throw ValidationException::withMessages([
                'tugas_id' => 'Sisa estimasi tugas sudah habis.',
            ]);
        }

        if ((int) $data['durasi_menit'] > $sisaEstimasi) {
            throw ValidationException::withMessages([
                'durasi_menit' => 'Durasi sesi tidak boleh melebihi sisa estimasi tugas.',
            ]);
        }

        $blokJadwal = $this->jadwalController->ambilBlokUntukTugas(
            $request,
            $data['tugas_id'],
            $data['jadwal_id'] ?? null,
            true
        );

        if ($blokJadwal === null) {
            throw ValidationException::withMessages([
                'jadwal_id' => 'Sesi fokus hanya dapat dimulai ketika blok jadwal tugas sedang berlangsung.',
            ]);
        }

        if ($this->adaSesiBerjalan($request)) {
            throw ValidationException::withMessages([
                'status' => 'Masih ada sesi Pomodoro yang berjalan. Selesaikan atau batalkan sesi tersebut terlebih dahulu.',
            ]);
        }

        $batasWaktuBlok = strtotime(
            $blokJadwal['tanggal'] . ' ' . $blokJadwal['jam_selesai']
        );
        $menitTersisaBlok = $batasWaktuBlok === false
            ? 0
            : (int) floor(($batasWaktuBlok - time()) / 60);

        if ((int) $data['durasi_menit'] > $menitTersisaBlok) {
            throw ValidationException::withMessages([
                'durasi_menit' => 'Durasi sesi melebihi waktu yang tersisa pada blok jadwal.',
            ]);
        }

        $data['jadwal_id'] = $blokJadwal['id'];
        $data['judul_tugas'] = $tugas['judul'];
        $data['jenis_pekerjaan'] = $tugas['jenis_pekerjaan'] ?? 'flexible';
        $data['status'] = 'berjalan';
        $data['mulai_pada'] = now()->toDateTimeString();
        $data['selesai_pada'] = null;
        $data['durasi_aktual_menit'] = 0;

        return $data;
    }

    protected function prepareUpdateData(
        array $dataLama,
        array $dataBaru,
        Request $request
    ): array {
        if (($dataLama['status'] ?? null) !== 'berjalan') {
            throw ValidationException::withMessages([
                'status' => 'Hanya sesi yang sedang berjalan yang dapat diselesaikan atau dibatalkan.',
            ]);
        }

        $statusBaru = $dataBaru['status'];
        $data = array_merge($dataLama, $dataBaru);
        $data['selesai_pada'] = now()->toDateTimeString();

        if ($statusBaru === 'selesai') {
            $durasiRencana = (int) ($dataLama['durasi_menit'] ?? 0);
            $waktuMulai = strtotime($dataLama['mulai_pada'] ?? '');
            $durasiBerdasarkanWaktu = $waktuMulai === false
                ? $durasiRencana
                : max(1, (int) floor((time() - $waktuMulai) / 60));

            $durasiAktual = (int) (
                $dataBaru['durasi_aktual_menit'] ??
                min($durasiRencana, $durasiBerdasarkanWaktu)
            );

            if ($durasiAktual > $durasiRencana) {
                throw ValidationException::withMessages([
                    'durasi_aktual_menit' => 'Durasi aktual tidak boleh melebihi durasi sesi yang direncanakan.',
                ]);
            }

            $tugasSetelahSesi = $this->tugasController->kurangiSisaEstimasi(
                $request,
                $dataLama['tugas_id'],
                $durasiAktual
            );

            $this->jadwalController->perbaruiBlokSetelahSesiFokus(
                $request,
                $dataLama['jadwal_id'],
                $dataLama['jenis_pekerjaan'] ?? 'flexible',
                (int) ($tugasSetelahSesi['sisa_estimasi_menit'] ?? 0)
            );

            $data['durasi_aktual_menit'] = $durasiAktual;
            $data['status'] = 'selesai';
        } else {
            $data['durasi_aktual_menit'] = 0;
            $data['status'] = 'dibatalkan';
        }

        return $data;
    }

    protected function beforeDestroy(array $data, Request $request): void
    {
        if (($data['status'] ?? null) !== 'selesai') {
            return;
        }

        $durasi = (int) ($data['durasi_aktual_menit'] ?? 0);
        if ($durasi > 0 && isset($data['tugas_id'])) {
            $this->tugasController->tambahkanKembaliSisaEstimasi(
                $request,
                $data['tugas_id'],
                $durasi
            );
        }
    }

    private function adaSesiBerjalan(Request $request): bool
    {
        foreach ($this->ambilDataSesiPomodoro($request) as $sesi) {
            if (($sesi['status'] ?? null) === 'berjalan') {
                return true;
            }
        }

        return false;
    }

    /* Menyediakan riwayat sesi untuk Dashboard tanpa membuat response HTTP. */
    public function ambilDataSesiPomodoro(Request $request): array
    {
        $data = $request->session()->get($this->sessionKey(), []);
        return is_array($data) ? array_values(array_filter($data, 'is_array')) : [];
    }
}
