@extends('admin.layout', [
  'active' => 'dashboard',
  'searchAction' => route('admin.booking'),
  'searchPlaceholder' => 'Cari booking atau pemesan...',
])

@section('title', 'Dashboard Admin')

@section('content')
  <div class="head">
    <div>
      <h1>Dashboard</h1>
      <p>Selamat datang di panel admin MainYuk!</p>
    </div>
  </div>

  <div class="stats">
    <a class="stat" href="{{ route('admin.booking') }}">
      <svg class="i"><use href="#i-cal"/></svg>
      <div><b>{{ $totalBooking }}</b><span>Total Booking</span></div>
    </a>
    <a class="stat" href="{{ route('admin.pengguna') }}">
      <svg class="i"><use href="#i-users"/></svg>
      <div><b>{{ $totalPengguna }}</b><span>Total Pengguna</span></div>
    </a>
    <a class="stat" href="{{ route('admin.lapangan') }}">
      <svg class="i"><use href="#i-court"/></svg>
      <div><b>{{ $lapanganTersedia }}</b><span>Lapangan Tersedia</span></div>
    </a>
    <div class="stat">
      <svg class="i"><use href="#i-coin"/></svg>
      <div><b>Rp{{ number_format($pendapatan['total'], 0, ',', '.') }}</b><span>Pendapatan</span></div>
    </div>
  </div>

  <div class="two">
    <div class="panel">
      <div class="panel-title"><svg class="i"><use href="#i-users"/></svg>Jumlah Booking per Olahraga</div>
      @foreach($olahragaStats as $olahraga)
        @php
          $icon = match (strtolower($olahraga->nama_jenis)) {
              'padel' => '#i-racket',
              'badminton' => '#i-shuttle',
              default => '#i-ball',
          };
        @endphp
        <div class="sport">
          <svg class="i"><use href="{{ $icon }}"/></svg>
          <span>{{ $olahraga->nama_jenis }}</span>
          <b>{{ $olahraga->jumlah_booking }} Booking</b>
        </div>
      @endforeach
    </div>

    <div class="panel">
      <div class="panel-title">
        <svg class="i"><use href="#i-cal"/></svg>Booking Terbaru (Perlu Konfirmasi)
        <a href="{{ route('admin.booking', ['status' => 'Menunggu']) }}">Lihat Semua <svg class="i"><use href="#i-arrow"/></svg></a>
      </div>
      <table class="tbl plain">
        <thead>
          <tr><th>ID</th><th>Nama Pengguna</th><th>Lapangan</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr>
        </thead>
        <tbody>
          @forelse($bookingMenunggu as $item)
            <tr>
              <td>{{ $item->id_booking }}</td>
              <td>{{ $item->user->nama_user ?? $item->id_user }}</td>
              <td>{{ $item->lapangan->nama_lapangan ?? $item->id_lapangan }}</td>
              <td>{{ $item->tanggal->format('d M Y') }}</td>
              <td><span class="badge wait">{{ $item->status }}</span></td>
              <td>
                <form class="inline-form" method="POST" action="{{ route('admin.booking.status', $item) }}">
                  @csrf
                  @method('PATCH')
                  <input type="hidden" name="status" value="Dikonfirmasi">
                  <button type="submit" class="btn-s btn-ok-s">Konfirmasi</button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="6">Tidak ada booking yang menunggu konfirmasi.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel">
    <div class="panel-title"><svg class="i"><use href="#i-bars"/></svg>Ringkasan Pendapatan</div>
    <div class="income">
      <div class="inc"><small>Hari Ini</small><b>Rp{{ number_format($pendapatan['hari_ini'], 0, ',', '.') }}</b></div>
      <div class="inc"><small>Minggu Ini</small><b>Rp{{ number_format($pendapatan['minggu_ini'], 0, ',', '.') }}</b></div>
      <div class="inc"><small>Bulan Ini</small><b>Rp{{ number_format($pendapatan['bulan_ini'], 0, ',', '.') }}</b></div>
      <div class="inc"><small>Total Keseluruhan</small><b>Rp{{ number_format($pendapatan['total'], 0, ',', '.') }}</b></div>
    </div>
  </div>
@endsection
