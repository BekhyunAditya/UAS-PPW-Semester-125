<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Hotel;
use App\Models\Room;
use App\Models\Voucher;
use App\Models\WisataDestination;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Booking::with([
            'customer.user',
            'room.hotel.photos',
            'wisata',
            'voucher',
            'latestPayment',
            'review',
        ]);

        if (!$user->isInternalStaff()) {
            $customerId = $user->customer?->id;
            if (!$customerId) {
                return response()->json([
                    'success' => true,
                    'message' => 'Belum ada riwayat reservasi.',
                    'data' => [],
                ]);
            }
            $query->where('customer_id', $customerId);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $bookings = $query->orderByDesc('id')->get();

        return response()->json([
            'success' => true,
            'message' => 'Data reservasi berhasil diambil.',
            'data' => $bookings,
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'item_type' => 'sometimes|in:villa,wisata',
            'room_id' => 'nullable|integer|exists:rooms,id',
            'villa_id' => 'nullable|integer|exists:hotels,id',
            'wisata_id' => 'nullable|integer|exists:wisata_destinations,id',
            'check_in' => 'required|date|after_or_equal:today',
            'check_out' => 'nullable|date|after_or_equal:check_in',
            'guests' => 'sometimes|integer|min:1|max:50',
            'notes' => 'nullable|string|max:1000',
            'voucher_code' => 'nullable|string|max:50',
        ]);

        $itemType = $data['item_type'] ?? (!empty($data['wisata_id']) ? 'wisata' : 'villa');
        $guests = (int) ($data['guests'] ?? 2);
        $checkIn = Carbon::parse($data['check_in'])->startOfDay();
        $checkOut = $itemType === 'wisata'
            ? $checkIn->copy()
            : (!empty($data['check_out'])
                ? Carbon::parse($data['check_out'])->startOfDay()
                : $checkIn->copy()->addDay());

        if ($itemType === 'villa' && $checkOut->lte($checkIn)) {
            return response()->json([
                'success' => false,
                'message' => 'Tanggal check-out villa harus minimal 1 hari setelah check-in.',
            ], 422);
        }

        return DB::transaction(function () use ($user, $data, $itemType, $guests, $checkIn, $checkOut) {
            $customer = $user->customer ?? Customer::create([
                'user_id' => $user->id,
                'full_name' => $user->name,
                'point_balance' => 0,
            ]);

            $room = null;
            $wisata = null;

            if ($itemType === 'villa') {
                if (!empty($data['room_id'])) {
                    $room = Room::with('hotel')
                        ->where('id', (int) $data['room_id'])
                        ->lockForUpdate()
                        ->firstOrFail();
                    if (!empty($data['villa_id']) && (int) $room->hotel_id !== (int) $data['villa_id']) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Kamar tidak sesuai dengan properti villa yang dipilih.',
                        ], 422);
                    }
                } elseif (!empty($data['villa_id'])) {
                    $room = Room::with('hotel')
                        ->where('hotel_id', (int) $data['villa_id'])
                        ->orderBy('base_price')
                        ->lockForUpdate()
                        ->first();
                }

                if (!$room || !$room->hotel || $room->hotel->status !== 'active') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Unit villa tidak tersedia untuk reservasi.',
                    ], 422);
                }

                if ($guests > (int) $room->capacity) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Jumlah tamu melebihi kapasitas maksimal unit villa.',
                    ], 422);
                }

                $conflict = Booking::where('room_id', $room->id)
                    ->activeHold()
                    ->where('check_in', '<', $checkOut->toDateString())
                    ->where('check_out', '>', $checkIn->toDateString())
                    ->exists();

                if ($conflict) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Tanggal menginap yang dipilih sudah terpesan pada unit ini.',
                    ], 422);
                }

                $nights = max(1, $checkIn->diffInDays($checkOut));
                $subtotal = round((float) $room->base_price * $nights, 0);
                $serviceFee = 25000.0;
                $prefix = 'TS-VL-';
            } else {
                $wisata = WisataDestination::where('status', 'active')
                    ->find($data['wisata_id'] ?? 0);

                if (!$wisata) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Destinasi wisata tidak ditemukan atau tidak aktif.',
                    ], 422);
                }

                $subtotal = round((float) $wisata->ticket_price * $guests, 0);
                $serviceFee = 10000.0;
                $prefix = 'TS-TR-';
            }

            $voucher = null;
            $discountAmount = 0.0;
            if (!empty($data['voucher_code'])) {
                $code = strtoupper(trim($data['voucher_code']));
                $voucher = Voucher::where('code', $code)->first();
                if (!$voucher) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Kode voucher tidak ditemukan.',
                    ], 422);
                }
                $err = $voucher->validateUsage($subtotal);
                if ($err !== null) {
                    return response()->json([
                        'success' => false,
                        'message' => $err,
                    ], 422);
                }
                $discountAmount = $voucher->calculateDiscount($subtotal);
            }

            $totalPrice = max(0.0, round($subtotal - $discountAmount + $serviceFee, 0));
            $bookingCode = $prefix . now()->format('ymd') . '-' . Str::upper(Str::random(4));

            $booking = Booking::create([
                'booking_code' => $bookingCode,
                'customer_id' => $customer->id,
                'item_type' => $itemType,
                'room_id' => $room?->id,
                'wisata_id' => $wisata?->id,
                'voucher_id' => $voucher?->id,
                'check_in' => $checkIn->toDateString(),
                'check_out' => $checkOut->toDateString(),
                'guests' => $guests,
                'notes' => $data['notes'] ?? null,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'service_fee' => $serviceFee,
                'total_price' => $totalPrice,
                'status' => 'pending',
                'hold_expires_at' => now()->addMinutes(15),
            ]);

            $booking->load(['customer.user', 'room.hotel.photos', 'wisata', 'voucher', 'latestPayment']);

            return response()->json([
                'success' => true,
                'message' => 'Reservasi berhasil dibuat, lanjutkan ke pembayaran.',
                'data' => $booking,
            ], 201);
        });
    }

    public function show(Request $request, string $idOrCode)
    {
        $booking = Booking::with([
            'customer.user',
            'room.hotel.photos',
            'wisata',
            'voucher',
            'payments',
            'latestPayment',
            'review',
        ])->where(function ($q) use ($idOrCode) {
            if (is_numeric($idOrCode)) {
                $q->where('id', (int) $idOrCode);
            } else {
                $q->where('booking_code', $idOrCode);
            }
        })->first();

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Reservasi tidak ditemukan.',
            ], 404);
        }

        $user = $request->user();
        if (!$user || !$user->isAdmin()) {
            $ownerCustomerId = $user->customer?->id;
            if ((int) $booking->customer_id !== (int) $ownerCustomerId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses ke reservasi ini.',
                ], 403);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail reservasi.',
            'data' => $booking,
        ]);
    }

    public function cancel(Request $request, int $id)
    {
        $booking = Booking::find($id);
        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Reservasi tidak ditemukan.',
            ], 404);
        }

        $user = $request->user();
        if (!$user->isAdmin() && (int) $booking->customer_id !== (int) $user->customer?->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak berhak membatalkan reservasi ini.',
            ], 403);
        }

        if (!in_array($booking->status, ['pending', 'confirmed', 'paid'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Reservasi dengan status saat ini tidak dapat dibatalkan.',
            ], 422);
        }

        if (!$user->isAdmin() && in_array($booking->status, ['paid', 'confirmed'], true) && Carbon::today()->gte($booking->check_in)) {
            return response()->json([
                'success' => false,
                'message' => 'Reservasi yang sudah lunas tidak dapat dibatalkan pada atau setelah tanggal check-in.',
            ], 422);
        }

        $booking->update(['status' => 'cancelled']);

        return response()->json([
            'success' => true,
            'message' => 'Reservasi berhasil dibatalkan.',
            'data' => $booking->fresh(),
        ]);
    }

    public function updateStatus(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => 'required|in:pending,paid,confirmed,checked_in,completed,cancelled',
        ]);

        $booking = Booking::findOrFail($id);
        $booking->update(['status' => $data['status']]);

        return response()->json([
            'success' => true,
            'message' => 'Status reservasi diperbarui.',
            'data' => $booking->fresh(['customer.user', 'room.hotel.photos', 'wisata', 'latestPayment']),
        ]);
    }
}
