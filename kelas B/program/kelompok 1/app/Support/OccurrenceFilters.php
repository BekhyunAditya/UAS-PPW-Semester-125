<?php

namespace App\Support;

use App\Models\ScheduleOccurrence;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OccurrenceFilters
{
    public static function apply(Request $request, Builder $query, CarbonInterface $at): Builder
    {
        $filters = $request->validate([
            'date' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'from' => ['required_with:to', 'nullable', 'date_format:Y-m-d', Rule::prohibitedIf($request->filled('date'))],
            'to' => ['required_with:from', 'nullable', 'date_format:Y-m-d', 'after_or_equal:from', Rule::prohibitedIf($request->filled('date'))],
            'room_code' => ['sometimes', 'required', 'string', 'max:255'],
            'status' => ['sometimes', 'required', Rule::in(['PENDING_CONFIRMATION', 'CONFIRMED', 'AVAILABLE', 'RESERVED', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED'])],
            'start_time' => ['required_with:end_time', 'nullable', 'date_format:H:i'],
            'end_time' => ['required_with:start_time', 'nullable', 'date_format:H:i', 'after:start_time'],
            'bookable' => ['sometimes', 'boolean'],
        ]);
        if (isset($filters['from'], $filters['to']) && CarbonImmutable::parse($filters['to'])->gt(CarbonImmutable::parse($filters['from'])->addDays(30))) {
            throw ValidationException::withMessages(['to' => 'Pilih rentang maksimal 31 hari.']);
        }
        if (isset($filters['date'])) {
            $query->onDate($filters['date']);
        } else {
            $query->whereDate('occurrence_date', '>=', $filters['from'] ?? $at->toDateString())
                ->whereDate('occurrence_date', '<=', $filters['to'] ?? $at->toDateString());
        }
        if (isset($filters['room_code'])) {
            $query->where('room_code', $filters['room_code']);
        }
        if (isset($filters['start_time'])) {
            $query->where('start_time', '<', $filters['end_time'].':00')->where('end_time', '>', $filters['start_time'].':00');
        }
        if (isset($filters['status'])) {
            OccurrenceWindow::whereStatus($query, $filters['status'], $at);
        }
        if ($request->boolean('bookable')) {
            $query->whereNotNull('academic_schedule_id');
            OccurrenceWindow::future($query, $at);
            OccurrenceWindow::whereStatus($query, ScheduleOccurrence::STATUS_AVAILABLE, $at);
        }

        return $query;
    }
}
