<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public const STATUS_LIST = BookingService::STATUS_LIST;

    public function __construct(private readonly BookingService $bookingService)
    {
    }

    public function index(): View
    {
        $booking = Booking::with(['user', 'lapangan.jenisOlahraga'])
            ->orderByDesc('tanggal')
            ->orderBy('jam_mulai')
            ->get();

        return view('booking.index', compact('booking'));
    }

    public function create(): View
    {
        $lapangan = Lapangan::with('jenisOlahraga')
            ->where('status', 'tersedia')
            ->orderBy('nama_lapangan')
            ->get();
        $user = User::orderBy('nama_user')->get();

        return view('booking.create', compact('lapangan', 'user'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateBooking($request, false);
        $lapangan = Lapangan::findOrFail($data['id_lapangan']);

        if ($lapangan->status !== 'tersedia') {
            return back()->withInput()->withErrors([
                'id_lapangan' => 'Lapangan sedang tidak tersedia untuk dibooking.',
            ]);
        }

        $jamMulai = $this->bookingService->normalizeTime($data['jam_mulai']);
        $jamSelesai = $this->bookingService->normalizeTime($data['jam_selesai']);
        $status = $data['status'] ?? 'Menunggu';

        if ($status !== 'Dibatalkan' && $this->bookingService->hasScheduleConflict($data['id_lapangan'], $data['tanggal'], $jamMulai, $jamSelesai)) {
            return back()->withInput()->withErrors([
                'jam_mulai' => 'Jadwal bentrok! Lapangan sudah dibooking pada tanggal dan jam tersebut.',
            ]);
        }

        Booking::create([
            'id_booking' => $this->bookingService->generateIdBooking(),
            'id_user' => $data['id_user'],
            'id_lapangan' => $data['id_lapangan'],
            'tanggal' => $data['tanggal'],
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'total_harga' => $this->bookingService->calculateTotalHarga($lapangan, $jamMulai, $jamSelesai),
            'status' => $status,
        ]);

        return redirect()->route('booking.index')
            ->with('sukses', 'Booking berhasil ditambahkan.');
    }

    public function show(Booking $booking): View
    {
        $booking->load(['user', 'lapangan.jenisOlahraga']);

        return view('booking.show', compact('booking'));
    }

    public function edit(Booking $booking): View
    {
        $lapangan = Lapangan::with('jenisOlahraga')->orderBy('nama_lapangan')->get();
        $user = User::orderBy('nama_user')->get();
        $statusList = self::STATUS_LIST;

        return view('booking.edit', compact('booking', 'lapangan', 'user', 'statusList'));
    }

    public function update(Request $request, Booking $booking): RedirectResponse
    {
        $data = $this->validateBooking($request, true);
        $lapangan = Lapangan::findOrFail($data['id_lapangan']);

        if ($data['status'] !== 'Dibatalkan' && $lapangan->status !== 'tersedia') {
            return back()->withInput()->withErrors([
                'id_lapangan' => 'Lapangan sedang tidak tersedia untuk dibooking.',
            ]);
        }

        $jamMulai = $this->bookingService->normalizeTime($data['jam_mulai']);
        $jamSelesai = $this->bookingService->normalizeTime($data['jam_selesai']);

        if ($data['status'] !== 'Dibatalkan' && $this->bookingService->hasScheduleConflict($data['id_lapangan'], $data['tanggal'], $jamMulai, $jamSelesai, $booking->id_booking)) {
            return back()->withInput()->withErrors([
                'jam_mulai' => 'Jadwal bentrok! Lapangan sudah dibooking pada tanggal dan jam tersebut.',
            ]);
        }

        $booking->update([
            'id_user' => $data['id_user'],
            'id_lapangan' => $data['id_lapangan'],
            'tanggal' => $data['tanggal'],
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'total_harga' => $this->bookingService->calculateTotalHarga($lapangan, $jamMulai, $jamSelesai),
            'status' => $data['status'],
        ]);

        return redirect()->route('booking.index')
            ->with('sukses', 'Booking berhasil diubah.');
    }

    public function destroy(Booking $booking): RedirectResponse
    {
        $booking->delete();

        return redirect()->route('booking.index')
            ->with('sukses', 'Booking berhasil dihapus.');
    }

    private function validateBooking(Request $request, bool $statusRequired): array
    {
        $statusRule = $statusRequired ? 'required' : 'nullable';

        return $request->validate([
            'id_user' => 'required|exists:user,id_user',
            'id_lapangan' => 'required|exists:lapangan,id_lapangan',
            'tanggal' => 'required|date',
            'jam_mulai' => 'required|date_format:H:i,H:i:s',
            'jam_selesai' => 'required|date_format:H:i,H:i:s|after:jam_mulai',
            'status' => $statusRule . '|in:' . implode(',', self::STATUS_LIST),
        ]);
    }
}
