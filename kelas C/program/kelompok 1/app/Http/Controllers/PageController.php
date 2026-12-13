<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\BuatQrisService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function beranda(): View
    {
        return view('beranda');
    }

    public function pilihLapangan(Request $request): View
    {
        $jenis = $request->query('jenis', 'semua');

        return view('pilih-lapangan', compact('jenis'));
    }

    public function formBooking(Request $request): View
    {
        $idLapangan = $request->query('id_lapangan', 'LP001');
        $loggedInUser = $request->session()->get('user');

        return view('form-booking', compact('idLapangan', 'loggedInUser'));
    }

    public function bookingBerhasil(Request $request): View
    {
        $idBooking = $request->query('id_booking');

        $booking = $idBooking
            ? Booking::with(['user', 'lapangan.jenisOlahraga', 'latestPembayaran'])->find($idBooking)
            : Booking::with(['user', 'lapangan.jenisOlahraga', 'latestPembayaran'])->orderByDesc('id_booking')->first();

        return view('booking-berhasil', compact('booking'));
    }

    public function pembayaran(string $idBooking, BuatQrisService $buatQrisService): View
    {
        $booking = Booking::with(['user', 'lapangan.jenisOlahraga', 'latestPembayaran'])
            ->findOrFail($idBooking);

        $pembayaran = $booking->latestPembayaran;
        $gatewayConfigured = $buatQrisService->isConfigured();
        $isTestMode = $buatQrisService->isTestMode();

        if ($pembayaran && $pembayaran->status === 'pending' && $pembayaran->is_test !== $isTestMode) {
            $pembayaran = null;
        }

        return view('pembayaran', compact('booking', 'pembayaran', 'gatewayConfigured', 'isTestMode'));
    }

    public function pesanan(Request $request): View
{
    $loggedInUser = $request->session()->get('user');

    return view('pesanan', compact('loggedInUser'));
}
}
