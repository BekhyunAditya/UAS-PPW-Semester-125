<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Lapangan;
use Carbon\Carbon;

class BookingService
{
    public const STATUS_LIST = [
        'Menunggu',
        'Dikonfirmasi',
        'Dibatalkan',
        'Selesai',
    ];

    public function normalizeTime(string $time): string
    {
        return Carbon::parse($time)->format('H:i:s');
    }

    public function hasScheduleConflict(
        string $idLapangan,
        string $tanggal,
        string $jamMulai,
        string $jamSelesai,
        ?string $ignoreIdBooking = null
    ): bool {
        return Booking::where('id_lapangan', $idLapangan)
            ->whereDate('tanggal', $tanggal)
            ->where('status', '!=', 'Dibatalkan')
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai)
            ->when($ignoreIdBooking, fn ($query) => $query->where('id_booking', '!=', $ignoreIdBooking))
            ->exists();
    }

    public function calculateTotalHarga(Lapangan $lapangan, string $jamMulai, string $jamSelesai): int
    {
        $durasiMenit = Carbon::parse($jamMulai)->diffInMinutes(Carbon::parse($jamSelesai));

        return (int) round(($durasiMenit / 60) * $lapangan->harga_per_jam);
    }

    public function generateIdBooking(): string
    {
        $maxNumber = Booking::where('id_booking', 'like', 'BK%')
            ->pluck('id_booking')
            ->map(fn (string $id) => (int) substr($id, 2))
            ->max() ?? 0;

        return 'BK' . str_pad((string) ($maxNumber + 1), 3, '0', STR_PAD_LEFT);
    }
}
