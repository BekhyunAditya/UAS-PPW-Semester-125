<?php

namespace App\Http\Controllers;

use App\Models\AcademicSchedule;
use App\Models\BookingRequest;
use App\Models\Room;
use App\Models\ScheduleOccurrence;
use App\Support\FrontendData;
use App\Support\OccurrenceWindow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $at = now()->startOfSecond();
        $today = $at->toDateString();

        if ($user->isAdmin()) {
            $available = OccurrenceWindow::future(ScheduleOccurrence::query()->publicVisible()->onDate($today), $at);
            $availableToday = OccurrenceWindow::whereStatus($available, ScheduleOccurrence::STATUS_AVAILABLE, $at)->count();

            return response()->json(['data' => [
                'role' => $user->role,
                'available_today' => $availableToday,
                'reserved_today' => OccurrenceWindow::whereStatus(ScheduleOccurrence::query()->publicVisible()->onDate($today), ScheduleOccurrence::STATUS_RESERVED, $at)->count(),
                'in_progress_today' => OccurrenceWindow::whereStatus(ScheduleOccurrence::query()->publicVisible()->onDate($today), ScheduleOccurrence::STATUS_IN_PROGRESS, $at)->count(),
                'rooms_count' => Room::count(),
                'schedules_count' => AcademicSchedule::query()->whereNull('cancelled_at')->whereDate('effective_to', '>=', $today)->count(),
                'pending_bookings' => BookingRequest::query()->where('status', BookingRequest::STATUS_PENDING)->count(),
            ], 'meta' => ['server_time' => $at->toIso8601String(), 'timezone' => config('app.timezone')]])->header('Cache-Control', 'no-store');
        }

        $toConfirm = OccurrenceWindow::future(ScheduleOccurrence::query(), $at)
            ->where('status', ScheduleOccurrence::STATUS_PENDING_CONFIRMATION)
            ->where('confirmation_deadline', '>=', $at)
            ->whereHas('academicSchedule.subject.pjs', function (Builder $query) use ($user) {
                $query->where('user_id', $user->id)
                    ->whereColumn('effective_from', '<=', 'schedule_occurrences.occurrence_date')
                    ->where(function (Builder $query) {
                        $query->whereNull('effective_to')
                            ->orWhereColumn('effective_to', '>=', 'schedule_occurrences.occurrence_date');
                    });
            });
        $toConfirmCount = (clone $toConfirm)->count();
        $toConfirm = $toConfirm->with(FrontendData::occurrenceRelations())->orderBy('confirmation_deadline')->orderBy('id')->limit(10)->get()
            ->map(fn (ScheduleOccurrence $slot) => FrontendData::occurrence($slot, $at, true, true));

        return response()->json(['data' => [
            'role' => $user->role,
            'to_confirm_count' => $toConfirmCount,
            'pending_bookings' => $user->bookingRequests()->where('status', BookingRequest::STATUS_PENDING)->count(),
            'total_bookings' => $user->bookingRequests()->count(),
            'to_confirm' => $toConfirm,
            'recent_bookings' => $user->bookingRequests()->with(FrontendData::bookingRelations())->latest('id')->limit(5)->get()
                ->map(fn (BookingRequest $booking) => FrontendData::booking($booking, $at, false)),
        ], 'meta' => ['server_time' => $at->toIso8601String(), 'timezone' => config('app.timezone')]])->header('Cache-Control', 'no-store');
    }
}
