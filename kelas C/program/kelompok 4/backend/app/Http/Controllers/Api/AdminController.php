<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Hotel;
use App\Models\HotelPhoto;
use App\Models\Partner;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use App\Models\Voucher;
use App\Models\WisataDestination;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function dashboard()
    {
        $paidPaymentsQuery = Payment::where('payments.status', 'paid')
            ->join('bookings', 'bookings.id', '=', 'payments.booking_id')
            ->where('bookings.status', '!=', 'cancelled');

        $totalRevenue = (float) (clone $paidPaymentsQuery)->sum('payments.amount');
        $activeReservations = Booking::activeHold()->where('status', '!=', 'completed')->count();
        $totalBookings = Booking::count();
        $totalVillas = Hotel::count();
        $totalWisata = WisataDestination::count();
        $totalUsers = User::count();
        $totalPartners = Partner::count();
        $pendingPartners = Partner::where('verify_status', 'pending')->count();
        $pendingHotels = Hotel::where('status', 'pending')->count();

        $reviewCount = Review::count();
        $averageRating = $reviewCount > 0 ? round((float) Review::avg('rating'), 1) : 0.0;

        $monthlySeries = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthStart = Carbon::now()->startOfMonth()->subMonths($i);
            $monthEnd = $monthStart->copy()->endOfMonth();

            $bookingsCount = Booking::where('status', '!=', 'cancelled')
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->count();
            $revenueSum = (float) (clone $paidPaymentsQuery)
                ->whereBetween(
                    DB::raw('COALESCE(payments.pay_date, payments.payment_time, payments.created_at)'),
                    [$monthStart, $monthEnd]
                )
                ->sum('payments.amount');

            $monthlySeries[] = [
                'month' => $monthStart->locale('id')->translatedFormat('M Y'),
                'short_month' => $monthStart->format('M'),
                'bookings' => $bookingsCount,
                'revenue' => $revenueSum,
            ];
        }

        // Preload bookings and paid sums once to avoid N+1 per hotel.
        $hotels = Hotel::with('rooms')->get();
        $allRoomIds = $hotels->flatMap(fn (Hotel $h) => $h->rooms->pluck('id'))->all();
        $allVillaBookings = empty($allRoomIds)
            ? collect()
            : Booking::whereIn('room_id', $allRoomIds)->get(['id', 'room_id', 'status']);
        $paidByBookingId = Payment::where('status', 'paid')
            ->select('booking_id', DB::raw('SUM(amount) as paid_sum'))
            ->groupBy('booking_id')
            ->pluck('paid_sum', 'booking_id');

        $propertyPerformance = $hotels->map(function (Hotel $hotel) use ($allVillaBookings, $paidByBookingId) {
            $roomIds = $hotel->rooms->pluck('id')->all();
            $hotelBookings = $allVillaBookings->whereIn('room_id', $roomIds);
            $activeCount = $hotelBookings->where('status', '!=', 'cancelled')->count();
            $revenue = (float) $hotelBookings
                ->where('status', '!=', 'cancelled')
                ->sum(fn ($b) => (float) ($paidByBookingId[$b->id] ?? 0.0));

            return [
                'id' => $hotel->id,
                'name' => $hotel->name,
                'city' => $hotel->city,
                'status' => $hotel->status,
                'bookings_count' => $activeCount,
                'revenue' => $revenue,
            ];
        })
            ->sort(fn (array $a, array $b) => ($b['bookings_count'] <=> $a['bookings_count']) ?: ($b['revenue'] <=> $a['revenue']))
            ->take(5)
            ->values()
            ->all();

        // Preload 7-day active holds once to avoid N+1 per hotel/day.
        $days = [];
        for ($d = 0; $d < 7; $d++) {
            $days[] = Carbon::today()->addDays($d)->format('Y-m-d');
        }
        $windowStart = $days[0];
        $windowEnd = $days[count($days) - 1];
        $windowBookings = empty($allRoomIds)
            ? collect()
            : Booking::whereIn('room_id', $allRoomIds)
                ->activeHold()
                ->where('status', '!=', 'completed')
                ->where('check_out', '>', $windowStart)
                ->where('check_in', '<=', $windowEnd)
                ->get(['room_id', 'check_in', 'check_out', 'status', 'booking_code']);

        $priorityHotels = $hotels->sort(function (Hotel $a, Hotel $b) use ($windowBookings) {
            $aHas = $windowBookings->whereIn('room_id', $a->rooms->pluck('id')->all())->isNotEmpty() ? 1 : 0;
            $bHas = $windowBookings->whereIn('room_id', $b->rooms->pluck('id')->all())->isNotEmpty() ? 1 : 0;
            if ($aHas !== $bHas) {
                return $bHas <=> $aHas;
            }
            if ((int) $a->featured !== (int) $b->featured) {
                return (int) $b->featured <=> (int) $a->featured;
            }
            return $a->id <=> $b->id;
        })->take(10);

        $occupancyCalendar = $priorityHotels->map(function (Hotel $hotel) use ($days, $windowBookings) {
            $roomIds = $hotel->rooms->pluck('id')->all();
            $totalRooms = max(1, count($roomIds));
            $hotelBookings = $windowBookings->whereIn('room_id', $roomIds);

            $slots = [];
            foreach ($days as $day) {
                $dayMatches = $hotelBookings->filter(function ($b) use ($day) {
                    return $b->check_in->format('Y-m-d') <= $day && $b->check_out->format('Y-m-d') > $day;
                });
                $occupiedRooms = $dayMatches->pluck('room_id')->unique()->count();
                $firstMatch = $dayMatches->first();
                $slots[] = [
                    'date' => $day,
                    'occupied' => $occupiedRooms >= $totalRooms,
                    'booking_code' => $firstMatch?->booking_code,
                    'status' => $firstMatch?->status,
                ];
            }

            return [
                'hotel_id' => $hotel->id,
                'hotel_name' => $hotel->name,
                'slots' => $slots,
            ];
        })->values()->all();

        $recentBookings = Booking::with(['customer.user', 'room.hotel.photos', 'wisata', 'latestPayment'])
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $activeVouchers = Voucher::where('status', 'active')
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        $recentReviews = Review::with(['customer', 'booking.room.hotel', 'booking.wisata'])
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Ringkasan dashboard admin.',
            'data' => [
                'total_revenue' => $totalRevenue,
                'active_reservations' => $activeReservations,
                'total_bookings' => $totalBookings,
                'total_villas' => $totalVillas,
                'total_wisata' => $totalWisata,
                'total_users' => $totalUsers,
                'total_partners' => $totalPartners,
                'pending_partners' => $pendingPartners,
                'pending_hotels' => $pendingHotels,
                'total_rooms' => Room::count(),
                'average_rating' => $averageRating,
                'review_count' => $reviewCount,
                'monthly_series' => $monthlySeries,
                'property_performance' => $propertyPerformance,
                'occupancy_calendar' => [
                    'days' => $days,
                    'rows' => $occupancyCalendar,
                ],
                'recent_bookings' => $recentBookings,
                'active_vouchers' => $activeVouchers,
                'recent_reviews' => $recentReviews,
            ],
        ]);
    }

    public function reports()
    {
        $paidBase = Payment::where('payments.status', 'paid')
            ->join('bookings', 'bookings.id', '=', 'payments.booking_id')
            ->where('bookings.status', '!=', 'cancelled');

        $paidTotal = (float) (clone $paidBase)->sum('payments.amount');
        $villaRevenue = (float) (clone $paidBase)->where('bookings.item_type', 'villa')->sum('payments.amount');
        $wisataRevenue = (float) (clone $paidBase)->where('bookings.item_type', 'wisata')->sum('payments.amount');

        $statusBreakdown = Booking::select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $hotels = Hotel::with('rooms')->get();
        $allRoomIds = $hotels->flatMap(fn (Hotel $h) => $h->rooms->pluck('id'))->all();
        $allVillaBookings = empty($allRoomIds)
            ? collect()
            : Booking::whereIn('room_id', $allRoomIds)->where('status', '!=', 'cancelled')->get(['id', 'room_id']);
        $paidByBookingId = Payment::where('status', 'paid')
            ->select('booking_id', DB::raw('SUM(amount) as paid_sum'))
            ->groupBy('booking_id')
            ->pluck('paid_sum', 'booking_id');

        $topVillas = $hotels->map(function (Hotel $hotel) use ($allVillaBookings, $paidByBookingId) {
            $roomIds = $hotel->rooms->pluck('id')->all();
            $bookings = $allVillaBookings->whereIn('room_id', $roomIds);

            return [
                'name' => $hotel->name,
                'city' => $hotel->city,
                'total_bookings' => $bookings->count(),
                'paid_revenue' => (float) $bookings->sum(fn ($b) => (float) ($paidByBookingId[$b->id] ?? 0.0)),
            ];
        })
            ->sort(fn (array $a, array $b) => ($b['paid_revenue'] <=> $a['paid_revenue']) ?: ($b['total_bookings'] <=> $a['total_bookings']))
            ->take(15)
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Laporan transaksi TripStay.',
            'data' => [
                'total_paid_revenue' => $paidTotal,
                'villa_revenue' => $villaRevenue,
                'wisata_revenue' => $wisataRevenue,
                'status_breakdown' => $statusBreakdown,
                'top_villas' => $topVillas,
            ],
        ]);
    }

    public function users()
    {
        $users = User::with(['role', 'customer', 'partner'])
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar pengguna.',
            'data' => $users,
        ]);
    }

    public function toggleUserStatus(Request $request, int $id)
    {
        $actor = $request->user();
        $user = User::with('role')->findOrFail($id);

        if ((int) $user->id === (int) $actor->id) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat menonaktifkan akun sendiri.',
            ], 422);
        }

        $targetRole = $user->role?->role_name;
        $actorRole = $actor->role?->role_name;
        if ($targetRole === 'Super_Admin' && $actorRole !== 'Super_Admin') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Super Admin yang dapat mengubah status akun Super Admin.',
            ], 403);
        }

        $user->status = $user->status === 'active' ? 'suspended' : 'active';
        $user->save();

        if ($user->status === 'suspended') {
            $user->tokens()->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Status user diperbarui.',
            'data' => $user,
        ]);
    }

    public function partners(Request $request)
    {
        $query = Partner::with('user')->orderByDesc('id');

        if ($request->filled('verify_status')) {
            $query->where('verify_status', $request->query('verify_status'));
        }

        return response()->json([
            'success' => true,
            'message' => 'Daftar mitra.',
            'data' => $query->get(),
        ]);
    }

    public function verifyPartner(Request $request, int $id)
    {
        $data = $request->validate([
            'verify_status' => 'required|in:verified,rejected',
        ]);

        $partner = Partner::findOrFail($id);
        $partner->update([
            'verify_status' => $data['verify_status'],
            'verified_by_admin_id' => $request->user()->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Status mitra diperbarui.',
            'data' => $partner->fresh('user'),
        ]);
    }

    public function hotels(Request $request)
    {
        $query = Hotel::with(['partner', 'rooms', 'photos', 'facilities'])->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $transformer = app(VillaController::class);
        $transformed = $transformer->transformHotels($query->get());

        return response()->json([
            'success' => true,
            'message' => 'Daftar hotel dan villa.',
            'data' => $transformed,
        ]);
    }

    public function verifyHotel(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => 'required|in:active,rejected',
        ]);

        $hotel = Hotel::findOrFail($id);
        $hotel->update([
            'status' => $data['status'],
            'verified_by_admin_id' => $request->user()->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Status properti diperbarui.',
            'data' => $hotel->fresh(['partner', 'rooms', 'photos', 'facilities']),
        ]);
    }

    public function storeHotel(Request $request)
    {
        $data = $request->validate([
            'partner_id' => 'nullable|exists:partners,id',
            'name' => 'required|string|max:150',
            'property_type' => 'sometimes|in:villa,hotel',
            'description' => 'nullable|string',
            'address' => 'required|string',
            'city' => 'required|string|max:100',
            'region' => 'nullable|string|max:100',
            'bedrooms' => 'sometimes|integer|min:1|max:255',
            'max_guests' => 'sometimes|integer|min:1|max:255',
            'featured' => 'sometimes|boolean',
            'base_price' => 'nullable|numeric|gt:0',
            'image_url' => ['nullable', 'string', 'max:255', 'regex:/^(https?:\/\/|\/)/i'],
            'facilities' => 'nullable|array|max:30',
            'facilities.*' => 'string|min:1|max:100',
        ]);

        $partnerId = $data['partner_id'] ?? Partner::value('id');
        if (!$partnerId) {
            return response()->json([
                'success' => false,
                'message' => 'Belum ada mitra terdaftar.',
            ], 422);
        }

        $hotel = DB::transaction(function () use ($data, $partnerId, $request) {
            $hotel = Hotel::create([
                'partner_id' => $partnerId,
                'slug' => Str::slug($data['name']) . '-' . Str::lower(Str::random(4)),
                'property_type' => $data['property_type'] ?? 'villa',
                'name' => $data['name'],
                'description' => $data['description'] ?? '',
                'address' => $data['address'],
                'city' => $data['city'],
                'region' => $data['region'] ?? 'Jawa Barat',
                'bedrooms' => $data['bedrooms'] ?? 2,
                'max_guests' => $data['max_guests'] ?? 4,
                'featured' => $data['featured'] ?? false,
                'status' => 'active',
                'verified_by_admin_id' => $request->user()->id,
            ]);

            HotelPhoto::create([
                'hotel_id' => $hotel->id,
                'photo_url' => $data['image_url'] ?? '/images/villa-sunset.jpg',
                'is_primary' => true,
            ]);

            Room::create([
                'hotel_id' => $hotel->id,
                'room_name' => 'Unit Utama ' . Str::limit($data['name'], 60, ''),
                'room_type' => ($data['property_type'] ?? 'villa') === 'hotel' ? 'Deluxe Room' : 'Entire Villa',
                'base_price' => $data['base_price'] ?? 1500000,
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

        $hotel->load(['partner', 'rooms', 'photos', 'facilities']);

        return response()->json([
            'success' => true,
            'message' => 'Properti villa berhasil ditambahkan.',
            'data' => app(VillaController::class)->transformHotel($hotel),
        ], 201);
    }

    public function updateHotel(Request $request, int $id)
    {
        $hotel = Hotel::with(['rooms', 'photos'])->findOrFail($id);

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:150',
            'property_type' => 'sometimes|in:villa,hotel',
            'description' => 'nullable|string',
            'address' => 'sometimes|required|string',
            'city' => 'sometimes|required|string|max:100',
            'region' => 'nullable|string|max:100',
            'bedrooms' => 'sometimes|integer|min:1|max:255',
            'max_guests' => 'sometimes|integer|min:1|max:255',
            'featured' => 'sometimes|boolean',
            'status' => 'sometimes|in:pending,active,inactive,rejected',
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

        $fresh = $hotel->fresh(['partner', 'rooms', 'photos', 'facilities']);

        return response()->json([
            'success' => true,
            'message' => 'Properti villa berhasil diperbarui.',
            'data' => app(VillaController::class)->transformHotel($fresh),
        ]);
    }

    public function destroyHotel(int $id)
    {
        $hotel = Hotel::with('rooms')->findOrFail($id);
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
            'message' => 'Properti villa dihapus.',
        ]);
    }

    public function storeRoom(Request $request, int $hotelId)
    {
        Hotel::findOrFail($hotelId);

        $data = $request->validate([
            'room_name' => 'required|string|max:100',
            'room_type' => 'required|string|max:50',
            'base_price' => 'required|numeric|gt:0',
            'capacity' => 'required|integer|min:1|max:255',
        ]);

        $data['hotel_id'] = $hotelId;
        $room = Room::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Unit kamar ditambahkan.',
            'data' => $room,
        ], 201);
    }

    public function updateRoom(Request $request, int $id)
    {
        $room = Room::findOrFail($id);

        $data = $request->validate([
            'room_name' => 'sometimes|required|string|max:100',
            'room_type' => 'sometimes|required|string|max:50',
            'base_price' => 'sometimes|required|numeric|gt:0',
            'capacity' => 'sometimes|required|integer|min:1|max:255',
        ]);

        $room->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Unit kamar diperbarui.',
            'data' => $room,
        ]);
    }

    public function destroyRoom(int $id)
    {
        $room = Room::findOrFail($id);
        if (Booking::where('room_id', $room->id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Unit kamar tidak dapat dihapus karena memiliki riwayat reservasi.',
            ], 422);
        }

        $room->delete();

        return response()->json([
            'success' => true,
            'message' => 'Unit kamar dihapus.',
        ]);
    }

    public function storeStaff(Request $request)
    {
        $actor = $request->user();
        $actorRole = $actor->role?->role_name;

        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|max:150|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|string|min:6',
            'role_name' => 'required|in:Admin,Customer_Support,Super_Admin',
        ]);

        if ($data['role_name'] === 'Super_Admin' && $actorRole !== 'Super_Admin') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Super Admin yang dapat membuat akun Super Admin.',
            ], 403);
        }

        $roleModel = Role::firstOrCreate(['role_name' => $data['role_name']]);

        $user = new User([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
        ]);
        $user->role_id = $roleModel->id;
        $user->status = 'active';
        $user->save();

        $user->load(['role', 'customer', 'partner']);

        return response()->json([
            'success' => true,
            'message' => 'Akun karyawan internal berhasil dibuat.',
            'data' => $user,
        ], 201);
    }

    public function systemStatus()
    {
        $dbConnected = false;
        try {
            DB::select('SELECT 1');
            $dbConnected = true;
        } catch (\Throwable $e) {
            $dbConnected = false;
        }

        $load = function_exists('sys_getloadavg') ? sys_getloadavg() : [0, 0, 0];
        $uploadsDir = storage_path('app/public/uploads');
        if (!is_dir($uploadsDir)) {
            @mkdir($uploadsDir, 0775, true);
        }

        $diskFreeBytes = @disk_free_space(base_path());
        $diskTotalBytes = @disk_total_space(base_path());

        return response()->json([
            'success' => true,
            'message' => 'Status kesehatan sistem TripStay.',
            'data' => [
                'database' => [
                    'connected' => $dbConnected,
                    'driver' => config('database.default'),
                    'counts' => $dbConnected ? [
                        'users' => User::count(),
                        'partners' => Partner::count(),
                        'properties' => Hotel::count(),
                        'wisata' => WisataDestination::count(),
                        'bookings' => Booking::count(),
                        'payments' => Payment::count(),
                        'vouchers' => Voucher::count(),
                    ] : [],
                ],
                'midtrans' => [
                    'mode' => config('services.midtrans.is_production', false) ? 'Production' : 'Sandbox',
                    'server_key_configured' => trim((string) config('services.midtrans.server_key', '')) !== '',
                    'override_notification_configured' => trim((string) config('services.midtrans.override_notification_url', '')) !== '',
                ],
                'runtime' => [
                    'php_version' => PHP_VERSION,
                    'laravel_version' => app()->version(),
                    'app_env' => config('app.env'),
                    'api_rate_limit_per_min' => 300,
                    'cpu_load_1m' => round((float) ($load[0] ?? 0), 2),
                    'cpu_load_5m' => round((float) ($load[1] ?? 0), 2),
                    'memory_usage_mb' => round(memory_get_usage(true) / 1048576, 1),
                    'disk_free_gb' => $diskFreeBytes !== false ? round($diskFreeBytes / 1073741824, 1) : null,
                    'disk_total_gb' => $diskTotalBytes !== false ? round($diskTotalBytes / 1073741824, 1) : null,
                    'uploads_writable' => is_writable($uploadsDir),
                ],
                'timestamp' => now()->toIso8601String(),
            ],
        ]);
    }
}
