<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Partner;
use App\Models\Review;
use App\Models\WisataDestination;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WisataController extends Controller
{
    public function index(Request $request)
    {
        $query = WisataDestination::where('status', 'active');

        if ($request->filled('region')) {
            $query->where('region', 'like', '%' . $request->query('region') . '%');
        }

        if ($request->filled('search')) {
            $kw = $request->query('search');
            $query->where(function ($q) use ($kw) {
                $q->where('name', 'like', "%{$kw}%")
                    ->orWhere('location', 'like', "%{$kw}%")
                    ->orWhere('region', 'like', "%{$kw}%");
            });
        }

        $items = $query->orderByDesc('featured')->orderBy('id')->get();
        $data = $this->transformCollection($items);

        return response()->json([
            'success' => true,
            'message' => 'Data destinasi wisata berhasil diambil.',
            'data' => $data,
        ]);
    }

    public function show($idOrSlug)
    {
        $item = WisataDestination::where('status', 'active')
            ->where(function ($q) use ($idOrSlug) {
                if (is_numeric($idOrSlug)) {
                    $q->where('id', (int) $idOrSlug);
                } else {
                    $q->where('slug', $idOrSlug);
                }
            })->first();

        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => 'Destinasi wisata tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail destinasi wisata berhasil diambil.',
            'data' => $this->transformWisata($item, true),
        ]);
    }

    public function adminIndex()
    {
        $items = $this->transformCollection(WisataDestination::orderByDesc('id')->get());

        return response()->json([
            'success' => true,
            'message' => 'Daftar seluruh destinasi wisata.',
            'data' => $items,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'partner_id' => 'nullable|exists:partners,id',
            'name' => 'required|string|max:150',
            'description' => 'nullable|string',
            'location' => 'required|string|max:150',
            'region' => 'required|string|max:100',
            'ticket_price' => 'required|numeric|min:0',
            'open_hours' => 'required|string|max:60',
            'image_url' => ['nullable', 'string', 'max:255', 'regex:/^(https?:\/\/|\/)/i'],
            'facilities' => 'nullable|array|max:30',
            'facilities.*' => 'string|min:1|max:100',
            'featured' => 'sometimes|boolean',
            'status' => 'sometimes|in:pending,active,inactive,rejected',
        ]);

        $partnerId = $data['partner_id'] ?? Partner::value('id');
        if (!$partnerId) {
            return response()->json([
                'success' => false,
                'message' => 'Belum ada mitra terdaftar untuk mengaitkan destinasi wisata.',
            ], 422);
        }

        $wisata = WisataDestination::create([
            'partner_id' => $partnerId,
            'slug' => Str::slug($data['name']) . '-' . Str::lower(Str::random(4)),
            'name' => $data['name'],
            'description' => $data['description'] ?? '',
            'location' => $data['location'],
            'region' => $data['region'],
            'ticket_price' => $data['ticket_price'],
            'open_hours' => $data['open_hours'],
            'image_url' => $data['image_url'] ?? '/images/wisata-dreamland.jpg',
            'facilities_json' => $data['facilities'] ?? ['Parkir', 'Toilet'],
            'featured' => $data['featured'] ?? false,
            'status' => $data['status'] ?? 'active',
            'verified_by_admin_id' => $request->user()->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Destinasi wisata ditambahkan.',
            'data' => $this->transformWisata($wisata),
        ], 201);
    }

    public function update(Request $request, int $id)
    {
        $wisata = WisataDestination::findOrFail($id);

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
            'featured' => 'sometimes|boolean',
            'status' => 'sometimes|in:pending,active,inactive,rejected',
        ]);

        $updatePayload = $data;
        if (array_key_exists('facilities', $data)) {
            $updatePayload['facilities_json'] = $data['facilities'];
            unset($updatePayload['facilities']);
        }

        $wisata->update($updatePayload);

        return response()->json([
            'success' => true,
            'message' => 'Destinasi wisata diperbarui.',
            'data' => $this->transformWisata($wisata->fresh()),
        ]);
    }

    public function destroy(int $id)
    {
        $wisata = WisataDestination::findOrFail($id);
        $hasBookings = Booking::where('wisata_id', $wisata->id)->exists();

        if ($hasBookings) {
            $wisata->update(['status' => 'inactive']);
            return response()->json([
                'success' => true,
                'message' => 'Destinasi wisata memiliki riwayat reservasi sehingga dinonaktifkan.',
            ]);
        }

        $wisata->delete();

        return response()->json([
            'success' => true,
            'message' => 'Destinasi wisata dihapus.',
        ]);
    }

    public function transformCollection(Collection $items): Collection
    {
        $ids = $items->pluck('id')->all();
        $stats = empty($ids)
            ? collect()
            : DB::table('reviews')
                ->join('bookings', 'bookings.id', '=', 'reviews.booking_id')
                ->whereIn('bookings.wisata_id', $ids)
                ->groupBy('bookings.wisata_id')
                ->selectRaw('bookings.wisata_id, COUNT(reviews.id) as review_count, AVG(reviews.rating) as avg_rating')
                ->get()
                ->keyBy('wisata_id');

        $emptyStats = (object) ['review_count' => 0, 'avg_rating' => 0.0];

        return $items->map(
            fn (WisataDestination $w) => $this->transformWisata($w, false, $stats->get($w->id) ?? $emptyStats)
        );
    }

    public function transformWisata(WisataDestination $w, bool $includeReviews = false, ?object $preloadedStats = null): array
    {
        if ($preloadedStats !== null && !$includeReviews) {
            $count = (int) ($preloadedStats->review_count ?? 0);
            $avg = $count > 0 ? round((float) ($preloadedStats->avg_rating ?? 0), 1) : 0.0;
            $reviewsQuery = null;
        } else {
            $reviewsQuery = Review::with('customer')
                ->whereHas('booking', fn ($q) => $q->where('wisata_id', $w->id));
            $count = (clone $reviewsQuery)->count();
            $avg = $count > 0 ? round((float) (clone $reviewsQuery)->avg('rating'), 1) : 0.0;
        }

        $facilities = is_array($w->facilities_json) ? $w->facilities_json : [];

        $payload = [
            'id' => $w->id,
            'slug' => $w->slug,
            'name' => $w->name,
            'description' => $w->description,
            'location' => $w->location,
            'region' => $w->region,
            'ticket_price' => (float) $w->ticket_price,
            'open_hours' => $w->open_hours,
            'image' => $w->image_url,
            'image_url' => $w->image_url,
            'facilities' => $facilities,
            'featured' => (bool) $w->featured,
            'status' => $w->status,
            'rating' => $avg,
            'review_count' => $count,
        ];

        if ($includeReviews && $reviewsQuery) {
            $payload['reviews'] = $reviewsQuery->orderByDesc('id')->get()->map(fn (Review $r) => [
                'id' => $r->id,
                'booking_id' => $r->booking_id,
                'customer_id' => $r->customer_id,
                'customer_name' => $r->customer?->full_name ?? 'Tamu TripStay',
                'item_type' => 'wisata',
                'item_id' => $w->id,
                'rating' => (int) $r->rating,
                'comment' => $r->comment,
                'created_at' => optional($r->created_at)->toDateString(),
            ])->values()->all();
        }

        return $payload;
    }
}
