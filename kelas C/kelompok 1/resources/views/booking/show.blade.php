<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Detail Booking | MainYuk!</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&family=Plus+Jakarta+Sans:wght@800&family=Poppins:wght@400;500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>

<div class="site-card site-card--full-chrome">
  @include('partials.navbar', ['activeMenu' => 'pesanan'])

  <main class="page-body">
    <a class="back" href="{{ route('booking.index') }}" aria-label="Kembali">
      <svg viewBox="0 0 75 68" fill="none" stroke="#000" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"><path d="M72 34H6M34 5L5 34l29 29"/></svg>
    </a>
    <h1 class="title">Detail Booking {{ $booking->id_booking }}</h1>
    <p class="subtitle">Informasi pemesanan lapangan</p>

    <div class="detail" style="margin:22px 0; max-width:none;">
      <div class="row"><span class="k">ID Booking</span><span class="v">{{ $booking->id_booking }}</span></div>
      <div class="row"><span class="k">Pemesan</span><span class="v">{{ $booking->user->nama_user ?? $booking->id_user }}</span></div>
      <div class="row"><span class="k">Lapangan</span><span class="v">{{ $booking->lapangan->nama_lapangan ?? $booking->id_lapangan }} ({{ $booking->lapangan->jenisOlahraga->nama_jenis ?? '-' }})</span></div>
      <div class="row"><span class="k">Tanggal</span><span class="v">{{ \Carbon\Carbon::parse($booking->tanggal)->format('Y-m-d') }}</span></div>
      <div class="row"><span class="k">Jam</span><span class="v">{{ substr($booking->jam_mulai, 0, 5) }} - {{ substr($booking->jam_selesai, 0, 5) }}</span></div>
      <div class="row"><span class="k">Total Harga</span><span class="v">Rp {{ number_format($booking->total_harga, 0, ',', '.') }}</span></div>
      <div class="row"><span class="k">Status</span><span class="v">{{ $booking->status }}</span></div>
    </div>

    <div style="display:flex; flex-wrap:wrap; gap:12px;">
      @if($booking->status === 'Menunggu')
        <a href="{{ route('pembayaran.show', $booking->id_booking) }}" class="btn">Bayar via QRIS</a>
      @endif
      <a href="{{ route('booking.edit', $booking->id_booking) }}" class="btn btn--outline">Edit Booking</a>
      <a href="{{ route('booking.index') }}" class="btn btn--outline">Kembali</a>
    </div>
  </main>
</div>

<footer class="footer">
  <img src="{{ asset('images/logo-2.jpeg') }}" alt="Logo MainYuk!">
  <p>Main lebih seru bersama MainYuk!</p>
</footer>

</body>
</html>
