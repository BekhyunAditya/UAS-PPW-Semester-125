<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class KetersediaanController extends CrudController
{
    private const HARI = [
        'Monday', 'Tuesday', 'Wednesday', 'Thursday',
        'Friday', 'Saturday', 'Sunday',
    ];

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
            'jenis' => ['required', 'in:mingguan,pengecualian'],
            'hari' => ['required_if:jenis,mingguan', 'in:' . implode(',', self::HARI)],
            'tanggal' => ['required_if:jenis,pengecualian', 'date'],
            'jam_mulai' => ['nullable', 'date_format:H:i'],
            'jam_selesai' => ['nullable', 'date_format:H:i'],
            'tersedia' => ['sometimes', 'boolean'],
            'alasan' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function updateRules(): array
    {
        return [
            'jenis' => ['sometimes', 'required', 'in:mingguan,pengecualian'],
            'hari' => ['required_if:jenis,mingguan', 'in:' . implode(',', self::HARI)],
            'tanggal' => ['required_if:jenis,pengecualian', 'date'],
            'jam_mulai' => ['sometimes', 'nullable', 'date_format:H:i'],
            'jam_selesai' => ['sometimes', 'nullable', 'date_format:H:i'],
            'tersedia' => ['sometimes', 'boolean'],
            'alasan' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    protected function prepareStoreData(array $data, Request $request): array
    {
        $data = $this->normalisasiData($data);
        $this->pastikanSlotValid($data);
        $this->pastikanTidakBentrok($request, $data);

        $data['dibuat_pada'] = now()->toDateTimeString();
        return $data;
    }

    protected function prepareUpdateData(
        array $dataLama,
        array $dataBaru,
        Request $request
    ): array {
        $data = $this->normalisasiData(array_merge($dataLama, $dataBaru));
        $this->pastikanSlotValid($data);
        $this->pastikanTidakBentrok($request, $data, $dataLama['id'] ?? null);
        $data['diperbarui_pada'] = now()->toDateTimeString();

        return $data;
    }

    public function ambilDataKetersediaan(Request $request): array
    {
        $data = $request->session()->get($this->sessionKey(), []);
        return is_array($data) ? array_values(array_filter($data, 'is_array')) : [];
    }

    public function adaKetersediaan(Request $request): bool
    {
        return count($this->ambilDataKetersediaan($request)) > 0;
    }

    /**
     * Menghasilkan slot kosong pada tanggal tertentu.
     * Pengecualian tanggal menggantikan seluruh pola mingguan pada tanggal tersebut.
     */
    public function ambilSlotHarian(
        Request $request,
        string $tanggal,
        array $jadwalTerpakai = []
    ): array {
        $waktuTanggal = strtotime($tanggal);
        if ($waktuTanggal === false) {
            return [];
        }

        $tanggalNormal = date('Y-m-d', $waktuTanggal);
        $hari = date('l', $waktuTanggal);
        $semuaData = $this->ambilDataKetersediaan($request);

        $pengecualian = array_values(array_filter(
            $semuaData,
            fn (array $item): bool =>
                ($item['jenis'] ?? null) === 'pengecualian' &&
                ($item['tanggal'] ?? null) === $tanggalNormal
        ));

        if ($pengecualian !== []) {
            foreach ($pengecualian as $item) {
                if (!($item['tersedia'] ?? true)) {
                    return [];
                }
            }
            $sumberSlot = $pengecualian;
        } else {
            $sumberSlot = array_values(array_filter(
                $semuaData,
                fn (array $item): bool =>
                    ($item['jenis'] ?? 'pengecualian') === 'mingguan' &&
                    ($item['hari'] ?? null) === $hari &&
                    ($item['tersedia'] ?? true)
            ));
        }

        $slotHarian = [];
        foreach ($sumberSlot as $item) {
            if (empty($item['jam_mulai']) || empty($item['jam_selesai'])) {
                continue;
            }

            $mulai = strtotime($tanggalNormal . ' ' . $item['jam_mulai']);
            $selesai = strtotime($tanggalNormal . ' ' . $item['jam_selesai']);
            if ($mulai === false || $selesai === false || $selesai <= $mulai) {
                continue;
            }

            if ($tanggalNormal === date('Y-m-d')) {
                $mulai = max($mulai, (int) ceil(time() / 60) * 60);
            }

            if ($selesai <= $mulai) {
                continue;
            }

            $slotHarian[] = [
                'tanggal' => $tanggalNormal,
                'jam_mulai' => date('H:i', $mulai),
                'jam_selesai' => date('H:i', $selesai),
                'durasi_menit' => (int) floor(($selesai - $mulai) / 60),
                'tersedia' => true,
            ];
        }

        usort($slotHarian, fn (array $a, array $b): int =>
            strcmp($a['jam_mulai'], $b['jam_mulai'])
        );

        return $this->kurangiWaktuTerpakai($slotHarian, $jadwalTerpakai);
    }

    /** Menghitung menit bebas sampai deadline; null berarti pengguna belum mengatur ketersediaan. */
    public function hitungMenitTersediaSampaiDeadline(
        Request $request,
        string $deadline
    ): ?int {
        if (!$this->adaKetersediaan($request)) {
            return null;
        }

        $timestampDeadline = strtotime($deadline);
        if ($timestampDeadline === false) {
            return 0;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline)) {
            $timestampDeadline = strtotime($deadline . ' 23:59:59');
        }

        $jadwalTerpakai = $request->session()->get('jadwal_uji', []);
        $jadwalTerpakai = is_array($jadwalTerpakai) ? array_values(array_filter(
            $jadwalTerpakai,
            fn ($blok): bool => is_array($blok) && in_array(
                $blok['status'] ?? null,
                ['berjalan', 'selesai'],
                true
            )
        )) : [];

        $tanggalMulai = new \DateTimeImmutable(date('Y-m-d'));
        $tanggalAkhir = new \DateTimeImmutable(date('Y-m-d', $timestampDeadline));
        if ($tanggalAkhir < $tanggalMulai) {
            return 0;
        }

        $totalMenit = 0;
        for ($tanggal = $tanggalMulai; $tanggal <= $tanggalAkhir; $tanggal = $tanggal->modify('+1 day')) {
            $tanggalString = $tanggal->format('Y-m-d');
            foreach ($this->ambilSlotHarian($request, $tanggalString, $jadwalTerpakai) as $slot) {
                $akhirSlot = strtotime($tanggalString . ' ' . $slot['jam_selesai']);
                $awalSlot = strtotime($tanggalString . ' ' . $slot['jam_mulai']);
                if ($akhirSlot === false || $awalSlot === false) {
                    continue;
                }
                $akhirYangDihitung = min($akhirSlot, $timestampDeadline);
                if ($akhirYangDihitung > $awalSlot) {
                    $totalMenit += (int) floor(($akhirYangDihitung - $awalSlot) / 60);
                }
            }
        }

        return $totalMenit;
    }

    private function normalisasiData(array $data): array
    {
        $data['tersedia'] = array_key_exists('tersedia', $data)
            ? filter_var($data['tersedia'], FILTER_VALIDATE_BOOLEAN)
            : true;

        if (isset($data['hari'])) {
            $data['hari'] = ucfirst(strtolower((string) $data['hari']));
        }

        if (($data['jenis'] ?? null) === 'pengecualian' && !empty($data['tanggal'])) {
            $data['tanggal'] = date('Y-m-d', strtotime((string) $data['tanggal']));
        }

        if (($data['jenis'] ?? null) === 'mingguan') {
            $data['tanggal'] = null;
        } elseif (($data['jenis'] ?? null) === 'pengecualian') {
            $data['hari'] = null;
        }

        if (!$data['tersedia']) {
            $data['jam_mulai'] = null;
            $data['jam_selesai'] = null;
        }

        return $data;
    }

    private function pastikanSlotValid(array $data): void
    {
        if (($data['jenis'] ?? null) === 'mingguan') {
            if (!in_array($data['hari'] ?? null, self::HARI, true)) {
                throw ValidationException::withMessages([
                    'hari' => 'Hari wajib dipilih untuk ketersediaan mingguan.',
                ]);
            }
            if (!($data['tersedia'] ?? true)) {
                throw ValidationException::withMessages([
                    'tersedia' => 'Pola mingguan hanya boleh menyimpan waktu yang tersedia.',
                ]);
            }
        } elseif (($data['jenis'] ?? null) === 'pengecualian') {
            if (empty($data['tanggal']) || strtotime($data['tanggal']) === false) {
                throw ValidationException::withMessages([
                    'tanggal' => 'Tanggal pengecualian wajib diisi dengan tanggal yang valid.',
                ]);
            }
        } else {
            throw ValidationException::withMessages([
                'jenis' => 'Jenis ketersediaan harus mingguan atau pengecualian.',
            ]);
        }

        if ($data['tersedia'] ?? true) {
            if (empty($data['jam_mulai']) || empty($data['jam_selesai'])) {
                throw ValidationException::withMessages([
                    'jam_mulai' => 'Jam mulai dan jam selesai wajib diisi untuk slot tersedia.',
                ]);
            }

            if (strtotime($data['jam_selesai']) <= strtotime($data['jam_mulai'])) {
                throw ValidationException::withMessages([
                    'jam_selesai' => 'Jam selesai harus setelah jam mulai.',
                ]);
            }
        }
    }

    private function pastikanTidakBentrok(
        Request $request,
        array $data,
        int|string|null $idDiabaikan = null
    ): void {
        if (!($data['tersedia'] ?? true)) {
            return;
        }

        foreach ($this->ambilDataKetersediaan($request) as $item) {
            if ((string) ($item['id'] ?? '') === (string) $idDiabaikan) {
                continue;
            }
            if (!($item['tersedia'] ?? true) || ($item['jenis'] ?? null) !== $data['jenis']) {
                continue;
            }

            $kunciSama = $data['jenis'] === 'mingguan'
                ? ($item['hari'] ?? null) === ($data['hari'] ?? null)
                : ($item['tanggal'] ?? null) === ($data['tanggal'] ?? null);

            if (!$kunciSama || empty($item['jam_mulai']) || empty($item['jam_selesai'])) {
                continue;
            }

            $mulaiBaru = strtotime($data['jam_mulai']);
            $selesaiBaru = strtotime($data['jam_selesai']);
            $mulaiLama = strtotime($item['jam_mulai']);
            $selesaiLama = strtotime($item['jam_selesai']);

            if ($mulaiBaru < $selesaiLama && $selesaiBaru > $mulaiLama) {
                throw ValidationException::withMessages([
                    'jam_mulai' => 'Slot ketersediaan bertabrakan dengan slot lain yang sudah tersimpan.',
                ]);
            }
        }
    }

    private function kurangiWaktuTerpakai(array $slotHarian, array $jadwalTerpakai): array
    {
        $hasil = [];

        foreach ($slotHarian as $slot) {
            $tanggal = $slot['tanggal'];
            $awal = strtotime($tanggal . ' ' . $slot['jam_mulai']);
            $akhir = strtotime($tanggal . ' ' . $slot['jam_selesai']);
            if ($awal === false || $akhir === false) {
                continue;
            }

            $waktuTerpakai = [];
            foreach ($jadwalTerpakai as $jadwal) {
                if (
                    !is_array($jadwal) ||
                    ($jadwal['tanggal'] ?? null) !== $tanggal ||
                    ($jadwal['status'] ?? 'terjadwal') === 'terlewat'
                ) {
                    continue;
                }

                $mulai = strtotime($tanggal . ' ' . ($jadwal['jam_mulai'] ?? ''));
                $selesai = strtotime($tanggal . ' ' . ($jadwal['jam_selesai'] ?? ''));
                if ($mulai !== false && $selesai !== false && $selesai > $mulai) {
                    $waktuTerpakai[] = [$mulai, $selesai];
                }
            }

            usort($waktuTerpakai, fn (array $a, array $b): int => $a[0] <=> $b[0]);
            $potongan = [[$awal, $akhir]];

            foreach ($waktuTerpakai as [$mulaiPakai, $selesaiPakai]) {
                $potonganBaru = [];
                foreach ($potongan as [$awalBebas, $akhirBebas]) {
                    if ($selesaiPakai <= $awalBebas || $mulaiPakai >= $akhirBebas) {
                        $potonganBaru[] = [$awalBebas, $akhirBebas];
                        continue;
                    }

                    if ($mulaiPakai > $awalBebas) {
                        $potonganBaru[] = [$awalBebas, min($mulaiPakai, $akhirBebas)];
                    }
                    if ($selesaiPakai < $akhirBebas) {
                        $potonganBaru[] = [max($selesaiPakai, $awalBebas), $akhirBebas];
                    }
                }
                $potongan = $potonganBaru;
            }

            foreach ($potongan as [$awalBebas, $akhirBebas]) {
                if ($akhirBebas <= $awalBebas) {
                    continue;
                }
                $hasil[] = [
                    'tanggal' => $tanggal,
                    'jam_mulai' => date('H:i', $awalBebas),
                    'jam_selesai' => date('H:i', $akhirBebas),
                    'durasi_menit' => (int) floor(($akhirBebas - $awalBebas) / 60),
                    'tersedia' => true,
                ];
            }
        }

        usort($hasil, fn (array $a, array $b): int =>
            [$a['tanggal'], $a['jam_mulai']] <=> [$b['tanggal'], $b['jam_mulai']]
        );

        return $hasil;
    }
}
