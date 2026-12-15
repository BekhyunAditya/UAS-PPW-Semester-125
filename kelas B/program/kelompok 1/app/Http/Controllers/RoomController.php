<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Support\MasterCodeUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RoomController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Room::query()
            ->select(['room_code', 'type', 'building', 'floor', 'capacity', 'facilities'])
            ->orderBy('room_code')->paginate(25));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'room_code' => ['required', 'alpha_dash:ascii', 'max:255', Rule::unique('rooms', 'room_code')],
            ...$this->roomRules(),
        ]);

        return $this->roomResponse(DB::transaction(fn () => Room::create($data)), 201);
    }

    public function show(string $roomCode): JsonResponse
    {
        return $this->roomResponse(Room::query()->findOrFail($roomCode));
    }

    public function update(Request $request, string $roomCode): JsonResponse
    {
        Room::query()->findOrFail($roomCode);

        $data = $request->validate([
            'room_code' => [
                'sometimes',
                'required',
                'alpha_dash:ascii',
                'max:255',
                Rule::unique('rooms', 'room_code')->ignore($roomCode, 'room_code'),
            ],
            ...$this->roomRules(partial: true),
        ]);

        $room = MasterCodeUpdater::update(
            Room::class,
            'rooms',
            'room_code',
            $roomCode,
            $data,
            [
                ['academic_schedules', 'room_code', 'rooms'],
                ['schedule_occurrences', 'room_code', 'rooms'],
            ],
            fn (Room $r): bool => $r->academicSchedules()->exists() || $r->scheduleOccurrences()->exists(),
        );

        return $this->roomResponse($room);
    }

    public function destroy(string $roomCode): Response
    {
        DB::transaction(function () use ($roomCode): void {
            $room = Room::query()->lockForUpdate()->findOrFail($roomCode);
            abort_if(
                $room->academicSchedules()->exists() || $room->scheduleOccurrences()->exists(),
                409,
                'Ruangan masih dipakai dalam jadwal.'
            );

            $room->delete();
        });

        return response()->noContent();
    }

    private function roomRules(bool $partial = false): array
    {
        $presence = $partial ? ['sometimes'] : [];

        return [
            'type' => [...$presence, 'required', Rule::in(['Ruang Kelas', 'Lab Komputer'])],
            'building' => ['nullable', 'string', 'max:255'],
            'floor' => ['nullable', 'integer', 'min:0', 'max:100'],
            'capacity' => [...$presence, 'required', 'integer', 'min:1', 'max:4294967295'],
            'facilities' => ['nullable', 'array', 'list'],
            'facilities.*' => ['required', 'string', 'max:120'],
        ];
    }

    private function roomResponse(Room $room, int $status = 200): JsonResponse
    {
        return response()->json([
            'data' => $room->only(['room_code', 'type', 'building', 'floor', 'capacity', 'facilities']),
        ], $status);
    }
}
