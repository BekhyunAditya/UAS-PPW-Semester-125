<?php

namespace App\Support;

use App\Models\Room;
use App\Models\ScheduleOccurrence;
use Illuminate\Database\Eloquent\Builder;

class RoomAllocation
{
    public static function lock(string $room): void
    {
        Room::query()->lockForUpdate()->findOrFail($room);
    }

    public static function overlap(string $room, string $date, string $start, string $end): Builder
    {
        return ScheduleOccurrence::query()->where('room_code', $room)->onDate($date)
            ->where('start_time', '<', $end)->where('end_time', '>', $start)
            ->where('status', '<>', ScheduleOccurrence::STATUS_CANCELLED);
    }

    // Slot lepas dari jadwal tetap memakai alur lama; slot mandiri harus benar-benar di luar jadwal.
    public static function freeConflict(string $room, string $date, string $start, string $end): bool
    {
        return self::overlap($room, $date, $start, $end)
            ->where(fn ($q) => $q->whereNotNull('academic_schedule_id')->orWhereIn('status', [ScheduleOccurrence::STATUS_RESERVED, ScheduleOccurrence::STATUS_IN_PROGRESS]))
            ->lockForUpdate()->first() !== null;
    }

    public static function approvalConflict(ScheduleOccurrence $slot): bool
    {
        return self::overlap($slot->room_code, $slot->occurrence_date->toDateString(), $slot->start_time, $slot->end_time)
            ->where('id', '<>', $slot->id)
            ->where(fn ($q) => $q->whereNotNull('academic_schedule_id')
                ->orWhereIn('status', [ScheduleOccurrence::STATUS_RESERVED, ScheduleOccurrence::STATUS_IN_PROGRESS]))
            ->lockForUpdate()->first() !== null;
    }
}
