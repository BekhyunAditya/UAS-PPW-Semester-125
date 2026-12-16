<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AvailabilityWeekly;
use App\Models\ScheduleBlock;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Http\Request;


class ScheduleApiController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $schedule = ScheduleBlock::with(['task' => fn ($query) => $query->where('user_id', $userId)])
            ->where('user_id', $userId)
            ->orderBy('start_time')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Jadwal berhasil diambil',
            'data' => $schedule
        ]);
    }

    public function rebuild(Request $request)
    {
        $userId = $request->user()->id;

        $tasks = Task::where('user_id', $userId)
            ->whereNotIn('status', ['Selesai'])
            ->orderBy('deadline')
            ->get();

        $availability = AvailabilityWeekly::where('user_id', $userId)
            ->get();

        if ($availability->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Waktu ketersediaan belum diatur',
                'data' => null
            ], 422);
        }

        // Hapus jadwal lama yang masih berstatus Terjadwal
        ScheduleBlock::where('user_id', $userId)
            ->where('block_status', 'Terjadwal')
            ->delete();

        $days = [
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
            'Sunday' => 'Minggu',
        ];

        $createdBlocks = [];

        foreach ($tasks as $task) {
            $minutesLeft = $task->remaining_minutes;

            for ($i = 0; $i < 7 && $minutesLeft > 0; $i++) {
                $date = Carbon::today()->addDays($i);
                $dayName = $days[$date->format('l')];

                $slots = $availability->where('day_of_week', $dayName);

                foreach ($slots as $slot) {
                    if ($minutesLeft <= 0) {
                        break;
                    }

                    $start = Carbon::parse(
                        $date->toDateString() . ' ' . $slot->start_time
                    );

                    $endAvailable = Carbon::parse(
                        $date->toDateString() . ' ' . $slot->end_time
                    );

                    // Lewati waktu yang sudah berlalu
                    if ($start->isPast()) {
                        continue;
                    }

                    $availableMinutes = $start->diffInMinutes($endAvailable);

                    if ($availableMinutes <= 0) {
                        continue;
                    }

                    $duration = min(
                        $minutesLeft,
                        $availableMinutes
                    );

                    $end = $start->copy()->addMinutes($duration);

                    $block = ScheduleBlock::create([
                        'user_id' => $userId,
                        'task_id' => $task->id,
                        'start_time' => $start,
                        'end_time' => $end,
                        'block_status' => 'Terjadwal',
                    ]);

                    $createdBlocks[] = $block;

                    $minutesLeft -= $duration;
                }
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Jadwal berhasil dibuat ulang',
            'data' => $createdBlocks
        ]);
    }
}
