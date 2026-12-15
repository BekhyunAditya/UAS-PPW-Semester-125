<?php

namespace App\Http\Controllers;

use App\Models\BookingRequest;
use App\Models\ScheduleOccurrence;
use App\Support\FrontendData;
use App\Support\OccurrenceWindow;
use App\Support\RoomAllocation;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BookingRequestController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['sometimes', Rule::in(['PENDING', 'APPROVED', 'REJECTED', 'CANCELLED'])],
            'date' => ['sometimes', 'date_format:Y-m-d'],
            'occurrence_id' => ['sometimes', 'integer', 'min:1'],
        ]);
        $query = BookingRequest::query()->with(FrontendData::bookingRelations());
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (isset($filters['date'])) {
            $query->whereHas('occurrence', fn ($q) => $q->whereDate('occurrence_date', $filters['date']));
        }
        if (isset($filters['occurrence_id'])) {
            $query->where('occurrence_id', $filters['occurrence_id']);
        }
        if (($filters['status'] ?? null) === BookingRequest::STATUS_PENDING) {
            $query->orderBy('id');
        } else {
            $query->latest('id');
        }

        if ($request->user()->isPj()) {
            $query->where('requested_by', $request->user()->id);
        }

        $at = now()->startOfSecond();

        return response()->json($query->paginate(25)->withQueryString()
            ->through(fn (BookingRequest $booking) => FrontendData::booking($booking, $at, $request->user()->isAdmin()))
        )->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, string $booking): JsonResponse
    {
        $model = BookingRequest::query()->with(FrontendData::bookingRelations())->findOrFail($booking);
        abort_unless($request->user()->isAdmin() || (int) $model->requested_by === (int) $request->user()->id, 403, 'Pengajuan ini bukan milik Anda.');

        return response()->json(['data' => FrontendData::booking($model, now()->startOfSecond(), $request->user()->isAdmin())])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'occurrence_id' => ['nullable', 'integer', 'min:1', 'prohibits:room_code,occurrence_date,start_time,end_time'],
            'room_code' => ['required_without:occurrence_id', 'string', 'exists:rooms,room_code'],
            'occurrence_date' => ['required_without:occurrence_id', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required_without:occurrence_id', 'date_format:H:i'],
            'end_time' => ['required_without:occurrence_id', 'date_format:H:i', 'after:start_time'],
            'subject_code' => ['required', 'string', 'exists:subjects,subject_code'],
            'purpose' => ['required', 'string', 'max:1000'],
        ]);
        $room = isset($data['occurrence_id']) ? ScheduleOccurrence::findOrFail($data['occurrence_id'])->room_code : $data['room_code'];
        $booking = DB::transaction(function () use ($request, $data, $room) {
            RoomAllocation::lock($room);
            $at = now()->startOfSecond();
            if (isset($data['occurrence_id'])) {
                $occurrence = ScheduleOccurrence::query()->lockForUpdate()->findOrFail($data['occurrence_id']);
                abort_unless($occurrence->academic_schedule_id !== null && OccurrenceWindow::isBookable($occurrence, $at), 409, 'Slot tidak dapat diajukan.');
            } else {
                $date = $data['occurrence_date'];
                $start = $data['start_time'].':00';
                $end = $data['end_time'].':00';
                abort_if(CarbonImmutable::parse($date.' '.$start, config('app.timezone'))->lte($at), 409, 'Jam peminjaman harus di masa mendatang.');
                abort_if(RoomAllocation::freeConflict($room, $date, $start, $end), 409, 'Waktu bertabrakan dengan jadwal rutin atau peminjaman disetujui. Gunakan slot yang dilepas jika tersedia.');
                $duplicate = RoomAllocation::overlap($room, $date, $start, $end)->whereHas('bookingRequests', fn ($q) => $q->where('requested_by', $request->user()->id)->where('status', BookingRequest::STATUS_PENDING))->lockForUpdate()->first();
                abort_if($duplicate, 409, 'Anda sudah memiliki pengajuan menunggu yang bertabrakan.');
                $occurrence = ScheduleOccurrence::create([
                    'academic_schedule_id' => null, 'room_code' => $room, 'occurrence_date' => $date,
                    'start_time' => $start, 'end_time' => $end, 'status' => ScheduleOccurrence::STATUS_AVAILABLE,
                    'confirmation_deadline' => CarbonImmutable::parse($date)->subDay()->endOfDay()->startOfSecond(),
                ]);
            }
            $assignment = $request->user()->pjs()->where('subject_code', $data['subject_code'])->activeOn($occurrence->occurrence_date->toDateString())->sharedLock()->first();
            abort_unless($assignment, 403, 'Mata kuliah ini di luar penugasan PJ Anda pada tanggal pemakaian.');
            abort_if($occurrence->bookingRequests()->where('requested_by', $request->user()->id)->where('status', BookingRequest::STATUS_PENDING)->lockForUpdate()->first(), 409, 'Anda sudah memiliki permintaan PENDING untuk slot ini.');
            if (! $occurrence->isAvailable()) {
                $occurrence->update(['status' => ScheduleOccurrence::STATUS_AVAILABLE]);
            }

            return $occurrence->bookingRequests()->create([
                'subject_code' => $data['subject_code'], 'requested_by' => $request->user()->id,
                'purpose' => $data['purpose'], 'status' => BookingRequest::STATUS_PENDING,
            ]);
        }, 3);

        return response()->json(['data' => FrontendData::booking($booking->load(FrontendData::bookingRelations()), now()->startOfSecond(), false)], 201);
    }

    public function cancel(Request $request, string $booking): JsonResponse
    {
        return $this->review($request, $booking, BookingRequest::STATUS_CANCELLED, null);
    }

    public function approve(Request $request, string $booking): JsonResponse
    {
        return $this->review($request, $booking, BookingRequest::STATUS_APPROVED, null);
    }

    public function reject(Request $request, string $booking): JsonResponse
    {
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'max:1000']]);

        return $this->review($request, $booking, BookingRequest::STATUS_REJECTED, $data['rejection_reason']);
    }

    private function review(Request $request, string $bookingId, string $decision, ?string $reason): JsonResponse
    {
        $found = BookingRequest::with('occurrence')->findOrFail($bookingId);
        $reviewed = DB::transaction(function () use ($request, $found, $decision, $reason) {
            RoomAllocation::lock($found->occurrence->room_code);
            $occurrence = ScheduleOccurrence::query()->lockForUpdate()->findOrFail($found->occurrence_id);
            $locked = $occurrence->bookingRequests()->lockForUpdate()->findOrFail($found->id);
            if ($decision === BookingRequest::STATUS_CANCELLED) {
                abort_unless((int) $locked->requested_by === (int) $request->user()->id, 403, 'Permintaan ini bukan milik Anda.');
            }
            abort_unless($locked->status === BookingRequest::STATUS_PENDING, 409, 'Permintaan sudah diproses.');
            $at = now()->startOfSecond();
            $review = $decision === BookingRequest::STATUS_CANCELLED ? [] : ['reviewed_by' => $request->user()->id, 'reviewed_at' => $at];
            if ($decision === BookingRequest::STATUS_APPROVED) {
                abort_unless(OccurrenceWindow::isBookable($occurrence, $at), 409, 'Slot sudah tidak dapat dipesan.');
                abort_if(RoomAllocation::approvalConflict($occurrence), 409, 'Waktu sudah dialokasikan.');
                abort_unless($locked->requester?->pjs()->where('subject_code', $locked->subject_code)->activeOn($occurrence->occurrence_date->toDateString())->sharedLock()->first(), 409, 'Penugasan PJ tidak lagi berlaku.');
                $occurrence->update(['status' => ScheduleOccurrence::STATUS_RESERVED]);
                // Tolak pesaing, termasuk slot mandiri dengan ID berbeda dan irisan sebagian.
                $ids = RoomAllocation::overlap($occurrence->room_code, $occurrence->occurrence_date->toDateString(), $occurrence->start_time, $occurrence->end_time)->lockForUpdate()->pluck('id');
                $competitors = BookingRequest::query()->whereIn('occurrence_id', $ids)->where('status', BookingRequest::STATUS_PENDING)->where('id', '<>', $locked->id)->lockForUpdate()->get();
                foreach ($competitors as $competitor) {
                    $competitor->update($review + ['status' => BookingRequest::STATUS_REJECTED, 'rejection_reason' => 'Peminjaman lain pada interval yang bertabrakan sudah disetujui.']);
                }
            }
            $locked->update($review + ['status' => $decision, 'rejection_reason' => $reason]);

            return $locked->refresh();
        }, 3);

        return response()->json(['data' => FrontendData::booking($reviewed->load(FrontendData::bookingRelations()), now()->startOfSecond(), $request->user()->isAdmin())]);
    }
}
