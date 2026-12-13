<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Review;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class VillaController extends Controller
{
    public function index(Request $request)
    {
        $query = Hotel::with(['photos', 'rooms', 'facilities'])
            ->where('status', 'active');

        if ($request->filled('property_type') && in_array($request->query('property_type'), ['villa', 'hotel'], true)) {
            $query->where('property_type', $request->query('property_type'));
        }

        if ($request->filled('city')) {
            $query->where('city', 'like', '%' . $request->query('city') . '%');
        }

        if ($request->filled('region')) {
            $query->where('region', 'like', '%' . $request->query('region') . '%');
        }

        if ($request->filled('guests')) {
            $query->where('max_guests', '>=', (int) $request->query('guests'));
        }

        if ($request->filled('search')) {
            $keyword = $request->query('search');
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('city', 'like', "%{$keyword}%")
                    ->orWhere('region', 'like', "%{$keyword}%")
                    ->orWhere('address', 'like', "%{$keyword}%");
            });
        }

        $hotels = $query->orderByDesc('featured')->orderBy('id')->get();
        $data = $this->transformHotels($hotels);

        if ($request->filled('min_rating')) {
            $minRating = (float) $request->query('min_rating');
            $data = $data->filter(fn (array $item) => $item['rating'] >= $minRating)->values();
        }

        return response()->json([
            'success' => true,
            'message' => 'Data villa berhasil diambil.',
            'data' => $data,
        ]);
    }

    public function show($idOrSlug)
    {
        $hotel = Hotel::with(['photos', 'rooms', 'facilities'])
            ->where('status', 'active')
            ->where(function ($q) use ($idOrSlug) {
                if (is_numeric($idOrSlug)) {
                    $q->where('id', (int) $idOrSlug);
                } else {
                    $q->where('slug', $idOrSlug);
                }
            })
            ->first();

        if (!$hotel) {
            return response()->json([
                'success' => false,
                'message' => 'Villa tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail villa berhasil diambil.',
            'data' => $this->transformHotel($hotel, true),
        ]);
    }

    // Preload active bookings and review aggregates once to avoid N+1 per property.
    public function transformHotels(Collection $hotels): Collection
    {
        $allRoomIds = $hotels->flatMap(fn (Hotel $h) => $h->rooms->pluck('id'))->unique()->values()->all();

        if (!empty($allRoomIds)) {
            $activeBookingsByRoom = Booking::whereIn('room_id', $allRoomIds)
                ->activeHold()
                ->get(['room_id', 'check_in', 'check_out'])
                ->groupBy('room_id');

            $reviewStatsByHotel = DB::table('reviews')
                ->join('bookings', 'bookings.id', '=', 'reviews.booking_id')
                ->join('rooms', 'rooms.id', '=', 'bookings.room_id')
                ->whereIn('rooms.id', $allRoomIds)
                ->groupBy('rooms.hotel_id')
                ->selectRaw('rooms.hotel_id, COUNT(reviews.id) as review_count, AVG(reviews.rating) as avg_rating')
                ->get()
                ->keyBy('hotel_id');
        } else {
            $activeBookingsByRoom = collect();
            $reviewStatsByHotel = collect();
        }

        $preloaded = [
            'bookings_by_room' => $activeBookingsByRoom,
            'review_stats' => $reviewStatsByHotel,
        ];

        return $hotels->map(fn (Hotel $hotel) => $this->transformHotel($hotel, false, $preloaded));
    }

    public function transformHotel(Hotel $hotel, bool $includeReviews = false, ?array $preloaded = null): array
    {
        $rooms = $hotel->rooms;
        $defaultRoom = $rooms->sortBy('base_price')->first();
        $roomIds = $rooms->pluck('id')->all();
        $totalRooms = max(1, count($roomIds));

        $photos = $hotel->photos->pluck('photo_url')->values()->all();
        $primary = $hotel->photos->firstWhere('is_primary', true)?->photo_url
            ?? ($photos[0] ?? '/images/villa-sunset.jpg');
        if (empty($photos)) {
            $photos = [$primary];
        }

        $bookedDates = [];
        $reviewsCount = 0;
        $avgRating = 0.0;
        $reviewsQuery = null;

        if (!empty($roomIds)) {
            if ($preloaded !== null) {
                $activeBookings = collect();
                foreach ($roomIds as $rid) {
                    $roomBookings = $preloaded['bookings_by_room']->get($rid);
                    if ($roomBookings) {
                        $activeBookings = $activeBookings->concat($roomBookings);
                    }
                }
            } else {
                $activeBookings = Booking::whereIn('room_id', $roomIds)
                    ->activeHold()
                    ->get(['room_id', 'check_in', 'check_out']);
            }

            $dateRoomCounts = [];
            foreach ($activeBookings as $b) {
                $start = $b->check_in->copy();
                $end = $b->check_out->copy()->subDay();
                if ($end->lt($start)) {
                    $end = $start->copy();
                }
                foreach (CarbonPeriod::create($start, $end) as $date) {
                    $day = $date->format('Y-m-d');
                    $dateRoomCounts[$day][$b->room_id] = true;
                }
            }
            foreach ($dateRoomCounts as $day => $roomsMap) {
                if (count($roomsMap) >= $totalRooms) {
                    $bookedDates[] = $day;
                }
            }
            sort($bookedDates);

            if ($preloaded !== null && !$includeReviews) {
                $stat = $preloaded['review_stats']->get($hotel->id);
                $reviewsCount = (int) ($stat->review_count ?? 0);
                $avgRating = $reviewsCount > 0 ? round((float) $stat->avg_rating, 1) : 0.0;
            } else {
                $reviewsQuery = Review::with('customer')
                    ->whereHas('booking', fn ($q) => $q->whereIn('room_id', $roomIds));
                $reviewsCount = (clone $reviewsQuery)->count();
                $avgRating = $reviewsCount > 0 ? round((float) (clone $reviewsQuery)->avg('rating'), 1) : 0.0;
            }
        }

        $payload = [
            'id' => $hotel->id,
            'slug' => $hotel->slug,
            'property_type' => $hotel->property_type,
            'name' => $hotel->name,
            'location' => $hotel->city,
            'city' => $hotel->city,
            'region' => $hotel->region,
            'address' => $hotel->address,
            'description' => $hotel->description,
            'bedrooms' => $hotel->bedrooms,
            'max_guests' => $hotel->max_guests,
            'featured' => (bool) $hotel->featured,
            'status' => $hotel->status,
            'default_room_id' => $defaultRoom?->id,
            'price_per_night' => $defaultRoom ? (float) $defaultRoom->base_price : 0.0,
            'image' => $primary,
            'gallery' => $photos,
            'facilities' => $hotel->facilities->pluck('name')->values()->all(),
            'rating' => $avgRating,
            'review_count' => $reviewsCount,
            'booked_dates' => $bookedDates,
            'rooms' => $rooms->values()->all(),
        ];

        if ($includeReviews) {
            $payload['reviews'] = $reviewsQuery
                ? $reviewsQuery->orderByDesc('id')->get()->map(fn (Review $r) => [
                    'id' => $r->id,
                    'booking_id' => $r->booking_id,
                    'customer_id' => $r->customer_id,
                    'customer_name' => $r->customer?->full_name ?? 'Tamu TripStay',
                    'item_type' => 'villa',
                    'item_id' => $hotel->id,
                    'rating' => (int) $r->rating,
                    'comment' => $r->comment,
                    'created_at' => optional($r->created_at)->toDateString(),
                ])->values()->all()
                : [];
        }

        return $payload;
    }
}
