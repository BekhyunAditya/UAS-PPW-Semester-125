<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Lapangan;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookingService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $query = Booking::with(['user', 'lapangan.jenisOlahraga', 'latestPembayaran'])
        ->orderByDesc('tanggal')
        ->orderBy('jam_mulai');

    if ($request->filled('status')) {
        $status = trim($request->query('status'));

        if (!in_array($status, BookingService::STATUS_LIST, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Status tidak valid. Pilihan: ' . implode(', ', BookingService::STATUS_LIST),
            ], 400);
        }

        $query->where('status', $status);
    }

    if ($request->filled('id_user')) {
        $query->where('id_user', trim($request->query('id_user')));
    }

        $limit = max(1, min((int) $request->query('limit', 10), 50));
        $booking = $query->paginate($limit);

        return response()->json([
            'success' => true,
            'message' => 'Daftar booking berhasil diambil.',
            'data' => $booking,
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'id_user' => 'required|exists:user,id_user',
            'id_lapangan' => 'required|exists:lapangan,id_lapangan',
            'tanggal' => 'required|date',
            'jam_mulai' => 'required|date_format:H:i,H:i:s',
            'jam_selesai' => 'required|date_format:H:i,H:i:s|after:jam_mulai',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi input gagal.',
                'errors' => $validator->errors(),
            ], 400);
        }

        $data = $validator->validated();
        $lapangan = Lapangan::findOrFail($data['id_lapangan']);

        if ($lapangan->status !== 'tersedia') {
            return response()->json([
                'success' => false,
                'message' => 'Lapangan sedang tidak tersedia untuk dibooking.',
            ], 400);
        }

        $jamMulai = $this->bookingService->normalizeTime($data['jam_mulai']);
        $jamSelesai = $this->bookingService->normalizeTime($data['jam_selesai']);

        if ($this->bookingService->hasScheduleConflict($data['id_lapangan'], $data['tanggal'], $jamMulai, $jamSelesai)) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal bentrok! Lapangan sudah dibooking pada tanggal dan jam tersebut.',
            ], 409);
        }

        $booking = Booking::create([
            'id_booking' => $this->bookingService->generateIdBooking(),
            'id_user' => $data['id_user'],
            'id_lapangan' => $data['id_lapangan'],
            'tanggal' => $data['tanggal'],
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'total_harga' => $this->bookingService->calculateTotalHarga($lapangan, $jamMulai, $jamSelesai),
            'status' => 'Menunggu',
        ]);

        $booking->load(['user', 'lapangan.jenisOlahraga']);

        return response()->json([
            'success' => true,
            'message' => 'Booking berhasil dibuat.',
            'data' => $booking,
        ], 201);
    }

    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $booking = Booking::find($id);

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Booking tidak ditemukan.',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:' . implode(',', BookingService::STATUS_LIST),
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi status gagal.',
                'errors' => $validator->errors(),
            ], 400);
        }

        $statusBaru = $validator->validated()['status'];

        if ($booking->status === 'Dibatalkan' && $statusBaru !== 'Dibatalkan') {
            $tanggal = Carbon::parse($booking->tanggal)->format('Y-m-d');

            if ($this->bookingService->hasScheduleConflict($booking->id_lapangan, $tanggal, $booking->jam_mulai, $booking->jam_selesai, $booking->id_booking)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak bisa mengaktifkan booking karena slot waktu sudah dipakai booking lain.',
                ], 409);
            }
        }

        $booking->update(['status' => $statusBaru]);
        $booking->load(['user', 'lapangan.jenisOlahraga']);

        return response()->json([
            'success' => true,
            'message' => 'Status booking berhasil diperbarui.',
            'data' => $booking,
        ], 200);
    }
}
