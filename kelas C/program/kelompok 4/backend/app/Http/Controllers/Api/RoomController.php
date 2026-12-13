<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function index(Request $request)
    {
        $query = Room::with('hotel')
            ->whereHas('hotel', fn ($q) => $q->where('status', 'active'));

        if ($request->filled('hotel_id')) {
            $query->where('hotel_id', (int) $request->query('hotel_id'));
        }

        if ($request->filled('room_type')) {
            $query->where('room_type', $request->query('room_type'));
        }

        if ($request->filled('capacity')) {
            $query->where('capacity', '>=', (int) $request->query('capacity'));
        }

        if ($request->filled('min_price')) {
            $query->where('base_price', '>=', (float) $request->query('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('base_price', '<=', (float) $request->query('max_price'));
        }

        if ($request->filled('check_in') && $request->filled('check_out')) {
            $checkIn = $request->query('check_in');
            $checkOut = $request->query('check_out');

            $query->whereDoesntHave('bookings', function ($q) use ($checkIn, $checkOut) {
                $q->activeHold()
                    ->where('check_in', '<', $checkOut)
                    ->where('check_out', '>', $checkIn);
            });
        }

        return response()->json([
            'success' => true,
            'message' => 'Data unit kamar berhasil diambil.',
            'data' => $query->orderBy('base_price')->get(),
        ]);
    }

    public function show(int $id)
    {
        $room = Room::with('hotel')
            ->whereHas('hotel', fn ($q) => $q->where('status', 'active'))
            ->find($id);
        if (!$room) {
            return response()->json([
                'success' => false,
                'message' => 'Unit kamar tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $room,
        ]);
    }

    public function checkAvailability(Request $request, int $id)
    {
        $room = Room::with('hotel')
            ->whereHas('hotel', fn ($q) => $q->where('status', 'active'))
            ->find($id);
        if (!$room) {
            return response()->json([
                'success' => false,
                'message' => 'Unit kamar tidak ditemukan.',
            ], 404);
        }

        $data = $request->validate([
            'check_in' => 'required|date|after_or_equal:today',
            'check_out' => 'required|date|after:check_in',
        ]);

        $available = $room->isAvailableForDates($data['check_in'], $data['check_out']);
        $totalNights = Carbon::parse($data['check_in'])->diffInDays(Carbon::parse($data['check_out']));

        return response()->json([
            'success' => true,
            'data' => [
                'room_id' => $room->id,
                'available' => $available,
                'check_in' => $data['check_in'],
                'check_out' => $data['check_out'],
                'total_nights' => $totalNights,
                'price_per_night' => (float) $room->base_price,
                'estimated_total' => $totalNights * (float) $room->base_price,
            ],
        ]);
    }
}
