<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Commission;
use App\Models\Facility;
use App\Models\Hotel;
use App\Models\HotelPhoto;
use App\Models\Partner;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Voucher;
use App\Models\WisataDestination;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PartnerController extends Controller
{
    private function resolvePartner(Request $request): Partner
    {
        $partner = $request->user()?->partner;
        if (!$partner) {
            abort(response()->json([
                'success' => false,
                'message' => 'Akun mitra belum memiliki profil perusahaan.',
            ], 403));
        }

        return $partner;
    }

    public function dashboard(Request $request)
    {
        $partner = $this->resolvePartner($request);
        $userId = $request->user()->id;

        $hotelsCount = Hotel::where('partner_id', $partner->id)->count();
        $wisataCount = WisataDestination::where('partner_id', $partner->id)->count();
        $vouchersCount = Voucher::where('created_by_id', $userId)->count();

        $bookingsQuery = Booking::where(function ($q) use ($partner) {
            $q->whereHas('room.hotel', fn ($hq) => $hq->where('partner_id', $partner->id))
                ->orWhereHas('wisata', fn ($wq) => $wq->where('partner_id', $partner->id));
        });

        $totalBookings = (clone $bookingsQuery)->count();
        $activeBookings = (clone $bookingsQuery)->activeHold()->where('status', '!=', 'completed')->count();

        $commissions = Commission::where('partner_id', $partner->id)->get();
        $totalPlatformShare = (float) $commissions->sum('platform_share');
        $totalNetEarnings = (float) $commissions->sum('earnings_amount');

        $paidBookingIds = (clone $bookingsQuery)->where('status', '!=', 'cancelled')->pluck('id');
        $grossPaidRevenue = $paidBookingIds->isEmpty()
            ? 0.0
            : (float) Payment::where('status', 'paid')->whereIn('booking_id', $paidBookingIds)->sum('amount');

        if ($totalNetEarnings === 0.0 && $grossPaidRevenue > 0) {
            $totalPlatformShare = round($grossPaidRevenue * 0.10, 2);
            $totalNetEarnings = round($grossPaidRevenue - $totalPlatformShare, 2);
        }

        $recentBookings = (clone $bookingsQuery)
            ->with(['customer.user', 'room.hotel.photos', 'wisata', 'latestPayment'])
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Ringkasan portal mitra.',
            'data' => [
                'partner' => [
                    'id' => $partner->id,
                    'company_name' => $partner->company_name,
                    'verify_status' => $partner->verify_status,
                ],
                'properties_count' => $hotelsCount,
                'wisata_count' => $wisataCount,
                'vouchers_count' => $vouchersCount,
                'total_bookings' => $totalBookings,
                'active_bookings' => $activeBookings,
                'gross_revenue' => $grossPaidRevenue,
                'platform_commission' => $totalPlatformShare,
                'net_earnings' => $totalNetEarnings,
                'recent_bookings' => $recentBookings,
            ],
        ]);
    }

    public function properties(Request $request)
    {
        $partner = $this->resolvePartner($request);
        $transformer = app(VillaController::class);

        $items = Hotel::with(['photos', 'rooms', 'facilities'])
            ->where('partner_id', $partner->id)
            ->orderByDesc('id')
            ->get()
            ->map(fn (Hotel $h) => $transformer->transformHotel($h));

        return response()->json([
            'success' => true,
            'message' => 'Daftar properti mitra.',
            'data' => $items,
        ]);
    }

    public function storeProperty(Request $request)
    {
        $partner = $this->resolvePartner($request);

        $data = $request->validate([
            'name' => 'required|string|max:150',
            'property_type' => 'sometimes|in:villa,hotel',
            'description' => 'nullable|string',
            'address' => 'required|string',
            'city' => 'required|string|max:100',
            'region' => 'required|string|max:100',
            'bedrooms' => 'sometimes|integer|min:1|max:255',
            'max_guests' => 'sometimes|integer|min:1|max:255',
            'base_price' => 'required|numeric|gt:0',
            'image_url' => ['nullable', 'string', 'max:255', 'regex:/^(https?:\/\/|\/)/i'],
            'facilities' => 'nullable|array|max:30',
            'facilities.*' => 'string|min:1|max:100',
        ]);

        $initialStatus = $partner->verify_status === 'verified' ? 'active' : 'pending';
        $propType = $data['property_type'] ?? 'villa';

        $hotel = DB::transaction(function () use ($data, $partner, $initialStatus, $propType) {
            $hotel = Hotel::create([
                'partner_id' => $partner->id,
                'slug' => Str::slug($data['name']) . '-' . Str::lower(Str::random(4)),
                'property_type' => $propType,
                'name' => $data['name'],
                'description' => $data['description'] ?? '',
                'address' => $data['address'],
                'city' => $data['city'],
                'region' => $data['region'],
                'bedrooms' => $data['bedrooms'] ?? 2,
                'max_guests' => $data['max_guests'] ?? 4,
                'featured' => false,
                'status' => $initialStatus,
            ]);

            HotelPhoto::create([
                'hotel_id' => $hotel->id,
                'photo_url' => $data['image_url'] ?? '/images/villa-sunset.jpg',
                'is_primary' => true,
            ]);

            Room::create([
                'hotel_id' => $hotel->id,
                'room_name' => 'Unit Utama ' . Str::limit($data['name'], 60, ''),
                'room_type' => $propType === 'hotel' ? 'Deluxe Room' : 'Entire Villa',
                'base_price' => $data['base_price'],
                'capacity' => $data['max_guests'] ?? 4,
            ]);

            if (!empty($data['facilities'])) {
                $facilityIds = [];
                foreach ($data['facilities'] as $facName) {
                    $fac = Facility::firstOrCreate(
                        ['name' => trim((string) $facName)],
                        ['type' => 'Umum']
                    );
                    $facilityIds[] = $fac->id;
                }
                $hotel->facilities()->sync($facilityIds);
            }

            return $hotel;
        });

        $hotel->load(['photos', 'rooms', 'facilities']);

        return response()->json([
            'success' => true,
            'message' => 'Properti mitra berhasil ditambahkan.',
            'data' => app(VillaController::class)->transformHotel($hotel),
        ], 201);
    }

    public function updateProperty(Request $request, int $id)
    {
        $partner = $this->resolvePartner($request);
        $hotel = Hotel::with(['rooms', 'photos'])
            ->where('partner_id', $partner->id)
            ->find($id);

        if (!$hotel) {
            return response()->json([
                'success' => false,
                'message' => 'Properti tidak ditemukan atau bukan milik akun mitra ini.',
            ], 403);
        }

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:150',
            'property_type' => 'sometimes|in:villa,hotel',
            'description' => 'nullable|string',
            'address' => 'sometimes|required|string',
            'city' => 'sometimes|required|string|max:100',
            'region' => 'sometimes|required|string|max:100',
            'bedrooms' => 'sometimes|integer|min:1|max:255',
            'max_guests' => 'sometimes|integer|min:1|max:255',
            'base_price' => 'nullable|numeric|gt:0',
            'image_url' => ['nullable', 'string', 'max:255', 'regex:/^(https?:\/\/|\/)/i'],
            'facilities' => 'nullable|array|max:30',
            'facilities.*' => 'string|min:1|max:100',
        ]);

        DB::transaction(function () use ($hotel, $data) {
            $hotelFields = collect($data)->except(['base_price', 'image_url', 'facilities'])->toArray();
            if (!empty($hotelFields)) {
                $hotel->update($hotelFields);
            }

            if (isset($data['base_price'])) {
                $firstRoom = $hotel->rooms()->orderBy('base_price')->first();
                if ($firstRoom) {
                    $firstRoom->update([
                        'base_price' => $data['base_price'],
                        'capacity' => $data['max_guests'] ?? $firstRoom->capacity,
                    ]);
                } else {
                    Room::create([
                        'hotel_id' => $hotel->id,
                        'room_name' => 'Unit Utama ' . Str::limit($hotel->name, 60, ''),
                        'room_type' => $hotel->property_type === 'hotel' ? 'Deluxe Room' : 'Entire Villa',
                        'base_price' => $data['base_price'],
                        'capacity' => $data['max_guests'] ?? $hotel->max_guests,
                    ]);
                }
            }

            if (!empty($data['image_url'])) {
                $primary = $hotel->photos()->where('is_primary', true)->first();
                if ($primary) {
                    $primary->update(['photo_url' => $data['image_url']]);
                } else {
                    HotelPhoto::create([
                        'hotel_id' => $hotel->id,
                        'photo_url' => $data['image_url'],
                        'is_primary' => true,
                    ]);
                }
            }

            if (array_key_exists('facilities', $data) && is_array($data['facilities'])) {
                $facilityIds = [];
                foreach ($data['facilities'] as $facName) {
                    $fac = Facility::firstOrCreate(
                        ['name' => trim((string) $facName)],
                        ['type' => 'Umum']
                    );
                    $facilityIds[] = $fac->id;
                }
                $hotel->facilities()->sync($facilityIds);
            }
        });

        $fresh = $hotel->fresh(['photos', 'rooms', 'facilities']);

        return response()->json([
            'success' => true,
            'message' => 'Properti mitra diperbarui.',
            'data' => app(VillaController::class)->transformHotel($fresh),
        ]);
    }

    public function destroyProperty(Request $request, int $id)
    {
        $partner = $this->resolvePartner($request);
        $hotel = Hotel::with('rooms')
            ->where('partner_id', $partner->id)
            ->find($id);

        if (!$hotel) {
            return response()->json([
                'success' => false,
                'message' => 'Properti tidak ditemukan atau bukan milik akun mitra ini.',
            ], 403);
        }

        $roomIds = $hotel->rooms->pluck('id')->all();
        if (!empty($roomIds) && Booking::whereIn('room_id', $roomIds)->exists()) {
            $hotel->update(['status' => 'inactive']);
            return response()->json([
                'success' => true,
                'message' => 'Properti dinonaktifkan karena sudah memiliki riwayat reservasi.',
            ]);
        }

        $hotel->delete();

        return response()->json([
            'success' => true,
            'message' => 'Properti mitra dihapus.',
        ]);
    }

    public function wisata(Request $request)
    {
        $partner = $this->resolvePartner($request);
        $controller = app(WisataController::class);

        $items = WisataDestination::where('partner_id', $partner->id)
            ->orderByDesc('id')
            ->get()
            ->map(fn (WisataDestination $w) => $controller->transformWisata($w));

        return response()->json([
            'success' => true,
            'message' => 'Daftar destinasi wisata mitra.',
            'data' => $items,
        ]);
    }

    public function storeWisata(Request $request)
    {
        $partner = $this->resolvePartner($request);

        $data = $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string',
            'location' => 'required|string|max:150',
            'region' => 'required|string|max:100',
            'ticket_price' => 'required|numeric|min:0',
            'open_hours' => 'required|string|max:60',
            'image_url' => ['nullable', 'string', 'max:255', 'regex:/^(https?:\/\/|\/)/i'],
            'facilities' => 'nullable|array|max:30',
            'facilities.*' => 'string|min:1|max:100',
        ]);

        $wisata = WisataDestination::create([
            'partner_id' => $partner->id,
            'slug' => Str::slug($data['name']) . '-' . Str::lower(Str::random(4)),
            'name' => $data['name'],
            'description' => $data['description'] ?? '',
            'location' => $data['location'],
            'region' => $data['region'],
            'ticket_price' => $data['ticket_price'],
            'open_hours' => $data['open_hours'],
            'image_url' => $data['image_url'] ?? '/images/wisata-dreamland.jpg',
            'facilities_json' => $data['facilities'] ?? ['Parkir', 'Toilet'],
            'featured' => false,
            'status' => $partner->verify_status === 'verified' ? 'active' : 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Destinasi wisata mitra ditambahkan.',
            'data' => app(WisataController::class)->transformWisata($wisata),
        ], 201);
    }

    public function updateWisata(Request $request, int $id)
    {
        $partner = $this->resolvePartner($request);
        $wisata = WisataDestination::where('partner_id', $partner->id)->find($id);

        if (!$wisata) {
            return response()->json([
                'success' => false,
                'message' => 'Destinasi tidak ditemukan atau bukan milik akun mitra ini.',
            ], 403);
        }

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:150',
            'description' => 'nullable|string',
            'location' => 'sometimes|required|string|max:150',
            'region' => 'sometimes|required|string|max:100',
            'ticket_price' => 'sometimes|required|numeric|min:0',
            'open_hours' => 'sometimes|required|string|max:60',
            'image_url' => ['nullable', 'string', 'max:255', 'regex:/^(https?:\/\/|\/)/i'],
            'facilities' => 'nullable|array|max:30',
            'facilities.*' => 'string|min:1|max:100',
        ]);

        $payload = $data;
        if (array_key_exists('facilities', $data)) {
            $payload['facilities_json'] = $data['facilities'];
            unset($payload['facilities']);
        }
        $wisata->update($payload);

        return response()->json([
            'success' => true,
            'message' => 'Destinasi wisata mitra diperbarui.',
            'data' => app(WisataController::class)->transformWisata($wisata->fresh()),
        ]);
    }

    public function destroyWisata(Request $request, int $id)
    {
        $partner = $this->resolvePartner($request);
        $wisata = WisataDestination::where('partner_id', $partner->id)->find($id);

        if (!$wisata) {
            return response()->json([
                'success' => false,
                'message' => 'Destinasi tidak ditemukan atau bukan milik akun mitra ini.',
            ], 403);
        }

        if (Booking::where('wisata_id', $wisata->id)->exists()) {
            $wisata->update(['status' => 'inactive']);
            return response()->json([
                'success' => true,
                'message' => 'Destinasi dinonaktifkan karena sudah memiliki riwayat reservasi.',
            ]);
        }

        $wisata->delete();

        return response()->json([
            'success' => true,
            'message' => 'Destinasi wisata mitra dihapus.',
        ]);
    }

    public function vouchers(Request $request)
    {
        $userId = $request->user()->id;
        $items = Voucher::where('created_by_id', $userId)->orderByDesc('id')->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar voucher mitra.',
            'data' => $items,
        ]);
    }

    public function storeVoucher(Request $request)
    {
        $this->resolvePartner($request);

        $data = $request->validate([
            'code' => 'required|string|max:50|unique:vouchers,code',
            'title' => 'required|string|max:150',
            'subtitle' => 'nullable|string|max:255',
            'discount_type' => 'required|in:fixed,percent',
            'discount' => 'required|numeric|gt:0',
            'max_discount' => 'nullable|numeric|min:0',
            'min_booking' => 'required|numeric|min:0',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'status' => 'sometimes|in:active,draft,inactive',
        ]);

        if ($data['discount_type'] === 'percent' && (float) $data['discount'] > 100) {
            return response()->json([
                'success' => false,
                'message' => 'Persentase diskon maksimal 100%.',
            ], 422);
        }

        $voucher = Voucher::create([
            ...$data,
            'code' => strtoupper(trim($data['code'])),
            'created_by_id' => $request->user()->id,
            'status' => $data['status'] ?? 'active',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Voucher mitra berhasil dibuat.',
            'data' => $voucher,
        ], 201);
    }

    public function updateVoucher(Request $request, int $id)
    {
        $this->resolvePartner($request);
        $voucher = Voucher::where('created_by_id', $request->user()->id)->find($id);

        if (!$voucher) {
            return response()->json([
                'success' => false,
                'message' => 'Voucher tidak ditemukan atau bukan milik akun mitra ini.',
            ], 403);
        }

        $data = $request->validate([
            'code' => 'sometimes|required|string|max:50|unique:vouchers,code,' . $voucher->id,
            'title' => 'sometimes|required|string|max:150',
            'subtitle' => 'nullable|string|max:255',
            'discount_type' => 'sometimes|in:fixed,percent',
            'discount' => 'sometimes|required|numeric|gt:0',
            'max_discount' => 'nullable|numeric|min:0',
            'min_booking' => 'sometimes|required|numeric|min:0',
            'start_date' => 'sometimes|date',
            'end_date' => 'sometimes|date',
            'status' => 'sometimes|in:active,draft,inactive',
        ]);

        if (isset($data['code'])) {
            $data['code'] = strtoupper(trim($data['code']));
        }
        $voucher->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Voucher mitra diperbarui.',
            'data' => $voucher->fresh(),
        ]);
    }

    public function destroyVoucher(Request $request, int $id)
    {
        $this->resolvePartner($request);
        $voucher = Voucher::where('created_by_id', $request->user()->id)->find($id);

        if (!$voucher) {
            return response()->json([
                'success' => false,
                'message' => 'Voucher tidak ditemukan atau bukan milik akun mitra ini.',
            ], 403);
        }

        if ($voucher->bookings()->exists()) {
            $voucher->update(['status' => 'inactive']);
            return response()->json([
                'success' => true,
                'message' => 'Voucher dinonaktifkan karena sudah digunakan dalam transaksi.',
            ]);
        }

        $voucher->delete();

        return response()->json([
            'success' => true,
            'message' => 'Voucher mitra dihapus.',
        ]);
    }

    public function bookings(Request $request)
    {
        $partner = $this->resolvePartner($request);

        $bookings = Booking::with([
            'customer.user',
            'room.hotel.photos',
            'wisata',
            'voucher',
            'latestPayment',
        ])
            ->where(function ($q) use ($partner) {
                $q->whereHas('room.hotel', fn ($hq) => $hq->where('partner_id', $partner->id))
                    ->orWhereHas('wisata', fn ($wq) => $wq->where('partner_id', $partner->id));
            })
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar reservasi properti & wisata mitra.',
            'data' => $bookings,
        ]);
    }

    public function commissions(Request $request)
    {
        $partner = $this->resolvePartner($request);

        $items = Commission::with(['booking.customer', 'booking.room.hotel', 'booking.wisata'])
            ->where('partner_id', $partner->id)
            ->orderByDesc('id')
            ->get()
            ->map(function (Commission $c) {
                $b = $c->booking;
                $itemName = $b?->item_type === 'wisata'
                    ? ($b?->wisata?->name ?? 'Wisata')
                    : ($b?->room?->hotel?->name ?? 'Properti');

                return [
                    'id' => $c->id,
                    'booking_id' => $c->booking_id,
                    'booking_code' => $b?->booking_code ?? '-',
                    'customer_name' => $b?->customer?->full_name ?? 'Tamu',
                    'item_name' => $itemName,
                    'item_type' => $b?->item_type ?? 'villa',
                    'check_in' => optional($b?->check_in)->format('Y-m-d') ?? '-',
                    'check_out' => optional($b?->check_out)->format('Y-m-d') ?? '-',
                    'gross_total' => (float) ($b?->total_price ?? 0),
                    'commission_rate' => (float) $c->commission_rate,
                    'platform_share' => (float) $c->platform_share,
                    'earnings_amount' => (float) $c->earnings_amount,
                    'created_at' => optional($c->created_at)->format('Y-m-d') ?? '-',
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Laporan komisi dan penghasilan mitra.',
            'data' => [
                'summary' => [
                    'gross_total' => (float) $items->sum('gross_total'),
                    'platform_share' => (float) $items->sum('platform_share'),
                    'earnings_amount' => (float) $items->sum('earnings_amount'),
                    'transactions_count' => $items->count(),
                ],
                'items' => $items,
            ],
        ]);
    }
}
