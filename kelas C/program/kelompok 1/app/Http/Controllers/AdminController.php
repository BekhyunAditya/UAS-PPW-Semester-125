<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\JenisOlahraga;
use App\Models\Lapangan;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function __construct(private readonly BookingService $bookingService)
    {
    }

    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($request->session()->has('admin')) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'identity' => 'required|string',
            'password' => 'required|string',
        ]);

        $admin = Admin::where('email', $credentials['identity'])
            ->orWhere('username', $credentials['identity'])
            ->first();

        if (! $admin || ! Hash::check($credentials['password'], $admin->password)) {
            return back()
                ->withInput($request->only('identity'))
                ->withErrors(['identity' => 'Username/email atau kata sandi admin salah.']);
        }

        $request->session()->put('admin', [
            'id_admin' => $admin->id_admin,
            'nama_admin' => $admin->nama_admin,
            'username' => $admin->username,
            'email' => $admin->email,
        ]);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('admin');

        return redirect()->route('admin.login')
            ->with('sukses', 'Berhasil keluar dari Panel Admin.');
    }

    public function dashboard(): View
    {
        $totalBooking = Booking::count();
        $totalPengguna = User::count();
        $lapanganTersedia = Lapangan::where('status', 'tersedia')->count();
        $pendapatan = $this->getPendapatanSummary();

        $olahragaStats = JenisOlahraga::orderBy('nama_jenis')
            ->get()
            ->map(function (JenisOlahraga $jenis) {
                $jumlahBooking = Booking::whereHas('lapangan', fn ($q) => $q->where('id_jenis', $jenis->id_jenis))->count();

                return (object) [
                    'id_jenis' => $jenis->id_jenis,
                    'nama_jenis' => $jenis->nama_jenis,
                    'jumlah_booking' => $jumlahBooking,
                ];
            });

        $bookingMenunggu = Booking::with(['user', 'lapangan.jenisOlahraga'])
            ->where('status', 'Menunggu')
            ->orderByDesc('tanggal')
            ->orderBy('jam_mulai')
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalBooking',
            'totalPengguna',
            'lapanganTersedia',
            'pendapatan',
            'olahragaStats',
            'bookingMenunggu'
        ));
    }

    public function booking(Request $request): View
    {
        $query = Booking::with(['user', 'lapangan.jenisOlahraga'])
            ->orderByDesc('tanggal')
            ->orderBy('jam_mulai');

        if ($request->filled('jenis')) {
            $jenis = $request->string('jenis')->toString();
            $query->whereHas('lapangan', fn ($q) => $q->where('id_jenis', $jenis));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal', $request->string('tanggal')->toString());
        }

        if ($request->filled('q')) {
            $search = $request->string('q')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('id_booking', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('nama_user', 'like', "%{$search}%"))
                    ->orWhereHas('lapangan', fn ($l) => $l->where('nama_lapangan', 'like', "%{$search}%"));
            });
        }

        $bookings = $query->paginate(8)->withQueryString();
        $jenisList = JenisOlahraga::orderBy('nama_jenis')->get();
        $statusList = BookingService::STATUS_LIST;

        $stats = [
            'total' => Booking::count(),
            'berhasil' => Booking::whereIn('status', ['Dikonfirmasi', 'Selesai'])->count(),
            'menunggu' => Booking::where('status', 'Menunggu')->count(),
            'dibatalkan' => Booking::where('status', 'Dibatalkan')->count(),
        ];

        return view('admin.booking', compact('bookings', 'jenisList', 'statusList', 'stats'));
    }

    public function updateBookingStatus(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'status' => 'required|in:' . implode(',', BookingService::STATUS_LIST),
        ]);

        if ($data['status'] !== 'Dibatalkan' && $this->bookingService->hasScheduleConflict(
            $booking->id_lapangan,
            $booking->tanggal->format('Y-m-d'),
            $booking->jam_mulai,
            $booking->jam_selesai,
            $booking->id_booking
        )) {
            return back()->with('gagal', "Booking {$booking->id_booking} tidak bisa diaktifkan karena bentrok jadwal.");
        }

        $booking->update(['status' => $data['status']]);

        return back()->with('sukses', "Status booking {$booking->id_booking} diubah menjadi {$data['status']}.");
    }

    public function lapangan(Request $request): View
    {
        $query = Lapangan::with('jenisOlahraga')->orderBy('id_lapangan');

        if ($request->filled('q')) {
            $search = $request->string('q')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('id_lapangan', 'like', "%{$search}%")
                    ->orWhere('nama_lapangan', 'like', "%{$search}%")
                    ->orWhere('lokasi', 'like', "%{$search}%");
            });
        }

        $lapangan = $query->paginate(8)->withQueryString();

        $stats = [
            'total' => Lapangan::count(),
            'tersedia' => Lapangan::where('status', 'tersedia')->count(),
            'tidak_tersedia' => Lapangan::where('status', '!=', 'tersedia')->count(),
        ];

        return view('admin.lapangan', compact('lapangan', 'stats'));
    }

    public function pengguna(Request $request): View
    {
        $query = User::withCount('booking')->orderBy('id_user');

        if ($request->filled('q')) {
            $search = $request->string('q')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('nama_user', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(8)->withQueryString();
        $totalPengguna = User::count();
        $pendapatan = $this->getPendapatanSummary();

        return view('admin.pengguna', compact('users', 'totalPengguna', 'pendapatan'));
    }

    public function editLapangan(Lapangan $lapangan): View
    {
        $jenisList = JenisOlahraga::orderBy('nama_jenis')->get();

        return view('admin.lapangan-edit', compact('lapangan', 'jenisList'));
    }

    public function updateLapangan(Request $request, Lapangan $lapangan): RedirectResponse
    {
        $data = $request->validate([
            'nama_lapangan' => 'required|string|max:50',
            'id_jenis' => 'required|exists:jenis_olahraga,id_jenis',
            'harga_per_jam' => 'required|integer|min:0',
            'lokasi' => 'required|string|max:255',
            'status' => 'required|in:tersedia,tidak_tersedia',
        ]);

        $lapangan->update($data);

        return redirect()->route('admin.lapangan')
            ->with('sukses', 'Lapangan berhasil diubah.');
    }

    public function editBooking(Booking $booking): View
    {
        $booking->load(['user', 'lapangan.jenisOlahraga']);
        $lapanganList = Lapangan::with('jenisOlahraga')->orderBy('nama_lapangan')->get();
        $statusList = BookingService::STATUS_LIST;

        return view('admin.booking-edit', compact('booking', 'lapanganList', 'statusList'));
    }

    public function updateBooking(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'id_lapangan' => 'required|exists:lapangan,id_lapangan',
            'tanggal' => 'required|date',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'status' => 'required|in:' . implode(',', BookingService::STATUS_LIST),
        ]);

        if ($data['status'] !== 'Dibatalkan' && $this->bookingService->hasScheduleConflict(
            $data['id_lapangan'],
            $data['tanggal'],
            $data['jam_mulai'],
            $data['jam_selesai'],
            $booking->id_booking
        )) {
            return back()->withInput()
                ->with('gagal', 'Jadwal bentrok dengan booking lain di lapangan tersebut.');
        }

        $lapangan = Lapangan::findOrFail($data['id_lapangan']);
        $durasiJam = (strtotime($data['jam_selesai']) - strtotime($data['jam_mulai'])) / 3600;
        $data['total_harga'] = (int) round($durasiJam * $lapangan->harga_per_jam);

        $booking->update($data);

        return redirect()->route('admin.booking')
            ->with('sukses', "Booking {$booking->id_booking} berhasil diubah.");
    }

    public function createLapangan(): View
    {
        $jenisList = JenisOlahraga::orderBy('nama_jenis')->get();

        return view('admin.lapangan-create', compact('jenisList'));
    }

    public function storeLapangan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_lapangan' => 'required|string|max:5|unique:lapangan,id_lapangan',
            'nama_lapangan' => 'required|string|max:50',
            'id_jenis' => 'required|exists:jenis_olahraga,id_jenis',
            'harga_per_jam' => 'required|integer|min:0',
            'lokasi' => 'required|string|max:255',
            'status' => 'required|in:tersedia,tidak_tersedia',
        ]);

        Lapangan::create($data);

        return redirect()->route('admin.lapangan')
            ->with('sukses', 'Lapangan berhasil ditambahkan.');
    }

    public function showLapangan(Lapangan $lapangan): View
    {
        $lapangan->load(['jenisOlahraga', 'booking.user']);

        return view('admin.lapangan-show', compact('lapangan'));
    }

    public function createBooking(): View
    {
        $userList = User::orderBy('nama_user')->get();
        $lapanganList = Lapangan::with('jenisOlahraga')->orderBy('nama_lapangan')->get();
        $statusList = BookingService::STATUS_LIST;

        return view('admin.booking-create', compact('userList', 'lapanganList', 'statusList'));
    }

    public function storeBooking(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_user' => 'required|exists:user,id_user',
            'id_lapangan' => 'required|exists:lapangan,id_lapangan',
            'tanggal' => 'required|date',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'status' => 'required|in:' . implode(',', BookingService::STATUS_LIST),
        ]);

        if ($data['status'] !== 'Dibatalkan' && $this->bookingService->hasScheduleConflict(
            $data['id_lapangan'],
            $data['tanggal'],
            $data['jam_mulai'],
            $data['jam_selesai']
        )) {
            return back()->withInput()
                ->with('gagal', 'Jadwal bentrok dengan booking lain di lapangan tersebut.');
        }

        $lapangan = Lapangan::findOrFail($data['id_lapangan']);
        $data['id_booking'] = $this->bookingService->generateIdBooking();
        $data['total_harga'] = $this->bookingService->calculateTotalHarga(
            $lapangan, $data['jam_mulai'], $data['jam_selesai']
        );

        Booking::create($data);

        return redirect()->route('admin.booking')
            ->with('sukses', "Booking {$data['id_booking']} berhasil ditambahkan.");
    }

    public function showBooking(Booking $booking): View
    {
        $booking->load(['user', 'lapangan.jenisOlahraga', 'latestPembayaran']);

        return view('admin.booking-show', compact('booking'));
    }

    private function getPendapatanSummary(): array
    {
        $paidQuery = Booking::whereIn('status', ['Dikonfirmasi', 'Selesai']);

        return [
            'hari_ini' => (int) (clone $paidQuery)->whereDate('tanggal', today())->sum('total_harga'),
            'minggu_ini' => (int) (clone $paidQuery)->whereBetween('tanggal', [now()->startOfWeek(), now()->endOfWeek()])->sum('total_harga'),
            'bulan_ini' => (int) (clone $paidQuery)->whereMonth('tanggal', now()->month)->whereYear('tanggal', now()->year)->sum('total_harga'),
            'total' => (int) (clone $paidQuery)->sum('total_harga'),
        ];
    }
}
