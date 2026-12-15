<?php

namespace App\Support;

use App\Models\ScheduleOccurrence;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class OccurrenceWindow
{
    public static function startsAt(ScheduleOccurrence $occurrence): CarbonImmutable
    {
        return CarbonImmutable::parse(
            $occurrence->occurrence_date->toDateString().' '.$occurrence->start_time,
            config('app.timezone')
        );
    }

    public static function future(Builder $query, CarbonInterface $at): Builder
    {
        return $query->where(function (Builder $query) use ($at) {
            $query->whereDate('occurrence_date', '>', $at->toDateString())
                ->orWhere(function (Builder $query) use ($at) {
                    $query->whereDate('occurrence_date', $at->toDateString())
                        ->where('start_time', '>', $at->format('H:i:s'));
                });
        });
    }

    public static function statusAt(ScheduleOccurrence $occurrence, CarbonInterface $at): string
    {
        if ($occurrence->status === ScheduleOccurrence::STATUS_CANCELLED) {
            return ScheduleOccurrence::STATUS_CANCELLED;
        }
        $end = CarbonImmutable::parse($occurrence->occurrence_date->toDateString().' '.$occurrence->end_time, config('app.timezone'));
        if ($occurrence->status === ScheduleOccurrence::STATUS_COMPLETED || $end->lte($at)) {
            return ScheduleOccurrence::STATUS_COMPLETED;
        }
        if (in_array($occurrence->status, [ScheduleOccurrence::STATUS_CONFIRMED, ScheduleOccurrence::STATUS_RESERVED, ScheduleOccurrence::STATUS_IN_PROGRESS], true)
            && self::startsAt($occurrence)->lte($at)) {
            return ScheduleOccurrence::STATUS_IN_PROGRESS;
        }
        if ($occurrence->status === ScheduleOccurrence::STATUS_PENDING_CONFIRMATION
            && $occurrence->confirmation_deadline->lt($at)) {
            return ScheduleOccurrence::STATUS_AVAILABLE;
        }

        return $occurrence->status;
    }

    public static function isBookable(ScheduleOccurrence $occurrence, CarbonInterface $at): bool
    {
        return self::statusAt($occurrence, $at) === ScheduleOccurrence::STATUS_AVAILABLE
            && self::startsAt($occurrence)->gt($at);
    }

    public static function whereStatus(Builder $query, string $status, CarbonInterface $at): Builder
    {
        $ended = fn (Builder $q) => $q->whereDate('occurrence_date', '<', $at->toDateString())
            ->orWhere(fn (Builder $q) => $q->whereDate('occurrence_date', $at->toDateString())->where('end_time', '<=', $at->format('H:i:s')));
        if ($status === ScheduleOccurrence::STATUS_CANCELLED) {
            return $query->where('status', $status);
        }
        $query->where('status', '<>', ScheduleOccurrence::STATUS_CANCELLED);
        if ($status === ScheduleOccurrence::STATUS_COMPLETED) {
            return $query->where(fn (Builder $q) => $q->where('status', $status)->orWhere($ended));
        }
        $query->where('status', '<>', ScheduleOccurrence::STATUS_COMPLETED)
            ->where(fn (Builder $q) => $q->whereDate('occurrence_date', '>', $at->toDateString())
                ->orWhere(fn (Builder $q) => $q->whereDate('occurrence_date', $at->toDateString())->where('end_time', '>', $at->format('H:i:s'))));
        if ($status === ScheduleOccurrence::STATUS_AVAILABLE) {
            return $query->where(fn (Builder $q) => $q->where('status', $status)
                ->orWhere(fn (Builder $q) => $q->where('status', ScheduleOccurrence::STATUS_PENDING_CONFIRMATION)->where('confirmation_deadline', '<', $at)));
        }
        if ($status === ScheduleOccurrence::STATUS_PENDING_CONFIRMATION) {
            return $query->where('status', $status)->where('confirmation_deadline', '>=', $at);
        }
        if ($status === ScheduleOccurrence::STATUS_IN_PROGRESS) {
            return $query->whereIn('status', [ScheduleOccurrence::STATUS_CONFIRMED, ScheduleOccurrence::STATUS_RESERVED, $status])
                ->where(fn (Builder $q) => $q->whereDate('occurrence_date', '<', $at->toDateString())
                    ->orWhere(fn (Builder $q) => $q->whereDate('occurrence_date', $at->toDateString())->where('start_time', '<=', $at->format('H:i:s'))));
        }

        return self::future($query, $at)->where('status', $status);
    }
}
