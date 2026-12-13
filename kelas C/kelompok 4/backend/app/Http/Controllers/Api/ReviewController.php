<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $query = Review::with(['customer', 'booking.room.hotel', 'booking.wisata']);

        if ($request->filled('villa_id') || $request->filled('hotel_id')) {
            $hotelId = (int) ($request->query('villa_id') ?: $request->query('hotel_id'));
            $query->whereHas('booking.room', fn ($q) => $q->where('hotel_id', $hotelId));
        }

        if ($request->filled('wisata_id')) {
            $wisataId = (int) $request->query('wisata_id');
            $query->whereHas('booking', fn ($q) => $q->where('wisata_id', $wisataId));
        }

        $reviews = $query->orderByDesc('id')->get()->map(function (Review $r) {
            $booking = $r->booking;
            $itemType = $booking?->item_type ?? 'villa';
            $itemId = $itemType === 'wisata'
                ? $booking?->wisata_id
                : $booking?->room?->hotel_id;

            return [
                'id' => $r->id,
                'booking_id' => $r->booking_id,
                'item_type' => $itemType,
                'item_id' => $itemId,
                'rating' => $r->rating,
                'comment' => $r->comment,
                'reply_comment' => $r->reply_comment,
                'reply_date' => $r->reply_date?->toIso8601String(),
                'created_at' => $r->created_at?->toIso8601String(),
                'customer_name' => $r->customer?->full_name ?? 'Traveler TripStay',
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Data ulasan berhasil diambil.',
            'data' => $reviews,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'booking_id' => 'required|integer',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        $booking = Booking::find((int) $data['booking_id']);
        $user = $request->user();

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Reservasi tidak ditemukan.',
            ], 404);
        }

        if (!$user->customer || (int) $booking->customer_id !== (int) $user->customer->id) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya pemilik reservasi yang dapat memberi ulasan.',
            ], 403);
        }

        if (Review::where('booking_id', $booking->id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Reservasi ini sudah memiliki ulasan.',
            ], 422);
        }

        if (!in_array($booking->status, ['paid', 'confirmed', 'checked_in', 'completed'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Ulasan hanya tersedia setelah reservasi dibayar.',
            ], 422);
        }

        $review = Review::create([
            'booking_id' => $booking->id,
            'customer_id' => $booking->customer_id,
            'rating' => $data['rating'],
            'comment' => $data['comment'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Ulasan berhasil disimpan.',
            'data' => $review->load('customer'),
        ], 201);
    }

    public function destroy(Request $request, int $id)
    {
        $review = Review::find($id);
        if (!$review) {
            return response()->json([
                'success' => false,
                'message' => 'Ulasan tidak ditemukan.',
            ], 404);
        }

        $user = $request->user();
        if (!$user->isAdmin() && (!$user->customer || (int) $review->customer_id !== (int) $user->customer->id)) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak memiliki izin menghapus ulasan ini.',
            ], 403);
        }

        $review->delete();

        return response()->json([
            'success' => true,
            'message' => 'Ulasan berhasil dihapus.',
        ]);
    }
}
