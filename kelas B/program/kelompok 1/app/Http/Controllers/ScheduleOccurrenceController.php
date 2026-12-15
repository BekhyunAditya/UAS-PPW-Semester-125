<?php

namespace App\Http\Controllers;

use App\Models\ScheduleOccurrence;
use App\Support\FrontendData;
use App\Support\OccurrenceFilters;
use App\Support\OccurrenceWindow;
use App\Support\RoomAllocation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ScheduleOccurrenceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $at = now()->startOfSecond();
        $query = ScheduleOccurrence::query()->with(FrontendData::occurrenceRelations());
        $pj = $request->user()->isPj();
        if (! $pj) {
            $query->where(fn (Builder $q) => $q->whereNotNull('academic_schedule_id')
                ->orWhereHas('bookingRequests', fn (Builder $b) => $b->whereIn('status', ['PENDING', 'APPROVED'])));
        }
        if ($pj) {
            $query->whereHas('academicSchedule.subject.pjs', function (Builder $query) use ($request) {
                $query->where('user_id', $request->user()->id)
                    ->whereColumn('effective_from', '<=', 'schedule_occurrences.occurrence_date')
                    ->where(fn (Builder $query) => $query->whereNull('effective_to')->orWhereColumn('effective_to', '>=', 'schedule_occurrences.occurrence_date'));
            });
        }

        return response()->json(OccurrenceFilters::apply($request, $query, $at)
            ->orderBy('occurrence_date')->orderBy('start_time')->orderBy('id')->paginate(50)->withQueryString()
            ->through(fn (ScheduleOccurrence $slot) => FrontendData::occurrence($slot, $at, true, $pj))
        )->header('Cache-Control', 'no-store');
    }

    public function confirm(Request $request, string $occurrence): JsonResponse
    {
        return $this->changeStatus($request, $occurrence, ScheduleOccurrence::STATUS_CONFIRMED);
    }

    public function release(Request $request, string $occurrence): JsonResponse
    {
        return $this->changeStatus($request, $occurrence, ScheduleOccurrence::STATUS_AVAILABLE);
    }

    private function changeStatus(Request $request, string $occurrenceId, string $nextStatus): JsonResponse
    {
        $room = ScheduleOccurrence::findOrFail($occurrenceId)->room_code;
        $occurrence = DB::transaction(function () use ($request, $occurrenceId, $nextStatus, $room) {
            RoomAllocation::lock($room);
            $occurrence = ScheduleOccurrence::query()->lockForUpdate()->findOrFail($occurrenceId);
            $at = now()->startOfSecond();
            abort_unless($occurrence->academic_schedule_id !== null, 403, 'Slot mandiri tidak memiliki klaim rutin.');
            $assignment = $request->user()->pjs()
                ->where('subject_code', $occurrence->academicSchedule->subject_code)
                ->activeOn($occurrence->occurrence_date->toDateString())
                ->sharedLock()->first();
            abort_unless($assignment, 403, 'Anda bukan PJ aktif untuk pertemuan ini.');
            abort_if(OccurrenceWindow::startsAt($occurrence)->lte($at), 409, 'Slot sudah dimulai.');

            $status = OccurrenceWindow::statusAt($occurrence, $at);
            $confirming = $nextStatus === ScheduleOccurrence::STATUS_CONFIRMED;
            $allowed = $confirming
                ? [ScheduleOccurrence::STATUS_PENDING_CONFIRMATION]
                : [ScheduleOccurrence::STATUS_PENDING_CONFIRMATION, ScheduleOccurrence::STATUS_CONFIRMED];
            abort_unless(in_array($status, $allowed, true), 409, 'Status slot tidak mendukung aksi ini.');

            $occurrence->update([
                'status' => $nextStatus,
                'confirmed_by' => $confirming ? $request->user()->id : null,
                'confirmed_at' => $confirming ? $at : null,
            ]);

            return $occurrence->refresh();
        }, 3);

        return response()->json(['data' => FrontendData::occurrence($occurrence->load(FrontendData::occurrenceRelations()), now()->startOfSecond(), true, true)]);
    }
}
