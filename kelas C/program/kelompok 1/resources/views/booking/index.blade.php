<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kelola Booking | MainYuk!</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&family=Plus+Jakarta+Sans:wght@800&family=Poppins:wght@400;500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>

<div class="site-card site-card--full-chrome">
  @include('partials.navbar', ['activeMenu' => 'pesanan'])

  <main class="page-body">
    <h1 class="title">Kelola Data Booking</h1>
    <p class="subtitle">Daftar seluruh pemesanan lapangan</p>

    @if(session('sukses'))
      <div style="margin-top:16px; padding:12px 16px; border-radius:14px; background:#dcfce7; color:#166534; font-size:14px;">{{ session('sukses') }}</div>
    @endif
    @if(session('gagal'))
      <div style="margin-top:16px; padding:12px 16px; border-radius:14px; background:#fee2e2; color:#991b1b; font-size:14px;">{{ session('gagal') }}</div>
    @endif

    <div style="display:flex; flex-wrap:wrap; gap:12px; margin-top:20px;">
      <a href="{{ route('booking.create') }}" class="btn">+ Tambah Booking</a>
      <a href="{{ route('lapangan.index') }}" class="btn btn--outline">Kelola Lapangan</a>
    </div>

    <div style="overflow-x:auto; margin-top:22px;">
      <table style="width:100%; border-collapse:collapse; font-size:15px;">
        <thead>
          <tr style="background:var(--soft); color:var(--navy); text-align:left;">
            <th style="padding:12px 14px; border-bottom:1px solid var(--line);">ID</th>
            <th style="padding:12px 14px; border-bottom:1px solid var(--line);">Pemesan</th>
            <th style="padding:12px 14px; border-bottom:1px solid var(--line);">Lapangan</th>
            <th style="padding:12px 14px; border-bottom:1px solid var(--line);">Tanggal</th>
            <th style="padding:12px 14px; border-bottom:1px solid var(--line);">Jam</th>
            <th style="padding:12px 14px; border-bottom:1px solid var(--line);">Total</th>
            <th style="padding:12px 14px; border-bottom:1px solid var(--line);">Status</th>
            <th style="padding:12px 14px; border-bottom:1px solid var(--line);">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($booking as $b)
            <tr>
              <td style="padding:12px 14px; border-bottom:1px solid var(--line);"><strong>{{ $b->id_booking }}</strong></td>
              <td style="padding:12px 14px; border-bottom:1px solid var(--line);">{{ $b->user->nama_user ?? $b->id_user }}</td>
              <td style="padding:12px 14px; border-bottom:1px solid var(--line);">{{ $b->lapangan->nama_lapangan ?? $b->id_lapangan }}</td>
              <td style="padding:12px 14px; border-bottom:1px solid var(--line);">{{ \Carbon\Carbon::parse($b->tanggal)->format('Y-m-d') }}</td>
              <td style="padding:12px 14px; border-bottom:1px solid var(--line);">{{ substr($b->jam_mulai, 0, 5) }} - {{ substr($b->jam_selesai, 0, 5) }}</td>
              <td style="padding:12px 14px; border-bottom:1px solid var(--line);">Rp {{ number_format($b->total_harga, 0, ',', '.') }}</td>
              <td style="padding:12px 14px; border-bottom:1px solid var(--line);">{{ $b->status }}</td>
              <td style="padding:12px 14px; border-bottom:1px solid var(--line); white-space:nowrap;">
                <a href="{{ route('booking.show', $b->id_booking) }}" style="color:var(--blue); font-weight:600;">Detail</a> |
                <a href="{{ route('booking.edit', $b->id_booking) }}" style="color:var(--navy); font-weight:600;">Edit</a> |
                <form action="{{ route('booking.destroy', $b->id_booking) }}" method="POST" style="display:inline;" onsubmit="return confirm('Hapus booking {{ $b->id_booking }}?')">
                  @csrf
                  @method('DELETE')
                  <button type="submit" style="background:none; border:0; color:#b91c1c; font-weight:600; cursor:pointer;">Hapus</button>
                </form>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" style="padding:16px; text-align:center; color:var(--grey);">Belum ada data booking.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </main>
</div>

<footer class="footer">
  <img src="{{ asset('images/logo-2.jpeg') }}" alt="Logo MainYuk!">
  <p>Main lebih seru bersama MainYuk!</p>
</footer>

</body>
</html>
