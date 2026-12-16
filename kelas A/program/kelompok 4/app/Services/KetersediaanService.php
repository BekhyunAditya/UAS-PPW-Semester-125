<?php

namespace App\Services;

use App\Models\AvailabilityException;
use App\Models\AvailabilityWeekly;
use App\Models\ScheduleBlock;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class KetersediaanService
{
    public function daftarMingguan(int $userId): Collection
    {
        return AvailabilityWeekly::query()->where('user_id', $userId)->orderBy('day_of_week')->orderBy('start_time')->get();
    }

    public function daftarPengecualian(int $userId): Collection
    {
        return AvailabilityException::query()->where('user_id', $userId)->orderBy('exception_date')->get();
    }

    public function simpanMingguan(int $userId, array $data, int|string|null $id = null): AvailabilityWeekly
    {
        $hari = $data['day_of_week'] ?? null;
        if (!in_array($hari, AvailabilityWeekly::getDays(), true)) {
            throw ValidationException::withMessages([ 'day_of_week' => 'Hari Tidak Valid.', ]);
        }

        $jamMulai = $this->normalisasiJam($data['start_time'] ?? null, 'start_time');
        $jamSelesai = $this->normalisasiJam($data['end_time'] ?? null, 'end_time');

        if ($jamSelesai <= $jamMulai) {
            throw ValidationException::withMessages([ 'end_time' => 'Jam selesai harus setelah jam mulai.', ]);
        }

        $query = AvailabilityWeekly::query()->where('user_id', $userId)->where('day_of_week', $hari);

        if ($id !== null) {
            $query->where('id', '!=', $id);
        }

        $bentrok = $query->where('start_time', '<', $jamSelesai)->where('end_time', '>', $jamMulai)->exists();

        if ($bentrok) {
            throw ValidationException::withMessages([ 'start_time' => 'Pola waktu luang bertabrakan dengan pola lain pada hari yang sama.', ]);
        }

        $pola = $id === null ? new AvailabilityWeekly() : AvailabilityWeekly::query()->where('user_id', $userId)->whereKey($id)->firstOrFail();

        $pola->user_id = $userId;
        $pola->day_of_week = $hari;
        $pola->start_time = $jamMulai;
        $pola->end_time = $jamSelesai;
        $pola->save();

        return $pola->refresh();
    }

    public function hapusMingguan(int $userId, int|string $id): bool
    {
        $pola = AvailabilityWeekly::query()->where('user_id', $userId)->whereKey($id)->first();

        return $pola ? (bool) $pola->delete() : false;
    }

    public function simpanPengecualian(int $userId, array $data, int|string|null $id = null): AvailabilityException
    {
        $tanggal = $data['exception_date'] ?? null;
        try {
            $tanggal = (new DateTimeImmutable((string) $tanggal))->format('Y-m-d');
        } catch (\Throwable) {
            throw ValidationException::withMessages([ 'exception_date' => 'Tanggal pengecualian harus berupa tanggal yang valid.', ]);
        }

        if ($tanggal < now()->toDateString()) {
            throw ValidationException::withMessages([ 'exception_date' => 'Tanggal pengecualian tidak boleh sebelum hari ini.', ]);
        }

        $tersedia = filter_var( $data['is_available'] ?? true, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE );

        if ($tersedia === null) {
            throw ValidationException::withMessages([ 'is_available' => 'Status ketersediaan harus berupa nilai boolean.', ]);
        }

        $jamMulai = null;
        $jamSelesai = null;

        if ($tersedia) {
            $jamMulai = $this->normalisasiJam($data['start_time'] ?? null, 'start_time');
            $jamSelesai = $this->normalisasiJam($data['end_time'] ?? null, 'end_time');

            if ($jamSelesai <= $jamMulai) {
                throw ValidationException::withMessages([ 'end_time' => 'Jam selesai harus setelah jam mulai.', ]);
            }
        }

        $pengecualianTanggalLain = AvailabilityException::query()->where('user_id', $userId)->whereDate('exception_date', $tanggal);

        if ($id !== null) {
            $pengecualianTanggalLain->where('id', '!=', $id);
        }

        if ($pengecualianTanggalLain->exists()) {
            throw ValidationException::withMessages([ 'exception_date' => 'Tanggal tersebut sudah memiliki pengecualian ketersediaan.', ]);
        }

        $pengecualian = $id === null ? AvailabilityException::query()->firstOrNew([ 'user_id' => $userId, 'exception_date' => $tanggal, ]) 
                        : AvailabilityException::query()->where('user_id', $userId)->whereKey($id)->firstOrFail();

        $pengecualian->user_id = $userId;
        $pengecualian->exception_date = $tanggal;
        $pengecualian->is_available = $tersedia;
        $pengecualian->start_time = $jamMulai;
        $pengecualian->end_time = $jamSelesai;
        $pengecualian->reason = $data['reason'] ?? null;
        $pengecualian->save();

        return $pengecualian->refresh();
    }

    public function hapusPengecualian(int $userId, int|string $id): bool
    {
        $pengecualian = AvailabilityException::query()->where('user_id', $userId)->whereKey($id)->first();

        return $pengecualian ? (bool) $pengecualian->delete() : false;
    }

    public function ambilSlotHarian( int $userId, string $tanggal, ?array $blokTerpakai = null, bool $abaikanPengecualian = false ): array {
        try {
            $tanggalObjek = new DateTimeImmutable($tanggal);
        } catch (\Throwable) {
            return [];
        }

        $tanggalNormal = $tanggalObjek->format('Y-m-d');
        $awalHari = new DateTimeImmutable($tanggalNormal . ' 00:00:00');
        $akhirHari = new DateTimeImmutable($tanggalNormal . ' 23:59:59');

        if ($blokTerpakai === null) {
            $blokTerpakai = ScheduleBlock::query()->where('user_id', $userId)->whereIn('block_status', ['Terjadwal', 'Berjalan', 'Selesai'])
                            ->where('start_time', '<', $akhirHari)
                            ->where('end_time', '>', $awalHari)
                            ->get()
                            ->all();
        }

        $pengecualian = AvailabilityException::query()->where('user_id', $userId)->whereDate('exception_date', $tanggalNormal)->first();

        $sumberSlot = [];

        if ($pengecualian !== null) {
            if (!$pengecualian->is_available) {
                if (!$abaikanPengecualian) {
                    return [];
                }

                $hari = (int) $tanggalObjek->format('N');
                $sumberSlot = AvailabilityWeekly::query()->where('user_id', $userId)->where('day_of_week', $hari)->orderBy('start_time')->get()->map(fn (AvailabilityWeekly $pola)
                                : array => 
                            [
                                'start_time' => $pola->start_time,
                                'end_time' => $pola->end_time,
                            ])->all();

                if ($sumberSlot === []) {
                    $sumberSlot[] = [
                        'start_time' => '19:00:00',
                        'end_time' => '22:00:00',
                    ];
                }
            } else {
                $sumberSlot[] = [
                    'start_time' => $pengecualian->start_time,
                    'end_time' => $pengecualian->end_time,
                ];
            }
        } else {
            $hari = (int) $tanggalObjek->format('N');

            $sumberSlot = AvailabilityWeekly::query()->where('user_id', $userId)->where('day_of_week', $hari)->orderBy('start_time')->get()->map(fn (AvailabilityWeekly $pola)
                            : array => 
                        [
                            'start_time' => $pola->start_time,
                            'end_time' => $pola->end_time,
                        ])->all();
        }

        $slotHarian = [];
        $sekarang = new DateTimeImmutable();
        $tanggalHariIni = $sekarang->format('Y-m-d');

        foreach ($sumberSlot as $slot) {
            $mulai = new DateTimeImmutable($tanggalNormal . ' ' . $slot['start_time']);
            $selesai = new DateTimeImmutable($tanggalNormal . ' ' . $slot['end_time']);

            if ($tanggalNormal === $tanggalHariIni && $mulai < $sekarang) {
                $mulai = $sekarang;
            }

            if ($selesai > $mulai) {
                $slotHarian[] = ['start' => $mulai, 'end' => $selesai];
            }
        }

        return $this->kurangiBlokTerpakai($slotHarian, $blokTerpakai);
    }

    public function hitungTotalMenitLuangSampaiDeadline( int $userId, DateTimeInterface|string $deadline, int|string|null $taskId = null ): int {
        $deadlineObjek = $deadline instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($deadline) : new DateTimeImmutable($deadline);

        if ($deadlineObjek->format('H:i:s') === '00:00:00') {
            $deadlineObjek = $deadlineObjek->setTime(23, 59, 59);
        }

        $tanggalMulai = new DateTimeImmutable(date('Y-m-d'));
        $tanggalAkhir = new DateTimeImmutable($deadlineObjek->format('Y-m-d'));

        if ($deadlineObjek < new DateTimeImmutable()) {
            return 0;
        }

        $blokTerpakai = ScheduleBlock::query()->where('user_id', $userId)->whereIn('block_status', ['Terjadwal', 'Berjalan', 'Selesai'])->get()
                        ->filter(function (ScheduleBlock $blok) use ($taskId): bool {
                return $taskId === null || (string) $blok->task_id !== (string) $taskId;
            })->values()->all();

        $totalMenit = 0;

        for ( $tanggal = $tanggalMulai; $tanggal <= $tanggalAkhir; $tanggal = $tanggal->modify('+1 day') ) {
            foreach ( $this->ambilSlotHarian($userId, $tanggal->format('Y-m-d'), $blokTerpakai) as $slot ) {
                $akhirSlot = $slot['end'] < $deadlineObjek ? $slot['end'] : $deadlineObjek;
                if ($akhirSlot > $slot['start']) {
                    $totalMenit += (int) floor( ($akhirSlot->getTimestamp() - $slot['start']->getTimestamp()) / 60 );
                }
            }
        }

        return $totalMenit;
    }

    private function kurangiBlokTerpakai(array $slotHarian, array $blokTerpakai): array
    {
        $hasil = [];

        foreach ($slotHarian as $slot) {
            $potongan = [[$slot['start'], $slot['end']]];

            foreach ($blokTerpakai as $blok) {
                $mulaiBlok = $this->tanggalWaktu($blok, 'start_time', 'start');
                $selesaiBlok = $this->tanggalWaktu($blok, 'end_time', 'end');

                if ($mulaiBlok === null || $selesaiBlok === null) {
                    continue;
                }

                $potonganBaru = [];

                foreach ($potongan as [$awalKosong, $akhirKosong]) {
                    if ($selesaiBlok <= $awalKosong || $mulaiBlok >= $akhirKosong) {
                        $potonganBaru[] = [$awalKosong, $akhirKosong];
                        continue;
                    }

                    if ($mulaiBlok > $awalKosong) {
                        $potonganBaru[] = [$awalKosong, $mulaiBlok];
                    }

                    if ($selesaiBlok < $akhirKosong) {
                        $potonganBaru[] = [$selesaiBlok, $akhirKosong];
                    }
                }

                $potongan = $potonganBaru;
                if ($potongan === []) {
                    break;
                }
            }

            foreach ($potongan as [$awal, $akhir]) {
                if ($akhir > $awal) {
                    $hasil[] = ['start' => $awal, 'end' => $akhir];
                }
            }
        }

        usort( $hasil, fn (array $a, array $b): int => $a['start'] <=> $b['start'] );

        return $hasil;
    }

    private function tanggalWaktu(mixed $data, string $field, string $fallback): ?DateTimeImmutable
    {
        $nilai = is_array($data) ? ($data[$field] ?? $data[$fallback] ?? null) : ($data->{$field} ?? null);

        if ($nilai instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($nilai);
        }

        if (!is_string($nilai) || trim($nilai) === '') {
            return null;
        }

        try {
            return new DateTimeImmutable($nilai);
        } catch (\Throwable) {
            return null;
        }
    }

    private function normalisasiJam(mixed $jam, string $field): string
    {
        if (!is_string($jam) || !preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $jam)) {
            throw ValidationException::withMessages([ $field => 'Waktu harus menggunakan format HH:MM.', ]);
        }

        return $jam . ':00';
    }
}