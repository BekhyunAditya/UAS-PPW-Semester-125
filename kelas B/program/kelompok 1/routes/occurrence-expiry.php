<?php

use App\Models\ScheduleOccurrence;
use App\Support\Audit;
use App\Support\OccurrenceWindow;
use App\Support\RoomAllocation;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('occurrences:release-expired', function () {
    $at = now()->startOfSecond();
    $changed = 0;
    ScheduleOccurrence::query()->where('status', ScheduleOccurrence::STATUS_PENDING_CONFIRMATION)
        ->where('confirmation_deadline', '<', $at)->select('id', 'room_code')->chunkById(100, function ($slots) use ($at, &$changed) {
            foreach ($slots as $slot) {
                $changed += DB::transaction(function () use ($slot, $at) {
                    RoomAllocation::lock($slot->room_code);
                    $locked = ScheduleOccurrence::query()->lockForUpdate()->find($slot->id);
                    if (! $locked || $locked->status !== ScheduleOccurrence::STATUS_PENDING_CONFIRMATION || $locked->confirmation_deadline->gte($at)) {
                        return 0;
                    }
                    $before = $locked->getAttributes();
                    $locked->update(['status' => ScheduleOccurrence::STATUS_AVAILABLE]);
                    Audit::record('AUTO_RELEASE', 'ScheduleOccurrence', $locked->id, $before, $locked->getAttributes());

                    return 1;
                }, 3);
            }
        });
    $this->info("Slot yang dilepas: {$changed}");
});

Artisan::command('occurrences:sync-status', function () {
    $at = now()->startOfSecond();
    $changed = 0;
    ScheduleOccurrence::query()->whereNotIn('status', [ScheduleOccurrence::STATUS_CANCELLED, ScheduleOccurrence::STATUS_COMPLETED])
        ->where(fn ($q) => $q->whereDate('occurrence_date', '<=', $at->toDateString())->orWhere('confirmation_deadline', '<', $at))
        ->select('id', 'room_code')->chunkById(100, function ($slots) use ($at, &$changed) {
            foreach ($slots as $slot) {
                $changed += DB::transaction(function () use ($slot, $at) {
                    RoomAllocation::lock($slot->room_code);
                    $locked = ScheduleOccurrence::query()->lockForUpdate()->find($slot->id);
                    if (! $locked || $locked->status === ScheduleOccurrence::STATUS_CANCELLED) {
                        return 0;
                    }
                    $status = OccurrenceWindow::statusAt($locked, $at);
                    if ($status === $locked->status) {
                        return 0;
                    }
                    $before = $locked->getAttributes();
                    $locked->update(['status' => $status]);
                    Audit::record($status === ScheduleOccurrence::STATUS_AVAILABLE ? 'AUTO_RELEASE' : 'AUTO_STATUS', 'ScheduleOccurrence', $locked->id, $before, $locked->getAttributes());

                    return 1;
                }, 3);
            }
        });
    $this->info("Status slot diperbarui: {$changed}");
});

Schedule::command('occurrences:sync-status')->everyMinute()->withoutOverlapping();
