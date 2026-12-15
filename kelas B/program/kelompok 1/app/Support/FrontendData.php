<?php

namespace App\Support;

use App\Models\AcademicSchedule;
use App\Models\BookingRequest;
use App\Models\ScheduleOccurrence;
use Carbon\CarbonInterface;

class FrontendData
{
    public static function occurrenceRelations(): array
    {
        return [
            'academicSchedule.subject', 'academicSchedule.lecturer',
            'bookingRequests' => fn ($query) => $query->where('status', BookingRequest::STATUS_APPROVED)->with('subject'),
        ];
    }

    public static function schedule(AcademicSchedule $schedule): array
    {
        return [
            ...$schedule->only(['id', 'subject_code', 'lecturer_code', 'room_code', 'day_of_week', 'start_time', 'end_time']),
            'subject_name' => $schedule->subject->name,
            'lecturer_name' => $schedule->lecturer->name,
            'effective_from' => $schedule->effective_from->toDateString(),
            'effective_to' => $schedule->effective_to->toDateString(),
            'occurrences_count' => $schedule->occurrences_count,
            'cancelled_at' => $schedule->cancelled_at?->toIso8601String(),
            'cancellation_reason' => $schedule->cancellation_reason,
        ];
    }

    public static function occurrence(ScheduleOccurrence $slot, CarbonInterface $at, bool $private = false, bool $canManage = false): array
    {
        $original = $slot->academicSchedule?->subject;
        $approved = $slot->bookingRequests->first();
        $subject = $approved?->subject ?? $original;
        $status = OccurrenceWindow::statusAt($slot, $at);
        $future = OccurrenceWindow::startsAt($slot)->gt($at);
        $data = [
            ...$slot->only(['id', 'academic_schedule_id', 'room_code', 'start_time', 'end_time']),
            'occurrence_date' => $slot->occurrence_date->toDateString(),
            'subject_code' => $subject?->subject_code,
            'subject_name' => $subject?->name ?? 'Peminjaman mandiri',
            'original_subject_code' => $original?->subject_code,
            'original_subject_name' => $original?->name,
            'status' => $status,
            'bookable' => $slot->academic_schedule_id !== null && OccurrenceWindow::isBookable($slot, $at),
            'independent' => $slot->academic_schedule_id === null,
        ];
        if ($private) {
            $data += [
                'confirmation_deadline' => $slot->academic_schedule_id === null ? null : $slot->confirmation_deadline->toIso8601String(),
                'can_confirm' => $canManage && $future && $status === ScheduleOccurrence::STATUS_PENDING_CONFIRMATION,
                'can_release' => $canManage && $future && in_array($status, [ScheduleOccurrence::STATUS_PENDING_CONFIRMATION, ScheduleOccurrence::STATUS_CONFIRMED], true),
            ];
        }

        return $data;
    }

    public static function bookingRelations(): array
    {
        return ['subject', 'requester:id,name', 'reviewer:id,name', 'occurrence' => fn ($query) => $query->with(self::occurrenceRelations())];
    }

    public static function booking(BookingRequest $booking, CarbonInterface $at, bool $admin): array
    {
        $data = [
            ...$booking->only(['id', 'occurrence_id', 'subject_code', 'purpose', 'status', 'rejection_reason']),
            'subject_name' => $booking->subject->name,
            'created_at' => $booking->created_at->toIso8601String(),
            'reviewed_at' => $booking->reviewed_at?->toIso8601String(),
            'occurrence' => self::occurrence($booking->occurrence, $at),
            'can_approve' => $admin && $booking->status === BookingRequest::STATUS_PENDING && OccurrenceWindow::isBookable($booking->occurrence, $at),
            'can_cancel' => ! $admin && $booking->status === BookingRequest::STATUS_PENDING,
            'can_reject' => $admin && $booking->status === BookingRequest::STATUS_PENDING,
        ];
        if ($admin) {
            $data['requester'] = $booking->requester?->only(['id', 'name']);
            $data['reviewer'] = $booking->reviewer?->only(['id', 'name']);
        }

        return $data;
    }
}
