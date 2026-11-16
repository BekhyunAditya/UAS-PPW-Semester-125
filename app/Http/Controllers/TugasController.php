<?php

namespace App\Http\Controllers;

use App\Http\Controllers\KetersediaanController as KetersediaanData;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TugasController extends CrudController
{
    public function __construct(
        private KetersediaanData $ketersediaanController
    ) {}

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
            'mata_kuliah' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'deadline' => ['required', 'date'],
            'estimasi_menit' => ['required', 'integer', 'min:1'],
            'jenis_pekerjaan' => ['required', 'in:sprint,Sprint,flexible,Flexible'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function updateRules(): array
    {
        return [
            'judul' => ['sometimes', 'required', 'string', 'max:255'],
            'mata_kuliah' => ['sometimes', 'required', 'string', 'max:100'],
            'deskripsi' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'deadline' => ['sometimes', 'required', 'date'],
            'estimasi_menit' => ['sometimes', 'required', 'integer', 'min:1'],
            'jenis_pekerjaan' => ['sometimes', 'required', 'in:sprint,Sprint,flexible,Flexible'],
            'catatan' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'status' => ['sometimes', 'required', 'in:belum_terjadwalkan,selesai'],
        ];
    }

    protected function prepareStoreData(array $data, Request $request): array
    {
        $data['jenis_pekerjaan'] = strtolower($data['jenis_pekerjaan']);
        $data['sisa_estimasi_menit'] = (int) $data['estimasi_menit'];
        $data['status'] = 'belum_terjadwalkan';
        $data['dibuat_pada'] = now()->toDateTimeString();
        $data['diperbarui_pada'] = now()->toDateTimeString();

        return array_merge($data, $this->hitungPenilaian($request, $data));
    }

    protected function prepareUpdateData(
        array $dataLama,
        array $dataBaru,
        Request $request
    ): array {
        $data = array_merge($dataLama, $dataBaru);
        $estimasiLama = (int) ($dataLama['estimasi_menit'] ?? 0);
        $estimasiBaru = (int) ($data['estimasi_menit'] ?? $estimasiLama);
        $sisaLama = (int) ($dataLama['sisa_estimasi_menit'] ?? $estimasiLama);

        if (array_key_exists('estimasi_menit', $dataBaru)) {
            $perubahanEstimasi = $estimasiBaru - $estimasiLama;
            $data['sisa_estimasi_menit'] = max(0, $sisaLama + $perubahanEstimasi);
        }

        $memintaSelesai = ($data['status'] ?? null) === 'selesai';
        $memintaBukaKembali = ($dataBaru['status'] ?? null) === 'belum_terjadwalkan';

        if ($memintaSelesai) {
            $data['sisa_estimasi_menit'] = 0;
        } elseif (($dataLama['status'] ?? null) === 'selesai' && $memintaBukaKembali) {
            // Tugas yang sudah selesai hanya dibuka kembali jika pengguna
            // secara eksplisit mengirim status belum_terjadwalkan.
            $data['sisa_estimasi_menit'] = $estimasiBaru;
        } elseif (($dataLama['status'] ?? null) === 'selesai') {
            // Mengubah judul/catatan tugas selesai tidak otomatis membukanya kembali.
            $data['status'] = 'selesai';
            $data['sisa_estimasi_menit'] = 0;
        } elseif (
            array_key_exists('deadline', $dataBaru) ||
            array_key_exists('estimasi_menit', $dataBaru) ||
            array_key_exists('jenis_pekerjaan', $dataBaru) ||
            $memintaBukaKembali
        ) {
            $data['status'] = 'belum_terjadwalkan';
        }

        $data['jenis_pekerjaan'] = strtolower($data['jenis_pekerjaan']);
        $data['diperbarui_pada'] = now()->toDateTimeString();

        if (($data['status'] ?? null) !== 'selesai') {
            $data = array_merge($data, $this->hitungPenilaian($request, $data));
        }

        return $data;
    }

    protected function prepareResponseData(array $data): array
    {
        $data['sisa_estimasi_menit'] = (int) (
            $data['sisa_estimasi_menit'] ?? $data['estimasi_menit'] ?? 0
        );

        $data['prioritas'] = $data['prioritas'] ?? 'rendah';
        $data['rasio_beban_persen'] = $data['rasio_beban_persen'] ?? null;
        $data['skor_urgensi'] = $data['skor_urgensi'] ?? $this->hitungSkorUrgensi($data);

        return $data;
    }

    protected function prepareList(array $data): array
    {
        $data = array_values(array_filter($data, 'is_array'));

        usort($data, function (array $a, array $b): int {
            $peringkat = ['tinggi' => 3, 'sedang' => 2, 'rendah' => 1];
            $prioritasA = $peringkat[$a['prioritas'] ?? 'rendah'] ?? 1;
            $prioritasB = $peringkat[$b['prioritas'] ?? 'rendah'] ?? 1;

            if ($prioritasA !== $prioritasB) {
                return $prioritasB <=> $prioritasA;
            }

            $deadlineA = $this->waktuDeadline($a['deadline'] ?? null);
            $deadlineB = $this->waktuDeadline($b['deadline'] ?? null);

            if ($deadlineA !== $deadlineB) {
                return $deadlineA <=> $deadlineB;
            }

            return ($b['rasio_beban_persen'] ?? 0) <=> ($a['rasio_beban_persen'] ?? 0);
        });

        return $data;
    }

    /*
     * Menghitung ulang prioritas dan rasio beban saat jadwal dibangun ulang.
     * Prioritas adalah hasil perhitungan sistem, bukan input pengguna.
     */
    public function hitungUlangPenilaian(Request $request): array
    {
        $daftarTugas = $request->session()->get($this->sessionKey(), []);
        $daftarTugas = is_array($daftarTugas) ? $daftarTugas : [];

        foreach ($daftarTugas as $index => $tugas) {
            if (!is_array($tugas) || ($tugas['status'] ?? null) === 'selesai') {
                continue;
            }

            $daftarTugas[$index] = array_merge(
                $tugas,
                $this->hitungPenilaian($request, $tugas)
            );
            $daftarTugas[$index]['status'] = 'belum_terjadwalkan';
        }

        $request->session()->put($this->sessionKey(), array_values($daftarTugas));

        return $this->ambilDataTugas($request);
    }

    public function ambilDataTugas(Request $request): array
    {
        $data = $request->session()->get($this->sessionKey(), []);
        $data = is_array($data) ? $data : [];
        $data = $this->prepareList($data);

        return array_map(
            fn (array $tugas): array => $this->prepareResponseData($tugas),
            $data
        );
    }

    public function ambilTugasById(Request $request, int|string $id): ?array
    {
        foreach ($this->ambilDataTugas($request) as $tugas) {
            if ((string) ($tugas['id'] ?? '') === (string) $id) {
                return $tugas;
            }
        }

        return null;
    }

    /*
     * Mengurangi estimasi tersisa setelah sesi fokus berhasil diselesaikan.
     * Status tugas tidak otomatis diubah menjadi selesai.
     */
    public function kurangiSisaEstimasi(
        Request $request,
        int|string $id,
        int $durasiMenit
    ): array {
        $daftarTugas = $request->session()->get($this->sessionKey(), []);
        $daftarTugas = is_array($daftarTugas) ? $daftarTugas : [];

        foreach ($daftarTugas as $index => $tugas) {
            if ((string) ($tugas['id'] ?? '') !== (string) $id) {
                continue;
            }

            if (($tugas['status'] ?? null) === 'selesai') {
                throw ValidationException::withMessages([
                    'tugas_id' => 'Tugas yang sudah selesai tidak menerima sesi fokus baru.',
                ]);
            }

            $sisa = (int) ($tugas['sisa_estimasi_menit'] ?? $tugas['estimasi_menit'] ?? 0);
            $daftarTugas[$index]['sisa_estimasi_menit'] = max(0, $sisa - $durasiMenit);
            $daftarTugas[$index]['diperbarui_pada'] = now()->toDateTimeString();
            $daftarTugas[$index] = array_merge(
                $daftarTugas[$index],
                $this->hitungPenilaian($request, $daftarTugas[$index])
            );

            $request->session()->put($this->sessionKey(), array_values($daftarTugas));

            return $this->prepareResponseData($daftarTugas[$index]);
        }

        throw ValidationException::withMessages([
            'tugas_id' => 'Tugas tidak ditemukan.',
        ]);
    }

    /* Mengembalikan estimasi tersisa ketika riwayat sesi selesai dihapus. */
    public function tambahkanKembaliSisaEstimasi(
        Request $request,
        int|string $id,
        int $durasiMenit
    ): void {
        $daftarTugas = $request->session()->get($this->sessionKey(), []);
        $daftarTugas = is_array($daftarTugas) ? $daftarTugas : [];

        foreach ($daftarTugas as $index => $tugas) {
            if ((string) ($tugas['id'] ?? '') !== (string) $id) {
                continue;
            }

            if (($tugas['status'] ?? null) !== 'selesai') {
                $estimasi = (int) ($tugas['estimasi_menit'] ?? 0);
                $sisa = (int) ($tugas['sisa_estimasi_menit'] ?? $estimasi);
                $daftarTugas[$index]['sisa_estimasi_menit'] = min(
                    $estimasi,
                    $sisa + max(0, $durasiMenit)
                );
                $daftarTugas[$index]['diperbarui_pada'] = now()->toDateTimeString();
                $daftarTugas[$index] = array_merge(
                    $daftarTugas[$index],
                    $this->hitungPenilaian($request, $daftarTugas[$index])
                );
            }
            break;
        }

        $request->session()->put($this->sessionKey(), array_values($daftarTugas));
    }

    /** Memperbarui status hasil proses penjadwalan tanpa mengubah tugas selesai. */
    public function perbaruiStatusPenjadwalan(
        Request $request,
        int|string $id,
        string $status
    ): void {
        $daftarTugas = $request->session()->get($this->sessionKey(), []);
        $daftarTugas = is_array($daftarTugas) ? $daftarTugas : [];

        foreach ($daftarTugas as $index => $tugas) {
            if ((string) ($tugas['id'] ?? '') === (string) $id) {
                if (($tugas['status'] ?? null) !== 'selesai') {
                    $daftarTugas[$index]['status'] = $status;
                    $daftarTugas[$index]['diperbarui_pada'] = now()->toDateTimeString();
                }
                break;
            }
        }

        $request->session()->put($this->sessionKey(), array_values($daftarTugas));
    }

    private function hitungPenilaian(Request $request, array $tugas): array
    {
        $deadline = $this->waktuDeadline($tugas['deadline'] ?? null);
        $sisaEstimasi = (int) (
            $tugas['sisa_estimasi_menit'] ?? $tugas['estimasi_menit'] ?? 0
        );
        $hariIni = strtotime(date('Y-m-d'));
        $selisihHari = $deadline === PHP_INT_MAX
            ? PHP_INT_MAX
            : (int) floor(($deadline - $hariIni) / 86400);

        $adaKetersediaan = $this->ketersediaanController->adaKetersediaan($request);
        $menitTersedia = $adaKetersediaan
            ? $this->ketersediaanController->hitungMenitTersediaSampaiDeadline(
                $request,
                $tugas['deadline']
            )
            : null;

        $rasio = null;
        if ($menitTersedia !== null) {
            $rasio = $menitTersedia > 0
                ? round(($sisaEstimasi / $menitTersedia) * 100, 2)
                : ($sisaEstimasi > 0 ? 100.0 : 0.0);
        }

        if ($selisihHari <= 2 || ($rasio !== null && $rasio >= 75)) {
            $prioritas = 'tinggi';
        } elseif ($selisihHari <= 7 || ($rasio !== null && $rasio >= 40)) {
            $prioritas = 'sedang';
        } else {
            $prioritas = 'rendah';
        }

        $berisiko = $deadline < time() || (
            $menitTersedia !== null && $sisaEstimasi > $menitTersedia
        );

        return [
            'prioritas' => $prioritas,
            'rasio_beban_persen' => $rasio,
            'menit_tersedia_sampai_deadline' => $menitTersedia,
            'skor_urgensi' => $this->hitungSkorUrgensi([
                'prioritas' => $prioritas,
                'rasio_beban_persen' => $rasio,
                'deadline' => $tugas['deadline'] ?? null,
            ]),
            'status' => ($tugas['status'] ?? null) === 'selesai'
                ? 'selesai'
                : ($berisiko ? 'berisiko_deadline' : ($tugas['status'] ?? 'belum_terjadwalkan')),
        ];
    }

    private function hitungSkorUrgensi(array $tugas): int
    {
        $peringkat = ['tinggi' => 300, 'sedang' => 200, 'rendah' => 100];
        $skorPrioritas = $peringkat[$tugas['prioritas'] ?? 'rendah'] ?? 100;
        $rasio = min(100, (float) ($tugas['rasio_beban_persen'] ?? 0));
        $deadline = $this->waktuDeadline($tugas['deadline'] ?? null);
        $hariIni = strtotime(date('Y-m-d'));
        $hariTersisa = $deadline === PHP_INT_MAX
            ? 365
            : (int) floor(($deadline - $hariIni) / 86400);

        $skorDeadline = max(0, 30 - max(0, $hariTersisa));

        return (int) round($skorPrioritas + $rasio + $skorDeadline);
    }

    private function waktuDeadline(mixed $deadline): int
    {
        if (!is_string($deadline) || trim($deadline) === '') {
            return PHP_INT_MAX;
        }

        $waktu = strtotime($deadline);
        if ($waktu === false) {
            return PHP_INT_MAX;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline)) {
            return strtotime($deadline . ' 23:59:59');
        }

        return $waktu;
    }
}
