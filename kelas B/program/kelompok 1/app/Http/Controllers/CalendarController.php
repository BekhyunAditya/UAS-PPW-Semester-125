<?php

namespace App\Http\Controllers;

use App\Models\BookingRequest;
use App\Models\ScheduleOccurrence;
use App\Support\OccurrenceWindow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d'], 'room_code' => ['sometimes', 'string', 'exists:rooms,room_code']]);
        $at = now()->startOfSecond();
        $rows = ScheduleOccurrence::query()->onDate($data['date'])->where('status', '<>', ScheduleOccurrence::STATUS_CANCELLED)
            ->where(fn ($q) => $q->whereNotNull('academic_schedule_id')->orWhereHas('bookingRequests', fn ($b) => $b->where('status', BookingRequest::STATUS_APPROVED))
                ->orWhereHas('bookingRequests', fn ($b) => $b->where('status', BookingRequest::STATUS_PENDING)))
            ->with(['academicSchedule.subject', 'academicSchedule.lecturer', 'bookingRequests' => fn ($b) => $b->whereIn('status', [BookingRequest::STATUS_PENDING, BookingRequest::STATUS_APPROVED])->with('subject')])
            ->orderBy('start_time')->get();
        $result = $rows->map(function ($o) use ($at) {
            $status = OccurrenceWindow::statusAt($o, $at);
            $approved = $o->bookingRequests->firstWhere('status', BookingRequest::STATUS_APPROVED);

            return [
                'id' => $o->id, 'room_code' => $o->room_code, 'start_time' => $o->start_time, 'end_time' => $o->end_time,
                'status' => $status, 'subject' => $approved?->subject?->name ?? $o->academicSchedule?->subject?->name ?? $o->bookingRequests->first()?->subject?->name ?? 'Peminjaman mandiri',
                'lecturer_code' => $approved ? null : $o->academicSchedule?->lecturer_code,
                'lecturer' => $approved ? null : $o->academicSchedule?->lecturer?->name,
                'bookable' => $o->academic_schedule_id !== null && OccurrenceWindow::isBookable($o, $at),
                'pending' => OccurrenceWindow::startsAt($o)->gt($at) ? $o->bookingRequests->where('status', BookingRequest::STATUS_PENDING)->count() : 0,
                'occupied' => in_array($status, [ScheduleOccurrence::STATUS_PENDING_CONFIRMATION, ScheduleOccurrence::STATUS_CONFIRMED, ScheduleOccurrence::STATUS_RESERVED, ScheduleOccurrence::STATUS_IN_PROGRESS], true),
            ];
        })->values()->all();
        foreach ($result as &$row) {
            $row['conflicts'] = [];
            if ($row['pending'] > 1) {
                $row['conflicts'][] = 'Beberapa pengajuan bersaing untuk slot ini';
            }
            foreach ($result as $other) {
                if ($other['id'] === $row['id'] || $row['start_time'] >= $other['end_time'] || $other['start_time'] >= $row['end_time']) {
                    continue;
                }
                if ($row['room_code'] === $other['room_code'] && ($row['occupied'] || $row['pending']) && ($other['occupied'] || $other['pending'])) {
                    $row['conflicts'][] = ($row['occupied'] && $other['occupied'] ? 'Konflik alokasi' : 'Potensi konflik pengajuan').' #'.$other['id'];
                }
                if ($row['lecturer_code'] && $row['lecturer_code'] === $other['lecturer_code'] && $row['occupied'] && $other['occupied'] && $row['status'] !== 'RESERVED' && $other['status'] !== 'RESERVED') {
                    $row['conflicts'][] = 'Konflik dosen #'.$other['id'];
                }
            }
        }
        unset($row);

        return response()->json(['data' => array_values(array_filter($result, fn ($row) => ! isset($data['room_code']) || $row['room_code'] === $data['room_code']))])->header('Cache-Control', 'no-store');
    }
}
