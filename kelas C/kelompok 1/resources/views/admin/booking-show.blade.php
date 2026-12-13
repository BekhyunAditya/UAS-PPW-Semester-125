@extends('admin.layout', [
    'active' => 'booking',
    'searchAction' => route('admin.booking'),
    'searchPlaceholder' => 'Cari booking, nama pemesan, lapangan...',
])

@section('title', 'Detail Booking')

@section('content')
    <div class="head">
        <div>
            <h1>Detail Booking</h1>
            <p>{{ $booking->id_booking }} — {{ $booking->user->nama_user ?? $booking->id_user }}</p>
        </div>
        <div style="display:flex; gap:10px;">
            <a href="{{ route('admin.booking.edit', $booking) }}" class="btn-main">Edit</a>
            <a href="{{ route('admin.booking') }}" class="btn-main">Kembali</a>
        </div>
    </div>

    <div class="tbl-wrap" style="max-width:640px;">
        <table class="tbl">
            <tbody>
                <tr><td><strong>ID Booking</strong></td><td>{{ $booking->id_booking }}</td></tr>
                <tr><td><strong>Pemesan</strong></td><td>{{ $booking->user->nama_user ?? $booking->id_user }} ({{ $booking->id_user }})</td></tr>
                <tr><td><strong>Lapangan</strong></td><td>{{ $booking->lapangan->nama_lapangan ?? $booking->id_lapangan }} ({{ $booking->lapangan->jenisOlahraga->nama_jenis ?? '-' }})</td></tr>
                <tr><td><strong>Tanggal</strong></td><td>{{ $booking->tanggal->format('d M Y') }}</td></tr>
                <tr><td><strong>Waktu</strong></td><td>{{ substr($booking->jam_mulai, 0, 5) }} – {{ substr($booking->jam_selesai, 0, 5) }}</td></tr>
                <tr><td><strong>Total Harga</strong></td><td>Rp{{ number_format($booking->total_harga, 0, ',', '.') }}</td></tr>
                <tr><td><strong>Status</strong></td><td>{{ $booking->status }}</td></tr>
                <tr><td><strong>Pembayaran</strong></td><td>{{ $booking->latestPembayaran ? strtoupper($booking->latestPembayaran->status) . ' (QRIS)' : 'Belum Dibayar' }}</td></tr>
            </tbody>
        </table>
    </div>
@endsection
