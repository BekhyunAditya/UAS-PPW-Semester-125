<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\ScheduleOccurrence;
use App\Support\FrontendData;
use App\Support\OccurrenceFilters;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PublicController extends Controller
{
    public function rooms(Request $request): JsonResponse
    {
        $filters = $request->validate(['type' => ['sometimes', Rule::in(['Ruang Kelas', 'Lab Komputer'])]]);

        return response()->json(Room::query()->when(isset($filters['type']), fn ($query) => $query->where('type', $filters['type']))
            ->select(['room_code', 'type', 'building', 'floor', 'capacity', 'facilities'])
            ->orderBy('room_code')
            ->paginate(50)->withQueryString())->header('Cache-Control', 'no-store');
    }

    public function room(string $roomCode): JsonResponse
    {
        return response()->json(['data' => Room::query()->findOrFail($roomCode)->only(['room_code', 'type', 'building', 'floor', 'capacity', 'facilities'])]);
    }

    public function occurrence(string $occurrence): JsonResponse
    {
        $slot = ScheduleOccurrence::query()->publicVisible()->with(FrontendData::occurrenceRelations())->findOrFail($occurrence);

        return response()->json(['data' => FrontendData::occurrence($slot, now()->startOfSecond())])->header('Cache-Control', 'no-store');
    }

    public function occurrences(Request $request): JsonResponse
    {
        $at = now()->startOfSecond();
        $query = OccurrenceFilters::apply($request, ScheduleOccurrence::query()->publicVisible()->with(FrontendData::occurrenceRelations()), $at);
        $page = $query->orderBy('occurrence_date')->orderBy('start_time')->orderBy('id')->paginate(50)->withQueryString()
            ->through(fn (ScheduleOccurrence $occurrence) => FrontendData::occurrence($occurrence, $at));

        return response()->json($page)->header('Cache-Control', 'no-store');
    }
}
